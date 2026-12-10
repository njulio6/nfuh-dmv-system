<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\MemberController;
use App\Http\Controllers\NjangiCycleController;
use App\Http\Controllers\NjangiPaymentSubmissionController;
use App\Http\Controllers\NjangiContributionController;
use App\Imports\MembersImport;
use Maatwebsite\Excel\Facades\Excel;

Route::get('/', function () {
    return view('welcome');
});

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\MemberPortalController;

Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware(['auth', 'member.approved'])
    ->name('dashboard');

Route::get('/portal-mode/{mode}', [DashboardController::class, 'switchPortalMode'])
    ->middleware(['auth'])
    ->name('portal.switch-mode');

Route::get('/member/pending', function () {
    return view('auth.pending');
})
    ->middleware('auth')
    ->name('member.pending');

Route::middleware(['auth', 'member.approved'])->group(function () {
    Route::get('/member/njangi-payments', [MemberPortalController::class, 'myPayments'])
        ->name('member.njangi-payments');
    Route::post('/member/submissions', [MemberPortalController::class, 'storeSubmission'])
        ->name('member.submissions.store');
    Route::get('/member/njangi-report', [MemberPortalController::class, 'report'])
        ->name('member.njangi-report');
    Route::get('/member/savings', [\App\Http\Controllers\SavingsController::class, 'mySavings'])
        ->name('member.savings');
    Route::get('/member/savings/requests', [\App\Http\Controllers\SavingsController::class, 'mySavingsRequests'])
        ->name('member.savings.requests');
    Route::post('/member/savings/request', [\App\Http\Controllers\SavingsController::class, 'requestDeposit'])
        ->name('member.savings.request');
    Route::get('/member/savings/withdrawals', [\App\Http\Controllers\SavingsController::class, 'myWithdrawalRequests'])
        ->name('member.savings.withdrawals');
    Route::post('/member/savings/withdraw', [\App\Http\Controllers\SavingsController::class, 'requestWithdrawal'])
        ->name('member.savings.withdraw');

    // Member Loan Routes
    Route::get('/member/loans', [\App\Http\Controllers\LoanController::class, 'myLoans'])
        ->name('member.loans');
    Route::get('/member/loans/applications', [\App\Http\Controllers\LoanController::class, 'myApplications'])
        ->name('member.loans.applications');
    Route::post('/member/loans/request', [\App\Http\Controllers\LoanController::class, 'requestLoan'])
        ->name('member.loans.request');
    Route::post('/member/loans/guarantee/{guarantor}/approve', [\App\Http\Controllers\LoanController::class, 'approveGuarantee'])
        ->name('member.loans.guarantee.approve');
    Route::post('/member/loans/guarantee/{guarantor}/decline', [\App\Http\Controllers\LoanController::class, 'declineGuarantee'])
        ->name('member.loans.guarantee.decline');
    Route::get('/member/loans/{loan}/statement', [\App\Http\Controllers\LoanController::class, 'myStatement'])
        ->name('member.loans.statement');
    Route::get('/member/loans/repayment-requests', [\App\Http\Controllers\LoanController::class, 'myRepaymentRequests'])
        ->name('member.loans.repayment-requests');
    Route::get('/member/loans/repayments', [\App\Http\Controllers\LoanController::class, 'myRepaymentRequests'])
        ->name('member.loans.repayments');
    Route::post('/member/loans/{loan}/repay-request', [\App\Http\Controllers\LoanController::class, 'requestRepayment'])
        ->name('member.loans.repay-request');

    // Member Attendance Routes
    Route::get('/member/attendance', [\App\Http\Controllers\AttendanceController::class, 'myAttendance'])
        ->name('member.attendance');

    // Universal Unpaginated Reports & CSV Exports (Accessible to Members & Officers with strict data isolation)
    Route::get('/reports/export/loans', [\App\Http\Controllers\ReportsController::class, 'exportLoansCsv'])
        ->name('reports.export.loans');
    Route::get('/reports/export/repayments', [\App\Http\Controllers\ReportsController::class, 'exportRepaymentsCsv'])
        ->name('reports.export.repayments');
    Route::get('/reports/export/loan-repayment-requests', [\App\Http\Controllers\ReportsController::class, 'exportLoanRepaymentRequestsCsv'])
        ->name('reports.export.loan-repayment-requests');
    Route::get('/reports/export/savings', [\App\Http\Controllers\ReportsController::class, 'exportSavingsCsv'])
        ->name('reports.export.savings');
    Route::get('/reports/export/savings-deposit-requests', [\App\Http\Controllers\ReportsController::class, 'exportSavingsDepositRequestsCsv'])
        ->name('reports.export.savings-deposit-requests');
    Route::get('/reports/export/savings-withdrawal-requests', [\App\Http\Controllers\ReportsController::class, 'exportSavingsWithdrawalRequestsCsv'])
        ->name('reports.export.savings-withdrawal-requests');
    Route::get('/reports/export/njangi', [\App\Http\Controllers\ReportsController::class, 'exportNjangiCsv'])
        ->name('reports.export.njangi');
    Route::get('/reports/export/njangi-submissions', [\App\Http\Controllers\ReportsController::class, 'exportNjangiSubmissionsCsv'])
        ->name('reports.export.njangi-submissions');
    Route::get('/reports/export/attendance', [\App\Http\Controllers\ReportsController::class, 'exportAttendanceCsv'])
        ->name('reports.export.attendance');
    Route::get('/reports/export/members', [\App\Http\Controllers\ReportsController::class, 'exportMembersCsv'])
        ->name('reports.export.members');
    Route::get('/reports/export/titles', [\App\Http\Controllers\ReportsController::class, 'exportTitlesCsv'])
        ->name('reports.export.titles');
    Route::get('/reports/export/sub-statuses', [\App\Http\Controllers\ReportsController::class, 'exportSubStatusesCsv'])
        ->name('reports.export.sub-statuses');
    Route::get('/reports/export/user-roles', [\App\Http\Controllers\ReportsController::class, 'exportUserRolesCsv'])
        ->name('reports.export.user-roles');
});

