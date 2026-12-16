<?php

use App\Http\Controllers\Admin\AnalyticsController;
use App\Http\Controllers\Admin\AuthController as AdminAuthController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Admin\EventController as AdminEventController;
use App\Http\Controllers\Admin\ParticipantController;
use App\Http\Controllers\Admin\RegistrationController as AdminRegistrationController;
use App\Http\Controllers\Admin\SiteSettingController;
use App\Http\Controllers\Organizer\AuthController as OrganizerAuthController;
use App\Http\Controllers\Platform\DashboardController as PlatformDashboardController;
use App\Http\Controllers\Platform\OrganizationController as PlatformOrganizationController;
use App\Http\Controllers\Platform\PaymentController as PlatformPaymentController;
use App\Http\Controllers\Platform\PlanController as PlatformPlanController;
use App\Http\Controllers\PayWayCallbackController;
use App\Http\Controllers\PublicSite\EventController as PublicEventController;
use App\Http\Controllers\PublicSite\EventTicketPaymentController;
use App\Http\Controllers\PublicSite\RegistrationController as PublicRegistrationController;
use App\Http\Controllers\Workspace\AnalyticsController as WorkspaceAnalyticsController;
use App\Http\Controllers\Workspace\BillingController as WorkspaceBillingController;
use App\Http\Controllers\Workspace\DashboardController as WorkspaceDashboardController;
use App\Http\Controllers\Workspace\EventController as WorkspaceEventController;
use App\Http\Controllers\Workspace\MemberController as WorkspaceMemberController;
use App\Http\Controllers\Workspace\OrganizationController as WorkspaceOrganizationController;
use App\Http\Controllers\Workspace\RegistrationController as WorkspaceRegistrationController;
use App\Http\Controllers\Workspace\RevenueController as WorkspaceRevenueController;
use Illuminate\Support\Facades\Route;

Route::get('/language/{locale}', function (string $locale) {
    abort_unless(in_array($locale, ['en', 'km'], true), 404);
    session(['locale' => $locale]);
    return back();
})->name('language.switch');

// ABA PayWay sends a public server-to-server notification here.
Route::post('/payments/aba-payway/callback', [PayWayCallbackController::class, 'handle'])
    ->middleware('throttle:60,1')
    ->name('payments.aba-payway.callback');

// Public event discovery and ticket registration.
Route::get('/', [PublicEventController::class, 'index'])->name('home');
Route::get('/events', [PublicEventController::class, 'index'])->name('events.index');
Route::get('/events/{event:slug}', [PublicEventController::class, 'show'])->name('events.show');
Route::post('/events/{event:slug}/register', [PublicRegistrationController::class, 'store'])->middleware('throttle:8,1')->name('registrations.store');
Route::get('/tickets/{ticketCode}', [PublicRegistrationController::class, 'show'])->where('ticketCode', '[A-Za-z0-9-]+')->name('registrations.confirmation');
Route::get('/tickets/{ticketCode}/payment', [EventTicketPaymentController::class, 'show'])->where('ticketCode', '[A-Za-z0-9-]+')->name('event-tickets.payment');
Route::post('/tickets/{ticketCode}/payment/check', [EventTicketPaymentController::class, 'check'])->where('ticketCode', '[A-Za-z0-9-]+')->middleware('throttle:30,1')->name('event-tickets.payment.check');
Route::post('/tickets/{ticketCode}/payment/retry', [EventTicketPaymentController::class, 'retry'])->where('ticketCode', '[A-Za-z0-9-]+')->middleware('throttle:5,1')->name('event-tickets.payment.retry');

// Organizer account entry points.
Route::prefix('organizer')->name('organizer.')->group(function (): void {
    Route::get('/register', [OrganizerAuthController::class, 'register'])->name('register');
    Route::post('/register', [OrganizerAuthController::class, 'storeRegistration'])->middleware('throttle:5,1')->name('register.store');
    Route::get('/login', [OrganizerAuthController::class, 'login'])->name('login');
    Route::post('/login', [OrganizerAuthController::class, 'authenticate'])->middleware('throttle:10,1')->name('login.store');
    Route::post('/logout', [OrganizerAuthController::class, 'logout'])->name('logout');
});

