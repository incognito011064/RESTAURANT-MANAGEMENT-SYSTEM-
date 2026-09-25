<?php

namespace App\Http\Controllers;

use App\Models\Employee;
use App\Services\AttendanceService;
use App\Services\ActivityLogger;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AttendanceController extends Controller
{
    public function scan(Request $request, ?string $token = null): View
    {
        $token ??= $request->string('token')->toString();
        $employee = $token ? Employee::where('qr_token', $token)->where('status', 'active')->first() : null;

        return view('attendance.scan', compact('employee', 'token'));
    }

    public function record(Request $request, AttendanceService $attendanceService, ActivityLogger $logger): RedirectResponse
    {
        $data = $request->validate(['token' => ['required', 'uuid']]);
        $employee = Employee::where('qr_token', $data['token'])->first();
        abort_unless($employee, 404, 'Invalid attendance code.');
        $attendance = $attendanceService->recordScan($employee, Carbon::now());
        $logger->log('attendance', 'scan', $employee->full_name.' attendance was recorded.');

        return redirect()->route('attendance.scan', ['token' => $employee->qr_token])->with('success', $attendance->time_out ? 'Time out recorded.' : 'Time in recorded.');
    }
}
