<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Attendance;
use App\Models\Employee;
use App\Models\Reservation;
use App\Models\Review;
use App\Models\SystemNotification;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    private const NOTIFICATION_PERMISSIONS = [
        'reservation' => 'reservations.manage',
        'review' => 'reviews.manage',
    ];

    public function index(Request $request): View
    {
        $user = $request->user();
        $access = collect(['employees.manage', 'attendance.manage', 'reservations.manage', 'reviews.manage', 'reports.view'])
            ->mapWithKeys(fn (string $permission) => [$permission => $user->hasPermission($permission)])
            ->all();
        $today = Carbon::today();
        $stats = [
            'employees' => 0,
            'present' => 0,
            'late' => 0,
            'reservations' => 0,
            'rating' => 0,
        ];
        if ($access['employees.manage']) {
            $stats['employees'] = Employee::where('status', 'active')->count();
        }
        if ($access['attendance.manage']) {
            $stats['present'] = Attendance::whereDate('attendance_date', $today)->whereNotNull('time_in')->count();
            $stats['late'] = Attendance::whereDate('attendance_date', $today)->where('status', 'late')->count();
        }
        if ($access['reservations.manage']) {
            $stats['reservations'] = Reservation::where('status', 'pending')->count();
        }
        if ($access['reviews.manage']) {
            $stats['rating'] = round((float) (Review::where('status', 'approved')->avg('rating') ?: 0), 1);
        }

        $attendanceTrend = $access['attendance.manage']
            ? Attendance::query()->selectRaw('attendance_date, count(*) as total')->whereBetween('attendance_date', [$today->copy()->subDays(6), $today])->groupBy('attendance_date')->orderBy('attendance_date')->get()
            : collect();
        $recentReservations = $access['reservations.manage'] ? Reservation::with('seat')->latest()->take(6)->get() : collect();
        $activity = $access['reports.view'] ? ActivityLog::with('user')->latest()->take(8)->get() : collect();
        $notificationTypes = array_keys(array_filter(self::NOTIFICATION_PERMISSIONS, fn (string $permission) => $user->hasPermission($permission)));
        $notifications = $notificationTypes
            ? SystemNotification::where('user_id', $user->id)->whereIn('type', $notificationTypes)->whereNull('read_at')->latest()->take(5)->get()
            : collect();

        return view('admin.dashboard', compact('stats', 'access', 'attendanceTrend', 'recentReservations', 'activity', 'notifications', 'notificationTypes'));
    }

    public function readNotification(Request $request, SystemNotification $notification)
    {
        $permission = self::NOTIFICATION_PERMISSIONS[$notification->type] ?? null;
        abort_unless($notification->user_id === $request->user()->id && $permission && $request->user()->hasPermission($permission), 403);
        $notification->update(['read_at' => now()]);

        return back();
    }
}
