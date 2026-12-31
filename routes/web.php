<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DriverMonthlyPaymentController;
use App\Http\Controllers\DriverPayrollController;
use App\Http\Controllers\DriverVerificationController;
use App\Http\Controllers\FleetController;
use App\Http\Controllers\HolidayController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\IssueController as AdminIssueController;
use App\Http\Controllers\LocalPaymentCallbackController;
use App\Http\Controllers\LocationController;
use App\Http\Controllers\LoginLogController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ParentSelfVerificationController;
use App\Http\Controllers\PaymentSettingController;
use App\Http\Controllers\PickDropChargeController;
use App\Http\Controllers\PickupRequestController;
use App\Http\Controllers\PlatformSettingController;
use App\Http\Controllers\PortalSettingController;
use App\Http\Controllers\MailSettingController;
use App\Http\Controllers\LegalController;
use App\Http\Controllers\DataDeletionRequestController;
use App\Http\Controllers\EmailTemplateController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SchoolController;
use App\Http\Controllers\SectionClearController;
use App\Http\Controllers\SosAlertController;
use App\Http\Controllers\StripeWebhookController;
use App\Http\Controllers\VehicleController;
use App\Http\Controllers\VehicleVerificationController;
use App\Http\Middleware\IgnoreArrayFilters;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\View;

Route::get('/', function () {
    return view('pages.auth.login');
});

// Public legal pages (no login needed).
Route::get('/privacy-policy', [LegalController::class, 'show'])->defaults('page', 'privacy')->name('legal.privacy');
Route::get('/terms-and-conditions', [LegalController::class, 'show'])->defaults('page', 'terms')->name('legal.terms');
Route::get('/refund-policy', [LegalController::class, 'show'])->defaults('page', 'refund')->name('legal.refund');
Route::get('/cookie-policy', [LegalController::class, 'show'])->defaults('page', 'cookies')->name('legal.cookies');
Route::get('/email/unsubscribe', [LegalController::class, 'unsubscribe'])->middleware('signed')->name('email.unsubscribe');
Route::get('/data-deletion', [LegalController::class, 'deletionForm'])->name('legal.data-deletion');
Route::post('/data-deletion', [LegalController::class, 'deletionStore'])->middleware('throttle:5,1')->name('legal.data-deletion.store');

