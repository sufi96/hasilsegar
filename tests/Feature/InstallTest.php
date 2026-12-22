<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\Crop;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InstallTest extends TestCase
{
    use RefreshDatabase;

    public function test_real_use_starts_without_any_demo_accounts(): void
    {
        $this->artisan('app:seed-if-empty')->assertSuccessful();
        $this->artisan('app:seed-if-empty')->assertSuccessful();

        $this->assertSame(0, User::count());
        $this->assertSame(6, Crop::count());
        $this->get('/')->assertOk();
    }

    public function test_demo_mode_loads_demo_accounts_once(): void
    {
        config(['app.demo' => true]);
        $this->artisan('app:seed-if-empty')->assertSuccessful();
        $this->artisan('app:seed-if-empty')->assertSuccessful();

        $this->assertSame(16, User::count());
    }

    public function test_first_admin_can_be_created_and_log_in(): void
    {
        $ask = fn ($password) => $this->artisan('app:create-admin')->expectsQuestion('Name', 'Owner')->expectsQuestion('Email', 'Owner@Example.test')
            ->expectsQuestion('Password (8 or more characters)', $password);
        $ask('short')->assertFailed();
        $this->assertSame(0, User::count());
        $ask('sayur-segar-88')->assertSuccessful();

        $this->assertSame(Role::Admin, User::first()->role);
        $this->post('/login', ['login' => 'owner@example.test', 'password' => 'sayur-segar-88'])->assertRedirect('/admin');
    }
}
