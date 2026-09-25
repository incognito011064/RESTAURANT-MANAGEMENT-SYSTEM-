<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Employee;
use App\Models\MenuItem;
use App\Models\Payroll;
use App\Models\Review;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportsController extends Controller
{
    public function index(Request $request): View
    {
        $request->validate(['from' => ['nullable', 'date_format:Y-m-d'], 'to' => ['nullable', 'date_format:Y-m-d', ...($request->filled('from') ? ['after_or_equal:from'] : [])]]);
        $from = $request->date('from')?->startOfDay() ?? now()->startOfMonth();
        $to = $request->date('to')?->endOfDay() ?? now()->endOfMonth();
        $attendance = Attendance::with('employee')->whereDate('attendance_date', '>=', $from->toDateString())->whereDate('attendance_date', '<=', $to->toDateString())->latest('attendance_date')->get();
        $payroll = Payroll::with(['employee', 'period'])->whereBetween('created_at', [$from, $to])->latest()->get();
        $employees = Employee::with(['department', 'position'])->orderBy('last_name')->get();
        $reviewSummary = Review::whereBetween('created_at', [$from, $to])->selectRaw('rating, count(*) as total')->groupBy('rating')->orderBy('rating')->pluck('total', 'rating');
        $menuSummary = MenuItem::with('category')->where('status', 'active')->orderBy('name')->get();
        $summary = ['attendance' => $attendance->count(), 'payroll' => $payroll->sum('net_pay'), 'employees' => $employees->where('status', 'active')->count(), 'reviews' => $reviewSummary->sum()];

        return view('admin.reports.index', compact('attendance', 'payroll', 'employees', 'reviewSummary', 'menuSummary', 'summary', 'from', 'to'));
    }

    public function attendanceCsv(Request $request): StreamedResponse
    {
        $request->validate(['from' => ['nullable', 'date_format:Y-m-d'], 'to' => ['nullable', 'date_format:Y-m-d', ...($request->filled('from') ? ['after_or_equal:from'] : [])]]);
        $from = $request->date('from')?->toDateString() ?? now()->startOfMonth()->toDateString();
        $to = $request->date('to')?->toDateString() ?? now()->endOfMonth()->toDateString();
        $rows = Attendance::with('employee')->whereDate('attendance_date', '>=', $from)->whereDate('attendance_date', '<=', $to)->orderBy('attendance_date')->get();

        return response()->streamDownload(function () use ($rows) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Employee ID', 'Employee', 'Date', 'Time In', 'Time Out', 'Status', 'Late Minutes', 'Overtime Minutes']);
            foreach ($rows as $row) {
                fputcsv($handle, array_map('csv_cell', [$row->employee->employee_id, $row->employee->full_name, $row->attendance_date->toDateString(), $row->time_in?->format('Y-m-d H:i'), $row->time_out?->format('Y-m-d H:i'), $row->status, $row->late_minutes, $row->overtime_minutes]));
            }
            fclose($handle);
        }, 'restfood-attendance-report.csv', ['Content-Type' => 'text/csv']);
    }

    public function payrollCsv(Request $request): StreamedResponse
    {
        $request->validate(['from' => ['nullable', 'date_format:Y-m-d'], 'to' => ['nullable', 'date_format:Y-m-d', ...($request->filled('from') ? ['after_or_equal:from'] : [])]]);
        $from = $request->date('from')?->startOfDay() ?? now()->startOfMonth();
        $to = $request->date('to')?->endOfDay() ?? now()->endOfMonth();
        $rows = Payroll::with(['employee', 'period'])->whereBetween('created_at', [$from, $to])->latest()->get();

        return response()->streamDownload(function () use ($rows) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Period', 'Employee ID', 'Employee', 'Basic Pay', 'Overtime', 'Allowances', 'Deductions', 'Net Pay', 'Status']);
            foreach ($rows as $row) {
                fputcsv($handle, array_map('csv_cell', [$row->period->name, $row->employee->employee_id, $row->employee->full_name, $row->basic_pay, $row->overtime_pay, $row->allowances, (float) $row->deductions + (float) $row->absence_deduction + (float) $row->late_deduction, $row->net_pay, $row->status]));
            }
            fclose($handle);
        }, 'restfood-payroll-report.csv', ['Content-Type' => 'text/csv']);
    }
}
