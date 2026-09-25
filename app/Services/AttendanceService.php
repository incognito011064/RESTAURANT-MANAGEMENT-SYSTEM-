<?php

namespace App\Services;

use App\Models\Attendance;
use App\Models\AttendanceSetting;
use App\Models\Employee;
use Carbon\Carbon;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AttendanceService
{
    public function correctionMetrics(Attendance $attendance): array
    {
        $minutes = ['late_minutes' => 0, 'undertime_minutes' => 0, 'overtime_minutes' => 0];
        if ($attendance->status === 'absent') {
            if ($attendance->time_in || $attendance->time_out) {
                throw ValidationException::withMessages(['status' => 'Absent records cannot contain clock times.']);
            }

            return $minutes;
        }
        if (! $attendance->time_in) {
            throw ValidationException::withMessages(['time_in' => 'A time in is required for a worked day.']);
        }
        $date = $attendance->attendance_date->toDateString();
        if ($attendance->time_in->toDateString() !== $date || ($attendance->time_out && $attendance->time_out->toDateString() !== $date)) {
            throw ValidationException::withMessages(['time_in' => 'Clock times must match the attendance date.']);
        }
        $settings = AttendanceSetting::first() ?? new AttendanceSetting(['work_start' => '08:00:00', 'work_end' => '17:00:00', 'grace_period' => 15, 'overtime_start' => '17:30:00']);
        $start = Carbon::parse($date.' '.$settings->work_start);
        $end = Carbon::parse($date.' '.$settings->work_end);
        $overtime = Carbon::parse($date.' '.$settings->overtime_start);
        $minutes['late_minutes'] = $attendance->time_in->gt($start->copy()->addMinutes($settings->grace_period)) ? (int) $start->diffInMinutes($attendance->time_in) : 0;
        if ($attendance->time_out) {
            $minutes['undertime_minutes'] = (int) max(0, $attendance->time_out->diffInMinutes($end, false));
            $minutes['overtime_minutes'] = (int) max(0, $overtime->diffInMinutes($attendance->time_out, false));
        }

        return $minutes;
    }

    public function recordScan(Employee $employee, Carbon $moment): Attendance
    {
        return DB::transaction(function () use ($employee, $moment) {
            $employee = Employee::whereKey($employee->id)->lockForUpdate()->firstOrFail();
            if ($employee->status !== 'active') {
                throw ValidationException::withMessages(['token' => 'This employee profile is inactive.']);
            }

            $attendance = Attendance::query()
                ->where('employee_id', $employee->id)
                ->whereDate('attendance_date', $moment->toDateString())
                ->first();
            if (! $attendance) {
                try {
                    $attendance = Attendance::create(['employee_id' => $employee->id, 'attendance_date' => $moment->toDateString(), 'status' => 'present']);
                } catch (UniqueConstraintViolationException) {
                    // A concurrent scan won the unique employee/date constraint.
                    $attendance = Attendance::query()->where('employee_id', $employee->id)->whereDate('attendance_date', $moment->toDateString())->firstOrFail();
                }
            }

            if ($attendance->time_in && $attendance->time_out) {
                throw ValidationException::withMessages(['token' => 'Attendance is already complete for today.']);
            }

            $settings = AttendanceSetting::first() ?? new AttendanceSetting([
                'work_start' => '08:00:00', 'grace_period' => 15, 'work_end' => '17:00:00',
                'break_duration' => 60, 'overtime_start' => '17:30:00',
            ]);

            if (! $attendance->time_in) {
                $workStart = Carbon::parse($moment->toDateString().' '.$settings->work_start);
                $graceEnd = $workStart->copy()->addMinutes($settings->grace_period);
                $lateMinutes = $moment->greaterThan($graceEnd) ? $workStart->diffInMinutes($moment) : 0;

                $attendance->update([
                    'time_in' => $moment,
                    'status' => $lateMinutes > 0 ? 'late' : 'present',
                    'late_minutes' => $lateMinutes,
                ]);
            } else {
                $workEnd = Carbon::parse($moment->toDateString().' '.$settings->work_end);
                $overtimeStart = Carbon::parse($moment->toDateString().' '.$settings->overtime_start);
                $undertime = $moment->lessThan($workEnd) ? $moment->diffInMinutes($workEnd) : 0;
                $overtime = $moment->greaterThan($overtimeStart) ? $overtimeStart->diffInMinutes($moment) : 0;

                $attendance->update([
                    'time_out' => $moment,
                    'status' => $undertime > 0 ? 'early_out' : $attendance->status,
                    'undertime_minutes' => $undertime,
                    'overtime_minutes' => $overtime,
                ]);
            }

            return $attendance->fresh('employee');
        }, 3);
    }
}
