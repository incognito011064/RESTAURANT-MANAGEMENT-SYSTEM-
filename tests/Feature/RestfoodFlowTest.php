<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\Attendance;
use App\Models\ReservationSeat;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RestfoodFlowTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    public function test_public_home_is_database_driven(): void
    {
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Where Culinary Artistry Meets Timeless Elegance')
            ->assertSee('Truffle Lobster Risotto');
    }

    public function test_reservation_creates_a_pending_record_and_staff_notification(): void
    {
        $seat = ReservationSeat::first();
        $response = $this->post(route('reservations.store'), [
            'reservation_seat_id' => $seat->id,
            'full_name' => 'Test Guest',
            'phone' => '+1 555 0100',
            'email' => 'guest@example.test',
            'party_size' => 2,
            'reservation_date' => now()->addDays(10)->toDateString(),
            'reservation_time' => '19:00',
            'special_request' => 'Window seat if available.',
        ]);

        $response->assertOk()->assertSee('Test Guest')->assertSee('RF-');
        $this->assertDatabaseHas('reservations', ['full_name' => 'Test Guest', 'status' => 'pending']);
        $this->assertDatabaseHas('notifications', ['type' => 'reservation']);
    }

    public function test_default_admin_is_required_to_change_the_seed_password(): void
    {
        $this->post(route('login.store'), ['email' => 'admin@restfood.test', 'password' => 'password'])
            ->assertRedirect(route('admin.account.password.edit'));
    }

    public function test_customer_cannot_enter_the_admin_console(): void
    {
        $customer = User::whereHas('role', fn ($query) => $query->where('slug', 'customer'))->firstOrFail();

        $this->actingAs($customer)->get(route('admin.dashboard'))->assertForbidden();
    }

    public function test_employee_qr_token_records_attendance_and_rejects_a_duplicate_complete_scan(): void
    {
        $employee = Employee::firstOrFail();
        $employee->attendances()->whereDate('attendance_date', today())->delete();

        $this->post(route('attendance.record'), ['token' => $employee->qr_token])->assertRedirect();
        $this->assertTrue(Attendance::where('employee_id', $employee->id)->whereDate('attendance_date', today())->exists());
        $this->post(route('attendance.record'), ['token' => $employee->qr_token])->assertRedirect();
        $this->post(route('attendance.record'), ['token' => $employee->qr_token])->assertSessionHasErrors('token');
    }
}
