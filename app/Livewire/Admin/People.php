<?php

namespace App\Livewire\Admin;

use App\Enums\Role;
use App\Livewire\Concerns\RolePage;
use App\Models\ActivityLog;
use App\Models\Buyer;
use App\Models\Farm;
use App\Models\User;
use App\Services\FarmStats;
use App\Services\Notifier;
use App\Services\Pricing;
use App\Support\BusinessClock;
use Illuminate\Support\Str;
use Livewire\Component;

class People extends Component
{
    use RolePage;

    public string $name = '';

    public string $email = '';

    public string $role = 'logistics';

    public string $password = '';

    public function verify(int $farmId, BusinessClock $clock, Notifier $notifier): void
    {
        $farm = Farm::whereNull('verified_at')->findOrFail($farmId);
        $farm->update(['verified_at' => $clock->now()]);
        ActivityLog::write('Admin', "{$farm->name} is verified after a farm visit and seller agreement.");
        $notifier->send($farm->user_id, 'Your farm is verified. Buyers can now see your produce.');
        $this->attempt(fn () => "{$farm->name} is verified. Its produce is now on sale.");
    }

    public function createStaff(): void
    {
        $this->email = Str::lower(trim($this->email));
        $data = $this->validate(['name' => 'required|string|max:100', 'email' => 'required|email|max:255|unique:users,email', 'role' => 'required|in:logistics,admin', 'password' => 'required|string|min:8']);
        $user = new User(['name' => $data['name'], 'email' => $data['email'], 'password' => $data['password']]);
        $user->role = Role::from($data['role']);
        $user->save();
        ActivityLog::write('Admin', "Created a {$data['role']} account for {$data['name']}.");
        $this->reset('name', 'email', 'password');
        $this->attempt(fn () => "Account created for {$data['name']}.");
    }

    public function render(FarmStats $stats, Pricing $pricing)
    {
        return view('livewire.admin.people', [
            'farms' => Farm::with('user')->orderByRaw('verified_at is not null')->orderBy('name')->get()->map(fn ($f) => ['farm' => $f, 'records' => $stats->records($f), 'rating' => $stats->rating($f)]),
            'buyers' => Buyer::with('user')->withCount(['subscriptions' => fn ($q) => $q->where('active', true)])->orderBy('name')->get()
                ->map(fn ($b) => ['buyer' => $b, 'rate' => $pricing->commissionRate($b), 'months' => $pricing->monthsSubscribed($b)]),
            'staff' => User::whereIn('role', [Role::Logistics, Role::Admin])->orderBy('name')->get()]);
    }
}
