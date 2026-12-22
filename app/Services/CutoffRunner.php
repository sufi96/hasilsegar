<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Models\ActivityLog;
use App\Models\Buyer;
use App\Models\Crop;
use App\Models\DeliveryRun;
use App\Models\Farm;
use App\Models\Listing;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\Setting;
use App\Models\Shortage;
use App\Support\BusinessClock;
use App\Support\DeliveryCalendar;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class CutoffRunner
{
    /** No 0/O or 1/I/L, so a code can be typed from a label. */
    private const CODE_LETTERS = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';

    public function __construct(private FarmMatcher $matcher, private SprayingSafety $safety, private Pricing $pricing,
        private DeliveryCalendar $calendar, private BusinessClock $clock, private Notifier $notifier) {}

    /** Closes a delivery day. Safe to call again: a day is only closed once. */
    public function run(CarbonImmutable $delivery): void
    {
        DB::transaction(function () use ($delivery) {
            $run = DeliveryRun::whereDate('delivery_date', $delivery)->first() ?? DeliveryRun::createOrFirst(['delivery_date' => $delivery->toDateString()]);
            $run = DeliveryRun::lockForUpdate()->find($run->id);
            if ($run->cutoff_at) {
                $this->lockAndCharge($delivery); // an order saved in the same second as the cut-off

                return;
            }

            $this->replaceSprayedItems($delivery);
            $subscriptions = $this->createSubscriptionOrders($delivery);
            $orders = $this->lockAndCharge($delivery);

            $large = $orders > Setting::number('truck1_cap');
            $run->update(['cutoff_at' => $this->clock->now(),
                'truck_name' => $large ? '3-tonne chilled truck' : '1-tonne chilled truck',
                'truck_cost' => $orders ? Setting::number($large ? 'truck3_cost' : 'truck1_cost') : 0,
                'truck_cap' => Setting::number($large ? 'truck3_cap' : 'truck1_cap')]);
            ActivityLog::write('System', "Cut-off for {$delivery->format('D j M')}: {$orders} orders paid and locked, {$subscriptions} from subscriptions.");
        });
    }

    /** A farm sprayed after an order was placed: move the item to a backup farm. */
    private function replaceSprayedItems(CarbonImmutable $delivery): void
    {
        $harvest = $this->calendar->harvestDay($delivery);
        $orders = Order::with('items', 'buyer')->whereDate('delivery_date', $delivery)->where('status', OrderStatus::Placed)->lockForUpdate()->get();
        foreach ($orders as $order) {
            $changed = false;
            foreach ($order->items as $item) {
                if (! $this->safety->blockedUntil($item->farm_id, $item->crop_id, $harvest)) {
                    continue;
                }
                $changed = true;
                $found = $this->matcher->allocate($item->crop_id, $item->kg, $delivery);
                foreach ($found['lines'] as $line) {
                    $order->items()->create(['backup' => true, 'package_id' => $item->package_id] + $line);
                }
                $this->short($order->buyer, $item->crop_id, $delivery, $found['short']);
                Listing::whereKey($item->listing_id)->increment('ready_kg', $item->kg);
                $item->delete();
            }
            if ($changed) {
                $goods = $order->items()->get()->sum(fn ($i) => $i->value());
                $order->update($goods > 0 ? Pricing::totals($goods, $order->base_rate, $order->buyer_rate, $order->fee) : ['status' => OrderStatus::Cancelled, 'goods' => 0, 'discount' => 0, 'fee' => 0, 'total' => 0]);
                $this->notifier->send($order->buyer->user_id, "Order {$order->number()} changed: a farm sprayed its crop, so we used a backup farm where we could. New total RM".number_format($order->total, 2).'.');
            }
        }
    }

    private function createSubscriptionOrders(CarbonImmutable $delivery): int
    {
        $made = 0;
        $buyers = Buyer::whereHas('subscriptions', fn ($q) => $q->where('active', true))->orderBy('id')->get();
        foreach ($buyers as $buyer) {
            $due = $buyer->subscriptions()->with('package.items')->where('active', true)->get()
                ->filter(fn ($s) => in_array($delivery->dayOfWeek, $s->days, true));
            if ($due->isEmpty()) {
                continue;
            }

            $lines = [];
            $short = [];
            $asked = 0;
            foreach ($due as $sub) {
                $wanted = $sub->package ? $sub->package->items->map(fn ($i) => [$i->crop_id, $i->kg])->all() : [[$sub->crop_id, $sub->kg]];
                foreach ($wanted as [$cropId, $kg]) {
                    $found = $this->matcher->allocate($cropId, $kg, $delivery, $sub->preferred_farm_id);
                    foreach ($found['lines'] as $line) {
                        $lines[] = $line + ['package_id' => $sub->package_id];
                        $asked += $line['kg'] * $line['price'];
                    }
                    if ($found['short']) {
                        $short[$cropId] = ($short[$cropId] ?? 0) + $found['short'];
                        $asked += $found['short'] * Crop::find($cropId)->ref_price;
                    }
                }
            }

            if ($asked < Setting::number('min_order')) {
                foreach ($lines as $line) {
                    Listing::whereKey($line['listing_id'])->increment('ready_kg', $line['kg']);
                }
                $this->notifier->send($buyer->user_id, "Your subscription for {$delivery->format('D j M')} was skipped because it is below the RM".number_format(Setting::number('min_order')).' minimum. You were not charged.');
                ActivityLog::write('System', "Skipped {$buyer->name}'s subscription for {$delivery->format('D j M')}: below the minimum order.", true);

                continue;
            }
            foreach ($short as $cropId => $kg) {
                $this->short($buyer, $cropId, $delivery, $kg);
            }
            if ($lines) {
                $goods = collect($lines)->sum(fn ($l) => round($l['kg'] * $l['price'], 2));
                $order = $buyer->orders()->create($this->pricing->quote($buyer, $goods, 'sub', $buyer->sub_pickup) + [
                    'delivery_date' => $delivery->toDateString(), 'source' => 'sub', 'pay_method' => 'fpx', 'pickup' => $buyer->sub_pickup,
                    'status' => OrderStatus::Placed, 'placed_at' => $this->clock->now()]);
                $order->items()->createMany($lines);
                $made++;
            }
        }

        return $made;
    }

    private function lockAndCharge(CarbonImmutable $delivery): int
    {
        $orders = Order::with('items', 'buyer')->whereDate('delivery_date', $delivery)->where('status', OrderStatus::Placed)->lockForUpdate()->get();
        foreach ($orders as $order) {
            $order->update(['status' => OrderStatus::Locked]);
            $order->items->each(fn ($item) => $item->update(['code' => $this->newCode()]));
            Payment::record($order, 'charge', $order->total);
            $this->notifier->send($order->buyer->user_id, "Order {$order->number()} is confirmed for {$delivery->format('D j M')}. RM".number_format($order->total, 2).' charged.');
        }
        foreach (Farm::whereIn('id', $orders->flatMap->items->pluck('farm_id')->unique())->get() as $farm) {
            $crates = $orders->flatMap->items->where('farm_id', $farm->id);
            $this->notifier->send($farm->user_id, "Your pick list for {$delivery->format('D j M')} is ready: {$crates->count()} crates, {$crates->sum('kg')} kg. Harvest on {$this->calendar->harvestDay($delivery)->format('D j M')}.");
        }

        return $orders->count();
    }

    private function short(Buyer $buyer, int $cropId, CarbonImmutable $delivery, int $kg): void
    {
        if ($kg > 0) {
            $crop = Crop::find($cropId)->name;
            Shortage::create(['buyer_id' => $buyer->id, 'crop_id' => $cropId, 'delivery_date' => $delivery->toDateString(), 'kg' => $kg]);
            $this->notifier->send($buyer->user_id, "{$kg} kg {$crop} for {$delivery->format('D j M')} could not be filled. You are not charged for it.");
            ActivityLog::write('System', "Short {$kg} kg {$crop} for {$buyer->name}: no farm had enough.", true);
        }
    }

    private function newCode(): string
    {
        do {
            $code = '';
            for ($i = 0; $i < 10; $i++) {
                $code .= self::CODE_LETTERS[random_int(0, strlen(self::CODE_LETTERS) - 1)];
            }
        } while (OrderItem::where('code', $code)->exists());

        return $code;
    }
}
