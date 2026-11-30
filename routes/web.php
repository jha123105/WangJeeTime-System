<?php

use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\ArchiveController;
use App\Http\Controllers\Admin\AttendanceController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\EmployeeController;
use App\Http\Controllers\Admin\ReportController;
use App\Http\Controllers\Admin\ScheduleController;
use App\Http\Controllers\AuthController;
use Illuminate\Support\Facades\Route;


Route::get('/', fn () => redirect()->route('login'));

// Authentication Routes
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.post');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');
Route::get('/forgot-password', [AuthController::class, 'showForgotPassword'])->name('password.request');

// Admin Routes (RBAC Protected)
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {

    // Module 1 / 5: Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    // Module 2: Employees
    Route::get('/employees', [EmployeeController::class, 'index'])->name('employees.index');
    Route::post('/employees', [EmployeeController::class, 'store'])->name('employees.store');
    Route::put('/employees/{employee}', [EmployeeController::class, 'update'])->name('employees.update');
    Route::delete('/employees/{employee}/archive', [EmployeeController::class, 'archive'])->name('employees.archive');
    Route::get('/employees/{employee}/id-card', [EmployeeController::class, 'printIdCard'])->name('employees.id-card');

 // Module 3: Schedules
    Route::get('/schedules', [ScheduleController::class, 'index'])->name('schedules');
    Route::post('/schedules', [ScheduleController::class, 'store'])->name('schedules.store');
    Route::post('/schedules/copy', [ScheduleController::class, 'copy'])->name('schedules.copy');
    Route::delete('/schedules/{schedule}', [ScheduleController::class, 'destroy'])->name('schedules.destroy');

    // Module 4: Attendance (Admin-Only Scanner, PIN Backup & Live Log)
    Route::get('/attendance', [AttendanceController::class, 'index'])->name('attendance');
    Route::post('/attendance/log', [AttendanceController::class, 'log'])->name('attendance.log');

    // Module 5: Reports & Exports
    Route::get('/reports', [ReportController::class, 'index'])->name('reports');
    Route::get('/reports/export/csv', [ReportController::class, 'exportCsv'])->name('reports.export.csv');
    Route::get('/reports/export/pdf', [ReportController::class, 'exportPdf'])->name('reports.export.pdf');

    // Remaining Placeholders (Safe redirects until built)
    Route::get('/archives', fn () => redirect()->route('admin.dashboard'))->name('archives');
    Route::get('/settings', fn () => redirect()->route('admin.dashboard'))->name('settings');

    // Module 6: Archives (Restore & Permanent Delete)
    Route::get('/archives', [ArchiveController::class, 'index'])->name('archives');
    Route::post('/archives/{id}/restore', [ArchiveController::class, 'restore'])->name('archives.restore');
    Route::delete('/archives/{id}/force-delete', [ArchiveController::class, 'forceDelete'])->name('archives.force-delete');

    // Module 7: Settings
    Route::get('/settings', [SettingController::class, 'index'])->name('settings');
    Route::post('/settings/system', [SettingController::class, 'updateSystem'])->name('settings.system');
    Route::post('/settings/profile', [SettingController::class, 'updateProfile'])->name('settings.profile');
    Route::post('/settings/password', [SettingController::class, 'updatePassword'])->name('settings.password');
});


// Employee Portal Routes (RBAC Protected — Survey Q2: Total Hours Worked Week/Month)
Route::middleware(['auth', 'role:employee'])->prefix('employee')->name('employee.')->group(function () {
    Route::get('/dashboard', [EmployeePortalController::class, 'index'])->name('dashboard');
    Route::get('/schedule', [EmployeePortalController::class, 'index'])->name('schedule');
    Route::get('/attendance', [EmployeePortalController::class, 'index'])->name('attendance');
});