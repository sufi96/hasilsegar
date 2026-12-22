<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    private array $account = [
        'business' => 'Kedai Uji', 'name' => 'Aminah', 'phone' => '012-345 6789', 'email' => 'Aminah@Example.test',
        'password' => 'sayur-segar-88',
    ];

    public function test_buyer_can_register(): void
    {
        $this->post('/register', $this->account + ['as' => 'buyer', 'type' => 'Grocer', 'address' => 'Seksyen 9', 'buyer_area' => 'SA'])
            ->assertSessionHasNoErrors()->assertRedirect('/buyer');

        $user = User::where('email', 'aminah@example.test')->firstOrFail();
        $this->assertSame(Role::Buyer, $user->role);
        $this->assertSame('Kedai Uji', $user->buyer->name);
        $this->assertAuthenticatedAs($user);
    }

    public function test_farm_registers_unverified(): void
    {
        $this->post('/register', $this->account + ['as' => 'farm', 'farm_area' => 'Tringkap', 'mygap' => '1'])
            ->assertSessionHasNoErrors()->assertRedirect('/farm');

        $farm = User::where('email', 'aminah@example.test')->firstOrFail()->farm;
        $this->assertNull($farm->verified_at);
        $this->assertTrue($farm->mygap);
        $this->get('/farm')->assertSee('waiting for HasilSegar verification');
    }

    public function test_role_and_verification_cannot_be_posted(): void
    {
        $this->post('/register', $this->account + ['as' => 'farm', 'farm_area' => 'Tringkap', 'role' => 'admin', 'verified_at' => '2026-01-01']);

        $user = User::firstOrFail();
        $this->assertSame(Role::Farm, $user->role);
        $this->assertNull($user->farm->verified_at);
    }

    public function test_area_outside_delivery_zone_is_refused(): void
    {
        $this->post('/register', $this->account + ['as' => 'buyer', 'type' => 'Grocer', 'address' => 'Bangsar', 'buyer_area' => 'KL'])
            ->assertSessionHasErrors('buyer_area');
        $this->assertSame(0, User::count());
    }

    public function test_same_email_cannot_register_twice(): void
    {
        $this->post('/register', $this->account + ['as' => 'farm', 'farm_area' => 'Tringkap']);
        $this->post('/logout');
        $this->post('/register', $this->account + ['as' => 'farm', 'farm_area' => 'Tringkap'])->assertSessionHasErrors('email');
        $this->assertSame(1, User::count());
    }

    public function test_email_is_optional_and_phone_logs_in(): void
    {
        foreach (['012-345 6789', '012-345 6780'] as $phone) {
            $this->post('/register', ['phone' => $phone, 'email' => ''] + $this->account + ['as' => 'farm', 'farm_area' => 'Ringlet'])->assertSessionHasNoErrors()->assertRedirect('/farm');
            $this->post('/logout');
        }
        $this->post('/login', ['login' => '0123456789', 'password' => 'sayur-segar-88'])->assertRedirect('/farm');
    }

    public function test_staff_accounts_cannot_be_registered(): void
    {
        $this->post('/register', $this->account + ['as' => 'admin'])->assertSessionHasErrors('as');
        $this->assertSame(0, User::count());
    }
}
