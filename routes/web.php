<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\EmailVerificationController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\RegisteredUserController;
use App\Http\Controllers\ExportBkdLogController;
use App\Http\Controllers\ExportDeskEvalBatchController;
use App\Http\Controllers\ExportReviewController;
use App\Http\Controllers\ExportReviewPdfController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\MidtransWebhookController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\UnsubscribeMarketingController;
use App\Livewire\Admin\AdminDashboard;
use App\Livewire\Admin\ManageOfferCampaigns;
use App\Livewire\Admin\ManagePromoCodes;
use App\Livewire\Admin\ManageSubscriptionPlans;
use App\Livewire\Admin\ManageSystemRubrics;
use App\Livewire\Admin\ManageUsers;
use App\Livewire\Admin\TransactionLogs;
use App\Livewire\Subscriber\BatchDeskEvaluation;
use App\Livewire\Subscriber\BillingPlans;
use App\Livewire\Subscriber\CreateReviewSession;
use App\Livewire\Subscriber\Dashboard as SubscriberDashboard;
use App\Livewire\Subscriber\ManageRubrics;
use App\Livewire\Subscriber\OrganizationWorkspace;
use App\Livewire\Subscriber\ProfileSettings;
use App\Livewire\Subscriber\ReviewWorkbench;
use App\Models\SubscriptionPlan;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    $plans = SubscriptionPlan::query()->active()->ordered()->get();

    return view('welcome', compact('plans'));
})->name('home');

Route::get('/sitemap.xml', SitemapController::class)->name('sitemap');

Route::post('/webhooks/midtrans', [MidtransWebhookController::class, 'handle'])
    ->name('webhooks.midtrans');

Route::get('/email/unsubscribe/{user}', UnsubscribeMarketingController::class)
    ->middleware('signed')
    ->name('email.unsubscribe');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store']);
    Route::get('/register', [RegisteredUserController::class, 'create'])->name('register');
    Route::post('/register', [RegisteredUserController::class, 'store']);
    Route::get('/forgot-password', [PasswordResetController::class, 'showForgotForm'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'sendResetLink'])->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'showResetForm'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'reset'])->name('password.update');
});

Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');
    Route::get('/verify-email', [EmailVerificationController::class, 'notice'])->name('verification.notice');
    Route::get('/verify-email/{id}/{hash}', [EmailVerificationController::class, 'verify'])
        ->middleware(['signed', 'throttle:6,1'])
        ->name('verification.verify');
    Route::post('/email/verification-notification', [EmailVerificationController::class, 'resend'])
        ->middleware('throttle:6,1')
        ->name('verification.send');
});

Route::middleware(['auth', 'active_user', 'super_admin'])->prefix('admin')->name('admin.')->group(function (): void {
    Route::get('/dashboard', AdminDashboard::class)->name('dashboard');
    Route::get('/plans', ManageSubscriptionPlans::class)->name('plans');
    Route::get('/promos', ManagePromoCodes::class)->name('promos');
    Route::get('/offers', ManageOfferCampaigns::class)->name('offers');
    Route::get('/users', ManageUsers::class)->name('users');
    Route::get('/transactions', TransactionLogs::class)->name('transactions');
    Route::get('/rubrics', ManageSystemRubrics::class)->name('rubrics');
});

Route::middleware(['auth', 'active_user', 'verified'])->group(function (): void {
    Route::get('/dashboard', SubscriberDashboard::class)->name('dashboard');
    Route::get('/dashboard/export-bkd', ExportBkdLogController::class)->name('dashboard.export-bkd');
    Route::get('/billing', BillingPlans::class)->name('billing');
    Route::get('/billing/transactions/{transaction}/invoice', InvoiceController::class)->name('billing.invoice');
    Route::get('/rubrics', ManageRubrics::class)->name('rubrics.index');
    Route::get('/team', OrganizationWorkspace::class)->name('team.workspace');
    Route::get('/settings/profile', ProfileSettings::class)->name('profile.settings');
    Route::get('/reviews/batch', BatchDeskEvaluation::class)->name('reviews.batch');
    Route::get('/reviews/batch/{batch}/export-csv', ExportDeskEvalBatchController::class)->name('reviews.batch.export-csv');
    Route::get('/reviews/create', CreateReviewSession::class)->name('reviews.create');
    Route::get('/reviews/{session}', ReviewWorkbench::class)->name('reviews.show');
    Route::get('/reviews/{session}/export-docx', ExportReviewController::class)->name('reviews.export-docx');
    Route::get('/reviews/{session}/export-pdf', ExportReviewPdfController::class)->name('reviews.export-pdf');
});
