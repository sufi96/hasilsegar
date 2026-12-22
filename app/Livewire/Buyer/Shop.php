<?php

namespace App\Livewire\Buyer;

use App\Livewire\Concerns\RolePage;
use App\Models\Crop;
use App\Models\Listing;
use App\Models\Package;
use App\Models\Setting;
use App\Services\Cart as CartService;
use App\Services\FarmMatcher;
use App\Services\FarmStats;
use App\Services\SprayingSafety;
use App\Support\DeliveryCalendar;
use Livewire\Component;

class Shop extends Component
{
    use RolePage;

    public $crop = '';

    public array $kg = [];

    public function add(int $listingId, CartService $cart): void
    {
        $listing = Listing::with('farm', 'crop')->findOrFail($listingId);
        $kg = $this->kg[$listingId] ?? $listing->moq;
        $this->attempt(function () use ($cart, $listing, $kg) {
            $cart->addListing(auth()->user()->buyer, $listing, filter_var($kg, FILTER_VALIDATE_INT) ?: 0);

            return "Added {$kg} kg {$listing->crop->name} to your cart.";
        });
    }

    public function addPackage(int $packageId, CartService $cart): void
    {
        $package = Package::findOrFail($packageId);
        $this->attempt(fn () => $cart->addPackage(auth()->user()->buyer, $package), "{$package->name} is in your cart.");
    }

    public function render(DeliveryCalendar $calendar, SprayingSafety $safety, FarmStats $stats, FarmMatcher $matcher)
    {
        $delivery = $calendar->nextOpenDelivery();
        $harvest = $calendar->harvestDay($delivery);
        $listings = Listing::with('crop', 'farm')->whereHas('farm', fn ($q) => $q->whereNotNull('verified_at'))
            ->when($this->crop, fn ($q) => $q->where('crop_id', $this->crop))->orderBy('price')->get();
        foreach ($listings as $listing) {
            $this->kg[$listing->id] ??= $listing->moq;
        }
        $ratings = $listings->pluck('farm')->unique('id')->mapWithKeys(fn ($f) => [$f->id => $stats->rating($f)]);
        $price = fn ($item) => $matcher->candidates($item->crop_id, $delivery)->first()?->price ?? $item->crop->ref_price;
        $cart = auth()->user()->buyer->cartItems()->with('listing.crop', 'listing.farm')->get();
        $this->dispatch('cart-changed', count: $cart->count());

        return view('livewire.buyer.shop', ['delivery' => $delivery, 'cutoff' => $calendar->cutoffFor($delivery), 'ratings' => $ratings,
            'crops' => Crop::orderBy('name')->get(), 'minimum' => Setting::number('min_order'),
            'packages' => Package::with('items.crop')->get()->map(fn ($p) => ['package' => $p, 'price' => $p->items->sum(fn ($i) => $i->kg * $price($i))]),
            'groups' => $listings->map(fn ($l) => ['listing' => $l, 'safe' => $safety->blockedUntil($l->farm_id, $l->crop_id, $harvest)])
                ->sortBy(fn ($r) => $r['listing']->crop->name)->groupBy(fn ($r) => $r['listing']->crop_id),
            'cart' => $cart, 'cartCount' => $cart->count(), 'cartTotal' => $cart->sum(fn ($i) => $i->kg * $i->listing->price)]);
    }
}
