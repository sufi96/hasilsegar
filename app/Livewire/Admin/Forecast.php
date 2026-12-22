<?php

namespace App\Livewire\Admin;

use App\Livewire\Concerns\RolePage;
use App\Models\Crop;
use App\Services\Forecast as ForecastService;
use App\Support\DeliveryCalendar;
use Livewire\Component;

class Forecast extends Component
{
    use RolePage;

    public function render(ForecastService $forecast, DeliveryCalendar $calendar)
    {
        $days = $calendar->upcoming(6);

        return view('livewire.admin.forecast', ['days' => $days, 'rows' => Crop::orderBy('name')->get()->map(fn ($crop) => ['crop' => $crop, 'trend' => $forecast->trend($crop->id),
            'days' => array_map(fn ($d) => ['sure' => $forecast->subscribedKg($crop->id, $d), 'open' => (int) round($forecast->averageKg($crop->id))], $days)])]);
    }
}
