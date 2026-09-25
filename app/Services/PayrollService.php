<?php

namespace App\Services;

use App\Models\Employee;
use App\Models\Payroll;
use App\Models\PayrollPeriod;
use Illuminate\Support\Facades\DB;

class PayrollService
{
    public function generate(PayrollPeriod $period): int
    {
        $count = 0;

        DB::transaction(function () use ($period, &$count) {
            $period = PayrollPeriod::whereKey($period->id)->lockForUpdate()->firstOrFail();
            abort_if($period->status === 'approved', 403, 'Approved payroll cannot be regenerated.');
            Employee::query()->where('status', 'active')->each(function (Employee $employee) use ($period, &$count) {
                $attendances = $employee->attendances()
                    ->whereBetween('attendance_date', [$period->starts_at, $period->ends_at])
                    ->get();
                $paidDays = $attendances->whereNotNull('time_in')->count();
                $absenceDays = $attendances->where('status', 'absent')->count();
                $overtimeMinutes = (int) $attendances->sum('overtime_minutes');
                $lateMinutes = (int) $attendances->sum('late_minutes');
                $basicPay = $employee->daily_rate * $paidDays;
                $overtimePay = round(($employee->daily_rate / 8 / 60) * $overtimeMinutes * 1.25, 2);
                $allowances = $employee->allowances()->where('is_active', true)->sum('amount');
                $deductions = $employee->deductions()->where('is_active', true)->sum('amount');
                $absenceDeduction = 0; // Basic pay already excludes days not worked.
                $lateDeduction = round(($employee->daily_rate / 8 / 60) * $lateMinutes, 2);

                Payroll::updateOrCreate(
                    ['payroll_period_id' => $period->id, 'employee_id' => $employee->id],
                    [
                        'basic_pay' => $basicPay,
                        'overtime_pay' => $overtimePay,
                        'allowances' => $allowances,
                        'bonuses' => 0,
                        'deductions' => $deductions,
                        'absence_deduction' => $absenceDeduction,
                        'late_deduction' => $lateDeduction,
                        'net_pay' => $basicPay + $overtimePay + $allowances - $deductions - $absenceDeduction - $lateDeduction,
                        'paid_days' => $paidDays,
                        'absence_days' => $absenceDays,
                        'overtime_minutes' => $overtimeMinutes,
                        'status' => 'draft',
                    ]
                );
                $count++;
            });

            $period->update(['status' => 'generated']);
        });

        return $count;
    }
}
