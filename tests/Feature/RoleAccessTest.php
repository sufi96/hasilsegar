<?php

namespace Tests\Feature;

use App\Enums\Role;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_each_role_can_open_only_its_own_area(): void
    {
        $this->seed(DemoSeeder::class);

        foreach (Role::cases() as $role) {
            $user = User::where('role', $role)->orderBy('id')->firstOrFail();
            foreach (Role::cases() as $area) {
                $this->actingAs($user)->get('/'.$area->value)->assertStatus($role === $area ? 200 : 403);
            }
        }
    }

    public function test_guests_are_sent_to_login(): void
    {
        foreach (Role::cases() as $area) {
            $this->get('/'.$area->value)->assertRedirect('/login');
        }
    }

    public function test_menu_pages_open_and_unknown_pages_do_not(): void
    {
        $this->seed(DemoSeeder::class);
        $farm = User::where('role', Role::Farm)->firstOrFail();

        $this->actingAs($farm)->get('/farm/payouts')->assertOk()->assertSee('Next payout');
        $this->actingAs($farm)->get('/farm/nonsense')->assertNotFound();
        $this->actingAs($farm)->get('/buyer/cart')->assertForbidden();
    }

    public function test_public_pages_open_for_guests(): void
    {
        foreach (['/', '/how-it-works', '/fees', '/login', '/register', '/register?as=farm'] as $page) {
            $this->get($page)->assertOk();
        }
    }
}
