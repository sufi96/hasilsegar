<?php

namespace Tests\Feature;

use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DemoSeeder::class);
    }

    public static function homes(): array
    {
        return [
            'farm' => ['farm1@demo.test', '/farm'],
            'buyer' => ['buyer1@demo.test', '/buyer'],
            'logistics' => ['logistics@demo.test', '/logistics'],
            'admin' => ['admin@demo.test', '/admin'],
        ];
    }

    #[DataProvider('homes')]
    public function test_one_login_opens_the_right_home(string $email, string $home): void
    {
        $this->post('/login', ['login' => $email, 'password' => 'password'])->assertRedirect($home);
        $this->assertAuthenticated();
        $this->get($home)->assertOk();
        $this->get('/login')->assertRedirect($home);
    }

    public function test_wrong_password_is_refused_and_locked_after_five_tries(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['login' => 'farm1@demo.test', 'password' => 'wrong'])
                ->assertSessionHasErrors(['login' => 'Those details do not match an account. Please try again.']);
        }

        $this->post('/login', ['login' => 'farm1@demo.test', 'password' => 'password'])->assertSessionHasErrors('login');
        $this->assertStringContainsString('Too many tries', session('errors')->first('login'));
        $this->assertGuest();
    }

    public function test_phone_number_works_however_it_is_typed(): void
    {
        foreach (['012-000 0001', '+60 12 000 0001', '0120000001'] as $phone) {
            $this->post('/login', ['login' => $phone, 'password' => 'password'])->assertRedirect('/farm');
            $this->post('/logout');
        }
        $this->post('/login', ['login' => 'abc', 'password' => 'password'])->assertSessionHasErrors('login');
    }

    public function test_logout(): void
    {
        $this->post('/login', ['login' => 'farm1@demo.test', 'password' => 'password']);
        $this->post('/logout')->assertRedirect('/');
        $this->assertGuest();
    }

    public function test_quick_login_works_only_in_demo_mode(): void
    {
        $this->post('/demo-login/admin')->assertNotFound();
        $this->assertGuest();
        $this->get('/login')->assertDontSee('Demo mode');

        config(['app.demo' => true]);
        $this->get('/login')->assertSee('Demo mode');
        $this->post('/demo-login/admin')->assertRedirect('/admin');
        $this->assertAuthenticated();
    }
}
