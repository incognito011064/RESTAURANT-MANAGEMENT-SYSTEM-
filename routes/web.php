<?php

use App\Http\Controllers\Admin\ActivityLogController;
use App\Http\Controllers\Admin\AttendanceController as AdminAttendanceController;
use App\Http\Controllers\Admin\CmsController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\EmployeeController as AdminEmployeeController;
use App\Http\Controllers\Admin\MenuController as AdminMenuController;
use App\Http\Controllers\Admin\MediaController;
use App\Http\Controllers\Admin\OfferController as AdminOfferController;
use App\Http\Controllers\Admin\PayrollController as AdminPayrollController;
use App\Http\Controllers\Admin\ReportsController;
use App\Http\Controllers\Admin\ReservationController as AdminReservationController;
use App\Http\Controllers\Admin\ReviewController as AdminReviewController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\TeamController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\AttendanceController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\MenuController;
use App\Http\Controllers\ReservationController;
use App\Http\Controllers\ReviewController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/menu', [MenuController::class, 'index'])->name('menu.index');
Route::get('/menu/item/{item:slug}', [MenuController::class, 'show'])->name('menu.item');
Route::get('/reserve', [ReservationController::class, 'create'])->name('reservations.create');
Route::post('/reserve', [ReservationController::class, 'store'])->middleware('throttle:10,1')->name('reservations.store');
Route::post('/reviews', [ReviewController::class, 'store'])->middleware('throttle:5,10')->name('reviews.store');
Route::get('/attendance/scan/{token?}', [AttendanceController::class, 'scan'])->name('attendance.scan');
Route::post('/attendance/record', [AttendanceController::class, 'record'])->middleware('throttle:10,1')->name('attendance.record');

Route::middleware('guest')->group(function () {
    Route::get('/admin/login', [AuthController::class, 'showAdminLogin'])->name('admin.login');
    Route::post('/admin/login', [AuthController::class, 'login'])->middleware('throttle:login')->name('admin.login.store');
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login')->name('login.store');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:5,10')->name('register.store');
});
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('/account/password', [AuthController::class, 'editPassword'])->name('admin.account.password.edit');
    Route::put('/account/password', [AuthController::class, 'updatePassword'])->middleware('throttle:5,1')->name('admin.account.password.update');
});

