<?php

use App\Http\Controllers\Admin\AttendanceController as AdminAttendanceController;
use App\Http\Controllers\Admin\AuditLogController as AdminAuditLogController;
use App\Http\Controllers\Admin\DepartmentController as AdminDepartmentController;
use App\Http\Controllers\Admin\HolidayController as AdminHolidayController;
use App\Http\Controllers\Admin\LeaveCreditController as AdminLeaveCreditController;
use App\Http\Controllers\Admin\CertificateRequestReviewController as AdminCertificateRequestReviewController;
use App\Http\Controllers\Admin\LeaveRequestReviewController as AdminLeaveRequestReviewController;
use App\Http\Controllers\Admin\RoleController as AdminRoleController;
use App\Http\Controllers\Admin\TeamController as AdminTeamController;
use App\Http\Controllers\Admin\UserController as AdminUserController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Manager\CertificateRequestReviewController as ManagerCertificateRequestReviewController;
use App\Http\Controllers\Manager\LeaveRequestReviewController as ManagerLeaveRequestReviewController;
use App\Http\Controllers\Manager\TeamMemberController as ManagerTeamMemberController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\UserAttendanceController;
use App\Http\Controllers\UserCertificateRequestController;
use App\Http\Controllers\UserLeaveRequestController;
use App\Http\Controllers\Finance\PayrollController as FinancePayrollController;
use App\Http\Controllers\Finance\PayrollCutoffController as FinancePayrollCutoffController;
use App\Http\Controllers\Finance\PayrollDeductionController as FinancePayrollDeductionController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/dashboard', DashboardController::class)->middleware(['auth', 'verified'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::prefix('admin')
        ->name('admin.')
        ->group(function () {
            // Super Admin only
            Route::middleware('role:Super Admin')->group(function () {
                Route::resource('teams', AdminTeamController::class)->except('show');
                Route::resource('roles', AdminRoleController::class)->except('show');
                Route::get('attendance', [AdminAttendanceController::class, 'index'])->name('attendance.index');
                Route::get('users/{user}/attendance', [AdminAttendanceController::class, 'user'])->name('users.attendance');
            });

            // Audit logs: Super Admin sees all, Admin sees their team logs
            Route::middleware('role:Admin|Super Admin')->group(function () {
                Route::get('logs', [AdminAuditLogController::class, 'index'])->name('logs.index');
                Route::get('leave-credits', [AdminLeaveCreditController::class, 'index'])->name('leave-credits.index');
                Route::post('leave-credits', [AdminLeaveCreditController::class, 'store'])->name('leave-credits.store');
                Route::resource('holidays', AdminHolidayController::class)->only(['index', 'store', 'update', 'destroy']);
            });

            // User + Department management: Admin can manage users & departments in their team
            Route::middleware('feature:user-management')->group(function () {
                Route::resource('users', AdminUserController::class)->except('show');
                Route::resource('departments', AdminDepartmentController::class)->except('show');
            });

            // Admin approves Manager leave and certificate requests
            Route::middleware(['role:Admin|Super Admin', 'feature:request-approvals'])->group(function () {
                Route::get('leave-requests', [AdminLeaveRequestReviewController::class, 'index'])->name('leave-requests.index');
                Route::patch('leave-requests/{leaveRequest}', [AdminLeaveRequestReviewController::class, 'update'])->name('leave-requests.update');
                Route::get('certificate-requests', [AdminCertificateRequestReviewController::class, 'index'])->name('certificate-requests.index');
                Route::patch('certificate-requests/{certificateRequest}', [AdminCertificateRequestReviewController::class, 'update'])->name('certificate-requests.update');
            });
        });

    Route::prefix('manager')
        ->name('manager.')
        ->group(function () {
            Route::middleware('role:Manager')->group(function () {
                // Managers add/manage their department members
                Route::middleware('feature:team-management')->group(function () {
                    Route::resource('team-members', ManagerTeamMemberController::class)
                        ->parameters(['team-members' => 'teamMember'])
                        ->except('show');
                });

                Route::middleware('feature:team-attendance-reports')->group(function () {
                    // Manager sees logs for their department/team only
                    Route::get('logs', [AdminAuditLogController::class, 'index'])->name('logs.index');
                });

                // Manager approves User leave requests
                Route::middleware('feature:request-approvals')->group(function () {
                    Route::get('leave-requests', [ManagerLeaveRequestReviewController::class, 'index'])->name('leave-requests.index');
                    Route::patch('leave-requests/{leaveRequest}', [ManagerLeaveRequestReviewController::class, 'update'])->name('leave-requests.update');
                    Route::get('certificate-requests', [ManagerCertificateRequestReviewController::class, 'index'])->name('certificate-requests.index');
                    Route::patch('certificate-requests/{certificateRequest}', [ManagerCertificateRequestReviewController::class, 'update'])->name('certificate-requests.update');
                });
            });

            Route::middleware(['role:Admin|Manager', 'feature:team-attendance-reports'])->group(function () {
                Route::get('attendance-report', [ManagerTeamMemberController::class, 'attendanceReport'])->name('attendance-report');
            });
        });

    Route::middleware('feature:clock-in-out')->group(function () {
        Route::post('/clock-in', [UserAttendanceController::class, 'clockIn'])->name('clock-in');
        Route::post('/clock-out', [UserAttendanceController::class, 'clockOut'])->name('clock-out');
    });

    Route::middleware('feature:attendance-reports')->group(function () {
        Route::get('/attendance-report', [UserAttendanceController::class, 'report'])->name('attendance-report');
    });

    // Users AND Managers file their own leave (approved by different roles)
    Route::middleware('feature:leave-filing')->group(function () {
        Route::get('/leave-requests', [UserLeaveRequestController::class, 'index'])->name('leave-requests.index');
        Route::post('/leave-requests', [UserLeaveRequestController::class, 'store'])->name('leave-requests.store');
    });

    Route::middleware('feature:certificate-requests')->group(function () {
        Route::get('/certificate-requests', [UserCertificateRequestController::class, 'index'])->name('certificate-requests.index');
        Route::post('/certificate-requests', [UserCertificateRequestController::class, 'store'])->name('certificate-requests.store');
        Route::get('/certificate-requests/{certificateRequest}/download', [UserCertificateRequestController::class, 'download'])->name('certificate-requests.download');
    });

    Route::prefix('finance')
        ->name('finance.')
        ->middleware(['role:Finance|Super Admin', 'feature:payroll-management'])
        ->group(function () {
            Route::get('payroll', [FinancePayrollController::class, 'index'])->name('payroll.index');
            Route::post('payroll/generate', [FinancePayrollController::class, 'generate'])->name('payroll.generate');
            Route::get('payroll/export', [FinancePayrollController::class, 'export'])->name('payroll.export');
            Route::get('payroll/records/export', [FinancePayrollController::class, 'exportRecords'])->name('payroll.records.export');

            Route::get('payroll/cutoffs', [FinancePayrollCutoffController::class, 'index'])->name('payroll.cutoffs.index');
            Route::post('payroll/cutoffs', [FinancePayrollCutoffController::class, 'store'])->name('payroll.cutoffs.store');
            Route::delete('payroll/cutoffs/{payrollCutoff}', [FinancePayrollCutoffController::class, 'destroy'])->name('payroll.cutoffs.destroy');

            Route::get('payroll/deductions', [FinancePayrollDeductionController::class, 'index'])->name('payroll.deductions.index');
            Route::post('payroll/deductions', [FinancePayrollDeductionController::class, 'store'])->name('payroll.deductions.store');
            Route::delete('payroll/deductions/{payrollDeduction}', [FinancePayrollDeductionController::class, 'destroy'])->name('payroll.deductions.destroy');
        });

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/auth.php';
