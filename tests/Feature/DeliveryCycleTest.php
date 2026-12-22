<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Exceptions\RuleBroken;
use App\Models\Complaint;
use App\Models\DeliveryRun;
use App\Models\LedgerEntry;
use App\Models\Notice;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Payout;
use App\Models\Shortage;
use App\Models\Subscription;
use App\Models\User;
use App\Services\Complaints;
use App\Services\CrateScanner;
use App\Services\DemoDay;
use App\Services\FarmDiary;
use App\Services\Forecast;
use App\Services\TruckRun;
use App\Support\BusinessClock;
use Carbon\CarbonImmutable;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\CycleHelpers;
use Tests\TestCase;

class DeliveryCycleTest extends TestCase
{
    use CycleHelpers, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->at('2026-12-06 08:00');
        $this->seed(DemoSeeder::class);
    }

    private function refused(string $message, callable $action): void
    {
        try {
            $action();
        } catch (RuleBroken $e) {
            $this->assertStringContainsString($message, $e->getMessage());

            return;
        }
        $this->fail("Expected a refusal: $message");
    }

    public function test_cutoff_creates_subscription_orders_charges_once_and_makes_codes(): void
    {
        $this->at('2026-12-06 21:59');
        $this->tick();
        $this->assertSame(0, DeliveryRun::count());

        $this->at('2026-12-06 22:00');
        $this->tick();
        $this->tick();

        $orders = Order::whereDate('delivery_date', '2026-12-08')->with('items')->get();
        $this->assertCount(5, $orders); // 1 one-off + subscriptions of buyers 1, 4, 5 and 7
        $this->assertTrue($orders->every(fn ($o) => $o->status === OrderStatus::Locked));
        $this->assertSame(5, Payment::where('type', 'charge')->count());
        $this->assertEqualsWithDelta($orders->sum('total'), Payment::sum('amount'), 0.01);
        $codes = $orders->flatMap->items->pluck('code');
        $this->assertSame($codes->count(), $codes->filter()->unique()->count());
        $this->assertSame('1-tonne chilled truck', $this->run_('2026-12-08')->truck_name);
        $this->assertStringContainsString('pick list', Notice::where('user_id', $this->farm(1)->user_id)->latest('id')->first()->body);
    }

    public function test_new_system_ignores_cutoffs_from_before_it_started(): void
    {
        $this->at('2026-12-06 23:00');
        User::query()->update(['created_at' => now()]);
        Order::query()->update(['delivery_date' => '2026-12-10']);
        $this->tick();
        $this->assertSame(0, DeliveryRun::count());

        $this->at('2026-12-08 22:00');
        $this->tick();
        $this->assertSame(['2026-12-10'], DeliveryRun::all()->map(fn ($r) => $r->delivery_date->toDateString())->all());
    }

    public function test_late_order_left_at_cutoff_is_still_charged(): void
    {
        $this->at('2026-12-06 22:00');
        $this->tick();
        $order = Order::where('source', 'one-off')->first();
        $order->update(['status' => OrderStatus::Placed]);
        $order->payments()->delete();
        $this->tick();
        $this->assertSame(OrderStatus::Locked, $order->refresh()->status);
        $this->assertSame(1, $order->payments()->count());
    }

    public function test_shortage_is_not_charged_and_small_subscription_is_skipped(): void
    {
        $this->listing(1, 'brokoli')->update(['ready_kg' => 3]);
        Subscription::where('buyer_id', $this->buyer(1)->id)->where('crop_id', $this->crop('kobis')->id)->update(['active' => false]); // leaves RM64 of carrot
        $stock = $this->listing(2, 'lobak')->ready_kg;
        $this->at('2026-12-06 22:00');
        $this->tick();

        $this->assertTrue(Shortage::where('buyer_id', $this->buyer(5)->id)->where('crop_id', $this->crop('brokoli')->id)->exists());
        $this->assertSame(0, $this->buyer(1)->orders()->count());
        $this->assertTrue(Notice::where('user_id', $this->buyer(1)->user_id)->where('body', 'like', '%below the RM150%')->exists());
        $this->assertLessThanOrEqual($stock, $this->listing(2, 'lobak')->ready_kg);
    }

    public function test_item_sprayed_before_cutoff_moves_to_a_backup_farm(): void
    {
        $order = $this->order($this->buyer(2), [[3, 'tomato', 50]]);
        app(FarmDiary::class)->add($this->farm(3), 'racun', $this->crop('tomato')->id, 'Fungicide', 7);
        $this->at('2026-12-06 22:00');
        $this->tick();

        $items = $order->refresh()->items;
        $this->assertSame([$this->farm(4)->id], $items->pluck('farm_id')->all());
        $this->assertTrue($items[0]->backup);
        $this->assertEquals(50 * 3.60 + 25, $order->total);
        $this->assertEquals($order->total, $order->payments()->sum('amount'));
    }

    public function test_item_sprayed_after_cutoff_is_removed_and_refunded(): void
    {
        $order = $this->order($this->buyer(2), [[3, 'tomato', 50]]);
        $this->at('2026-12-06 22:30');
        $this->tick();
        app(FarmDiary::class)->add($this->farm(3), 'racun', $this->crop('tomato')->id, 'Fungicide', 7);

        $this->assertSame(OrderStatus::Cancelled, $order->refresh()->status);
        $this->assertEquals(200, $order->payments()->where('type', 'refund')->sum('amount'));
    }

    public function test_scan_rules(): void
    {
        $this->at('2026-12-06 22:00');
        $this->tick();
        $scanner = app(CrateScanner::class);
        $logistics = User::where('email', 'logistics@demo.test')->first();
        $crate = $this->run_('2026-12-08')->cratesAt(0)->where('farm_id', $this->farm(1)->id)->first();
        $this->refused('Harvest is on Mon 7 Dec', fn () => $scanner->scan($crate->code, 1, $this->farm(1)->user));
        $this->at('2026-12-07 15:00');

        $this->refused('do not know this code', fn () => $scanner->scan('NOPE', 1, $logistics));
        $this->refused('another farm', fn () => $scanner->scan($crate->code, 1, $this->farm(2)->user));
        $this->refused('cannot do this scan', fn () => $scanner->scan($crate->code, 1, $logistics));
        $this->refused('missed an earlier scan', fn () => $scanner->scan($crate->code, 2, $logistics, ['weight_kg' => 5, 'grade' => 'A']));

        $scanner->scan('http://localhost/trace/'.strtolower($crate->codeText()), 1, $this->farm(1)->user);
        $this->refused('already scanned', fn () => $scanner->scan($crate->code, 1, $this->farm(1)->user));
        $this->refused('Enter the weight', fn () => $scanner->scan($crate->code, 2, $logistics, ['weight_kg' => 0, 'grade' => 'A']));
        $scanner->scan($crate->code, 2, $logistics, ['weight_kg' => 29.8, 'grade' => 'B']);
        $this->refused('not left Brinchang', fn () => $scanner->scan($crate->code, 3, $logistics));
        $this->refused('not scanned yet', fn () => app(TruckRun::class)->depart($this->run_('2026-12-08')));
        $this->assertTrue($this->farm(1)->records()->where('type', 'tuai')->exists());
    }

    public function test_missing_crate_is_refunded_and_the_run_continues(): void
    {
        $this->at('2026-12-06 22:00');
        $this->tick();
        $run = $this->run_('2026-12-08');
        $order = Order::where('source', 'one-off')->first();
        $crate = $order->items()->first();
        $before = $order->total;
        app(TruckRun::class)->markMissing($crate);
        $this->assertEqualsWithDelta($before - $crate->value(), $order->refresh()->total, 0.01);
        $this->refused('no longer be marked', fn () => app(TruckRun::class)->markMissing($crate));

        $this->at('2026-12-07 15:00');
        $this->scanAll($run, 1);
        $this->scanAll($run, 2);
        app(TruckRun::class)->depart($run);
        $this->assertSame(OrderStatus::InTransit, $order->refresh()->status);
    }

    public function test_settlement_happens_once_and_splits_the_money(): void
    {
        $run = $this->deliverTuesday();
        $this->tick();
        $this->assertNull($run->refresh()->settled_at);
        $this->at('2026-12-09 14:00');
        $this->tick();
        $this->tick();

        $s = $run->refresh()->summary;
        $orders = Order::whereDate('delivery_date', '2026-12-08')->get();
        $this->assertTrue($orders->every(fn ($o) => $o->status === OrderStatus::Completed && $o->invoice_no));
        $this->assertEqualsWithDelta($s['gmv'] * 0.8, $s['farms'], 0.05);
        $this->assertEqualsWithDelta($s['gmv'], $s['farms'] + $s['commission'] + $s['discount'], 0.05);
        $this->assertEqualsWithDelta($s['commission'] + $s['fees'] - 650 - $s['vans'] - $s['gateway'], $s['net'], 0.01);
        $this->assertSame($s['orders'], $s['on_time']);
        $this->assertSame($orders->flatMap->crates->count(), LedgerEntry::where('type', 'sale')->count());
        $this->assertSame(0, Payout::count()); // farms are paid after Saturday
    }

    public function test_complaint_window_refund_and_carry_over_after_payout(): void
    {
        Storage::fake();
        $run = $this->deliverTuesday();
        $service = app(Complaints::class);
        $crates = $run->orders()->first()->crates()->with('order')->get();
        $photo = fn () => UploadedFile::fake()->image('bad.jpg');

        $this->refused('Add a photo', fn () => $service->report($crates[0], 'Damaged or wilted', null, null));
        $complaint = $service->report($crates[0], 'Damaged or wilted', 'wilted', $photo());
        $this->refused('reported once', fn () => $service->report($crates[0], 'Damaged or wilted', null, $photo()));
        $this->at('2026-12-09 10:01');
        $this->refused('within 24 hours', fn () => $service->report($crates[1], 'Not delivered', null, null));

        $this->at('2026-12-09 14:00');
        $this->tick();
        $farm = $complaint->item->farm_id;
        $due = LedgerEntry::unpaid($farm)['net'];

        // Pay the farm by settling a Saturday, then approve the refund.
        $this->travelTo(CarbonImmutable::parse('2026-12-10 22:00', 'Asia/Kuala_Lumpur'));
        Subscription::query()->update(['active' => false]);
        $this->tick();
        $this->at('2026-12-13 14:00');
        $this->tick();
        $this->assertEqualsWithDelta($due, Payout::where('farm_id', $farm)->sum('net'), 0.01);

        $service->decide($complaint, true);
        $this->refused('already decided', fn () => $service->decide(Complaint::first(), true));
        $this->assertEqualsWithDelta(-$complaint->amount, LedgerEntry::unpaid($farm)['net'], 0.01);
        $this->assertSame(1, Payment::where('type', 'refund')->count());
    }

    public function test_demo_control_runs_a_whole_week_with_the_same_rules(): void
    {
        config(['app.demo' => true]);
        $last = null;
        for ($i = 0; $i < 40 && Payout::count() === 0; $i++) {
            app(DemoDay::class)->advance();
            $now = app(BusinessClock::class)->now();
            $this->assertTrue($last === null || $now->gte($last));
            $last = $now;
        }
        $this->assertGreaterThan(0, Payout::count());
        $this->assertSame(3, DeliveryRun::whereNotNull('settled_at')->count());
    }

    public function test_forecast_counts_subscriptions(): void
    {
        $f = app(Forecast::class);
        $this->assertSame(110, $f->subscribedKg($this->crop('kobis')->id, CarbonImmutable::parse('2026-12-08'))); // 30 + 55 + package B 25
        $this->assertSame(30, $f->subscribedKg($this->crop('kobis')->id, CarbonImmutable::parse('2026-12-08'), $this->farm(1)->id));
        $this->assertGreaterThan(10, $f->trend($this->crop('brokoli')->id));
    }
}
