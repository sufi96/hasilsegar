<?php

namespace App\Livewire\Admin;

use App\Livewire\Concerns\RolePage;
use App\Services\DemoDay;
use App\Support\BusinessClock;
use Illuminate\Support\Facades\Artisan;
use Livewire\Component;

class Demo extends Component
{
    use RolePage;

    public function bootDemo(): void
    {
        abort_unless(config('app.demo'), 404);
    }

    public function boot(): void
    {
        $this->bootDemo();
    }

    public function advance(DemoDay $day): void
    {
        $this->attempt(fn () => 'Done: '.$day->advance().'.');
    }

    public function moveClock(DemoDay $day): void
    {
        $this->attempt(fn () => 'The clock is ready for: '.$day->moveClock().'. Now do it by hand, or press Go to next step.');
    }

    public function resetDemo()
    {
        Artisan::call('migrate:fresh', ['--seed' => true, '--force' => true]);
        auth()->logout();
        session()->invalidate();

        return $this->redirect(route('login'));
    }

    public function render(DemoDay $day, BusinessClock $clock)
    {
        return view('livewire.admin.demo', ['now' => $clock->now(), 'next' => $day->next(), 'moved' => $clock->isMoved()]);
    }
}