// Protected Admin Routes
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');
Route::middleware(['auth', 'panel.admin', IgnoreArrayFilters::class])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::post('/sections/{section}/clear', SectionClearController::class)->name('sections.clear');

    // PickDrop Domain Routes
    Route::resource('users', \App\Http\Controllers\UserController::class)->except(['create', 'show', 'edit']);
    Route::post('/users/{user}/verify', [\App\Http\Controllers\UserController::class, 'verify'])->name('users.verify');
    Route::get('/login-logs', [LoginLogController::class, 'index'])->name('login-logs.index');
    Route::delete('/login-logs/{loginLog}', [LoginLogController::class, 'destroy'])->name('login-logs.destroy');
    Route::post('/login-logs/clear', [LoginLogController::class, 'clear'])->name('login-logs.clear');
    Route::get('/driver-verifications', [DriverVerificationController::class, 'index'])->name('driver-verifications.index');
    Route::get('/driver-verifications/{driverVerification}', [DriverVerificationController::class, 'show'])->name('driver-verifications.show');
    Route::get('/driver-verifications/{driverVerification}/edit', [DriverVerificationController::class, 'edit'])->name('driver-verifications.edit');
    Route::put('/driver-verifications/{driverVerification}', [DriverVerificationController::class, 'update'])->name('driver-verifications.update');
    Route::post('/driver-verifications/{driverVerification}/status', [DriverVerificationController::class, 'updateStatus'])->name('driver-verifications.status');
    Route::post('/driver-verifications/{driverVerification}/approve', [DriverVerificationController::class, 'approve'])->name('driver-verifications.approve');
    Route::post('/driver-verifications/{driverVerification}/reject', [DriverVerificationController::class, 'reject'])->name('driver-verifications.reject');
    Route::delete('/driver-verifications/{driverVerification}', [DriverVerificationController::class, 'destroy'])->name('driver-verifications.destroy');
    Route::get('/driver-verifications/{driverVerification}/document/{field}', [DriverVerificationController::class, 'document'])->name('driver-verifications.document');
    Route::get('/pickup-requests', [PickupRequestController::class, 'index'])->name('pickup-requests.index');
    Route::get('/pickup-requests/{pickupRequest}', [PickupRequestController::class, 'show'])->name('pickup-requests.show');
    Route::delete('/pickup-requests/{pickupRequest}', [PickupRequestController::class, 'destroy'])->name('pickup-requests.destroy');
    Route::post('/pickup-requests/clear', [PickupRequestController::class, 'clear'])->name('pickup-requests.clear');
    Route::post('/pickup-requests/recover', [PickupRequestController::class, 'recover'])->name('pickup-requests.recover');
    Route::post('/pickup-requests/{pickupRequest}/driver-payout', [PickupRequestController::class, 'markDriverPaid'])->name('pickup-requests.driver-payout');
    Route::post('/pickup-requests/{pickupRequest}/assign', [PickupRequestController::class, 'assignDriver'])->name('pickup-requests.assign');
    Route::post('/pickup-requests/{pickupRequest}/cover', [PickupRequestController::class, 'assignCover'])->name('pickup-requests.cover');
    Route::get('/issues', [AdminIssueController::class, 'index'])->name('issues.index');
    Route::post('/issues/titles', [AdminIssueController::class, 'storeTitle'])->name('issues.titles.store');
    Route::delete('/issues/titles/{issueCategory}', [AdminIssueController::class, 'destroyTitle'])->name('issues.titles.destroy');
    Route::post('/issues/clear', [AdminIssueController::class, 'clear'])->name('issues.clear');
    Route::get('/issues/{issueReport}', [AdminIssueController::class, 'show'])->name('issues.show');
    Route::post('/issues/{issueReport}/status', [AdminIssueController::class, 'updateStatus'])->name('issues.status');
    Route::delete('/issues/{issueReport}', [AdminIssueController::class, 'destroy'])->name('issues.destroy');
    Route::get('/sos', [SosAlertController::class, 'index'])->name('sos.index');
    Route::get('/sos/{sosAlert}', [SosAlertController::class, 'show'])->name('sos.show');
    Route::post('/sos/{sosAlert}/acknowledge', [SosAlertController::class, 'acknowledge'])->name('sos.acknowledge');
    Route::post('/sos/{sosAlert}/resolve', [SosAlertController::class, 'resolve'])->name('sos.resolve');
    Route::post('/sos/{sosAlert}/end-trip', [SosAlertController::class, 'endTrip'])->name('sos.end-trip');
    Route::delete('/sos/{sosAlert}', [SosAlertController::class, 'destroy'])->name('sos.destroy');
    Route::post('/sos/clear', [SosAlertController::class, 'clear'])->name('sos.clear');
    Route::get('/holidays', [HolidayController::class, 'index'])->name('holidays.index');
    Route::post('/holidays', [HolidayController::class, 'store'])->name('holidays.store');
    Route::delete('/holidays/{holiday}', [HolidayController::class, 'destroy'])->name('holidays.destroy');
    Route::get('/fleet/live', [FleetController::class, 'index'])->name('fleet.live.index');
    Route::get('/fleet/live/data', [FleetController::class, 'live'])->name('fleet.live');
    Route::middleware('panel.admin')->group(function () {
        Route::get('/schools', [SchoolController::class, 'index'])->name('schools.index');
        Route::post('/schools', [SchoolController::class, 'store'])->name('schools.store');
        Route::get('/schools/{school}', [SchoolController::class, 'show'])->name('schools.show');
        Route::put('/schools/{school}', [SchoolController::class, 'update'])->name('schools.update');
        Route::delete('/schools/{school}', [SchoolController::class, 'destroy'])->name('schools.destroy');
    });
    Route::get('/portal-settings', [PortalSettingController::class, 'edit'])->name('portal-settings.edit');
    Route::put('/portal-settings', [PortalSettingController::class, 'update'])->name('portal-settings.update');
    Route::get('/mail-settings', [MailSettingController::class, 'edit'])->name('mail-settings.edit');
    Route::put('/mail-settings', [MailSettingController::class, 'update'])->name('mail-settings.update');
    Route::post('/mail-settings/test', [MailSettingController::class, 'test'])->name('mail-settings.test');
    Route::get('/email-templates', [EmailTemplateController::class, 'index'])->name('email-templates.index');
    Route::get('/email-templates/{key}', [EmailTemplateController::class, 'edit'])->name('email-templates.edit');
    Route::put('/email-templates/{key}', [EmailTemplateController::class, 'update'])->name('email-templates.update');
    Route::post('/email-templates/{key}/reset', [EmailTemplateController::class, 'reset'])->name('email-templates.reset');
    Route::post('/email-templates/{key}/test', [EmailTemplateController::class, 'test'])->name('email-templates.test');
    Route::get('/data-requests', [DataDeletionRequestController::class, 'index'])->name('data-requests.index');
    Route::put('/data-requests/{dataRequest}', [DataDeletionRequestController::class, 'update'])->name('data-requests.update');
    Route::delete('/data-requests/{dataRequest}', [DataDeletionRequestController::class, 'destroy'])->name('data-requests.destroy');
    Route::get('/platform-settings', [PlatformSettingController::class, 'edit'])->name('platform-settings.edit');
    Route::put('/platform-settings', [PlatformSettingController::class, 'update'])->name('platform-settings.update');
    Route::get('/parent-self-verifications', [ParentSelfVerificationController::class, 'index'])->name('parent-self-verifications.index');
    Route::get('/parent-self-verifications/{parentSelfVerification}', [ParentSelfVerificationController::class, 'show'])->name('parent-self-verifications.show');
    Route::get('/parent-self-verifications/{parentSelfVerification}/edit', [ParentSelfVerificationController::class, 'edit'])->name('parent-self-verifications.edit');
    Route::put('/parent-self-verifications/{parentSelfVerification}', [ParentSelfVerificationController::class, 'update'])->name('parent-self-verifications.update');
    Route::post('/parent-self-verifications/{parentSelfVerification}/status', [ParentSelfVerificationController::class, 'updateStatus'])->name('parent-self-verifications.status');
    Route::post('/parent-self-verifications/{parentSelfVerification}/approve', [ParentSelfVerificationController::class, 'approve'])->name('parent-self-verifications.approve');
    Route::post('/parent-self-verifications/{parentSelfVerification}/reject', [ParentSelfVerificationController::class, 'reject'])->name('parent-self-verifications.reject');
    Route::delete('/parent-self-verifications/{parentSelfVerification}', [ParentSelfVerificationController::class, 'destroy'])->name('parent-self-verifications.destroy');
    Route::get('/parent-self-verifications/{parentSelfVerification}/document/{field}', [ParentSelfVerificationController::class, 'document'])->name('parent-self-verifications.document');
    Route::get('/vehicle-verifications', [VehicleVerificationController::class, 'index'])->name('vehicle-verifications.index');
    Route::get('/vehicle-verifications/{vehicleVerification}', [VehicleVerificationController::class, 'show'])->name('vehicle-verifications.show');
    Route::get('/vehicle-verifications/{vehicleVerification}/edit', [VehicleVerificationController::class, 'edit'])->name('vehicle-verifications.edit');
    Route::put('/vehicle-verifications/{vehicleVerification}', [VehicleVerificationController::class, 'update'])->name('vehicle-verifications.update');
    Route::post('/vehicle-verifications/{vehicleVerification}/status', [VehicleVerificationController::class, 'updateStatus'])->name('vehicle-verifications.status');
    Route::post('/vehicle-verifications/{vehicleVerification}/approve', [VehicleVerificationController::class, 'approve'])->name('vehicle-verifications.approve');
    Route::post('/vehicle-verifications/{vehicleVerification}/reject', [VehicleVerificationController::class, 'reject'])->name('vehicle-verifications.reject');
    Route::delete('/vehicle-verifications/{vehicleVerification}', [VehicleVerificationController::class, 'destroy'])->name('vehicle-verifications.destroy');
    Route::get('/vehicle-verifications/{vehicleVerification}/document/{field}', [VehicleVerificationController::class, 'document'])->name('vehicle-verifications.document');
    Route::resource('vehicles', \App\Http\Controllers\VehicleController::class)->except(['create', 'show', 'edit']);
    Route::resource('vehicle-categories', \App\Http\Controllers\VehicleCategoryController::class)->except(['create', 'show', 'edit']);
    Route::get('/locations/cities', [LocationController::class, 'citiesIndex'])->name('locations.cities.index');
    Route::get('/locations/areas', [LocationController::class, 'areasIndex'])->name('locations.areas.index');
    Route::get('/locations/map-search', [LocationController::class, 'searchMapLocations'])->name('locations.map-search');
    Route::post('/locations/cities', [LocationController::class, 'storeCity'])->name('locations.cities.store');
    Route::post('/locations/cities/import', [LocationController::class, 'importCities'])->name('locations.cities.import');
    Route::put('/locations/cities/{city}', [LocationController::class, 'updateCity'])->name('locations.cities.update');
    Route::delete('/locations/cities/{city}', [LocationController::class, 'destroyCity'])->name('locations.cities.destroy');
    Route::post('/locations/areas', [LocationController::class, 'storeArea'])->name('locations.areas.store');
    Route::put('/locations/areas/{area}', [LocationController::class, 'updateArea'])->name('locations.areas.update');
    Route::delete('/locations/areas/{area}', [LocationController::class, 'destroyArea'])->name('locations.areas.destroy');
    Route::get('/payments', [InvoiceController::class, 'index'])->name('payments.index');
    Route::get('/payments/screenshots', [InvoiceController::class, 'screenshots'])->name('payments.screenshots');
    Route::post('/payments/payments/{payment}/receipt', [InvoiceController::class, 'updateReceipt'])->name('payments.receipt');
    Route::post('/payments/invoices', [InvoiceController::class, 'store'])->name('payments.store');
    Route::get('/payments/export', [InvoiceController::class, 'export'])->name('payments.export');
    Route::get('/payments/settings', [PaymentSettingController::class, 'edit'])->name('payments.settings');
    Route::put('/payments/settings', [PaymentSettingController::class, 'update'])->name('payments.settings.update');
    Route::get('/payments/invoices/{invoice}', [InvoiceController::class, 'show'])->name('payments.show');
    Route::get('/payments/invoices/{invoice}/print', [InvoiceController::class, 'print'])->name('payments.print');
    Route::get('/payments/invoices/{invoice}/pdf', [InvoiceController::class, 'pdf'])->name('payments.pdf');
    Route::post('/payments/invoices/{invoice}/send', [InvoiceController::class, 'send'])->name('payments.send');
    Route::post('/payments/invoices/{invoice}/pay', [InvoiceController::class, 'recordPayment'])->name('payments.record');
    Route::post('/payments/invoices/{invoice}/stripe', [InvoiceController::class, 'stripeCheckout'])->name('payments.stripe');
    Route::post('/payments/invoices/{invoice}/cancel', [InvoiceController::class, 'cancel'])->name('payments.cancel');
    Route::delete('/payments/invoices/{invoice}', [InvoiceController::class, 'destroy'])->name('payments.destroy');
    Route::delete('/payments/payments/{payment}', [InvoiceController::class, 'destroyPayment'])->name('payments.payments.destroy');
    Route::post('/payments/payments/{payment}/confirm-bank', [InvoiceController::class, 'confirmBank'])->name('payments.confirm-bank');
    Route::post('/payments/payments/{payment}/reject-bank', [InvoiceController::class, 'rejectBank'])->name('payments.reject-bank');
    Route::post('/payments/payments/{payment}/refund', [InvoiceController::class, 'refundPayment'])->name('payments.refund');
    Route::get('/reports', [\App\Http\Controllers\ReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/export', [\App\Http\Controllers\ReportController::class, 'export'])->name('reports.export');
    Route::get('/charges', [PickDropChargeController::class, 'index'])->name('charges.index');
    Route::put('/charges', [PickDropChargeController::class, 'update'])->name('charges.update');
    Route::get('/payrolls', [\App\Http\Controllers\MonthlyDriverPayrollController::class, 'index'])->name('payrolls.index');
    Route::post('/payrolls/recalculate', [\App\Http\Controllers\MonthlyDriverPayrollController::class, 'recalculate'])->name('payrolls.recalculate');
    Route::get('/payrolls/{payroll}', [\App\Http\Controllers\MonthlyDriverPayrollController::class, 'show'])->name('payrolls.show');
    Route::delete('/payrolls/{payroll}', [\App\Http\Controllers\MonthlyDriverPayrollController::class, 'destroy'])->name('payrolls.destroy');
    Route::post('/payrolls/{payroll}/days', [\App\Http\Controllers\MonthlyDriverPayrollController::class, 'markDay'])->name('payrolls.days');
    Route::post('/payrolls/{payroll}/approve', [\App\Http\Controllers\MonthlyDriverPayrollController::class, 'approve'])->name('payrolls.approve');
    Route::post('/payrolls/{payroll}/pay', [\App\Http\Controllers\MonthlyDriverPayrollController::class, 'pay'])->name('payrolls.pay');
    Route::get('/profile', [ProfileController::class, 'index'])->name('general.profile');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::post('/profile/avatar', [ProfileController::class, 'updateAvatar'])->name('profile.avatar');
    Route::delete('/profile/avatar', [ProfileController::class, 'removeAvatar'])->name('profile.avatar.remove');
    Route::put('/profile/password', [ProfileController::class, 'updatePassword'])->name('profile.password');
    Route::middleware('super.admin')->group(function () {
        Route::post('/profile/admins', [ProfileController::class, 'storeAdmin'])->name('profile.admins.store');
        Route::put('/profile/admins/{user}', [ProfileController::class, 'updateAdmin'])->name('profile.admins.update');
        Route::delete('/profile/admins/{user}', [ProfileController::class, 'destroyAdmin'])->name('profile.admins.destroy');
    });
    Route::get('/payroll', function () {
        return redirect()->route('driver-payroll.index');
    });
    Route::get('/driver-payroll/{any?}', function ($any = null) {
        $target = $any ? '/driver-payments/'.$any : '/driver-payments';
        $query = request()->getQueryString();

        return redirect($query ? $target.'?'.$query : $target, 301);
    })->where('any', '.*');
    Route::get('/driver-payments', [DriverMonthlyPaymentController::class, 'index'])->name('driver-payroll.index');
    Route::post('/driver-payments/invoices', [DriverMonthlyPaymentController::class, 'store'])->name('driver-payments.invoices.store');
    Route::get('/driver-payments/invoices/{invoice}/pdf', [DriverMonthlyPaymentController::class, 'pdf'])
        ->whereNumber('invoice')
        ->name('driver-payments.invoices.pdf');
    Route::post('/driver-payments/invoices/{invoice}/paid', [DriverMonthlyPaymentController::class, 'markPaid'])
        ->whereNumber('invoice')
        ->name('driver-payments.invoices.pay');
    Route::get('/driver-payments/drivers/{user}', [DriverPayrollController::class, 'driver'])->name('driver-payroll.driver');
    Route::get('/driver-payments/drivers/{user}/bill-options', [DriverPayrollController::class, 'billOptions'])->name('driver-payroll.bill-options');
    Route::post('/driver-payments/generate', [DriverPayrollController::class, 'generate'])->name('driver-payroll.generate');
    Route::post('/driver-payments/drivers/{user}/generate-all', [DriverPayrollController::class, 'generateAll'])->name('driver-payroll.generate-all');
    Route::get('/driver-payments/{bill}', [DriverPayrollController::class, 'show'])
        ->whereNumber('bill')
        ->name('driver-payroll.show');
    Route::post('/driver-payments/{bill}/approve', [DriverPayrollController::class, 'approve'])
        ->whereNumber('bill')
        ->name('driver-payroll.approve');
    Route::post('/driver-payments/{bill}/pay', [DriverPayrollController::class, 'pay'])
        ->whereNumber('bill')
        ->name('driver-payroll.pay');
    Route::post('/driver-payments/{bill}/reject', [DriverPayrollController::class, 'reject'])
        ->whereNumber('bill')
        ->name('driver-payroll.reject');
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifications/clear', [NotificationController::class, 'clear'])
        ->name('notifications.clear');
    Route::get('/notifications/{notification}', [NotificationController::class, 'show'])
        ->whereNumber('notification')
        ->name('notifications.show');
    Route::post('/notifications/{notification}/read', [NotificationController::class, 'markRead'])
        ->whereNumber('notification')
        ->name('notifications.read');
    Route::delete('/notifications/{notification}', [NotificationController::class, 'destroy'])
        ->whereNumber('notification')
        ->name('notifications.destroy');
    Route::post('/vehicles/{vehicle}/assign-driver', [VehicleController::class, 'assignDriver'])
        ->name('vehicles.assign-driver');
    Route::post('/vehicles/{vehicle}/unassign', [VehicleController::class, 'unassign'])
        ->name('vehicles.unassign');
});

