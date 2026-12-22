<?php

namespace App\Livewire\Admin;

use App\Livewire\Concerns\RolePage;
use App\Models\ActivityLog;
use Livewire\Component;

class Activity extends Component
{
    use RolePage;

    public function render()
    {
        return view('livewire.admin.activity', ['logs' => ActivityLog::orderByDesc('id')->limit(100)->get()]);
    }
}
