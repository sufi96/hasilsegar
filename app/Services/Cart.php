<?php

namespace App\Services;

use App\Exceptions\RuleBroken;
use App\Models\Buyer;
use App\Models\Listing;
use App\Models\Order;
use App\Models\Package;
use App\Support\DeliveryCalendar;
use Illuminate\Support\Facades\DB;

class Cart
{
    public function __construct(private FarmMatcher $matcher, private SprayingSafety $safety, private DeliveryCalendar $calendar) {}

    public function addListing(Buyer $buyer, Listing $listing, int $kg): void
    {
        if ($problem = $this->problem($listing)) {
            throw new RuleBroken($problem);
        }
        if ($kg < $listing->moq) {
            throw new RuleBroken("This farm's minimum is {$listing->moq} kg.");
        }
        $inCart = (int) $buyer->cartItems()->where('listing_id', $listing->id)->sum('kg');
        if ($inCart + $kg > $listing->ready_kg) {
            $left = max(0, $listing->ready_kg - $inCart);
            throw new RuleBroken($inCart ? "Only {$left} kg more is ready. You already have {$inCart} kg in your cart." : "Only {$left} kg is ready.");
        }

        $item = $buyer->cartItems()->firstOrNew(['listing_id' => $listing->id, 'package_id' => null]);
        $item->kg = ($item->kg ?? 0) + $kg;
        $item->save();
    }

    public function setQuantity(Buyer $buyer, int $itemId, int $kg): void
    {
        $item = $buyer->cartItems()->with('listing')->whereNull('package_id')->findOrFail($itemId);
        if ($kg < $item->listing->moq) {
            throw new RuleBroken("This farm's minimum is {$item->listing->moq} kg.");
        }
        $others = (int) $buyer->cartItems()->where('listing_id', $item->listing_id)->whereKeyNot($item->id)->sum('kg');
        if ($others + $kg > $item->listing->ready_kg) {
            throw new RuleBroken('Only '.max(0, $item->listing->ready_kg - $others).' kg is ready.');
        }
        $item->update(['kg' => $kg]);
    }

    /**
     * Puts an old order back in the cart at today's prices, from the same farms.
     *
     * @return list<string> crops that could not be added
     */
    public function orderAgain(Buyer $buyer, Order $order): array
    {
        $missed = [];
        foreach ($order->items()->with('crop')->get()->groupBy(fn ($i) => $i->farm_id.'-'.$i->crop_id) as $items) {
            $listing = Listing::with('farm', 'crop')->where(['farm_id' => $items[0]->farm_id, 'crop_id' => $items[0]->crop_id])->first();
            try {
                $listing ? $this->addListing($buyer, $listing, (int) $items->sum('kg')) : throw new RuleBroken('Gone.');
            } catch (RuleBroken) {
                $missed[] = $items[0]->crop->name;
            }
        }

        return array_values(array_unique($missed));
    }

    /** Fills a package from the cheapest safe farms, without reserving stock yet. */
    public function addPackage(Buyer $buyer, Package $package): void
    {
        $delivery = $this->calendar->nextOpenDelivery();
        $inCart = $buyer->cartItems()->selectRaw('listing_id, sum(kg) as kg')->groupBy('listing_id')->pluck('kg', 'listing_id');
        $rows = [];
        foreach ($package->items()->with('crop')->get() as $item) {
            $need = $item->kg;
            foreach ($this->matcher->candidates($item->crop_id, $delivery) as $listing) {
                $take = min($need, $listing->ready_kg - (int) ($inCart[$listing->id] ?? 0));
                if ($take > 0) {
                    $rows[] = ['listing_id' => $listing->id, 'package_id' => $package->id, 'kg' => $take];
                    $need -= $take;
                }
                if ($need === 0) {
                    break;
                }
            }
            if ($need > 0) {
                throw new RuleBroken("{$package->name} is not available now. There is not enough {$item->crop->name}.");
            }
        }
        DB::transaction(fn () => $buyer->cartItems()->createMany($rows));
    }

    /** Why this listing cannot be bought for the next delivery, or null if it can. */
    public function problem(Listing $listing): ?string
    {
        $name = "{$listing->crop->name} from {$listing->farm->name}";
        if (! $listing->farm->verified_at) {
            return "{$name} is not on sale.";
        }
        $safe = $this->safety->blockedUntil($listing->farm_id, $listing->crop_id, $this->calendar->harvestDay($this->calendar->nextOpenDelivery()));
        if ($safe) {
            return "{$name} was sprayed recently. It can be harvested from {$safe->format('j M')}.";
        }

        return $listing->ready_kg < $listing->moq ? "{$name} is sold out." : null;
    }
}
