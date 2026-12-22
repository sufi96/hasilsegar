<?php

namespace App\Livewire\Farm;

use App\Livewire\Concerns\RolePage;
use App\Models\LedgerEntry;
use App\Models\Payout;
use App\Models\Setting;
use Livewire\Component;

class Payouts extends Component
{
    use RolePage;

    public function render()
    {
        $farm = auth()->user()->farm;

        return view('livewire.farm.payouts', ['due' => LedgerEntry::unpaid($farm->id), 'commission' => Setting::number('commission'),
            'payouts' => Payout::where('farm_id', $farm->id)->orderByDesc('paid_on')->orderByDesc('id')->limit(20)->get(),
            'entries' => LedgerEntry::with('item.crop', 'item.order.buyer')->where('farm_id', $farm->id)->orderByDesc('id')->limit(20)->get()]);
    }
}
