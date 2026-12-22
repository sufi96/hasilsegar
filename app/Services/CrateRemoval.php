<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Models\ActivityLog;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;

/** Takes a crate out of a paid order and refunds it. Call inside a transaction. */
class CrateRemoval
{
    public function __construct(private Notifier $notifier) {}

    public function remove(OrderItem $item, string $reason): void
    {
        $order = Order::with('buyer')->lockForUpdate()->findOrFail($item->order_id);
        $item->update(['removed_reason' => $reason]);

        $before = $order->total;
        $left = $order->crates()->get();
        $order->fill(Pricing::totals($left->sum(fn ($i) => $i->value()), $order->base_rate, $order->buyer_rate, $left->isEmpty() ? 0 : $order->fee));
        if ($left->isEmpty()) {
            $order->status = OrderStatus::Cancelled;
        }
        $order->save();

        $refund = round($before - $order->total, 2);
        Payment::record($order, 'refund', $refund, $reason);
        $what = "{$item->kg} kg {$item->crop->name} from {$item->farm->name}";
        $money = 'RM'.number_format($refund, 2);
        ActivityLog::write('System', "Removed {$what} from {$order->number()}: {$reason}. {$money} refunded.", true);
        $this->notifier->send($order->buyer->user_id, "{$order->number()}: {$what} will not arrive ({$reason}). {$money} is refunded.");
        $this->notifier->send($item->farm->user_id, "{$order->number()}: {$what} was removed ({$reason}). Please do not send it.");

        if (! $left->isEmpty()) {
            app(OrderProgress::class)->update($order);
        }
    }
}
