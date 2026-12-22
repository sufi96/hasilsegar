<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Livewire\Admin\Demo;
use App\Livewire\Admin\People;
use App\Livewire\Admin\Settings;
use App\Livewire\Admin\Support;
use App\Livewire\Buyer\Cart;
use App\Livewire\Buyer\Orders;
use App\Livewire\Buyer\Shop;
use App\Livewire\Buyer\Subscriptions;
use App\Livewire\Farm\Listings;
use App\Livewire\Farm\Records;
use App\Livewire\Farm\Today;
use App\Livewire\Inbox;
use App\Livewire\Logistics\Run;
use App\Models\ChatMessage;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Setting;
use App\Models\User;
use App\Support\Menu;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\CycleHelpers;
use Tests\TestCase;

class PagesTest extends TestCase
{
    use CycleHelpers, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->at('2026-12-06 08:00');
        $this->seed(DemoSeeder::class);
    }

    private function user(string $name): User
    {
        return User::where('email', "$name@demo.test")->firstOrFail();
    }

    private function openEveryPage(): void
    {
        foreach (['farm1', 'farm6', 'buyer1', 'buyer6', 'logistics', 'admin'] as $name) {
            $user = $this->user($name);
            foreach (array_keys(Menu::for($user->role)) as $page) {
                $this->actingAs($user)->get(rtrim("/{$user->role->value}/$page", '/'))->assertOk();
            }
        }
    }

    public function test_every_page_opens_before_during_and_after_a_delivery(): void
    {
        config(['app.demo' => true]);
        $this->openEveryPage();
        $this->deliverTuesday();
        $this->openEveryPage();
        $this->at('2026-12-09 14:00');
        $this->tick();
        $this->openEveryPage();
    }

    public function test_components_refuse_other_roles(): void
    {
        foreach ([[Shop::class, 'farm1'], [Today::class, 'buyer1'], [Run::class, 'admin'], [People::class, 'buyer1'], [Inbox::class, 'admin']] as [$component, $user]) {
            Livewire::actingAs($this->user($user))->test($component)->assertForbidden();
        }
    }

    public function test_buyer_orders_through_the_pages(): void
    {
        $buyer = $this->user('buyer2');
        $listing = $this->listing(1, 'kobis');
        Livewire::actingAs($buyer)->test(Shop::class)->set("kg.{$listing->id}", 5)->call('add', $listing->id)->assertSee('minimum is 10 kg')
            ->set("kg.{$listing->id}", 60)->call('add', $listing->id)->assertSee('Added 60 kg Kobis');
        Livewire::actingAs($buyer)->test(Cart::class)->assertSee('RM187.00')->set('pickup', 'hub')->assertSee('RM172.00')->call('place')->assertRedirect('/buyer/orders');
        $this->assertEquals(172, $buyer->buyer->orders()->first()->total);
    }

    public function test_people_cannot_touch_records_that_are_not_theirs(): void
    {
        $order = Order::first(); // belongs to buyer 6
        $other = Livewire::actingAs($this->user('buyer2'));
        foreach ([fn () => $other->test(Orders::class)->call('cancel', $order->id), fn () => $other->test(Orders::class)->call('startReport', $order->items[0]->id),
            fn () => $other->test(Subscriptions::class)->call('delete', $this->buyer(1)->subscriptions[0]->id),
            fn () => Livewire::actingAs($this->user('farm1'))->test(Listings::class)->call('edit', $this->listing(2, 'kobis')->id)] as $attack) {
            $attack()->assertStatus(404);
        }
        $this->assertSame(2, $this->buyer(1)->subscriptions()->count());
        $this->assertSame(OrderStatus::Placed, $order->refresh()->status);
    }

    public function test_farm_adds_produce_and_spraying_pauses_it(): void
    {
        $farm = $this->user('farm1');
        $page = Livewire::actingAs($farm)->test(Listings::class)->call('add')->set('cropId', $this->crop('kobis')->id)->set('readyKg', 50)->set('moq', 5)->set('price', 3)->call('save')->assertHasErrors('cropId');
        $page->set('cropId', $this->crop('salad')->id)->assertSee('RM2.40')->call('save')->assertHasNoErrors()->assertSee('Salad is saved');
        Livewire::actingAs($farm)->test(Records::class)->call('choose', 'racun')->set('cropId', $this->crop('salad')->id)->set('note', 'Product Z')->set('safetyDays', 0)->call('save')->assertHasErrors('safetyDays')
            ->set('safetyDays', 7)->call('save')->assertSee('sales are paused');
        Livewire::actingAs($farm)->test(Listings::class)->assertSee('Sprayed: harvest from 13 Dec');
    }

    public function test_problem_report_with_photo_reaches_admin_and_is_private(): void
    {
        Storage::fake();
        $run = $this->deliverTuesday();
        $order = $run->orders()->where('buyer_id', $this->buyer(6)->id)->first();
        $crate = $order->crates()->first();
        Livewire::actingAs($this->user('buyer6'))->test(Orders::class)->call('startReport', $crate->id)->set('reason', 'Damaged or wilted')->call('report')->assertSee('Add a photo')
            ->set('photo', UploadedFile::fake()->create('virus.exe', 10))->call('report')->assertHasErrors('photo')
            ->set('photo', UploadedFile::fake()->image('bad.jpg'))->call('report')->assertSee('Report sent');

        $photo = "/complaints/{$crate->complaint->id}/photo";
        $this->actingAs($this->user('buyer6'))->get($photo)->assertOk();
        $this->actingAs($this->user('buyer2'))->get($photo)->assertNotFound();
        $this->actingAs($this->user('farm1'))->get($photo)->assertNotFound();

        Livewire::actingAs($this->user('admin'))->test(Support::class)->call('decide', $crate->complaint->id, true)->assertSee('Refund approved');
        $this->assertSame('refunded', $crate->complaint->refresh()->status);
        $this->assertTrue(ChatMessage::where('thread_user_id', $this->user('buyer6')->id)->where('body', 'like', '%is approved%')->exists());
    }

    public function test_trace_is_public_but_hides_buyer_and_price(): void
    {
        $run = $this->deliverTuesday();
        $crate = $run->orders()->where('buyer_id', $this->buyer(6)->id)->first()->crates()->with('farm')->first();
        $this->get("/trace/{$crate->code}")->assertOk()->assertSee($crate->farm->name)->assertSee('grade A')->assertDontSee('Kedai Barakah')->assertDontSee('RM');
        $this->get('/trace/NOTACODE')->assertNotFound();
    }

    public function test_labels_and_invoice_belong_to_their_owner(): void
    {
        $run = $this->deliverTuesday();
        $this->at('2026-12-09 14:00');
        $this->tick();
        $mine = OrderItem::where('farm_id', $this->farm(1)->id)->whereIn('order_id', $run->orders()->select('id'))->count();
        Livewire::actingAs($this->user('farm1'))->test(Today::class)->call('showLabels', $run->id)->assertSee("{$mine} QR labels")->assertDontSee('Lobak');
        $order = Order::where('buyer_id', $this->buyer(6)->id)->first();
        $this->actingAs($this->user('buyer6'))->get("/buyer/orders/{$order->id}/invoice")->assertOk()->assertSee($order->invoice_no);
        $this->actingAs($this->user('buyer2'))->get("/buyer/orders/{$order->id}/invoice")->assertNotFound();
    }

    public function test_admin_verifies_farm_creates_staff_and_changes_settings(): void
    {
        $admin = $this->user('admin');
        Livewire::actingAs($admin)->test(People::class)->call('verify', $this->farm(6)->id)->assertSee('is verified')
            ->set('name', 'Driver')->set('email', 'driver@example.test')->set('role', 'buyer')->set('password', 'lori-sejuk-1')->call('createStaff')->assertHasErrors('role')
            ->set('role', 'logistics')->call('createStaff')->assertHasNoErrors();
        $this->post('/logout');
        $this->post('/login', ['login' => 'driver@example.test', 'password' => 'lori-sejuk-1'])->assertRedirect('/logistics');

        $order = Order::first();
        Livewire::actingAs($admin)->test(Settings::class)->set('values.loyal_12', 30)->call('save')->assertHasErrors('values.loyal_12')->set('values.loyal_12', 18)->set('values.commission', 25)->call('save')->assertHasNoErrors();
        $this->assertEquals(25, Setting::number('commission'));
        $this->assertEquals(20, $order->refresh()->base_rate);
    }

    public function test_demo_tools_do_not_exist_outside_demo_mode(): void
    {
        $this->actingAs($this->user('admin'))->get('/admin/demo')->assertNotFound();
        Livewire::actingAs($this->user('admin'))->test(Demo::class)->assertNotFound();
        config(['app.demo' => true]);
        $this->actingAs($this->user('admin'))->get('/admin/demo')->assertOk();
    }

    public function test_new_subscription_warns_when_below_minimum(): void
    {
        Livewire::actingAs($this->user('buyer8'))->test(Subscriptions::class)->set('item', 'crop:'.$this->crop('kobis')->id)->set('kg', 20)->call('create')->assertHasErrors('days')
            ->set('days', ['2'])->call('create')->assertSee('Below RM150');
        $this->assertSame('2026-12-06', $this->buyer(8)->subscribed_since->toDateString());
    }

    public function test_help_opens_with_the_order_number_and_reaches_admin(): void
    {
        Livewire::actingAs($this->user('logistics'))->test(Inbox::class)->call('open', 'chat')->set('body', 'Truck is late')->call('send')->assertSee('Truck is late');
        Livewire::actingAs($this->user('buyer6'))->test(Inbox::class)->dispatch('ask', about: 'About HS-1001: ')->assertSet('body', 'About HS-1001: ')->assertSet('panel', 'chat');
        Livewire::actingAs($this->user('admin'))->test(Support::class)->assertSee('SejukLink Logistics');
    }

    public function test_cart_quantity_can_be_changed_within_the_rules(): void
    {
        $buyer = $this->user('buyer2');
        app(\App\Services\Cart::class)->addListing($buyer->buyer, $this->listing(1, 'kobis'), 20);
        $id = $buyer->buyer->cartItems()->first()->id;
        Livewire::actingAs($buyer)->test(Cart::class)->call('setKg', $id, 60)->assertSee('RM187.00')
            ->call('setKg', $id, 5)->assertSee('minimum is 10 kg')->call('setKg', $id, 999)->assertSee('Only 320 kg is ready')->assertSee('RM187.00');
        Livewire::actingAs($this->user('buyer3'))->test(Cart::class)->call('setKg', $id, 30)->assertStatus(404);
    }

    public function test_order_again_uses_todays_prices_and_says_what_is_missing(): void
    {
        $this->deliverTuesday();
        $this->at('2026-12-09 14:00');
        $this->tick();
        $this->listing(3, 'capsicum')->update(['ready_kg' => 0]);
        $order = Order::where('buyer_id', $this->buyer(6)->id)->first();
        Livewire::actingAs($this->user('buyer6'))->test(Orders::class)->call('again', $order->id)->assertRedirect('/buyer/cart');
        $this->assertStringContainsString('Lada Benggala', session('done'));
        $this->assertSame(4, $this->buyer(6)->cartItems()->count());
        Livewire::actingAs($this->user('buyer2'))->test(Orders::class)->call('again', $order->id)->assertStatus(404);
    }
}
