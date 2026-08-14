<?php

use App\Http\Controllers\ApprovalController;
use App\Http\Controllers\AuditController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BudgetImportController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DocumentExportController;
use App\Http\Controllers\EmailVerificationController;
use App\Http\Controllers\FileController;
use App\Http\Controllers\LpjController;
use App\Http\Controllers\MasterDataController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\OrganizationSettingsController;
use App\Http\Controllers\PasswordController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\PublicVerificationController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\UserManagementController;
use App\Http\Controllers\VerificationTokenController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('dashboard'))->name('home');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login')->name('login.store');
    Route::get('/forgot-password', [PasswordController::class, 'forgot'])->name('password.request');
    Route::post('/forgot-password', [PasswordController::class, 'email'])->name('password.email');
    Route::get('/reset-password/{token}', [PasswordController::class, 'resetForm'])->name('password.reset');
    Route::post('/reset-password', [PasswordController::class, 'reset'])->name('password.update');
});

Route::get('/verify-email', [EmailVerificationController::class, 'notice'])->middleware('auth')->name('verification.notice');
Route::post('/verify-email/notification', [EmailVerificationController::class, 'resend'])->middleware(['auth', 'active', 'throttle:6,1'])->name('verification.send');
Route::get('/verify-email/{id}/{hash}', [EmailVerificationController::class, 'verify'])->middleware(['auth', 'signed', 'throttle:6,1'])->name('verification.verify');
Route::get('/verify/{token}', [PublicVerificationController::class, 'show'])->middleware('throttle:verify')->name('verification.show');

