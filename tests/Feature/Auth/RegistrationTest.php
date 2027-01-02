<?php

namespace Tests\Feature\Auth;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_registration_is_closed(): void
    {
        $this->assertFalse(config('auth.registration_enabled'));
        $this->assertFalse(Route::has('register'));

        $this->get('/register')->assertNotFound();
    }

    public function test_registration_posts_do_not_create_accounts(): void
    {
        $this->post('/register', [
            'name' => 'Test',
            'ic_number' => '990101011234',
            'email' => 'bot@example.com',
            'phone' => '0123456789',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertNotFound();

        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'bot@example.com']);
    }

    public function test_login_page_has_no_register_link(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertDontSee(url('/register'));
    }
}