Route::prefix('admin')->name('admin.')->middleware(['auth', 'permission:dashboard.view', 'password.changed'])->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::post('/notifications/{notification}/read', [DashboardController::class, 'readNotification'])->name('notifications.read');

    Route::middleware('permission:users.manage')->group(function () {
        Route::get('/users', [AdminUserController::class, 'index'])->name('users.index');
        Route::post('/users', [AdminUserController::class, 'store'])->name('users.store');
        Route::patch('/users/{user}', [AdminUserController::class, 'update'])->name('users.update');
        Route::post('/users/{user}/reset-password', [AdminUserController::class, 'resetPassword'])->name('users.reset-password');
        Route::delete('/users/{user}', [AdminUserController::class, 'destroy'])->name('users.destroy');
    });

    Route::middleware('permission:employees.manage')->group(function () {
        Route::get('/employees', [AdminEmployeeController::class, 'index'])->name('employees.index');
        Route::get('/employees/create', [AdminEmployeeController::class, 'create'])->name('employees.create');
        Route::post('/employees', [AdminEmployeeController::class, 'store'])->name('employees.store');
        Route::get('/employees/{employee}/qr', [AdminEmployeeController::class, 'qr'])->name('employees.qr');
        Route::get('/employees/{employee}/qr/download', [AdminEmployeeController::class, 'downloadQr'])->name('employees.qr.download');
        Route::get('/employees/{employee}/print', [AdminEmployeeController::class, 'printBadge'])->name('employees.print');
        Route::post('/employees/{employee}/qr/regenerate', [AdminEmployeeController::class, 'regenerateQr'])->name('employees.qr.regenerate');
        Route::post('/employees/{employee}/allowances', [AdminEmployeeController::class, 'allowanceStore'])->name('employees.allowances.store');
        Route::post('/employees/{employee}/deductions', [AdminEmployeeController::class, 'deductionStore'])->name('employees.deductions.store');
        Route::delete('/allowances/{allowance}', [AdminEmployeeController::class, 'allowanceDestroy'])->name('employees.allowances.destroy');
        Route::delete('/deductions/{deduction}', [AdminEmployeeController::class, 'deductionDestroy'])->name('employees.deductions.destroy');
        Route::get('/employees/{employee}', [AdminEmployeeController::class, 'show'])->name('employees.show');
        Route::get('/employees/{employee}/edit', [AdminEmployeeController::class, 'edit'])->name('employees.edit');
        Route::put('/employees/{employee}', [AdminEmployeeController::class, 'update'])->name('employees.update');
        Route::delete('/employees/{employee}', [AdminEmployeeController::class, 'destroy'])->name('employees.destroy');
    });

    Route::middleware('permission:attendance.manage')->group(function () {
        Route::get('/attendance', [AdminAttendanceController::class, 'index'])->name('attendance.index');
        Route::post('/attendance', [AdminAttendanceController::class, 'store'])->name('attendance.store');
        Route::put('/attendance/settings', [AdminAttendanceController::class, 'settings'])->name('attendance.settings');
    });

    Route::middleware('permission:payroll.manage')->group(function () {
        Route::get('/payroll', [AdminPayrollController::class, 'index'])->name('payroll.index');
        Route::post('/payroll/generate', [AdminPayrollController::class, 'generate'])->name('payroll.generate');
        Route::get('/payroll/{period}', [AdminPayrollController::class, 'show'])->name('payroll.show');
        Route::post('/payroll/{period}/approve', [AdminPayrollController::class, 'approve'])->name('payroll.approve');
        Route::patch('/payroll-records/{payroll}', [AdminPayrollController::class, 'updateItem'])->name('payroll.update-item');
        Route::get('/payroll-records/{payroll}/payslip', [AdminPayrollController::class, 'payslip'])->name('payroll.payslip');
    });

    Route::middleware('permission:reservations.manage')->group(function () {
        Route::get('/reservations', [AdminReservationController::class, 'index'])->name('reservations.index');
        Route::patch('/reservations/{reservation}', [AdminReservationController::class, 'update'])->name('reservations.update');
    });

    Route::middleware('permission:menu.manage')->group(function () {
        Route::get('/menu', [AdminMenuController::class, 'index'])->name('menu.index');
        Route::get('/menu/create', [AdminMenuController::class, 'create'])->name('menu.create');
        Route::post('/menu', [AdminMenuController::class, 'store'])->name('menu.store');
        Route::get('/menu/{menu_item}/edit', [AdminMenuController::class, 'edit'])->name('menu.edit');
        Route::put('/menu/{menu_item}', [AdminMenuController::class, 'update'])->name('menu.update');
        Route::delete('/menu/{menu_item}', [AdminMenuController::class, 'destroy'])->name('menu.destroy');
        Route::get('/categories', [AdminMenuController::class, 'categories'])->name('menu.categories');
        Route::post('/categories', [AdminMenuController::class, 'categoryStore'])->name('menu.categories.store');
        Route::get('/categories/{category}/edit', [AdminMenuController::class, 'categoryEdit'])->name('menu.categories.edit');
        Route::put('/categories/{category}', [AdminMenuController::class, 'categoryUpdate'])->name('menu.categories.update');
        Route::delete('/categories/{category}', [AdminMenuController::class, 'categoryDestroy'])->name('menu.categories.destroy');
    });

    Route::middleware('permission:offers.manage')->group(function () {
        Route::get('/offers', [AdminOfferController::class, 'index'])->name('offers.index');
        Route::get('/offers/create', [AdminOfferController::class, 'create'])->name('offers.create');
        Route::post('/offers', [AdminOfferController::class, 'store'])->name('offers.store');
        Route::get('/offers/{offer}/edit', [AdminOfferController::class, 'edit'])->name('offers.edit');
        Route::put('/offers/{offer}', [AdminOfferController::class, 'update'])->name('offers.update');
        Route::delete('/offers/{offer}', [AdminOfferController::class, 'destroy'])->name('offers.destroy');
    });

    Route::middleware('permission:reviews.manage')->group(function () {
        Route::get('/reviews', [AdminReviewController::class, 'index'])->name('reviews.index');
        Route::patch('/reviews/{review}', [AdminReviewController::class, 'update'])->name('reviews.update');
        Route::post('/reviews/{review}/reply', [AdminReviewController::class, 'reply'])->name('reviews.reply');
        Route::delete('/reviews/{review}', [AdminReviewController::class, 'destroy'])->name('reviews.destroy');
    });

    Route::middleware('permission:chefs.manage')->group(function () {
        Route::get('/chefs', [TeamController::class, 'chefs'])->name('chefs.index');
        Route::post('/chefs', [TeamController::class, 'chefStore'])->name('chefs.store');
        Route::put('/chefs/{chef}', [TeamController::class, 'chefUpdate'])->name('chefs.update');
        Route::delete('/chefs/{chef}', [TeamController::class, 'chefDestroy'])->name('chefs.destroy');
    });
    Route::middleware('permission:gallery.manage')->group(function () {
        Route::get('/gallery', [TeamController::class, 'gallery'])->name('gallery.index');
        Route::post('/gallery', [TeamController::class, 'galleryStore'])->name('gallery.store');
        Route::put('/gallery/{gallery}', [TeamController::class, 'galleryUpdate'])->name('gallery.update');
        Route::delete('/gallery/{gallery}', [TeamController::class, 'galleryDestroy'])->name('gallery.destroy');
    });

    Route::middleware('permission:website.manage')->group(function () {
        Route::get('/website', [CmsController::class, 'index'])->name('cms.index');
        Route::put('/website', [CmsController::class, 'update'])->name('cms.update');
        Route::post('/website/social-links', [CmsController::class, 'socialStore'])->name('cms.social.store');
        Route::delete('/website/social-links/{social_link}', [CmsController::class, 'socialDestroy'])->name('cms.social.destroy');
    });
    Route::middleware('permission:media.manage')->group(function () {
        Route::get('/media', [MediaController::class, 'index'])->name('media.index');
        Route::post('/media', [MediaController::class, 'store'])->name('media.store');
        Route::patch('/media/{media}', [MediaController::class, 'update'])->name('media.update');
        Route::delete('/media/{media}', [MediaController::class, 'destroy'])->name('media.destroy');
    });
    Route::middleware('permission:reports.view')->group(function () {
        Route::get('/reports', [ReportsController::class, 'index'])->name('reports.index');
        Route::get('/reports/attendance.csv', [ReportsController::class, 'attendanceCsv'])->name('reports.attendance.csv');
        Route::get('/reports/payroll.csv', [ReportsController::class, 'payrollCsv'])->name('reports.payroll.csv');
    });
    Route::middleware('permission:roles.manage')->group(function () {
        Route::get('/roles', [RoleController::class, 'index'])->name('roles.index');
        Route::post('/roles', [RoleController::class, 'store'])->name('roles.store');
        Route::put('/roles/{role}', [RoleController::class, 'update'])->name('roles.update');
        Route::delete('/roles/{role}', [RoleController::class, 'destroy'])->name('roles.destroy');
    });
    Route::middleware('permission:permissions.manage')->group(function () {
        Route::post('/permissions', [RoleController::class, 'permissionStore'])->name('permissions.store');
    });
    Route::middleware('permission:settings.manage')->group(function () {
        Route::get('/settings', [CmsController::class, 'index'])->name('settings.index');
    });
    Route::middleware('permission:reports.view')->group(function () {
        Route::get('/activity-logs', [ActivityLogController::class, 'index'])->name('activity.index');
    });
});

Route::get('/sitemap.xml', function () {
    return response()->view('public.sitemap')->header('Content-Type', 'application/xml');
})->name('sitemap');
