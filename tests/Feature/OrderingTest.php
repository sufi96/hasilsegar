<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Exceptions\RuleBroken;
use App\Models\Order;
use App\Models\Package;
use App\Models\Subscription;
use App\Services\Cart;
use App\Services\Checkout;
use App\Services\FarmMatcher;
use App\Services\Pricing;
use App\Services\SprayingSafety;
use App\Support\DeliveryCalendar;
use Carbon\CarbonImmutable;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\CycleHelpers;
use Tests\TestCase;

class OrderingTest extends TestCase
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

    public function test_commission_and_loyalty_rates(): void
    {
        $rates = collect([1 => 18, 2 => 20, 3 => 20, 4 => 16, 5 => 20, 7 => 18])->each(
            fn ($rate, $n) => $this->assertEquals($rate, app(Pricing::class)->commissionRate($this->buyer($n)), "buyer $n"));
        $this->assertCount(6, $rates);

        Subscription::where('buyer_id', $this->buyer(4)->id)->update(['active' => false]);
        $this->assertEquals(20, app(Pricing::class)->commissionRate($this->buyer(4)));
    }

    public function test_quote_uses_the_business_plan_fees(): void
    {
        $p = app(Pricing::class);
        $this->assertEquals(225, $p->quote($this->buyer(2), 200, 'one-off', 'door')['total']);
        $this->assertEquals(220, $p->quote($this->buyer(2), 200, 'sub', 'door')['total']);
        $this->assertEquals(210, $p->quote($this->buyer(2), 200, 'one-off', 'hub')['total']);
        $this->assertEquals(217, $p->quote($this->buyer(4), 200, 'one-off', 'door')['total']); // 4% loyalty saving
    }

    public function test_spraying_blocks_harvest_until_the_period_ends(): void
    {
        $s = app(SprayingSafety::class); // Farm 5 sprayed tomato on 4 Dec for 7 days
        [$farm, $crop] = [$this->farm(5)->id, $this->crop('tomato')->id];
        $this->assertSame('2026-12-11', $s->blockedUntil($farm, $crop, CarbonImmutable::parse('2026-12-10'))?->toDateString());
        $this->assertNull($s->blockedUntil($farm, $crop, CarbonImmutable::parse('2026-12-11')));
        $this->assertNull($s->blockedUntil($farm, $crop, CarbonImmutable::parse('2026-12-03')));
        $this->refused('sprayed recently', fn () => app(Cart::class)->addListing($this->buyer(2), $this->listing(5, 'tomato'), 10));
    }

    public function test_matching_prefers_chosen_farm_then_cheapest_and_skips_unsafe(): void
    {
        $day = CarbonImmutable::parse('2026-12-08');
        $m = app(FarmMatcher::class);
        $this->assertSame([$this->farm(3)->id, $this->farm(4)->id], $m->candidates($this->crop('tomato')->id, $day)->pluck('farm_id')->all());
        $this->assertSame($this->farm(4)->id, $m->candidates($this->crop('tomato')->id, $day, $this->farm(4)->id)->first()->farm_id);

        $this->listing(2, 'kobis')->update(['ready_kg' => 20]);
        $result = $m->allocate($this->crop('kobis')->id, 400, $day, $this->farm(2)->id);
        $this->assertSame([20, 320], array_column($result['lines'], 'kg'));
        $this->assertSame([false, true], array_column($result['lines'], 'backup'));
        $this->assertSame(60, $result['short']);
    }

    public function test_cart_rules(): void
    {
        $cart = app(Cart::class);
        $buyer = $this->buyer(2);
        $this->refused('minimum is 10 kg', fn () => $cart->addListing($buyer, $this->listing(1, 'kobis'), 9));
        $this->refused('not on sale', fn () => $cart->addListing($buyer, $this->listing(6, 'salad'), 5));
        $cart->addListing($buyer, $this->listing(1, 'kobis'), 300);
        $this->refused('Only 20 kg more', fn () => $cart->addListing($buyer, $this->listing(1, 'kobis'), 21));

        $cart->addPackage($buyer, Package::where('code', 'B')->first());
        $this->assertSame(76, (int) $buyer->cartItems()->whereNotNull('package_id')->sum('kg'));
    }

    public function test_order_reserves_stock_and_needs_rm150(): void
    {
        $buyer = $this->buyer(2);
        $this->refused('more to reach the RM150 minimum', fn () => $this->order($buyer, [[1, 'kobis', 50]])); // RM135
        $this->assertSame(0, $buyer->orders()->count());

        $order = $this->order($buyer, [[1, 'kobis', 10]]); // now 60 kg, RM162
        $this->assertEquals([162, 25, 187], [$order->goods, $order->fee, $order->total]);
        $this->assertSame('2026-12-08', $order->delivery_date->toDateString());
        $this->assertSame(260, $this->listing(1, 'kobis')->ready_kg);
        $this->assertSame(0, $buyer->cartItems()->count());
    }

    public function test_second_buyer_cannot_take_reserved_stock(): void
    {
        app(Cart::class)->addListing($this->buyer(2), $this->listing(3, 'capsicum'), 60);
        app(Cart::class)->addListing($this->buyer(8), $this->listing(3, 'capsicum'), 60);
        $this->checkout($this->buyer(2));
        $this->refused('no longer available', fn () => $this->checkout($this->buyer(8)));
        $this->assertSame(0, $this->buyer(8)->orders()->count());
        $this->assertGreaterThanOrEqual(0, $this->listing(3, 'capsicum')->ready_kg);
    }

    public function test_changed_date_or_price_is_not_placed_silently(): void
    {
        $buyer = $this->buyer(2);
        app(Cart::class)->addListing($buyer, $this->listing(1, 'kobis'), 100);
        $place = fn () => app(Checkout::class)->place($buyer, 'door', 'fpx', '2026-12-08', 295);
        $this->listing(1, 'kobis')->update(['price' => 2.80]);
        $this->refused('price changed', $place);
        $this->listing(1, 'kobis')->update(['price' => 2.70]);
        $this->at('2026-12-06 22:00');
        $this->refused('would now arrive on Thu 10 Dec', $place);
        $this->assertSame(0, $buyer->orders()->count());
    }

    public function test_cancel_returns_stock_until_cutoff(): void
    {
        $buyer = $this->buyer(2);
        $order = $this->order($buyer, [[1, 'kobis', 100]]);
        $second = $this->order($buyer, [[1, 'kobis', 100]]);
        app(Checkout::class)->cancel($order);
        $this->assertSame(OrderStatus::Cancelled, $order->refresh()->status);
        $this->assertSame(220, $this->listing(1, 'kobis')->ready_kg);

        $this->at('2026-12-06 22:00');
        $this->refused('past the cut-off', fn () => app(Checkout::class)->cancel($second));
    }

    public function test_seeded_order_is_open_for_the_next_delivery(): void
    {
        $order = Order::firstOrFail();
        $this->assertEquals(163, $order->goods);
        $this->assertTrue($order->delivery_date->isSameDay(app(DeliveryCalendar::class)->nextOpenDelivery()));
    }
}
