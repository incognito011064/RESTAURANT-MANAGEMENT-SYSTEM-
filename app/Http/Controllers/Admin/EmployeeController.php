<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\EmployeeRequest;
use App\Models\Allowance;
use App\Models\Deduction;
use App\Models\Department;
use App\Models\Employee;
use App\Models\Position;
use App\Services\ActivityLogger;
use App\Services\QrCodeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;

class EmployeeController extends Controller
{
    public function index(Request $request): View
    {
        $employees = Employee::with(['department', 'position'])->when($request->filled('search'), function ($query) use ($request) {
            $term = $request->string('search');
            $query->where(function ($search) use ($term) {
                $search->where('employee_id', 'like', "%{$term}%")->orWhere('first_name', 'like', "%{$term}%")->orWhere('last_name', 'like', "%{$term}%");
            });
        })->when($request->filled('status'), fn ($query) => $query->where('status', $request->string('status')))->latest()->paginate(15)->withQueryString();

        return view('admin.employees.index', compact('employees'));
    }

    public function create(): View
    {
        return view('admin.employees.form', ['employee' => new Employee, 'departments' => Department::where('is_active', true)->get(), 'positions' => Position::where('is_active', true)->get()]);
    }

    public function store(EmployeeRequest $request, QrCodeService $qr, ActivityLogger $logger): RedirectResponse
    {
        $data = $request->validated() + ['qr_token' => Str::uuid()];
        if ($request->hasFile('profile_picture')) {
            $data['profile_picture'] = $request->file('profile_picture')->store('employees', 'public');
        }
        $employee = Employee::create($data);
        $qr->generate($employee);
        $logger->log('employees', 'created', 'Admin added employee '.$employee->full_name.'.');

        return redirect()->route('admin.employees.show', $employee)->with('success', 'Employee successfully added.');
    }

    public function show(Employee $employee): View
    {
        $employee->load(['department', 'position', 'attendances' => fn ($query) => $query->latest('attendance_date')->take(10), 'allowances', 'deductions']);

        return view('admin.employees.show', compact('employee'));
    }

    public function edit(Employee $employee): View
    {
        return view('admin.employees.form', ['employee' => $employee, 'departments' => Department::where('is_active', true)->get(), 'positions' => Position::where('is_active', true)->get()]);
    }

    public function update(EmployeeRequest $request, Employee $employee, ActivityLogger $logger): RedirectResponse
    {
        $data = $request->validated();
        if ($request->hasFile('profile_picture')) {
            $data['profile_picture'] = $request->file('profile_picture')->store('employees', 'public');
        }
        if (! $request->hasFile('profile_picture')) {
            unset($data['profile_picture']);
        }
        $employee->update($data);
        $logger->log('employees', 'updated', 'Admin updated employee '.$employee->full_name.'.');

        return redirect()->route('admin.employees.show', $employee)->with('success', 'Employee successfully updated.');
    }

    public function destroy(Employee $employee, ActivityLogger $logger): RedirectResponse
    {
        $name = $employee->full_name;
        $employee->delete();
        $logger->log('employees', 'deleted', 'Admin archived employee '.$name.'.');

        return redirect()->route('admin.employees.index')->with('success', 'Employee archived.');
    }

    public function qr(Employee $employee, QrCodeService $qr)
    {
        $path = 'qr-codes/'.$employee->id.'.svg';
        if (! Storage::disk('local')->exists($path)) {
            $path = $qr->generate($employee, false);
        }

        return response()->file(Storage::disk('local')->path($path), ['Content-Type' => 'image/svg+xml']);
    }

    public function regenerateQr(Employee $employee, QrCodeService $qr, ActivityLogger $logger): RedirectResponse
    {
        $qr->generate($employee);
        $logger->log('employees', 'qr_regenerated', 'Admin regenerated the attendance QR code for '.$employee->full_name.'.');

        return back()->with('success', 'Attendance QR code regenerated.');
    }

    public function downloadQr(Employee $employee, QrCodeService $qr)
    {
        $path = 'qr-codes/'.$employee->id.'.svg';
        if (! Storage::disk('local')->exists($path)) {
            $path = $qr->generate($employee, false);
        }

        return Storage::disk('local')->download($path, $employee->employee_id.'-attendance.svg', ['Content-Type' => 'image/svg+xml']);
    }

    public function printBadge(Employee $employee, QrCodeService $qr): View
    {
        $path = 'qr-codes/'.$employee->id.'.svg';
        if (! Storage::disk('local')->exists($path)) {
            $path = $qr->generate($employee, false);
        }
        $employee->load(['department', 'position']);

        return view('admin.employees.print', ['employee' => $employee, 'qrPath' => $path]);
    }

    public function allowanceStore(Request $request, Employee $employee, ActivityLogger $logger): RedirectResponse
    {
        $data = $request->validate(['label' => ['required', 'string', 'max:100'], 'amount' => ['required', 'numeric', 'min:0'], 'is_recurring' => ['nullable', 'boolean']]);
        $employee->allowances()->create($data + ['is_recurring' => $request->boolean('is_recurring'), 'is_active' => true]);
        $logger->log('payroll', 'allowance_created', 'Allowance added for '.$employee->full_name.'.');

        return back()->with('success', 'Allowance added.');
    }

    public function deductionStore(Request $request, Employee $employee, ActivityLogger $logger): RedirectResponse
    {
        $data = $request->validate(['label' => ['required', 'string', 'max:100'], 'amount' => ['required', 'numeric', 'min:0'], 'is_recurring' => ['nullable', 'boolean']]);
        $employee->deductions()->create($data + ['is_recurring' => $request->boolean('is_recurring'), 'is_active' => true]);
        $logger->log('payroll', 'deduction_created', 'Deduction added for '.$employee->full_name.'.');

        return back()->with('success', 'Deduction added.');
    }

    public function allowanceDestroy(Allowance $allowance, ActivityLogger $logger): RedirectResponse
    {
        $allowance->delete();
        $logger->log('payroll', 'allowance_deleted', 'An employee allowance was removed.');

        return back()->with('success', 'Allowance removed.');
    }

    public function deductionDestroy(Deduction $deduction, ActivityLogger $logger): RedirectResponse
    {
        $deduction->delete();
        $logger->log('payroll', 'deduction_deleted', 'An employee deduction was removed.');

        return back()->with('success', 'Deduction removed.');
    }
}
