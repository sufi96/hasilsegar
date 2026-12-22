<?php

namespace App\Livewire\Buyer;

use App\Exceptions\RuleBroken;
use App\Livewire\Concerns\RolePage;
use App\Models\ActivityLog;
use App\Models\Complaint;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Shortage;
use App\Services\Cart;
use App\Services\Checkout;
use App\Services\Complaints;
use App\Support\BusinessClock;
use App\Support\DeliveryCalendar;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;

class Orders extends Component
{
    use RolePage, WithFileUploads;

    #[Locked]
    public ?int $reporting = null;

    public string $reason = '';

    public string $note = '';

    public $photo = null;

    public function mount(): void
    {
        $this->message = session('done');
    }

    public function cancel(int $orderId, Checkout $checkout): void
    {
        $order = $this->mine()->findOrFail($orderId);
        $this->attempt(fn () => $checkout->cancel($order), "Order {$order->number()} is cancelled. You are not charged.");
    }

    public function again(int $orderId, Cart $cart)
    {
        $order = $this->mine()->findOrFail($orderId);
        $missed = $cart->orderAgain($order->buyer, $order);
        if (count($missed) === $order->items()->distinct()->count('crop_id')) {
            $this->attempt(fn () => throw new RuleBroken('Nothing from this order is on sale now. Look for other farms in the shop.'));

            return;
        }
        session()->flash('done', $missed ? 'Added what is on sale. Not available now: '.implode(', ', $missed).'.' : 'Your order is in the cart again, at today\'s prices.');

        return $this->redirect(route('buyer.page', 'cart'));
    }

    public function rate(int $orderId, int $stars): void
    {
        $order = $this->mine()->findOrFail($orderId);
        if (! $order->status->isDelivered() || $order->stars || $stars < 1 || $stars > 5) {
            return;
        }
        $order->update(['stars' => $stars]);
        ActivityLog::write('Buyer', "{$order->buyer->name} rated {$order->number()} {$stars} of 5.");
        $this->attempt(fn () => 'Thank you for rating.');
    }

    public function startReport(int $itemId): void
    {
        $this->crate($itemId);
        $this->reset('reason', 'note', 'photo', 'message');
        $this->resetValidation();
        $this->reporting = $itemId;
    }

    public function stopReport(): void
    {
        $this->reset('reporting', 'photo');
    }

    public function report(Complaints $complaints): void
    {
        $this->validate(['reason' => 'required|in:'.implode(',', Complaint::REASONS), 'note' => 'nullable|string|max:250', 'photo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:8192'],
            ['reason.required' => 'Choose what went wrong.', 'photo.max' => 'The photo must be smaller than 8 MB.']);
        $crate = $this->crate((int) $this->reporting);
        if ($this->attempt(fn () => $complaints->report($crate, $this->reason, $this->note ?: null, $this->photo), 'Report sent. HasilSegar will reply in Chat.')) {
            $this->stopReport();
        }
    }

    private function mine()
    {
        return Order::with('buyer')->where('buyer_id', auth()->user()->buyer->id);
    }

    private function crate(int $id): OrderItem
    {
        return OrderItem::with('order')->whereHas('order', fn ($q) => $q->where('buyer_id', auth()->user()->buyer->id))->findOrFail($id);
    }

    public function render(Complaints $complaints, BusinessClock $clock, DeliveryCalendar $calendar)
    {
        $orders = $this->mine()->with('items.crop', 'items.farm', 'items.package', 'items.complaint', 'items.order', 'payments')
            ->orderByDesc('delivery_date')->orderByDesc('id')->limit(20)->get();

        [$past, $active] = $orders->partition(fn ($o) => in_array($o->status->value, ['completed', 'cancelled'], true));

        return view('livewire.buyer.orders', ['active' => $active, 'past' => $past,
            'canReport' => $orders->flatMap->items->filter(fn ($i) => $complaints->canReport($i))->pluck('id')->all(),
            'canCancel' => $orders->filter(fn ($o) => $o->status->value === 'placed' && $clock->now()->lt($calendar->cutoffFor($o->delivery_date)))->pluck('id')->all(),
            'shortages' => Shortage::with('crop')->where('buyer_id', auth()->user()->buyer->id)
                ->whereDate('delivery_date', '>=', $clock->now()->subDays(2)->toDateString())->get()]);
    }
}