// Auth Routes (Public)
Route::group(['prefix' => 'auth'], function () {
    Route::get('login', function () {
        return view('pages.auth.login');
    })->name('login');
    Route::get('register', function () {
        return view('pages.auth.register');
    })->name('auth.register');
    Route::get('forgot-password', function () {
        return view('pages.auth.forgot-password');
    })->name('auth.forgot-password');
    Route::post('reset-password', [AuthController::class, 'resetPassword'])
        ->name('password.update');

    // Auth form submissions
    Route::post('login', [AuthController::class, 'login'])
        ->name('auth.login.submit');

    Route::post('register', [AuthController::class, 'register'])
        ->name('auth.register.submit');

    Route::post('forgot-password', [AuthController::class, 'forgotPassword'])
        ->name('auth.forgot-password.submit');
});
Route::get('reset-password/{token}', [AuthController::class, 'showResetPasswordForm'])
    ->name('password.reset');

Route::post('/stripe/webhook', StripeWebhookController::class)->name('stripe.webhook');
Route::match(['get', 'post'], '/payments/jazzcash/callback', [LocalPaymentCallbackController::class, 'jazzcash'])->name('payments.jazzcash.callback');
Route::match(['get', 'post'], '/payments/easypaisa/callback', [LocalPaymentCallbackController::class, 'easypaisa'])->name('payments.easypaisa.callback');
Route::get('/payments/stripe/complete', [InvoiceController::class, 'stripeComplete'])->name('payments.stripe.complete');
Route::get('/payments/stripe/cancel/{invoice}', [InvoiceController::class, 'stripeCancel'])->name('payments.stripe.cancel');

Route::get('/clear-cache', function () {
    Artisan::call('cache:clear');

    return 'Cache is cleared';
})->middleware(['auth', 'panel.admin'])->name('clear-cache');

// HTML 404 for unknown admin pages only. Do not use Route::any() here —
// it intercepts API POSTs and returns "CSRF token mismatch" instead of JSON.
// Keep {page} required so this never steals the real "/" login route.
// self/, parent/, and driver/ are mobile APIs (with or without the /api prefix).
Route::get('/{page}', function () {
    return response()->view('pages.error.404', [], 404);
})->where('page', '^(?!api/|self/|parent/|driver/).+$');
