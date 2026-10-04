<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SignupTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    public function test_signup_is_accessible_from_home_and_admin_login(): void
    {
        $this->get(route('home'))->assertOk()->assertSee(route('register'));
        $this->get(route('login'))->assertOk()->assertSee(route('register'))->assertSee(route('login'));
        $this->get(route('register'))->assertOk()->assertSee('Confirm password');
    }

    public function test_signup_creates_a_customer_and_allows_future_login(): void
    {
        $this->post(route('register.store'), [
            'name' => 'New Customer', 'email' => 'new@example.test',
            'password' => 'CustomerPassword123!', 'password_confirmation' => 'CustomerPassword123!',
            'role_id' => User::where('email', 'admin@restfood.test')->firstOrFail()->role_id,
        ])->assertRedirect(route('home'));
        $user = User::where('email', 'new@example.test')->firstOrFail();
        $this->assertSame('customer', $user->role->slug);
        $this->assertTrue(Hash::check('CustomerPassword123!', $user->password));
        $this->assertAuthenticatedAs($user);
        $this->get(route('admin.dashboard'))->assertForbidden();
        $this->post(route('logout'))->assertRedirect(route('home'));
        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'CustomerPassword123!'])
            ->assertRedirect(route('home'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_signup_rejects_duplicate_email_and_unconfirmed_password(): void
    {
        $this->post(route('register.store'), [
            'name' => 'New Customer', 'email' => 'admin@restfood.test',
            'password' => 'CustomerPassword123!', 'password_confirmation' => 'different',
        ])->assertSessionHasErrors(['email', 'password']);
        $this->assertGuest();
    }
}
