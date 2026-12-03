<?php

use App\Http\Controllers\Admin\AttendanceController;
use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\EmployeeController;
use App\Http\Controllers\Admin\PayrollController;
use App\Http\Controllers\Admin\ProfileController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\ShiftController;
use Illuminate\Support\Facades\Route;

use Illuminate\Support\Facades\Auth;

/*
|--------------------------------------------------------------------------
| Web Routes - Attendance & Automated Payroll System (Altahdir)
|--------------------------------------------------------------------------
*/

// Root redirect to Admin
Route::get('/', function () {
    if (Auth::check() && Auth::user()->isAdmin()) {
        return redirect()->route('admin.dashboard');
    }
    return redirect()->route('admin.login');
});

// Standard Login Route (Used by default auth middleware)
Route::get('/login', [AuthController::class, 'showLoginForm'])->name('login');

// Admin Authentication Routes
Route::prefix('admin')->group(function () {
    Route::get('/login', [AuthController::class, 'showLoginForm'])->name('admin.login');
    Route::post('/login', [AuthController::class, 'login'])->name('admin.login.submit');
    Route::post('/logout', [AuthController::class, 'logout'])->name('admin.logout');
});

// Protected Admin Portal Routes
Route::prefix('admin')->middleware(['auth', 'admin'])->group(function () {
    // Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('admin.dashboard');

    // Shifts & Live Attendance Control
    Route::get('/shifts', [ShiftController::class, 'index'])->name('admin.shifts.index');
    Route::get('/shifts/create', [ShiftController::class, 'create'])->name('admin.shifts.create');
    Route::post('/shifts', [ShiftController::class, 'store'])->name('admin.shifts.store');
    Route::get('/shifts/{shift}/edit', [ShiftController::class, 'edit'])->name('admin.shifts.edit');
    Route::put('/shifts/{shift}', [ShiftController::class, 'update'])->name('admin.shifts.update');
    Route::delete('/shifts/{shift}', [ShiftController::class, 'destroy'])->name('admin.shifts.destroy');
    Route::post('/shifts/{shift}/toggle', [ShiftController::class, 'toggle'])->name('admin.shifts.toggle');

    // Employees Management, Device Unbinding, Status & Deletion
    Route::get('/employees', [EmployeeController::class, 'index'])->name('admin.employees.index');
    Route::get('/employees/create', [EmployeeController::class, 'create'])->name('admin.employees.create');
    Route::post('/employees', [EmployeeController::class, 'store'])->name('admin.employees.store');
    Route::get('/employees/{employee}/edit', [EmployeeController::class, 'edit'])->name('admin.employees.edit');
    Route::put('/employees/{employee}', [EmployeeController::class, 'update'])->name('admin.employees.update');
    Route::delete('/employees/{employee}', [EmployeeController::class, 'destroy'])->name('admin.employees.destroy');
    Route::post('/employees/{employee}/toggle-status', [EmployeeController::class, 'toggleStatus'])->name('admin.employees.toggle-status');
    Route::post('/employees/{employee}/reset-device', [EmployeeController::class, 'resetDevice'])->name('admin.employees.reset-device');
    Route::post('/employees/{employee}/toggle-lock', [EmployeeController::class, 'toggleDeviceLock'])->name('admin.employees.toggle-lock');

    // Attendance Records & Real-Time Tracking + Manual Admin Attendance
    Route::get('/attendances', [AttendanceController::class, 'index'])->name('admin.attendances.index');
    Route::post('/attendances/manual-store', [AttendanceController::class, 'storeManual'])->name('admin.attendances.manual-store');
    Route::post('/attendances/{attendance}/manual-checkout', [AttendanceController::class, 'manualCheckOut'])->name('admin.attendances.manual-checkout');
    Route::put('/attendances/{attendance}/manual-update', [AttendanceController::class, 'updateManual'])->name('admin.attendances.manual-update');
    Route::delete('/attendances/{attendance}', [AttendanceController::class, 'destroy'])->name('admin.attendances.destroy');

    // Comprehensive Reports, Excel & PDF Export
    Route::get('/reports', [ReportController::class, 'index'])->name('admin.reports.index');
    Route::get('/reports/export', [ReportController::class, 'exportExcel'])->name('admin.reports.export');
    Route::get('/reports/pdf', [ReportController::class, 'exportPdf'])->name('admin.reports.pdf');
    Route::get('/reports/preview-pdf', [ReportController::class, 'previewPdf'])->name('admin.reports.preview-pdf');

    // New: Monthly Final Summary Report (Total Hours vs Target & Payable Salary)
    Route::get('/reports/monthly-summary', [ReportController::class, 'monthlySummary'])->name('admin.reports.monthly-summary');
    Route::get('/reports/monthly-summary/export', [ReportController::class, 'exportMonthlySummaryExcel'])->name('admin.reports.monthly-summary.export');
    Route::get('/reports/monthly-summary/pdf', [ReportController::class, 'exportMonthlySummaryPdf'])->name('admin.reports.monthly-summary.pdf');

    // New: Detailed Employee Events & Hours Audit Report
    Route::get('/reports/employee/{employee}/detailed', [ReportController::class, 'employeeDetailed'])->name('admin.reports.employee-detailed');
    Route::get('/reports/employee/{employee}/detailed/export', [ReportController::class, 'exportEmployeeDetailedExcel'])->name('admin.reports.employee-detailed.export');
    Route::get('/reports/employee/{employee}/detailed/pdf', [ReportController::class, 'exportEmployeeDetailedPdf'])->name('admin.reports.employee-detailed.pdf');

    // Payroll Calculation & Disbursements
    Route::get('/payrolls', [PayrollController::class, 'index'])->name('admin.payrolls.index');
    Route::post('/payrolls/generate', [PayrollController::class, 'generate'])->name('admin.payrolls.generate');
    Route::post('/payrolls/{payroll}/approve', [PayrollController::class, 'approve'])->name('admin.payrolls.approve');
    Route::post('/payrolls/{payroll}/mark-paid', [PayrollController::class, 'markAsPaid'])->name('admin.payrolls.mark-paid');

    // Admin Profile & Security Settings
    Route::get('/profile', [ProfileController::class, 'edit'])->name('admin.profile.edit');
    Route::put('/profile/update', [ProfileController::class, 'updateProfile'])->name('admin.profile.update');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('admin.profile.password');
});
