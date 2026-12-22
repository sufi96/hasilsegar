<?php

namespace App\Services;

use App\Models\Listing;
use App\Support\DeliveryCalendar;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

class FarmMatcher
{
    public function __construct(private SprayingSafety $safety, private DeliveryCalendar $calendar) {}

    /** Safe listings for a crop: preferred farm first, then cheapest, then myGAP, then oldest. */
    public function candidates(int $cropId, CarbonImmutable $delivery, ?int $preferredFarmId = null, bool $lock = false): Collection
    {
        $harvest = $this->calendar->harvestDay($delivery);

        return Listing::with('farm', 'crop')->where('crop_id', $cropId)->where('ready_kg', '>', 0)
            ->whereHas('farm', fn ($q) => $q->whereNotNull('verified_at'))
            ->orderBy('id')->when($lock, fn ($q) => $q->lockForUpdate())->get()
            ->reject(fn ($l) => $this->safety->blockedUntil($l->farm_id, $cropId, $harvest))
            ->sortBy(fn ($l) => [$l->farm_id === $preferredFarmId ? 0 : 1, (float) $l->price, $l->farm->mygap ? 0 : 1, $l->id])
            ->values();
    }

    /**
     * Reserves stock across farms. Call inside a transaction.
     *
     * @return array{lines: list<array>, short: int}
     */
    public function allocate(int $cropId, int $kg, CarbonImmutable $delivery, ?int $preferredFarmId = null): array
    {
        $lines = [];
        $need = $kg;
        foreach ($this->candidates($cropId, $delivery, $preferredFarmId, lock: true) as $listing) {
            $take = min($listing->ready_kg, $need);
            if ($take <= 0 || $take < min($listing->moq, $need)) {
                continue;
            }
            $listing->decrement('ready_kg', $take);
            $need -= $take;
            $lines[] = ['listing_id' => $listing->id, 'farm_id' => $listing->farm_id, 'crop_id' => $cropId, 'kg' => $take,
                'price' => $listing->price, 'backup' => $preferredFarmId !== null && $listing->farm_id !== $preferredFarmId];
        }

        return ['lines' => $lines, 'short' => $need];
    }
}
