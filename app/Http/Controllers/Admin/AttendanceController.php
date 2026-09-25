<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\AttendanceCorrection;
use App\Models\AttendanceSetting;
use App\Models\Employee;
use App\Services\ActivityLogger;
use App\Services\AttendanceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AttendanceController extends Controller
{
    public function index(Request $request): View
    {
        $request->validate(['date' => ['nullable', 'date_format:Y-m-d']]);
        $date = $request->date('date')?->toDateString() ?? today()->toDateString();
        $attendances = Attendance::with('employee')->whereDate('attendance_date', $date)->orderByDesc('time_in')->paginate(20)->withQueryString();
        $employees = Employee::where('status', 'active')->orderBy('last_name')->get();
        $settings = AttendanceSetting::first() ?? new AttendanceSetting(['work_start' => '08:00:00', 'grace_period' => 15, 'work_end' => '17:00:00', 'break_duration' => 60, 'overtime_start' => '17:30:00']);

        return view('admin.attendance.index', compact('attendances', 'employees', 'settings', 'date'));
    }

    public function store(Request $request, ActivityLogger $logger): RedirectResponse
    {
        $data = $request->validate([
            'employee_id' => ['required', 'exists:employees,id'], 'attendance_date' => ['required', 'date'],
            'time_in' => ['nullable', 'required_with:time_out', 'date'], 'time_out' => ['nullable', 'date', 'after:time_in'],
            'status' => ['required', 'in:present,late,absent,early_out,overtime'], 'notes' => ['nullable', 'string', 'max:1000'],
            'reason' => ['required', 'string', 'max:500'],
        ]);

        return DB::transaction(function () use ($data, $request, $logger) {
            Employee::whereKey($data['employee_id'])->lockForUpdate()->firstOrFail();
            $attendance = Attendance::query()->where('employee_id', $data['employee_id'])->whereDate('attendance_date', $data['attendance_date'])->first() ?? new Attendance(['employee_id' => $data['employee_id'], 'attendance_date' => $data['attendance_date']]);
            $before = $attendance->exists ? $attendance->only(['time_in', 'time_out', 'status', 'notes']) : [];
            $attendance->fill($data + ['approved_by' => $request->user()->id]);
            $attendance->fill(app(AttendanceService::class)->correctionMetrics($attendance));
            $attendance->save();
            AttendanceCorrection::create(['attendance_id' => $attendance->id, 'user_id' => $request->user()->id, 'before_values' => $before, 'after_values' => $attendance->only(['time_in', 'time_out', 'status', 'notes']), 'reason' => $data['reason']]);
            $logger->log('attendance', 'corrected', 'HR corrected attendance for '.$attendance->employee->full_name.'.');

            return back()->with('success', 'Attendance correction saved and audited.');
        }, 3);
    }

    public function settings(Request $request, ActivityLogger $logger): RedirectResponse
    {
        $data = $request->validate([
            'work_start' => ['required', 'date_format:H:i'], 'grace_period' => ['required', 'integer', 'min:0', 'max:180'],
            'work_end' => ['required', 'date_format:H:i', 'after:work_start'], 'break_duration' => ['required', 'integer', 'min:0', 'max:240'],
            'overtime_start' => ['required', 'date_format:H:i', 'after_or_equal:work_end'],
        ]);
        AttendanceSetting::updateOrCreate(['id' => 1], $data);
        $logger->log('attendance', 'rules_updated', 'Admin updated attendance rules.');

        return back()->with('success', 'Attendance rules updated.');
    }
}
