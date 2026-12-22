<?php

namespace App\Services;

use App\Exceptions\RuleBroken;
use App\Models\ActivityLog;
use App\Models\DeliveryRun;
use App\Models\OrderItem;
use App\Support\BusinessClock;
use Illuminate\Support\Facades\DB;

class TruckRun
{
    public function __construct(private BusinessClock $clock, private OrderProgress $progress, private CrateRemoval $removal) {}

    /** The farm did not bring this crate to Brinchang. */
    public function markMissing(OrderItem $item): void
    {
        DB::transaction(function () use ($item) {
            $item = OrderItem::with('order', 'farm', 'crop')->lockForUpdate()->findOrFail($item->id);
            if ($item->removed_reason || ! $item->code || $item->scans()->where('stage', 2)->exists()) {
                throw new RuleBroken('This crate can no longer be marked as missing.');
            }
            $this->removal->remove($item, 'the farm did not bring the crate');
        });
    }

    public function depart(DeliveryRun $run): void
    {
        DB::transaction(function () use ($run) {
            $run = DeliveryRun::lockForUpdate()->findOrFail($run->id);
            if ($run->departed_at) {
                throw new RuleBroken('The truck has already left.');
            }
            $waiting = $run->cratesAt(0)->count() + $run->cratesAt(1)->count();
            if ($waiting) {
                throw new RuleBroken("{$waiting} crates are not scanned yet. Scan them or mark them as missing first.");
            }
            if (! $run->orders()->exists()) {
                throw new RuleBroken('There are no orders on this run.');
            }
            $run->update(['departed_at' => $this->clock->now()]);
            $run->orders()->with('buyer')->get()->each(fn ($order) => $this->progress->update($order));
            ActivityLog::write('Logistics', "{$run->truck_name} left Brinchang with {$run->orders()->count()} orders.");
        });
    }

    public function logTemperature(DeliveryRun $run, float $celsius): void
    {
        if (! $run->departed_at) {
            throw new RuleBroken('Log the temperature after the truck leaves.');
        }
        if ($celsius < -30 || $celsius > 60) {
            throw new RuleBroken('Enter a temperature between -30 and 60 °C.');
        }
        $reading = $run->temperatures()->create(['celsius' => $celsius, 'read_at' => $this->clock->now()]);
        ActivityLog::write('Logistics', "Truck temperature {$celsius} °C".($reading->inRange() ? '.' : ', outside 2–8 °C.'), ! $reading->inRange());
    }
}
