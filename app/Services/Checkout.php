<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Exceptions\RuleBroken;
use App\Models\ActivityLog;
use App\Models\Buyer;
use App\Models\Listing;
use App\Models\Order;
use App\Models\Setting;
use App\Support\BusinessClock;
use App\Support\DeliveryCalendar;
use Illuminate\Support\Facades\DB;

class Checkout
{
    public function __construct(private Pricing $pricing, private SprayingSafety $safety, private DeliveryCalendar $calendar,
        private BusinessClock $clock, private Notifier $notifier) {}

    /** $shownDate and $shownTotal are what the buyer saw; if either changed, nothing is placed. */
    public function place(Buyer $buyer, string $pickup, string $payMethod, string $shownDate, float $shownTotal): Order
    {
        if (! in_array($pickup, ['door', 'hub'], true) || ! isset(Order::PAY_METHODS[$payMethod])) {
            throw new RuleBroken('Choose how you want delivery and payment.');
        }

        return DB::transaction(function () use ($buyer, $pickup, $payMethod, $shownDate, $shownTotal) {
            Buyer::whereKey($buyer->id)->lockForUpdate()->first();
            $cart = $buyer->cartItems()->get();
            if ($cart->isEmpty()) {
                throw new RuleBroken('Your cart is empty.');
            }
            $delivery = $this->calendar->nextOpenDelivery();
            if ($delivery->toDateString() !== $shownDate) {
                throw new RuleBroken("The cut-off has passed. This order would now arrive on {$delivery->format('D j M')}. Check the date, then place it again.");
            }

            $listings = Listing::with('farm', 'crop')->whereIn('id', $cart->pluck('listing_id'))->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $harvest = $this->calendar->harvestDay($delivery);
            foreach ($cart->groupBy('listing_id') as $id => $rows) {
                $listing = $listings[$id];
                $name = "{$listing->crop->name} from {$listing->farm->name}";
                if (! $listing->farm->verified_at || $rows->sum('kg') > $listing->ready_kg) {
                    throw new RuleBroken("{$name} is no longer available in that amount. Only {$listing->ready_kg} kg is left.");
                }
                if ($this->safety->blockedUntil($listing->farm_id, $listing->crop_id, $harvest)) {
                    throw new RuleBroken("{$name} was sprayed recently and cannot be harvested in time. Remove it to continue.");
                }
            }

            $goods = $cart->sum(fn ($i) => round($i->kg * $listings[$i->listing_id]->price, 2));
            $minimum = Setting::number('min_order');
            if ($goods < $minimum) {
                throw new RuleBroken('Add RM'.number_format($minimum - $goods, 2).' more to reach the RM'.number_format($minimum).' minimum.');
            }
            $quote = $this->pricing->quote($buyer, $goods, 'one-off', $pickup);
            if (abs($quote['total'] - $shownTotal) > 0.005) {
                throw new RuleBroken('A price changed while you were ordering. Check the new total, then place the order again.');
            }

            $order = $buyer->orders()->create($quote + ['delivery_date' => $delivery->toDateString(), 'source' => 'one-off', 'pay_method' => $payMethod,
                'pickup' => $pickup, 'status' => OrderStatus::Placed, 'placed_at' => $this->clock->now()]);
            foreach ($cart as $item) {
                $listing = $listings[$item->listing_id];
                $listing->decrement('ready_kg', $item->kg);
                $order->items()->create(['listing_id' => $listing->id, 'farm_id' => $listing->farm_id, 'crop_id' => $listing->crop_id,
                    'package_id' => $item->package_id, 'kg' => $item->kg, 'price' => $listing->price]);
            }
            $buyer->cartItems()->delete();
            ActivityLog::write('Buyer', "{$buyer->name} placed {$order->number()} for {$delivery->format('D j M')}, RM".number_format($order->total, 2).'.');
            $this->notifier->send($buyer->user_id, "Order {$order->number()} is placed for {$delivery->format('D j M')}. RM".number_format($order->total, 2).' is charged at cut-off.');

            return $order;
        });
    }

    /** A buyer can cancel until cut-off. The stock goes back on sale. */
    public function cancel(Order $order): void
    {
        DB::transaction(function () use ($order) {
            $order = Order::with('items', 'buyer')->lockForUpdate()->findOrFail($order->id);
            if ($order->status !== OrderStatus::Placed || $this->clock->now()->gte($this->calendar->cutoffFor($order->delivery_date))) {
                throw new RuleBroken('This order is past the cut-off, so it can no longer be cancelled.');
            }
            foreach ($order->items as $item) {
                Listing::whereKey($item->listing_id)->increment('ready_kg', $item->kg);
            }
            $order->update(['status' => OrderStatus::Cancelled]);
            ActivityLog::write('Buyer', "{$order->buyer->name} cancelled {$order->number()} before cut-off.");
        });
    }
}