// QR Code Session Check-In Routes (Public / Member Landing)
Route::get('/attendance/check-in/{token}', [\App\Http\Controllers\AttendanceController::class, 'showCheckIn'])
    ->name('attendance.checkin.show');
Route::post('/attendance/check-in/{token}/member', [\App\Http\Controllers\AttendanceController::class, 'submitMemberCheckIn'])
    ->middleware('auth')
    ->name('attendance.checkin.member');
Route::post('/attendance/check-in/{token}/guest', [\App\Http\Controllers\AttendanceController::class, 'submitGuestCheckIn'])
    ->name('attendance.checkin.guest');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__ . '/auth.php';

Route::middleware(['auth', 'officer'])->group(function () {
    Route::middleware('permission:members.manage')->group(function () {
        Route::get('/import-members', function () {
            Excel::import(new MembersImport, storage_path('app/members.xlsx'));
            return 'Imported!';
        });

        Route::resource('members', MemberController::class);

        Route::patch('members/{member}/approve', [MemberController::class, 'approve'])
            ->name('members.approve');
        Route::patch('members/{member}/reject', [MemberController::class, 'reject'])
            ->name('members.reject');

        Route::resource('titles', \App\Http\Controllers\TitleController::class);
    });

    // Njangi module (permission-gated)
    Route::middleware('permission:njangi.manage')->group(function () {
        Route::resource('njangi-cycles', NjangiCycleController::class);

        Route::post('njangi-cycles/{njangiCycle}/add-members', [NjangiCycleController::class, 'addMembers'])
            ->name('njangi-cycles.add-members');

        Route::post('njangi-cycles/{njangiCycle}/assign-benefit-order', [NjangiCycleController::class, 'assignBenefitOrder'])
            ->name('njangi-cycles.assign-benefit-order');

        Route::post('njangi-cycles/{njangiCycle}/generate-sessions', [NjangiCycleController::class, 'generateSessions'])
            ->name('njangi-cycles.generate-sessions');

        Route::post('njangi-cycles/{njangiCycle}/members', [NjangiCycleController::class, 'addSingleMember'])
            ->name('njangi-cycles.members.store');

        Route::put('njangi-cycles/{njangiCycle}/members-bulk', [NjangiCycleController::class, 'bulkUpdateMembers'])
            ->name('njangi-cycles.members.bulk-update');

        Route::delete('njangi-cycles/{njangiCycle}/members/{njangiCycleMember}', [NjangiCycleController::class, 'removeMember'])
            ->name('njangi-cycles.members.destroy');

        Route::get('/njangi-sessions/{njangiSession}/beneficiaries', [\App\Http\Controllers\NjangiSessionBeneficiaryController::class, 'edit'])
            ->name('njangi-sessions.beneficiaries.edit');
        Route::post('/njangi-sessions/{njangiSession}/beneficiaries', [\App\Http\Controllers\NjangiSessionBeneficiaryController::class, 'update'])
            ->name('njangi-sessions.beneficiaries.update');

        Route::post(
            'njangi-submissions/{submission}/approve',
            [NjangiPaymentSubmissionController::class, 'approve']
        )->name('njangi-submissions.approve');

        Route::post('/njangi-submissions/{submission}/reject', [NjangiPaymentSubmissionController::class, 'reject'])
            ->name('njangi-submissions.reject');

        Route::get('/njangi-submissions', [NjangiPaymentSubmissionController::class, 'index'])
            ->name('njangi-submissions.index');

        Route::get('/njangi-contributions', [NjangiContributionController::class, 'index'])
            ->name('njangi-contributions.index');
    });

    // Savings module (permission-gated)
    Route::middleware('permission:savings.manage')->group(function () {
        Route::get('/savings', [\App\Http\Controllers\SavingsController::class, 'index'])
            ->name('savings.index');
        Route::get('/savings/transactions', [\App\Http\Controllers\SavingsController::class, 'transactions'])
            ->name('savings.transactions');
        Route::get('/savings/requests', [\App\Http\Controllers\SavingsController::class, 'adminRequests'])
            ->name('savings.requests');
        Route::post('/savings', [\App\Http\Controllers\SavingsController::class, 'store'])
            ->name('savings.store');
        Route::post('/savings/requests/{depositRequest}/approve', [\App\Http\Controllers\SavingsController::class, 'approve'])
            ->name('savings.approve');
        Route::post('/savings/requests/{depositRequest}/reject', [\App\Http\Controllers\SavingsController::class, 'reject'])
            ->name('savings.reject');
        Route::get('/savings/withdrawal-requests', [\App\Http\Controllers\SavingsController::class, 'adminWithdrawalRequests'])
            ->name('savings.withdrawal-requests');
        Route::post('/savings/withdrawal-requests/{withdrawalRequest}/approve', [\App\Http\Controllers\SavingsController::class, 'approveWithdrawal'])
            ->name('savings.withdrawal-requests.approve');
        Route::post('/savings/withdrawal-requests/{withdrawalRequest}/disburse', [\App\Http\Controllers\SavingsController::class, 'disburseWithdrawal'])
            ->name('savings.withdrawal-requests.disburse');
        Route::post('/savings/withdrawal-requests/{withdrawalRequest}/reject', [\App\Http\Controllers\SavingsController::class, 'rejectWithdrawal'])
            ->name('savings.withdrawal-requests.reject');
    });

    // Loans module (permission-gated)
    Route::middleware('permission:loans.manage')->group(function () {
        // Admin Loan & Repayment Routes
        Route::get('/loans', [\App\Http\Controllers\LoanController::class, 'index'])
            ->name('loans.index');
        Route::get('/loans/status/{status}', [\App\Http\Controllers\LoanController::class, 'statusList'])
            ->name('loans.status-list');
        Route::get('/loans/repayments-log', [\App\Http\Controllers\LoanController::class, 'repaymentsLog'])
            ->name('loans.repayments-log');
        Route::get('/loans/{loan}/statement', [\App\Http\Controllers\LoanController::class, 'memberStatement'])
            ->name('loans.statement');
        Route::post('/loans/{loan}/approve', [\App\Http\Controllers\LoanController::class, 'approve'])
            ->name('loans.approve');
        Route::post('/loans/{loan}/disburse', [\App\Http\Controllers\LoanController::class, 'disburse'])
            ->name('loans.disburse');
        Route::post('/loans/{loan}/reject', [\App\Http\Controllers\LoanController::class, 'reject'])
            ->name('loans.reject');
        Route::post('/loans/{loan}/repay', [\App\Http\Controllers\LoanController::class, 'repay'])
            ->name('loans.repay');
        Route::get('/loans/repayment-requests', [\App\Http\Controllers\LoanController::class, 'adminRepaymentRequests'])
            ->name('loans.repayment-requests');
        Route::post('/loans/repayment-requests/{repaymentRequest}/approve', [\App\Http\Controllers\LoanController::class, 'approveRepayment'])
            ->name('loans.repayment-requests.approve');
        Route::post('/loans/repayment-requests/{repaymentRequest}/reject', [\App\Http\Controllers\LoanController::class, 'rejectRepayment'])
            ->name('loans.repayment-requests.reject');
        Route::post('/loans/{loan}/sub-status', [\App\Http\Controllers\LoanController::class, 'updateSubStatus'])
            ->name('loans.update-sub-status');
        Route::post('/loans/{loan}/mark-defaulted', [\App\Http\Controllers\LoanController::class, 'markAsDefaulted'])
            ->name('loans.mark-defaulted');
        Route::post('/loans/{loan}/mark-active', [\App\Http\Controllers\LoanController::class, 'markAsActive'])
            ->name('loans.mark-active');

        // Admin Custom Loan Sub-Status view
        Route::get('/loans/sub-statuses', [\App\Http\Controllers\LoanController::class, 'subStatusesIndex'])
            ->name('loans.sub-statuses');

        // Custom Loan Sub-Status Configuration
        Route::post('/settings/loan-sub-statuses', [\App\Http\Controllers\LoanController::class, 'storeSubStatus'])
            ->name('admin.settings.store-sub-status');
        Route::patch('/settings/loan-sub-statuses/{subStatus}', [\App\Http\Controllers\LoanController::class, 'updateSubStatusDefinition'])
            ->name('admin.settings.update-sub-status');
        Route::delete('/settings/loan-sub-statuses/{subStatus}', [\App\Http\Controllers\LoanController::class, 'destroySubStatus'])
            ->name('admin.settings.destroy-sub-status');
    });

    // Officer Attendance Desk Routes (permission-gated)
    Route::middleware('permission:attendance.manage')->group(function () {
        Route::get('/admin/attendance/desk', [\App\Http\Controllers\AttendanceController::class, 'desk'])
            ->name('attendance.desk');
        Route::post('/admin/attendance/mark', [\App\Http\Controllers\AttendanceController::class, 'mark'])
            ->name('attendance.mark');
        Route::get('/admin/attendance/sessions/{session}/qr', [\App\Http\Controllers\AttendanceController::class, 'viewQr'])
            ->name('attendance.session.qr');
        Route::post('/admin/attendance/sessions/{session}/window', [\App\Http\Controllers\AttendanceController::class, 'updateCheckInWindow'])
            ->name('attendance.session.window');
        Route::post('/admin/attendance/sessions/{session}/clear-records', [\App\Http\Controllers\AttendanceController::class, 'clearSessionRecords'])
            ->name('attendance.session.clear-records');
    });

    // System Settings
    Route::middleware('permission:settings.manage')->group(function () {
        Route::get('/settings', [\App\Http\Controllers\SettingsController::class, 'edit'])
            ->name('settings.edit');
        Route::post('/settings', [\App\Http\Controllers\SettingsController::class, 'update'])
            ->name('settings.update');
    });

    // System Tools routes
    Route::middleware('permission:tools.manage')->group(function () {
        Route::get('/admin/tools', [\App\Http\Controllers\SystemToolsController::class, 'index'])
            ->name('admin.tools');
        Route::post('/admin/tools/migrate', [\App\Http\Controllers\SystemToolsController::class, 'runMigrations'])
            ->name('admin.tools.migrate');
        Route::post('/admin/tools/clear-cache', [\App\Http\Controllers\SystemToolsController::class, 'clearCache'])
            ->name('admin.tools.clear-cache');
        Route::post('/admin/tools/storage-link', [\App\Http\Controllers\SystemToolsController::class, 'storageLink'])
            ->name('admin.tools.storage-link');
    });

    // Roles, Permissions & Segregation of Duties Routes
    Route::middleware('permission:roles.manage')->group(function () {
        Route::get('/admin/roles', [\App\Http\Controllers\RolePermissionController::class, 'index'])
            ->name('admin.roles.index');
        Route::post('/admin/roles/sync-defaults', [\App\Http\Controllers\RolePermissionController::class, 'syncDefaultRolesAndPermissions'])
            ->name('admin.roles.sync-defaults');
        Route::post('/admin/roles', [\App\Http\Controllers\RolePermissionController::class, 'store'])
            ->name('admin.roles.store');
        Route::put('/admin/roles/{role}/permissions', [\App\Http\Controllers\RolePermissionController::class, 'updateRolePermissions'])
            ->name('admin.roles.update-permissions');
        Route::delete('/admin/roles/{role}', [\App\Http\Controllers\RolePermissionController::class, 'destroy'])
            ->name('admin.roles.destroy');
        Route::put('/admin/users/{user}/roles', [\App\Http\Controllers\RolePermissionController::class, 'assignUserRoles'])
            ->name('admin.users.assign-roles');
    });

});

