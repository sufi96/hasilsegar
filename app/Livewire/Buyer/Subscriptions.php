<?php

namespace App\Livewire\Buyer;

use App\Livewire\Concerns\RolePage;
use App\Models\ActivityLog;
use App\Models\Crop;
use App\Models\Farm;
use App\Models\Listing;
use App\Models\Package;
use App\Models\Setting;
use App\Services\Pricing;
use App\Support\BusinessClock;
use App\Support\DeliveryCalendar;
use Illuminate\Validation\Rule;
use Livewire\Component;

class Subscriptions extends Component
{
    use RolePage;

    public string $item = '';

    public $kg = 20;

    public array $days = [];

    public $farmId = '';

    public string $pickup = 'door';

    public function mount(): void
    {
        $this->pickup = auth()->user()->buyer->sub_pickup;
    }

    public function updatedPickup(): void
    {
        $this->validate(['pickup' => 'in:door,hub']);
        auth()->user()->buyer->update(['sub_pickup' => $this->pickup]);
        $this->attempt(fn () => 'Subscription delivery is updated.');
    }

    public function create(BusinessClock $clock): void
    {
        $items = Crop::pluck('id')->map(fn ($id) => "crop:$id")->concat(Package::pluck('id')->map(fn ($id) => "package:$id"))->all();
        $isCrop = str_starts_with($this->item, 'crop:');
        $this->validate(['item' => ['required', Rule::in($items)], 'kg' => $isCrop ? 'required|integer|min:1|max:1000' : '',
            'days' => 'required|array|min:1', 'days.*' => Rule::in(DeliveryCalendar::DAYS),
            'farmId' => ['nullable', Rule::exists('farms', 'id')->whereNotNull('verified_at')]],
            ['days.required' => 'Choose at least one delivery day.'], ['item' => 'item', 'kg' => 'kg each time', 'farmId' => 'farm']);

        $buyer = auth()->user()->buyer;
        $id = (int) explode(':', $this->item)[1];
        $buyer->subscriptions()->create(['crop_id' => $isCrop ? $id : null, 'package_id' => $isCrop ? null : $id, 'kg' => $isCrop ? $this->kg : null,
            'days' => collect($this->days)->map(fn ($d) => (int) $d)->unique()->sort()->values()->all(), 'preferred_farm_id' => $this->farmId ?: null, 'active' => true]);
        if (! $buyer->subscribed_since) {
            $buyer->update(['subscribed_since' => $clock->now()->toDateString()]);
        }
        ActivityLog::write('Buyer', "{$buyer->name} started a subscription.");
        $this->reset('item', 'kg', 'days', 'farmId');
        $this->attempt(fn () => 'Subscription created. It becomes an order at each cut-off.');
    }

    public function toggle(int $id): void
    {
        $sub = auth()->user()->buyer->subscriptions()->findOrFail($id);
        $sub->update(['active' => ! $sub->active]);
        $this->attempt(fn () => $sub->active ? 'Subscription is on again.' : 'Subscription is paused.');
    }

    public function delete(int $id): void
    {
        $buyer = auth()->user()->buyer;
        $buyer->subscriptions()->findOrFail($id)->delete();
        if (! $buyer->subscriptions()->exists()) {
            $buyer->update(['subscribed_since' => null]);
        }
        $this->attempt(fn () => 'Subscription deleted.');
    }

    public function render(Pricing $pricing)
    {
        $buyer = auth()->user()->buyer;
        $subs = $buyer->subscriptions()->with('crop', 'package.items.crop', 'preferredFarm')->get();
        $listings = Listing::whereHas('farm', fn ($q) => $q->whereNotNull('verified_at'))->orderBy('price')->get();
        $price = fn ($crop, $farmId) => $listings->where('crop_id', $crop->id)->sortBy(fn ($l) => $l->farm_id === $farmId ? 0 : 1)->first()?->price ?? $crop->ref_price;
        $value = fn ($sub) => $sub->package ? $sub->package->items->sum(fn ($i) => $i->kg * $price($i->crop, null)) : $sub->kg * $price($sub->crop, $sub->preferred_farm_id);
        $totals = collect(DeliveryCalendar::DAY_NAMES)->map(fn ($name, $day) => $subs->filter(fn ($s) => $s->active && in_array($day, $s->days, true))->sum($value))->filter();

        return view('livewire.buyer.subscriptions', ['subs' => $subs, 'totals' => $totals, 'minimum' => Setting::number('min_order'),
            'crops' => Crop::orderBy('name')->get(), 'packages' => Package::all(), 'farms' => Farm::whereNotNull('verified_at')->orderBy('name')->get(),
            'months' => $pricing->monthsSubscribed($buyer), 'rate' => $pricing->commissionRate($buyer),
            'rates' => [Setting::number('commission'), Setting::number('loyal_12'), Setting::number('loyal_24')],
            'fees' => ['door' => Setting::number('fee_door'), 'sub' => Setting::number('fee_sub'), 'hub' => Setting::number('fee_hub')]]);
    }
}