// Multi-organizer workspace. Every query is scoped to the active organization.
Route::prefix('workspace')->name('workspace.')->middleware('organization')->group(function (): void {
    Route::get('/', [WorkspaceDashboardController::class, 'index'])->name('dashboard');
    Route::post('/switch-organization', [WorkspaceOrganizationController::class, 'switch'])->name('switch-organization');
    Route::get('/analytics', [WorkspaceAnalyticsController::class, 'index'])->name('analytics.index');
    Route::get('/revenue', [WorkspaceRevenueController::class, 'index'])->middleware('org.role:owner,admin,manager,viewer')->name('revenue.index');
    Route::get('/revenue/export', [WorkspaceRevenueController::class, 'export'])->middleware('org.role:owner,admin,manager,viewer')->name('revenue.export');
    Route::get('/revenue/guests/{registration}', [WorkspaceRevenueController::class, 'guest'])->whereNumber('registration')->middleware('org.role:owner,admin,manager,viewer')->name('revenue.guests.show');
    Route::get('/registrations', [WorkspaceRegistrationController::class, 'index'])->name('registrations.index');
    Route::get('/events', [WorkspaceEventController::class, 'index'])->name('events.index');

    Route::middleware('org.role:owner,admin,manager,staff')->group(function (): void {
        Route::post('/registrations/check-in', [WorkspaceRegistrationController::class, 'checkIn'])->middleware('throttle:30,1')->name('registrations.check-in');
    });

    Route::middleware('org.role:owner,admin,manager')->group(function (): void {
        Route::post('/revenue/guests/{registration}/payments', [WorkspaceRevenueController::class, 'storeManualPayment'])->whereNumber('registration')->name('revenue.guests.payments.store');
        Route::post('/revenue/payments/{payment}/refunds', [WorkspaceRevenueController::class, 'recordRefund'])->whereNumber('payment')->name('revenue.payments.refunds.store');
        Route::post('/revenue/other-income', [WorkspaceRevenueController::class, 'storeOtherIncome'])->name('revenue.other-income.store');
        Route::delete('/revenue/other-income/{income}', [WorkspaceRevenueController::class, 'deleteOtherIncome'])->whereNumber('income')->name('revenue.other-income.destroy');
        Route::post('/revenue/expenses', [WorkspaceRevenueController::class, 'storeExpense'])->name('revenue.expenses.store');
        Route::delete('/revenue/expenses/{expense}', [WorkspaceRevenueController::class, 'deleteExpense'])->whereNumber('expense')->name('revenue.expenses.destroy');
        Route::get('/registrations/export', [WorkspaceRegistrationController::class, 'export'])->name('registrations.export');
        Route::get('/events/create', [WorkspaceEventController::class, 'create'])->name('events.create');
        Route::post('/events', [WorkspaceEventController::class, 'store'])->name('events.store');
        Route::get('/events/{event}/edit', [WorkspaceEventController::class, 'edit'])->whereNumber('event')->name('events.edit');
        Route::put('/events/{event}', [WorkspaceEventController::class, 'update'])->whereNumber('event')->name('events.update');
        Route::delete('/events/{event}', [WorkspaceEventController::class, 'destroy'])->whereNumber('event')->name('events.destroy');
    });

    Route::middleware('org.role:owner,admin')->group(function (): void {
        Route::get('/members', [WorkspaceMemberController::class, 'index'])->name('members.index');
        Route::post('/members', [WorkspaceMemberController::class, 'store'])->name('members.store');
        Route::patch('/members/{user}', [WorkspaceMemberController::class, 'update'])->whereNumber('user')->name('members.update');
        Route::delete('/members/{user}', [WorkspaceMemberController::class, 'destroy'])->whereNumber('user')->name('members.destroy');
    });

    Route::middleware('org.role:owner')->group(function (): void {
        Route::get('/organization', [WorkspaceOrganizationController::class, 'edit'])->name('organization.edit');
        Route::put('/organization', [WorkspaceOrganizationController::class, 'update'])->name('organization.update');
        Route::get('/billing', [WorkspaceBillingController::class, 'index'])->name('billing.index');
        Route::post('/billing/request-plan', [WorkspaceBillingController::class, 'requestPlan'])->name('billing.request-plan');
        Route::get('/billing/payments/{payment}', [WorkspaceBillingController::class, 'show'])->whereNumber('payment')->name('billing.payments.show');
        Route::post('/billing/payments/{payment}/check', [WorkspaceBillingController::class, 'check'])->whereNumber('payment')->middleware('throttle:20,1')->name('billing.payments.check');
    });
});