Route::middleware(['auth', 'active'])->group(function (): void {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::middleware('verified')->group(function (): void {
        Route::get('/dashboard', DashboardController::class)->name('dashboard');
        Route::get('/lpj', [LpjController::class, 'index'])->name('lpj.index');
        Route::get('/lpj/create', [LpjController::class, 'create'])->name('lpj.create');
        Route::post('/lpj', [LpjController::class, 'store'])->name('lpj.store');
        Route::get('/lpj/export-results', [LpjController::class, 'exportResults'])->name('lpj.results.export');
        Route::get('/lpj/{lpj:public_id}', [LpjController::class, 'show'])->name('lpj.show');
        Route::get('/lpj/{lpj:public_id}/edit', [LpjController::class, 'edit'])->name('lpj.edit');
        Route::put('/lpj/{lpj:public_id}', [LpjController::class, 'update'])->name('lpj.update');
        Route::post('/lpj/{lpj:public_id}/sections/{section}', [LpjController::class, 'saveSection'])->name('lpj.sections.update');
        Route::post('/lpj/{lpj:public_id}/budget-items', [LpjController::class, 'storeBudget'])->name('lpj.budget.store');
        Route::put('/lpj/{lpj:public_id}/budget-items/{item:public_id}', [LpjController::class, 'updateBudget'])->name('lpj.budget.update');
        Route::delete('/lpj/{lpj:public_id}/budget-items/{item:public_id}', [LpjController::class, 'deleteBudget'])->name('lpj.budget.destroy');
        Route::get('/lpj/{lpj:public_id}/budget-import', [BudgetImportController::class, 'create'])->name('lpj.budget-import.create');
        Route::post('/lpj/{lpj:public_id}/budget-import/preview', [BudgetImportController::class, 'preview'])->name('lpj.budget-import.preview');
        Route::post('/lpj/{lpj:public_id}/budget-import/commit', [BudgetImportController::class, 'commit'])->name('lpj.budget-import.commit');
        Route::post('/lpj/{lpj:public_id}/transactions', [LpjController::class, 'storeTransaction'])->name('lpj.transactions.store');
        Route::put('/lpj/{lpj:public_id}/transactions/{transaction:public_id}', [LpjController::class, 'updateTransaction'])->name('lpj.transactions.update');
        Route::delete('/lpj/{lpj:public_id}/transactions/{transaction:public_id}', [LpjController::class, 'deleteTransaction'])->name('lpj.transactions.destroy');
        Route::post('/lpj/{lpj:public_id}/transactions/{transaction:public_id}/files', [LpjController::class, 'uploadReceipt'])->name('lpj.transactions.files.store');
        Route::post('/lpj/{lpj:public_id}/documentation', [LpjController::class, 'uploadDocumentation'])->name('lpj.documentation.store');
        Route::post('/lpj/{lpj:public_id}/attachments', [LpjController::class, 'uploadAttachment'])->name('lpj.attachments.store');
        Route::post('/lpj/{lpj:public_id}/submit', [LpjController::class, 'submit'])->name('lpj.submit');
        Route::post('/lpj/{lpj:public_id}/verify/start', [LpjController::class, 'startVerification'])->name('lpj.verify.start');
        Route::post('/lpj/{lpj:public_id}/verify', [LpjController::class, 'decideVerification'])->name('lpj.verify.decide');
        Route::post('/lpj/{lpj:public_id}/approve', [LpjController::class, 'decideApproval'])->name('lpj.approve.decide');
        Route::post('/lpj/{lpj:public_id}/archive', [LpjController::class, 'archive'])->name('lpj.archive');
        Route::post('/lpj/{lpj:public_id}/duplicate', [LpjController::class, 'duplicate'])->name('lpj.duplicate');
        Route::post('/lpj/{lpj:public_id}/exports', [DocumentExportController::class, 'store'])->name('lpj.exports.store');
        Route::get('/exports/{export:public_id}', [DocumentExportController::class, 'download'])->name('exports.download');
        Route::get('/files/{file:public_id}/preview', [FileController::class, 'preview'])->name('files.preview');
        Route::get('/files/{file:public_id}', [FileController::class, 'download'])->name('files.download');
        Route::post('/verification-tokens/{verificationToken}/revoke', [VerificationTokenController::class, 'revoke'])->name('verification-token.revoke');
        Route::get('/approvals', [ApprovalController::class, 'index'])->name('approvals.index');
        Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('/masters', [MasterDataController::class, 'index'])->name('masters.index');
        Route::post('/masters/units', [MasterDataController::class, 'storeUnit'])->name('masters.units.store');
        Route::post('/masters/fiscal-years', [MasterDataController::class, 'storeFiscalYear'])->name('masters.fiscal-years.store');
        Route::post('/masters/categories', [MasterDataController::class, 'storeCategory'])->name('masters.categories.store');
        Route::post('/masters/measurement-units', [MasterDataController::class, 'storeMeasurementUnit'])->name('masters.measurement-units.store');
        Route::post('/masters/programs', [MasterDataController::class, 'storeProgram'])->name('masters.programs.store');
        Route::post('/masters/activities', [MasterDataController::class, 'storeActivity'])->name('masters.activities.store');
        Route::post('/masters/officials', [MasterDataController::class, 'storeOfficial'])->name('masters.officials.store');
        Route::post('/masters/templates', [MasterDataController::class, 'storeTemplate'])->name('masters.templates.store');
        Route::post('/masters/{type}/{id}/toggle', [MasterDataController::class, 'toggle'])->whereIn('type', ['unit', 'program', 'activity', 'category', 'measurement-unit', 'official', 'template'])->name('masters.toggle');
        Route::get('/users', [UserManagementController::class, 'index'])->name('users.index');
        Route::post('/users', [UserManagementController::class, 'store'])->name('users.store');
        Route::post('/users/{user:public_id}/toggle', [UserManagementController::class, 'toggle'])->name('users.toggle');
        Route::get('/audit', [AuditController::class, 'index'])->name('audit.index');
        Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
        Route::post('/notifications/read-all', [NotificationController::class, 'readAll'])->name('notifications.read-all');
        Route::post('/notifications/{notification}/read', [NotificationController::class, 'read'])->name('notifications.read');
        Route::get('/settings/organization', [OrganizationSettingsController::class, 'edit'])->name('settings.organization.edit');
        Route::put('/settings/organization', [OrganizationSettingsController::class, 'update'])->name('settings.organization.update');
        Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
        Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
        Route::put('/profile/password', [ProfileController::class, 'password'])->name('profile.password');
    });
});
