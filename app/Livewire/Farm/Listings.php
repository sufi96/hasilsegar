<?php

namespace App\Livewire\Farm;

use App\Livewire\Concerns\RolePage;
use App\Models\ActivityLog;
use App\Models\Crop;
use App\Models\Setting;
use App\Services\Forecast;
use App\Services\SprayingSafety;
use App\Support\DeliveryCalendar;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;

class Listings extends Component
{
    use RolePage;

    #[Locked]
    public ?int $editing = null;

    public bool $open = false;

    public $cropId = '';

    public $readyKg = '';

    public $moq = '';

    public $price = '';

    public function add(): void
    {
        $this->reset('editing', 'cropId', 'readyKg', 'moq', 'price', 'message');
        $this->resetValidation();
        $this->open = true;
    }

    public function edit(int $id): void
    {
        $listing = auth()->user()->farm->listings()->findOrFail($id);
        $this->resetValidation();
        $this->message = null;
        [$this->editing, $this->cropId, $this->readyKg, $this->moq, $this->price, $this->open] = [$listing->id, $listing->crop_id, $listing->ready_kg, $listing->moq, $listing->price, true];
    }

    public function close(): void
    {
        $this->open = false;
    }

    public function save(): void
    {
        $farm = auth()->user()->farm;
        $data = $this->validate([
            'cropId' => $this->editing ? [] : ['required', 'exists:crops,id', Rule::unique('listings', 'crop_id')->where('farm_id', $farm->id)],
            'readyKg' => ['required', 'integer', 'min:0', 'max:20000'],
            'moq' => ['required', 'integer', 'min:1', 'max:1000'],
            'price' => ['required', 'numeric', 'min:0.1', 'max:200'],
        ], ['cropId.unique' => 'You already sell this crop. Edit it in the list instead.'],
            ['cropId' => 'crop', 'readyKg' => 'kg ready', 'moq' => 'minimum order', 'price' => 'price']);

        $listing = $this->editing ? $farm->listings()->findOrFail($this->editing) : $farm->listings()->make(['crop_id' => $data['cropId'], 'base_kg' => 0]);
        $listing->fill(['ready_kg' => $data['readyKg'], 'moq' => $data['moq'], 'price' => $data['price'], 'base_kg' => max($listing->base_kg, $data['readyKg'])])->save();
        $name = $listing->crop->name;
        ActivityLog::write('Farm', "{$farm->name} saved {$name}: {$listing->ready_kg} kg at ".rm($listing->price).' per kg.');
        $this->open = false;
        $this->attempt(fn () => "{$name} is saved.".($farm->verified_at ? '' : ' Buyers will see it once your farm is verified.'));
    }

    public function render(SprayingSafety $safety, DeliveryCalendar $calendar, Forecast $forecast)
    {
        $farm = auth()->user()->farm;
        $harvest = $calendar->harvestDay($calendar->nextOpenDelivery());
        $crop = $this->open && $this->cropId ? Crop::find($this->cropId) : null;

        return view('livewire.farm.listings', ['farm' => $farm, 'crops' => Crop::orderBy('name')->get(),
            'listings' => $farm->listings()->with('crop')->get()->map(fn ($l) => ['listing' => $l, 'safe' => $safety->blockedUntil($farm->id, $l->crop_id, $harvest)]),
            'hint' => $crop ? $forecast->suggestedPrice($crop) : null, 'commission' => Setting::number('commission')]);
    }
}
