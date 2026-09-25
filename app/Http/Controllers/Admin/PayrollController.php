<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Payroll;
use App\Models\PayrollPeriod;
use App\Services\ActivityLogger;
use App\Services\PayrollService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Mpdf\Mpdf;
use Mpdf\Output\Destination;

class PayrollController extends Controller
{
    public function index(): View
    {
        $periods = PayrollPeriod::withCount('payrolls')->latest('starts_at')->paginate(12);

        return view('admin.payroll.index', compact('periods'));
    }

    public function show(PayrollPeriod $period): View
    {
        $period->load(['payrolls.employee', 'approver']);

        return view('admin.payroll.show', compact('period'));
    }

    public function generate(Request $request, PayrollService $service, ActivityLogger $logger): RedirectResponse
    {
        return DB::transaction(function () use ($request, $service, $logger) {

            $data = $request->validate(['name' => ['required', 'string', 'max:100'], 'starts_at' => ['required', 'date'], 'ends_at' => ['required', 'date', 'after_or_equal:starts_at']]);
            $period = PayrollPeriod::create($data + ['status' => 'draft']);
            $count = $service->generate($period);
            $logger->log('payroll', 'generated', 'Payroll '.$period->name.' generated for '.$count.' employees.');

            return redirect()->route('admin.payroll.show', $period)->with('success', "Payroll generated for {$count} employees.");
        }, 3);
    }

    public function approve(PayrollPeriod $period, ActivityLogger $logger): RedirectResponse
    {
        return DB::transaction(function () use ($period, $logger) {
            $period = PayrollPeriod::whereKey($period->id)->lockForUpdate()->firstOrFail();
            abort_if($period->status === 'approved', 422, 'Payroll is already approved.');
            abort_if($period->payrolls()->doesntExist(), 422, 'Generate payroll before approving the period.');
            $period->update(['status' => 'approved', 'approved_by' => request()->user()->id, 'approved_at' => now()]);
            $period->payrolls()->update(['status' => 'approved', 'approved_by' => request()->user()->id, 'approved_at' => now()]);
            $logger->log('payroll', 'approved', 'Payroll '.$period->name.' was approved.');

            return back()->with('success', 'Payroll period approved.');
        }, 3);
    }

    public function updateItem(Request $request, Payroll $payroll, ActivityLogger $logger): RedirectResponse
    {
        return DB::transaction(function () use ($request, $payroll, $logger) {
            $period = PayrollPeriod::whereKey($payroll->payroll_period_id)->lockForUpdate()->firstOrFail();
            $payroll = Payroll::whereKey($payroll->id)->lockForUpdate()->firstOrFail();
            abort_if($period->status === 'approved', 403, 'Approved payroll cannot be edited.');
            abort_if($payroll->status === 'approved', 403, 'Approved payroll cannot be edited.');
            $data = $request->validate(['bonuses' => ['required', 'numeric', 'min:0'], 'deductions' => ['required', 'numeric', 'min:0']]);
            $payroll->update($data + ['net_pay' => $payroll->basic_pay + $payroll->overtime_pay + $payroll->allowances + $data['bonuses'] - $data['deductions'] - $payroll->absence_deduction - $payroll->late_deduction]);
            $logger->log('payroll', 'updated', 'Payroll for '.$payroll->employee->full_name.' was adjusted.');

            return back()->with('success', 'Payroll adjustment saved.');
        }, 3);
    }

    public function payslip(Payroll $payroll)
    {
        $payroll->load(['employee', 'period', 'items']);
        $html = view('admin.payroll.payslip', compact('payroll'))->render();
        $directory = storage_path('framework/cache/mpdf');
        if (! is_dir($directory)) {
            mkdir($directory, 0755, true);
        }
        $pdf = new Mpdf(['tempDir' => $directory, 'format' => 'A4']);
        $pdf->WriteHTML($html);

        return response($pdf->Output('restfood-payslip-'.$payroll->employee->employee_id.'.pdf', Destination::STRING_RETURN), 200, ['Content-Type' => 'application/pdf', 'Content-Disposition' => 'attachment; filename="restfood-payslip-'.$payroll->employee->employee_id.'.pdf"']);
    }
}
