<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Models\DeliveryRun;
use App\Models\Order;
use App\Support\BusinessClock;

/** An order moves on only when every crate still in it has the needed scan. */
class OrderProgress
{
    public function __construct(private BusinessClock $clock, private Notifier $notifier) {}

    public function update(Order $order): void
    {
        $crates = $order->crates()->withCount('scans')->get();
        if ($crates->isEmpty() || $order->status === OrderStatus::Completed) {
            return;
        }
        $departed = DeliveryRun::whereDate('delivery_date', $order->delivery_date)->whereNotNull('departed_at')->exists();
        $status = match ((int) $crates->min('scans_count')) {
            0 => OrderStatus::Locked,
            1 => OrderStatus::Packed,
            2 => $departed ? OrderStatus::InTransit : OrderStatus::Dropped,
            3 => OrderStatus::AtHub,
            default => OrderStatus::Delivered,
        };
        if ($status === $order->status) {
            return;
        }

        $order->status = $status;
        if ($status === OrderStatus::Delivered) {
            $order->delivered_at = $this->clock->now();
        }
        $order->save();

        $message = match ($status) {
            OrderStatus::InTransit => 'is on the chilled truck to Shah Alam.',
            OrderStatus::AtHub => $order->pickup === 'hub' ? 'is ready to collect at the Shah Alam hub.' : 'is at the Shah Alam hub and goes out for delivery next.',
            OrderStatus::Delivered => 'is delivered. You have 24 hours to report a problem.',
            default => null,
        };
        if ($message) {
            $this->notifier->send($order->buyer->user_id, "Order {$order->number()} {$message}");
        }
    }
}
