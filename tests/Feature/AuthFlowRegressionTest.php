<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthFlowRegressionTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    public function test_admin_login_discards_a_previous_accounts_intended_destination(): void
    {
        $this->withSession(['url.intended' => route('home')])
            ->post(route('admin.login.store'), ['email' => 'manager@restfood.test', 'password' => 'password'])
            ->assertRedirect(route('admin.dashboard'))
            ->assertSessionMissing('url.intended');
    }

    public function test_remembered_login_issues_cookie_and_logout_invalidates_session(): void
    {
        $response = $this->post(route('admin.login.store'), [
            'email' => 'manager@restfood.test', 'password' => 'password', 'remember' => '1',
        ])->assertRedirect(route('admin.dashboard'));
        $response->assertCookie(auth()->guard()->getRecallerName());
        $this->get(route('admin.dashboard'))->assertOk();
        $this->post(route('logout'))->assertRedirect(route('home'));
        $this->assertGuest();
        $this->get(route('admin.dashboard'))->assertRedirect(route('login'));
    }

    public function test_wrong_password_has_validation_error_and_does_not_authenticate(): void
    {
        $this->from(route('admin.login'))->post(route('admin.login.store'), [
            'email' => 'manager@restfood.test', 'password' => 'incorrect',
        ])->assertRedirect(route('login'))->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_remember_cookie_restores_login_without_the_original_session(): void
    {
        $response = $this->post(route('admin.login.store'), [
            'email' => 'manager@restfood.test', 'password' => 'password', 'remember' => '1',
        ])->assertRedirect(route('admin.dashboard'));
        $cookieName = auth()->guard()->getRecallerName();
        $cookie = $response->getCookie($cookieName);
        $this->assertNotNull($cookie);
        $this->flushSession();
        $this->app['auth']->forgetGuards();
        $this->withCookie($cookieName, $cookie->getValue())->get(route('admin.dashboard'))->assertOk();
        $this->assertAuthenticatedAs(User::where('email', 'manager@restfood.test')->firstOrFail());
    }

    public function test_login_attempts_are_rate_limited(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post(route('admin.login.store'), ['email' => 'missing@example.test', 'password' => 'wrong'])
                ->assertSessionHasErrors('email');
        }
        $this->post(route('admin.login.store'), ['email' => 'missing@example.test', 'password' => 'wrong'])
            ->assertStatus(429)->assertHeader('Retry-After');
    }

    public function test_staff_without_dashboard_permission_cannot_use_admin_login(): void
    {
        $user = User::where('email', 'manager@restfood.test')->firstOrFail();
        $user->role->permissions()->detach();
        $this->post(route('admin.login.store'), ['email' => $user->email, 'password' => 'password'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }
}
