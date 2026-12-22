<?php

namespace App\Services;

use App\Exceptions\RuleBroken;
use App\Models\ActivityLog;
use App\Models\ChatMessage;
use App\Models\Complaint;
use App\Models\LedgerEntry;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Support\BusinessClock;
use App\Support\DeliveryCalendar;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;

class Complaints
{
    public function __construct(private BusinessClock $clock) {}

    public function canReport(OrderItem $item): bool
    {
        $delivered = $item->order->delivered_at;

        return $delivered && ! $item->removed_reason && ! $item->complaint
            && $this->clock->now()->lte($delivered->addHours(DeliveryCalendar::REPORT_HOURS));
    }

    public function report(OrderItem $item, string $reason, ?string $note, ?UploadedFile $photo): Complaint
    {
        if (! in_array($reason, Complaint::REASONS, true)) {
            throw new RuleBroken('Choose what went wrong.');
        }
        if (! $photo && $reason !== 'Not delivered') {
            throw new RuleBroken('Add a photo so we can check the problem.');
        }

        return DB::transaction(function () use ($item, $reason, $note, $photo) {
            $item = OrderItem::with('order.buyer', 'crop')->lockForUpdate()->findOrFail($item->id);
            if (! $this->canReport($item)) {
                throw new RuleBroken('Problems can be reported once, within 24 hours of delivery.');
            }
            $complaint = $item->complaint()->create(['reason' => $reason, 'note' => $note, 'photo_path' => $photo?->store('complaints'),
                'amount' => $item->order->paidFor($item->value())]);
            ActivityLog::write('Buyer', "{$item->order->buyer->name} reported \"{$reason}\" on {$item->order->number()} ({$item->crop->name}).", true);

            return $complaint;
        });
    }

    public function decide(Complaint $complaint, bool $refund): void
    {
        DB::transaction(function () use ($complaint, $refund) {
            $complaint = Complaint::with('item.order.buyer', 'item.farm', 'item.crop')->lockForUpdate()->findOrFail($complaint->id);
            if ($complaint->status !== 'open') {
                throw new RuleBroken('This report is already decided.');
            }
            $item = $complaint->item;
            $order = $item->order;
            $complaint->update(['status' => $refund ? 'refunded' : 'rejected']);

            if (! $refund) {
                ChatMessage::post($order->buyer->user_id, true, "We checked your report on {$order->number()} ({$item->crop->name}) and could not approve a refund. Reply here if you have more details.");
                ActivityLog::write('Admin', "Report on {$order->number()} rejected.");

                return;
            }
            $money = 'RM'.number_format($complaint->amount, 2);
            Payment::record($order, 'refund', $complaint->amount, $complaint->reason);
            LedgerEntry::create(['farm_id' => $item->farm_id, 'order_item_id' => $item->id, 'type' => 'refund', 'refund' => $complaint->amount]);
            ChatMessage::post($order->buyer->user_id, true, "Your report on {$order->number()} ({$item->crop->name}) is approved. {$money} will be refunded.");
            ChatMessage::post($item->farm->user_id, true, "A buyer reported \"{$complaint->reason}\" for {$item->crop->name} in {$order->number()}. {$money} comes off your next payout.");
            ActivityLog::write('Admin', "Refund of {$money} approved on {$order->number()}, taken from {$item->farm->name}'s payout.", true);
        });
    }
}
