<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Services\QrCodeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class SecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private function administrator(): User
    {
        $user = User::where('email', 'admin@restfood.test')->firstOrFail();
        $user->update(['must_change_password' => false]);
        return $user;
    }

    public function test_image_urls_preserve_subfolder_and_normalize_legacy_prefix(): void
    {
        URL::forceRootUrl('http://localhost/Dingdangs_Cafe/public');
        $this->assertSame('http://localhost/Dingdangs_Cafe/public/storage/menu/photo.jpg', media_url('storage/menu/photo.jpg'));
        $this->assertNull(media_url('../.env'));
        $this->assertNull(media_url('data:text/html,unsafe'));
    }

    public function test_script_links_and_formula_cells_are_neutralized(): void
    {
        $this->assertSame('#', safe_link('javascript:alert(1)'));
        $this->assertSame('#', safe_link('//example.test'));
        $this->assertSame('#menu', safe_link('#menu'));
        $this->assertSame("'=1+1", csv_cell('=1+1'));
        $this->assertSame(125.5, csv_cell(125.5));
    }

    public function test_svg_upload_is_rejected(): void
    {
        Storage::fake('public');
        $this->actingAs($this->administrator())->post(route('admin.media.store'), [
            'file' => UploadedFile::fake()->createWithContent('attack.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>'),
        ])->assertSessionHasErrors('file');
        $this->assertCount(0, Storage::disk('public')->allFiles());
    }

    public function test_qr_codes_are_private_and_lazy_generation_preserves_token(): void
    {
        Storage::fake('local');
        Storage::fake('public');
        $employee = Employee::firstOrFail();
        $token = $employee->qr_token;
        $path = app(QrCodeService::class)->generate($employee, false);
        $this->assertTrue(Storage::disk('local')->exists($path));
        $this->assertFalse(Storage::disk('public')->exists($path));
        $this->assertSame($token, $employee->fresh()->qr_token);
        $this->get(route('admin.employees.qr', $employee))->assertRedirect(route('login'));
    }

    public function test_user_manager_cannot_assign_super_admin_or_reset_super_admin(): void
    {
        $role = Role::create(['name' => 'Limited user manager', 'slug' => 'limited-user-manager']);
        $role->permissions()->sync(Permission::whereIn('slug', ['dashboard.view', 'users.manage'])->pluck('id'));
        $actor = User::factory()->create(['role_id' => $role->id, 'status' => 'active']);
        $admin = $this->administrator();
        $this->actingAs($actor)->post(route('admin.users.store'), [
            'name' => 'Escalation', 'email' => 'escalation@example.test',
            'password' => 'long-test-password', 'role_id' => $admin->getAttribute('role_id'),
        ])->assertForbidden();
        $this->post(route('admin.users.reset-password', $admin), [
            'password' => 'long-test-password', 'password_confirmation' => 'long-test-password',
        ])->assertForbidden();
        $this->assertDatabaseMissing('users', ['email' => 'escalation@example.test']);
    }

    public function test_public_registration_role_cannot_receive_admin_permissions(): void
    {
        $role = Role::where('slug', 'customer')->firstOrFail();
        $this->actingAs($this->administrator())->put(route('admin.roles.update', $role), [
            'name' => 'Customer', 'permissions' => Permission::pluck('id')->all(),
        ])->assertStatus(422);
        $this->assertCount(0, $role->fresh()->permissions);
    }

    public function test_reports_download_and_escape_untrusted_employee_names(): void
    {
        $employee = Employee::firstOrFail();
        $employee->update(['first_name' => '=1+1', 'last_name' => 'Test']);
        $employee->attendances()->updateOrCreate(['attendance_date' => today()], ['status' => 'present']);
        $response = $this->actingAs($this->administrator())->get(route('admin.reports.attendance.csv'));
        $response->assertOk();
        $this->assertStringContainsString("'=1+1", $response->streamedContent());
        $this->get(route('admin.reports.payroll.csv'))->assertOk();
    }

    public function test_security_headers_are_present(): void
    {
        $this->get(route('home'))->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN');
    }

    public function test_customer_can_change_temporary_password_without_dashboard_access(): void
    {
        $customer = User::where('email', 'guest@restfood.test')->firstOrFail();
        $customer->update(['must_change_password' => true]);
        $this->actingAs($customer)->get(route('admin.account.password.edit'))->assertOk();
        $this->put(route('admin.account.password.update'), [
            'current_password' => 'password', 'password' => 'new-long-password',
            'password_confirmation' => 'new-long-password',
        ])->assertRedirect(route('home'));
        $this->assertFalse($customer->fresh()->must_change_password);
        $this->get(route('admin.dashboard'))->assertForbidden();
        $this->assertAuthenticatedAs($customer);
    }

    public function test_gallery_metadata_edit_does_not_hide_the_image(): void
    {
        $gallery = \App\Models\Gallery::firstOrFail();
        $gallery->update(['is_active' => true]);
        $this->actingAs($this->administrator())->put(route('admin.gallery.update', $gallery), [
            'title' => 'Updated caption', 'category' => 'Dishes',
        ])->assertRedirect();
        $this->assertTrue($gallery->fresh()->is_active);
    }

    public function test_existing_sessions_are_rejected_after_password_reset(): void
    {
        $admin = $this->administrator();
        $oldHash = $admin->getAuthPassword();
        $admin->update(['password' => 'new-reset-password']);
        $this->actingAs($admin)->withSession(['password_hash_web' => $oldHash])
            ->get(route('admin.dashboard'))->assertRedirect(route('login'));
        $this->assertGuest();
    }
}
