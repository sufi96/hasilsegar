<?php

namespace App\Services;

use App\Enums\Role;
use App\Exceptions\RuleBroken;
use App\Models\DeliveryRun;
use App\Models\FarmRecord;
use App\Models\OrderItem;
use App\Models\Scan;
use App\Models\User;
use App\Support\BusinessClock;
use App\Support\DeliveryCalendar;
use Illuminate\Support\Facades\DB;

class CrateScanner
{
    public const GRADES = ['A', 'B', 'C'];

    public function __construct(private BusinessClock $clock, private DeliveryCalendar $calendar, private SprayingSafety $safety, private OrderProgress $progress) {}

    /** Accepts a typed code or the whole link inside a QR code. */
    public function find(string $input): OrderItem
    {
        $code = preg_replace('/[^A-Z0-9]/', '', strtoupper(basename(trim($input))));
        $item = $code === '' ? null : OrderItem::where('code', $code)->first();

        return $item ?? throw new RuleBroken('We do not know this code. Check the label and try again.');
    }

    /** @param array{weight_kg?: float|null, grade?: string|null, received_by?: string|null} $details */
    public function scan(string $input, int $stage, User $user, array $details = []): OrderItem
    {
        $id = $this->find($input)->id;

        return DB::transaction(function () use ($id, $stage, $user, $details) {
            $item = OrderItem::with('order.buyer', 'farm', 'crop')->lockForUpdate()->findOrFail($id);
            $this->check($item, $stage, $user, $details);

            $item->scans()->create(['stage' => $stage, 'user_id' => $user->id, 'scanned_at' => $this->clock->now(),
                'weight_kg' => $stage === 2 ? $details['weight_kg'] : null, 'grade' => $stage === 2 ? $details['grade'] : null]);
            if ($stage === 2) {
                FarmRecord::create(['farm_id' => $item->farm_id, 'crop_id' => $item->crop_id, 'type' => 'tuai',
                    'date' => $this->calendar->harvestDay($item->order->delivery_date)->toDateString(),
                    'note' => "{$details['weight_kg']} kg, grade {$details['grade']}, order {$item->order->number()} (recorded at Brinchang)"]);
            }
            if ($stage === 4) {
                $item->order->update(['received_by' => trim($details['received_by'])]);
            }
            $this->progress->update($item->order);

            return $item;
        });
    }

    private function check(OrderItem $item, int $stage, User $user, array $details): void
    {
        $mine = $user->role === Role::Farm ? $stage === 1 && $user->farm?->id === $item->farm_id : $user->role === Role::Logistics && in_array($stage, [2, 3, 4], true);
        if (! $mine) {
            throw new RuleBroken($user->role === Role::Farm ? 'This crate belongs to another farm.' : 'Your account cannot do this scan.');
        }
        if ($item->removed_reason) {
            throw new RuleBroken("This crate was removed from the order: {$item->removed_reason}.");
        }
        $done = $item->scans()->count();
        if ($done >= $stage) {
            throw new RuleBroken('This crate is already scanned here.');
        }
        if ($done < $stage - 1) {
            throw new RuleBroken('This crate missed an earlier scan: '.Scan::PLACES[$done + 1].'.');
        }
        $harvest = $this->calendar->harvestDay($item->order->delivery_date);
        if ($stage === 1 && $this->clock->now()->lt($harvest)) {
            throw new RuleBroken("Harvest is on {$harvest->format('D j M')}. Pack and scan this crate then, so it stays fresh.");
        }
        if ($stage === 1 && $safe = $this->safety->blockedUntil($item->farm_id, $item->crop_id, $harvest)) {
            throw new RuleBroken("This crop was sprayed recently. Do not harvest it before {$safe->format('j M')}.");
        }
        $departed = DeliveryRun::whereDate('delivery_date', $item->order->delivery_date)->whereNotNull('departed_at')->exists();
        if ($stage === 3 && ! $departed) {
            throw new RuleBroken('The truck has not left Brinchang yet.');
        }
        if ($stage === 2) {
            $weight = $details['weight_kg'] ?? null;
            if (! is_numeric($weight) || $weight <= 0 || $weight > 2000) {
                throw new RuleBroken('Enter the weight in kg.');
            }
            if (! in_array($details['grade'] ?? null, self::GRADES, true)) {
                throw new RuleBroken('Choose a grade.');
            }
        }
        if ($stage === 4 && trim((string) ($details['received_by'] ?? '')) === '') {
            throw new RuleBroken('Enter the name of the person who received it.');
        }
    }
}
