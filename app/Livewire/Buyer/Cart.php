<?php

namespace App\Livewire\Buyer;

use App\Livewire\Concerns\RolePage;
use App\Models\Order;
use App\Models\Setting;
use App\Services\Cart as CartService;
use App\Services\Checkout;
use App\Services\Pricing;
use App\Support\DeliveryCalendar;
use Livewire\Attributes\Locked;
use Livewire\Component;

class Cart extends Component
{
    use RolePage;

    public string $pickup = 'door';

    public string $payMethod = 'fpx';

    #[Locked]
    public string $shownDate = '';

    #[Locked]
    public float $shownTotal = 0;

    public function mount(): void
    {
        $this->message = session('done');
    }

    public function setKg(int $id, $kg, CartService $cart): void
    {
        $this->message = null;
        $this->attempt(fn () => $cart->setQuantity(auth()->user()->buyer, $id, filter_var($kg, FILTER_VALIDATE_INT) ?: 0));
    }

    public function remove(int $id): void
    {
        $this->message = null;
        auth()->user()->buyer->cartItems()->whereKey($id)->delete();
    }

    public function place(Checkout $checkout)
    {
        $order = null;
        $ok = $this->attempt(function () use ($checkout, &$order) {
            $order = $checkout->place(auth()->user()->buyer, $this->pickup, $this->payMethod, $this->shownDate, $this->shownTotal);
        });
        if ($ok) {
            session()->flash('done', "Order {$order->number()} is placed for {$order->delivery_date->format('D j M')}. ".rm($order->total).' will be charged at cut-off.');

            return $this->redirect(route('buyer.page', 'orders'));
        }
    }

    public function render(DeliveryCalendar $calendar, Pricing $pricing, CartService $cart)
    {
        $buyer = auth()->user()->buyer;
        $items = $buyer->cartItems()->with('listing.crop', 'listing.farm', 'package')->get();
        $this->dispatch('cart-changed', count: $items->count());
        $delivery = $calendar->nextOpenDelivery();
        $quote = $pricing->quote($buyer, $items->sum(fn ($i) => round($i->kg * $i->listing->price, 2)), 'one-off', $this->pickup === 'hub' ? 'hub' : 'door');
        $this->shownDate = $delivery->toDateString();
        $this->shownTotal = $quote['total'];

        return view('livewire.buyer.cart', ['items' => $items, 'delivery' => $delivery, 'cutoff' => $calendar->cutoffFor($delivery), 'quote' => $quote,
            'problems' => $items->mapWithKeys(fn ($i) => [$i->id => $cart->problem($i->listing)])->filter(),
            'minimum' => Setting::number('min_order'), 'methods' => Order::PAY_METHODS,
            'fees' => ['door' => Setting::number('fee_door'), 'hub' => Setting::number('fee_hub')]]);
    }
}
