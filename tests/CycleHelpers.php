<?php

namespace Tests;

use App\Models\Buyer;
use App\Models\Crop;
use App\Models\DeliveryRun;
use App\Models\Farm;
use App\Models\Listing;
use App\Models\Order;
use App\Models\User;
use App\Services\Cart;
use App\Services\Checkout;
use App\Services\CrateScanner;
use App\Services\CycleTick;
use App\Services\Pricing;
use App\Services\TruckRun;
use App\Support\DeliveryCalendar;
use Carbon\CarbonImmutable;

trait CycleHelpers
{
    protected function at(string $time): void
    {
        $this->travelTo(CarbonImmutable::parse($time, 'Asia/Kuala_Lumpur'));
    }

    protected function buyer(int $n): Buyer
    {
        return User::where('email', "buyer$n@demo.test")->firstOrFail()->buyer;
    }

    protected function farm(int $n): Farm
    {
        return User::where('email', "farm$n@demo.test")->firstOrFail()->farm;
    }

    protected function crop(string $slug): Crop
    {
        return Crop::where('slug', $slug)->firstOrFail();
    }

    protected function listing(int $farm, string $crop): Listing
    {
        return Listing::where(['farm_id' => $this->farm($farm)->id, 'crop_id' => $this->crop($crop)->id])->firstOrFail();
    }

    /** @param array<array{int, string, int}> $items farm number, crop, kg */
    protected function order(Buyer $buyer, array $items, string $pickup = 'door'): Order
    {
        foreach ($items as [$farm, $crop, $kg]) {
            app(Cart::class)->addListing($buyer, $this->listing($farm, $crop), $kg);
        }

        return $this->checkout($buyer, $pickup);
    }

    protected function checkout(Buyer $buyer, string $pickup = 'door'): Order
    {
        $goods = $buyer->cartItems()->with('listing')->get()->sum(fn ($i) => $i->kg * $i->listing->price);

        return app(Checkout::class)->place($buyer, $pickup, 'fpx', app(DeliveryCalendar::class)->nextOpenDelivery()->toDateString(),
            app(Pricing::class)->quote($buyer, $goods, 'one-off', $pickup)['total']);
    }

    protected function tick(): void
    {
        app(CycleTick::class)->run();
    }

    protected function run_(string $date): DeliveryRun
    {
        return DeliveryRun::whereDate('delivery_date', $date)->firstOrFail();
    }

    protected function scanAll(DeliveryRun $run, int $stage): void
    {
        $logistics = User::where('email', 'logistics@demo.test')->first();
        foreach ($run->cratesAt($stage - 1)->with('farm.user')->get() as $crate) {
            app(CrateScanner::class)->scan($crate->code, $stage, $stage === 1 ? $crate->farm->user : $logistics,
                ['weight_kg' => $crate->kg, 'grade' => 'A', 'received_by' => 'Ali']);
        }
    }

    /** Takes the Tue 8 Dec run from cut-off to delivered. */
    protected function deliverTuesday(): DeliveryRun
    {
        $this->at('2026-12-06 22:00');
        $this->tick();
        $run = $this->run_('2026-12-08');
        $this->at('2026-12-07 16:00');
        $this->scanAll($run, 1);
        $this->at('2026-12-08 03:00');
        $this->scanAll($run, 2);
        $this->at('2026-12-08 04:00');
        app(TruckRun::class)->depart($run);
        $this->at('2026-12-08 08:10');
        $this->scanAll($run, 3);
        $this->at('2026-12-08 10:00');
        $this->scanAll($run, 4);

        return $run->refresh();
    }
}