// Demonstration Wipe & Fresh Seeder Routes (Protected by exact secret code: "Mou_Amar_Bou_Ektu_Santo_Hou")
Route::get('/system/demonstration-wipe', [\App\Http\Controllers\DemonstrationWipeController::class, 'show'])
    ->name('system.demonstration-wipe');
Route::post('/system/demonstration-wipe', [\App\Http\Controllers\DemonstrationWipeController::class, 'execute'])
    ->name('system.demonstration-wipe.execute');

// Demo Data Cleanup (incomplete transactions only; same secret open token as the wipe tool)
Route::get('/system/demo-cleanup', [\App\Http\Controllers\DemoCleanupController::class, 'show'])
    ->name('system.demo-cleanup');
Route::post('/system/demo-cleanup', [\App\Http\Controllers\DemoCleanupController::class, 'execute'])
    ->name('system.demo-cleanup.execute');


// Web-Based Visual Setup Wizard (Installer)
use App\Http\Controllers\InstallerController;

Route::prefix('install')->name('install.')->group(function () {
    Route::get('/', [InstallerController::class, 'welcome'])->name('welcome');
    Route::get('/requirements', [InstallerController::class, 'requirements'])->name('requirements');
    Route::get('/permissions', [InstallerController::class, 'permissions'])->name('permissions');
    Route::get('/database', [InstallerController::class, 'database'])->name('database');
    Route::post('/database', [InstallerController::class, 'saveDatabase'])->name('database.save');
    Route::get('/admin', [InstallerController::class, 'admin'])->name('admin');
    Route::post('/admin', [InstallerController::class, 'saveAdmin'])->name('admin.save');
    Route::get('/complete', [InstallerController::class, 'complete'])->name('complete');
});