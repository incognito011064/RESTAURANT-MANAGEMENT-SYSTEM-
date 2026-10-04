<?php

namespace Tests\Feature;

use App\Models\Attendance;
use App\Models\Chef;
use App\Models\Employee;
use App\Models\MenuCategory;
use App\Models\MenuItem;
use App\Models\Offer;
use App\Models\PayrollPeriod;
use App\Models\Reservation;
use App\Models\ReservationSeat;
use App\Models\RestaurantSetting;
use App\Models\Review;
use App\Models\User;
use App\Services\PayrollService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SystemRegressionTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private function loginAdmin(): void
    {
        $admin = User::where('email', 'admin@restfood.test')->firstOrFail();
        $admin->update(['must_change_password' => false]);
        $this->actingAs($admin);
    }

    public function test_all_admin_index_and_create_pages_render(): void
    {
        $this->loginAdmin();
        foreach (['dashboard', 'users.index', 'roles.index', 'employees.index', 'employees.create', 'attendance.index', 'payroll.index', 'reservations.index', 'menu.index', 'menu.create', 'menu.categories', 'offers.index', 'offers.create', 'reviews.index', 'chefs.index', 'gallery.index', 'cms.index', 'media.index', 'reports.index', 'settings.index', 'activity.index'] as $name) {
            $this->get(route('admin.'.$name))->assertOk();
        }
    }

    public function test_public_and_record_detail_pages_render(): void
    {
        foreach (['home', 'menu.index', 'reservations.create', 'login', 'register', 'attendance.scan', 'sitemap'] as $name) {
            $this->get(route($name))->assertOk();
        }
        $this->loginAdmin();
        Storage::fake('local');
        foreach (['admin.employees.show', 'admin.employees.edit', 'admin.employees.print', 'admin.employees.qr', 'admin.employees.qr.download'] as $name) {
            $this->get(route($name, Employee::firstOrFail()))->assertOk();
        }
        $this->get(route('admin.menu.edit', MenuItem::firstOrFail()))->assertOk();
        $this->get(route('admin.menu.categories.edit', MenuCategory::firstOrFail()))->assertOk();
        $this->get(route('admin.offers.edit', Offer::firstOrFail()))->assertOk();
    }

    public function test_currency_displays_as_pesos_even_when_old_dollar_setting_exists(): void
    {
        RestaurantSetting::updateOrCreate(['key' => 'currency_symbol'], ['value' => '$', 'type' => 'text']);

        $this->get(route('home'))->assertOk()->assertSee('₱');
        $this->get(route('menu.index'))->assertOk()->assertSee('₱');
        $this->loginAdmin();
        Offer::firstOrFail()->update(['discount' => 25, 'discount_type' => 'amount']);
        $this->get(route('admin.offers.index'))->assertOk()->assertSee('₱25.00 off');
        $this->get(route('admin.reports.index'))->assertOk()->assertSee('₱0.00');
    }

    public function test_empty_image_input_preserves_existing_chef_photo(): void
    {
        $this->loginAdmin();
        $chef = Chef::firstOrFail();
        $original = $chef->photo;
        $this->put(route('admin.chefs.update', $chef), ['name' => $chef->name, 'position' => $chef->position, 'status' => 'active', 'photo' => null])->assertSessionHasNoErrors();
        $this->assertSame($original, $chef->fresh()->photo);
    }

    public function test_admin_cannot_reactivate_reservation_into_a_full_slot(): void
    {
        $this->loginAdmin();
        $seat = ReservationSeat::firstOrFail();
        $seat->update(['capacity' => 2]);
        $data = ['reservation_seat_id' => $seat->id, 'reservation_date' => now()->addDays(5), 'reservation_time' => '19:00:00', 'party_size' => 2];
        Reservation::factory()->create($data + ['status' => 'confirmed']);
        $cancelled = Reservation::factory()->create($data + ['status' => 'cancelled']);
        $this->patch(route('admin.reservations.update', $cancelled), ['status' => 'confirmed'])->assertSessionHasErrors('status');
        $this->assertSame('cancelled', $cancelled->fresh()->status);
    }

    public function test_dashboard_shows_pending_reservation_and_review_decision_popups(): void
    {
        $manager = User::where('email', 'manager@restfood.test')->firstOrFail();
        $this->actingAs($manager);
        Reservation::factory()->create();
        Review::create(['name' => 'Guest reviewer', 'rating' => 5, 'review' => 'A lovely dinner.']);

        $this->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Reservations need a decision')
            ->assertSee(route('admin.reservations.index', ['status' => 'pending']))
            ->assertSee('Reviews need moderation')
            ->assertSee(route('admin.reviews.index', ['status' => 'pending']));
    }

    public function test_archived_employees_remain_available_in_historical_reports(): void
    {
        $this->loginAdmin();
        $employee = Employee::firstOrFail();
        $attendance = $employee->attendances()->create(['attendance_date' => '2030-01-01', 'status' => 'absent']);
        $employee->delete();
        $this->assertNotNull($attendance->fresh()->employee);
        $this->get(route('admin.attendance.index', ['date' => '2030-01-01']))->assertOk();
        $response = $this->get(route('admin.reports.attendance.csv', ['from' => '2030-01-01', 'to' => '2030-01-01']));
        $response->assertOk();
        $this->assertStringContainsString($employee->employee_id, $response->streamedContent());
    }

    public function test_payroll_does_not_deduct_absence_twice_and_approved_records_are_locked(): void
    {
        $this->loginAdmin();
        $employee = Employee::factory()->create(['daily_rate' => 800]);
        $employee->attendances()->create(['attendance_date' => '2030-01-01', 'status' => 'present', 'time_in' => '2030-01-01 08:00:00', 'time_out' => '2030-01-01 17:00:00']);
        $employee->attendances()->create(['attendance_date' => '2030-01-02', 'status' => 'absent']);
        $period = PayrollPeriod::create(['name' => 'Regression', 'starts_at' => '2030-01-01', 'ends_at' => '2030-01-02', 'status' => 'draft']);
        app(PayrollService::class)->generate($period);
        $this->get(route('admin.dashboard'))->assertSee('Payroll approval required')->assertSee('Review payroll');
        $payroll = $period->payrolls()->where('employee_id', $employee->id)->firstOrFail();
        $this->assertEquals(800, $payroll->net_pay);
        $this->assertEquals(1, $payroll->absence_days);
        $this->post(route('admin.payroll.approve', $period))->assertRedirect();
        $this->patch(route('admin.payroll.update-item', $payroll), ['bonuses' => 1, 'deductions' => 0])->assertForbidden();
        $this->get(route('admin.payroll.payslip', $payroll))->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $employee->delete();
        $this->get(route('admin.payroll.show', $period))->assertOk();
    }

    public function test_reservation_capacity_counts_people(): void
    {
        $seat = ReservationSeat::firstOrFail();
        $seat->update(['capacity' => 8]);
        Reservation::factory()->create(['reservation_seat_id' => $seat->id, 'reservation_date' => now()->addDays(5), 'reservation_time' => '19:00', 'party_size' => 7, 'status' => 'confirmed']);
        $this->post(route('reservations.store'), ['reservation_seat_id' => $seat->id, 'full_name' => 'Guest', 'phone' => '123456789', 'party_size' => 2, 'reservation_date' => now()->addDays(5)->toDateString(), 'reservation_time' => '19:00'])->assertSessionHasErrors('reservation_time');
    }

    public function test_invalid_filters_and_duplicate_generated_role_slugs_are_validation_errors(): void
    {
        $this->loginAdmin();
        $this->getJson(route('admin.reports.index', ['from' => 'invalid']))->assertUnprocessable();
        $this->getJson(route('admin.attendance.index', ['date' => 'invalid']))->assertUnprocessable();
        $this->post(route('admin.roles.store'), ['name' => 'Manager'])->assertSessionHasErrors('slug');
        $this->post(route('admin.permissions.store'), ['name' => 'Custom permission', 'slug' => 'custom.view', 'module' => 'custom'])->assertSessionHasNoErrors();
    }

    public function test_attendance_correction_recalculates_payroll_minutes(): void
    {
        $this->loginAdmin();
        $employee = Employee::firstOrFail();
        $this->post(route('admin.attendance.store'), ['employee_id' => $employee->id, 'attendance_date' => '2030-01-01', 'time_in' => '2030-01-01 09:00:00', 'time_out' => '2030-01-01 18:30:00', 'status' => 'late', 'reason' => 'Correct timestamps'])->assertSessionHasNoErrors();
        $attendance = Attendance::where('employee_id', $employee->id)->whereDate('attendance_date', '2030-01-01')->firstOrFail();
        $this->assertEquals(60, $attendance->late_minutes);
        $this->assertEquals(60, $attendance->overtime_minutes);
        $this->post(route('admin.attendance.store'), ['employee_id' => $employee->id, 'attendance_date' => '2030-01-01', 'time_in' => '2030-01-01 10:00:00', 'time_out' => '2030-01-01 09:00:00', 'status' => 'present', 'reason' => 'Invalid'])->assertSessionHasErrors('time_out');
    }
}
