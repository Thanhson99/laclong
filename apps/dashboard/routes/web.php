<?php

use App\Http\Controllers\AccountBulkActionController;
use App\Http\Controllers\AccountCredentialController;
use App\Http\Controllers\AccountEventController;
use App\Http\Controllers\AccountImportController;
use App\Http\Controllers\AccountJobStatusController;
use App\Http\Controllers\AccountLoginController;
use App\Http\Controllers\AccountQuickLoginController;
use App\Http\Controllers\AccountSessionController;
use App\Http\Controllers\AccountUsageController;
use App\Http\Controllers\AccountValidationController;
use App\Http\Controllers\ProviderAccountController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => view('dashboard'));

Route::get('/health', fn () => response()->json([
    'status' => 'ok',
    'service' => 'laclong-dashboard',
]));

Route::get('/system/status', fn () => response()->json([
    'providers' => 'foundation',
    'provider_accounts' => 'foundation',
    'models' => 'foundation',
    'routing_policies' => 'foundation',
    'request_logs' => 'foundation',
    'usage_snapshots' => 'foundation',
]));

Route::get('/accounts/import', [AccountImportController::class, 'create'])->name('accounts.import.create');
Route::post('/accounts/import', [AccountImportController::class, 'store'])->name('accounts.import.store');
Route::get('/accounts/import/template', [AccountImportController::class, 'template'])->name('accounts.import.template');
Route::post('/accounts/bulk-actions', [AccountBulkActionController::class, 'store'])->name('accounts.bulk-actions.store');
Route::post('/accounts/bulk/check-session', [AccountBulkActionController::class, 'checkSession'])->name('accounts.bulk.check-session');
Route::post('/accounts/bulk/check-usage', [AccountBulkActionController::class, 'checkUsage'])->name('accounts.bulk.check-usage');
Route::post('/accounts/bulk/enable', [AccountBulkActionController::class, 'enable'])->name('accounts.bulk.enable');
Route::post('/accounts/bulk/disable', [AccountBulkActionController::class, 'disable'])->name('accounts.bulk.disable');
Route::post('/accounts/quick-login', [AccountQuickLoginController::class, 'store'])->name('accounts.quick-login.store');
Route::resource('accounts', ProviderAccountController::class)->parameters([
    'accounts' => 'account:account_code',
]);
Route::get('/accounts/{account:account_code}/credential', [AccountCredentialController::class, 'edit'])->name('accounts.credential.edit');
Route::post('/accounts/{account:account_code}/credential', [AccountCredentialController::class, 'store'])->name('accounts.credential.store');
Route::delete('/accounts/{account:account_code}/credential', [AccountCredentialController::class, 'destroy'])->name('accounts.credential.destroy');
Route::post('/accounts/{account:account_code}/connect', [AccountLoginController::class, 'connect'])->name('accounts.connect');
Route::post('/accounts/{account:account_code}/login/manual', [AccountLoginController::class, 'connect'])->name('accounts.login.manual');
Route::post('/accounts/{account:account_code}/connect-stored-credential', [AccountLoginController::class, 'connectStoredCredential'])->name('accounts.connect-stored-credential');
Route::post('/accounts/{account:account_code}/reconnect', [AccountLoginController::class, 'reconnect'])->name('accounts.reconnect');
Route::post('/accounts/{account:account_code}/continue-verification', [AccountLoginController::class, 'continueVerification'])->name('accounts.continue-verification');
Route::post('/accounts/{account:account_code}/check-session', [AccountSessionController::class, 'check'])->name('accounts.check-session');
Route::post('/accounts/{account:account_code}/check-usage', [AccountUsageController::class, 'check'])->name('accounts.check-usage');
Route::post('/accounts/{account:account_code}/validate', [AccountValidationController::class, 'store'])->name('accounts.validate');
Route::get('/accounts/{account:account_code}/job-status', [AccountJobStatusController::class, 'show'])->name('accounts.job-status');
Route::get('/accounts/{account:account_code}/jobs/{job}', [AccountJobStatusController::class, 'job'])->name('accounts.jobs.show');
Route::get('/accounts/{account:account_code}/jobs/{job}/status', [AccountJobStatusController::class, 'jobStatus'])->name('accounts.jobs.status');
Route::post('/accounts/{account:account_code}/test-codex', [AccountSessionController::class, 'testCodex'])->name('accounts.test-codex');
Route::post('/accounts/{account:account_code}/enable', [ProviderAccountController::class, 'enable'])->name('accounts.enable');
Route::post('/accounts/{account:account_code}/disable', [ProviderAccountController::class, 'disable'])->name('accounts.disable');
Route::get('/accounts/{account:account_code}/events', [AccountEventController::class, 'index'])->name('accounts.events.index');
