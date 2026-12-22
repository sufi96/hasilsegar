<?php

namespace App\Services;

use App\Exceptions\RuleBroken;
use App\Models\ActivityLog;
use App\Models\Crop;
use App\Models\Farm;
use App\Models\OrderItem;
use App\Support\BusinessClock;
use App\Support\DeliveryCalendar;
use Illuminate\Support\Facades\DB;

class FarmDiary
{
    public const TYPES = ['tanam' => 'Planting', 'baja' => 'Fertiliser', 'racun' => 'Spraying', 'tuai' => 'Harvest', 'lain' => 'Other'];

    public const ICONS = ['tanam' => 'plant', 'baja' => 'drop', 'racun' => 'shield-warning', 'tuai' => 'basket', 'lain' => 'note-pencil'];

    public function __construct(private BusinessClock $clock, private DeliveryCalendar $calendar, private SprayingSafety $safety, private CrateRemoval $removal) {}

    /** @return int crates removed from paid orders because the crop is no longer safe to harvest in time */
    public function add(Farm $farm, string $type, int $cropId, string $note, int $safetyDays = 0): int
    {
        if (! in_array($type, ['tanam', 'baja', 'racun', 'lain'], true)) {
            throw new RuleBroken('Choose a kind of record.');
        }
        if ($type === 'racun' && ($safetyDays < 1 || $safetyDays > 90)) {
            throw new RuleBroken('Enter the safety period from the product label, 1 to 90 days.');
        }

        return DB::transaction(function () use ($farm, $type, $cropId, $note, $safetyDays) {
            $farm->records()->create(['date' => $this->clock->now()->toDateString(), 'type' => $type, 'crop_id' => $cropId,
                'note' => $note, 'safety_days' => $type === 'racun' ? $safetyDays : 0]);
            ActivityLog::write('Farm', "{$farm->name} recorded ".strtolower(self::TYPES[$type]).' for '.Crop::findOrFail($cropId)->name.'.');
            if ($type !== 'racun') {
                return 0;
            }

            $unsafe = OrderItem::with('order', 'farm', 'crop')->where(['farm_id' => $farm->id, 'crop_id' => $cropId])
                ->whereNotNull('code')->whereNull('removed_reason')->doesntHave('scans')->get()
                ->filter(fn ($i) => $this->safety->blockedUntil($farm->id, $cropId, $this->calendar->harvestDay($i->order->delivery_date)));
            $unsafe->each(fn ($i) => $this->removal->remove($i, 'the crop was sprayed and is not safe to harvest yet'));

            return $unsafe->count();
        });
    }
}
