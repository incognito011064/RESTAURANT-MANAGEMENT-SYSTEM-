<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAccessTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    public function test_guests_are_redirected_from_admin_modules(): void
    {
        foreach (['admin.dashboard', 'admin.users.index', 'admin.roles.index', 'admin.employees.index', 'admin.payroll.index', 'admin.media.index', 'admin.reports.index'] as $route) {
            $this->get(route($route))->assertRedirect(route('login'));
        }
        $this->post(route('admin.users.store'), [])->assertRedirect(route('login'));
    }

    public function test_legacy_login_endpoint_routes_customers_home_without_admin_access(): void
    {
        $this->from(route('admin.login'))->post(route('admin.login.store'), [
            'email' => 'guest@restfood.test', 'password' => 'password',
        ])->assertRedirect(route('home'));
        $this->assertAuthenticated();
        $this->get(route('admin.dashboard'))->assertForbidden();
    }

    public function test_customers_are_denied_even_with_accidentally_granted_permissions(): void
    {
        $customer = User::where('email', 'guest@restfood.test')->firstOrFail();
        $customer->role->permissions()->sync(Permission::pluck('id'));
        $this->actingAs($customer);
        foreach (['admin.dashboard', 'admin.users.index', 'admin.payroll.index', 'admin.media.index', 'admin.reports.index'] as $route) {
            $this->get(route($route))->assertForbidden();
        }
        $this->post(route('admin.users.store'), [])->assertForbidden();
        $this->get(route('home'))->assertDontSee('Admin dashboard')->assertDontSee('Admin login');
    }

    public function test_admin_login_preserves_forced_password_change(): void
    {
        $this->post(route('admin.login.store'), ['email' => 'admin@restfood.test', 'password' => 'password'])
            ->assertRedirect(route('admin.account.password.edit'));
        $this->assertAuthenticated();
    }

    public function test_inactive_admin_cannot_log_in(): void
    {
        User::where('email', 'admin@restfood.test')->update(['status' => 'inactive']);
        $this->post(route('admin.login.store'), ['email' => 'admin@restfood.test', 'password' => 'password'])
            ->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_admin_password_change_keeps_the_current_session_authenticated(): void
    {
        $this->post(route('admin.login.store'), ['email' => 'admin@restfood.test', 'password' => 'password'])
            ->assertRedirect(route('admin.account.password.edit'));
        $this->put(route('admin.account.password.update'), [
            'current_password' => 'password', 'password' => 'A-new-password123!',
            'password_confirmation' => 'A-new-password123!',
        ])->assertRedirect(route('admin.dashboard'));
        $this->get(route('admin.dashboard'))->assertOk();
        $this->assertAuthenticated();
    }

    public function test_authorized_staff_retain_permission_scoped_access(): void
    {
        $this->post(route('admin.login.store'), ['email' => 'manager@restfood.test', 'password' => 'password'])
            ->assertRedirect(route('admin.dashboard'));
        $this->get(route('admin.dashboard'))->assertOk();
    }

    public function test_signed_in_users_can_open_and_submit_admin_login(): void
    {
        foreach (['admin@restfood.test', 'guest@restfood.test'] as $email) {
            $user = User::where('email', $email)->firstOrFail();
            $this->actingAs($user)->withSession(['auth.version' => $user->auth_version, 'password_hash_web' => $user->getAuthPassword()])
                ->get(route('login'))->assertOk()->assertSee('Email address');
            $this->post(route('admin.login.store'), ['email' => 'manager@restfood.test', 'password' => 'password'])
                ->assertRedirect(route('admin.dashboard'));
            $this->assertAuthenticatedAs(User::where('email', 'manager@restfood.test')->firstOrFail());
            $this->get(route('admin.dashboard'))->assertOk();
        }
    }

    public function test_public_links_use_the_shared_form_and_legacy_url_redirects(): void
    {
        $this->get(route('home'))->assertSee(route('login'))->assertDontSee(route('admin.login'));
        $this->get(route('admin.login'))->assertRedirect(route('login'));
        $this->get(route('login'))->assertOk()->assertSee(route('login.store'))->assertDontSee('Create a guest account')->assertDontSee(route('register'))->assertDontSee('Admin login');
    }
}