// Legacy admin stays available for existing administrators/platform owners.
Route::prefix('admin')->name('admin.')->group(function (): void {
    Route::get('/login', [AdminAuthController::class, 'create'])->name('login');
    Route::post('/login', [AdminAuthController::class, 'store'])->middleware('throttle:10,1')->name('login.store');
    Route::middleware('admin')->group(function (): void {
        Route::post('/logout', [AdminAuthController::class, 'destroy'])->name('logout');
        Route::get('/', [AdminDashboardController::class, 'index'])->name('dashboard');
        Route::get('/registrations', [AdminRegistrationController::class, 'index'])->name('registrations.index');
        Route::get('/registrations/export', [AdminRegistrationController::class, 'export'])->name('registrations.export');
        Route::post('/registrations/check-in', [AdminRegistrationController::class, 'checkIn'])->middleware('throttle:30,1')->name('registrations.check-in');
        Route::patch('/registrations/{registration}/cancel', [AdminRegistrationController::class, 'cancel'])->name('registrations.cancel');
        Route::resource('events', AdminEventController::class)->except(['show']);
        Route::patch('/events/{event}/status', [AdminEventController::class, 'updateStatus'])->name('events.status');
        Route::get('/analytics', [AnalyticsController::class, 'index'])->name('analytics.index');
        Route::get('/analytics/export', [AnalyticsController::class, 'export'])->name('analytics.export');
        Route::get('/participants', [ParticipantController::class, 'index'])->name('participants.index');
        Route::get('/participants/{participant}', [ParticipantController::class, 'show'])->name('participants.show');
        Route::put('/participants/{participant}', [ParticipantController::class, 'update'])->name('participants.update');
        Route::post('/participants/{participant}/resend-confirmation', [ParticipantController::class, 'resendConfirmation'])->middleware('throttle:10,1')->name('participants.resend-confirmation');
        Route::get('/categories', [CategoryController::class, 'index'])->name('categories.index');
        Route::post('/categories', [CategoryController::class, 'store'])->name('categories.store');
        Route::put('/categories/{category}', [CategoryController::class, 'update'])->name('categories.update');
        Route::delete('/categories/{category}', [CategoryController::class, 'destroy'])->name('categories.destroy');
        Route::get('/settings', [SiteSettingController::class, 'edit'])->name('settings.edit');
        Route::put('/settings', [SiteSettingController::class, 'update'])->name('settings.update');
    });
});

// Platform owner console: organizations, plan catalogue and manual payment verification.
Route::prefix('platform')->name('platform.')->middleware('superadmin')->group(function (): void {
    Route::get('/', [PlatformDashboardController::class, 'index'])->name('dashboard');
    Route::get('/organizations', [PlatformOrganizationController::class, 'index'])->name('organizations.index');
    Route::patch('/organizations/{organization}/status', [PlatformOrganizationController::class, 'toggleStatus'])->name('organizations.status');
    Route::get('/plans', [PlatformPlanController::class, 'index'])->name('plans.index');
    Route::put('/plans/{plan}', [PlatformPlanController::class, 'update'])->name('plans.update');
    Route::get('/payments', [PlatformPaymentController::class, 'index'])->name('payments.index');
    Route::patch('/payments/{payment}/approve', [PlatformPaymentController::class, 'approve'])->name('payments.approve');
    Route::patch('/payments/{payment}/reject', [PlatformPaymentController::class, 'reject'])->name('payments.reject');
});
