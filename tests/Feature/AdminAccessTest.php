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
            $this->get(route($route))->assertRedirect(route('admin.login'));
        }
        $this->post(route('admin.users.store'), [])->assertRedirect(route('admin.login'));
    }

    public function test_customer_credentials_cannot_log_in_through_admin_form(): void
    {
        $this->from(route('admin.login'))->post(route('admin.login.store'), [
            'email' => 'guest@restfood.test', 'password' => 'password',
        ])->assertRedirect(route('admin.login'))->assertSessionHasErrors('email');
        $this->assertGuest();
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

    public function test_authorized_staff_retain_permission_scoped_access(): void
    {
        $this->post(route('admin.login.store'), ['email' => 'manager@restfood.test', 'password' => 'password'])
            ->assertRedirect(route('admin.dashboard'));
        $this->get(route('admin.dashboard'))->assertOk();
    }

    public function test_public_button_and_admin_form_are_explicit(): void
    {
        $this->get(route('home'))->assertDontSee('Admin login')->assertDontSee(route('admin.login'));
        $this->get(route('admin.login'))->assertOk()->assertSee('For authorized administrators and staff only.')
            ->assertSee(route('admin.login.store'))->assertDontSee('Create a guest account');
    }
}
