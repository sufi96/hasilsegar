<?php

namespace App\Livewire\Farm;

use App\Livewire\Concerns\RolePage;
use App\Models\Listing;
use App\Services\Forecast;
use App\Support\DeliveryCalendar;
use Livewire\Component;

class Outlook extends Component
{
    use RolePage;

    public function render(Forecast $forecast, DeliveryCalendar $calendar)
    {
        $farm = auth()->user()->farm;
        $days = $calendar->upcoming(6);
        $rows = $farm->listings()->with('crop')->get()->map(function ($listing) use ($farm, $forecast, $days) {
            $all = Listing::where('crop_id', $listing->crop_id)->sum('base_kg');
            $share = $all ? $listing->base_kg / $all : 0;

            return ['crop' => $listing->crop, 'trend' => $forecast->trend($listing->crop_id), 'days' => array_map(function ($day) use ($listing, $farm, $forecast, $share) {
                $sure = $forecast->subscribedKg($listing->crop_id, $day, $farm->id);
                $open = ($forecast->subscribedKg($listing->crop_id, $day, null) + $forecast->averageKg($listing->crop_id)) * $share;

                return ['sure' => $sure, 'total' => (int) round($sure + $open)];
            }, $days)];
        });

        return view('livewire.farm.outlook', ['days' => $days, 'rows' => $rows]);
    }
}
