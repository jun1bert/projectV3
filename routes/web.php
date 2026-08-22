<?php

use App\Http\Controllers\AppointmentController;
use App\Http\Controllers\AppointmentPaymentController;
use App\Http\Controllers\CustomerBookingController;
use App\Http\Controllers\GalleryController;
use App\Http\Controllers\InvoiceController;
use App\Http\Controllers\MembershipController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ServiceController;
use App\Http\Controllers\StaffController;
use App\Http\Controllers\WelcomeController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| PUBLIC
|--------------------------------------------------------------------------
*/
Route::get('/', [WelcomeController::class, 'index'])
    ->name('welcome');

/*
|--------------------------------------------------------------------------
| AUTH DASHBOARD
|--------------------------------------------------------------------------
*/
Route::get('/dashboard', [AppointmentController::class, 'dashboard'])
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::get('/my-bookings', [CustomerBookingController::class, 'index'])
    ->middleware(['auth', 'verified', 'role:customer'])
    ->name('customer.bookings.index');

/*
|--------------------------------------------------------------------------
| APPOINTMENTS (CUSTOMER)
|--------------------------------------------------------------------------
*/
Route::post('/appointments', [AppointmentController::class, 'store'])
    ->middleware('throttle:5,1')
    ->name('appointments.store');

/*
|--------------------------------------------------------------------------
| APPOINTMENTS VIEW (ADMIN / STAFF / MANAGEMENT)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:admin,staff,reception,management'])->group(function () {

    Route::get('/appointments', [AppointmentController::class, 'index'])
        ->name('appointments.index');

    Route::get('/appointments/{id}/consent/signature', [AppointmentController::class, 'consentSignature'])
        ->name('appointments.consent.signature');

    Route::get('/consents/{consent}/signature', [AppointmentController::class, 'signedConsentSignature'])
        ->name('consents.signature');

    Route::post('/appointments/{id}/consent', [AppointmentController::class, 'storeConsent'])
        ->name('appointments.consent.store');

    Route::patch('/appointments/{appointment}/participants/{participant}/services/{service}', [AppointmentController::class, 'updateServiceStatus'])
        ->name('appointments.services.status');

    Route::delete('/appointments/{appointment}/participants/{participant}/services/{service}', [AppointmentController::class, 'removeServiceLine'])
        ->name('appointments.services.destroy');

    Route::get('/appointments/{id}', [AppointmentController::class, 'show'])
        ->name('appointments.show');

    Route::get('/clients/search', [AppointmentController::class, 'searchClients'])
        ->name('clients.search');
});

/*
|--------------------------------------------------------------------------
| APPOINTMENT MANAGEMENT (ADMIN / MANAGEMENT ONLY)
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:admin,management,reception'])->group(function () {

    Route::post('/appointments/{id}/status', [AppointmentController::class, 'updateStatus'])
        ->name('appointments.updateStatus');

    Route::put('/appointments/{id}', [AppointmentController::class, 'update'])
        ->name('appointments.update');
    Route::patch('/appointments/{appointment}/participants/{participant}/services/{service}/assignment', [AppointmentController::class, 'updateServiceAssignment'])
        ->name('appointments.services.assignment');

    Route::post('/service-packages/{package}/appointments', [AppointmentController::class, 'scheduleNextPackageSession'])
        ->name('service-packages.sessions.store');
});

/*
|--------------------------------------------------------------------------
| WALK-IN APPOINTMENT
|--------------------------------------------------------------------------
*/
Route::post('/appointments/walk-in', [AppointmentController::class, 'storeWalkIn'])
    ->middleware(['auth', 'role:admin,management,reception'])
    ->name('appointments.walkin.store');

/*
|--------------------------------------------------------------------------
| STAFF MODULE
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:admin,management'])->group(function () {

    Route::get('/staff', [StaffController::class, 'index'])
        ->name('staff.index');

    Route::post('/staff', [StaffController::class, 'store'])
        ->name('staff.store');

    Route::put('/staff/{id}', [StaffController::class, 'update'])
        ->name('staff.update');

    Route::delete('/staff/{id}', [StaffController::class, 'destroy'])
        ->name('staff.destroy');
});

/*
|--------------------------------------------------------------------------
| MEMBERSHIPS
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:admin,management,reception'])->group(function () {
    Route::get('/memberships', [MembershipController::class, 'index'])
        ->name('memberships.index');

    Route::post('/memberships/enroll', [MembershipController::class, 'enroll'])
        ->name('memberships.enroll');

    Route::put('/memberships/{membership}', [MembershipController::class, 'updateMembership'])
        ->name('memberships.update');

    Route::patch('/memberships/{membership}/cancel', [MembershipController::class, 'cancel'])
        ->name('memberships.cancel');

    Route::post('/clients/{client}/photo', [MembershipController::class, 'updateClientPhoto'])
        ->name('clients.photo.update');

    Route::delete('/clients/{client}/photo', [MembershipController::class, 'removeClientPhoto'])
        ->name('clients.photo.destroy');
});

Route::middleware(['auth', 'role:admin,management'])->group(function () {
    Route::post('/memberships/plans', [MembershipController::class, 'storePlan'])
        ->name('memberships.plans.store');

    Route::put('/memberships/plans/{plan}', [MembershipController::class, 'updatePlan'])
        ->name('memberships.plans.update');
});

/*
|--------------------------------------------------------------------------
| SERVICES MODULE
|--------------------------------------------------------------------------
*/
Route::middleware(['auth', 'role:admin,management'])->group(function () {

    Route::get('/services', [ServiceController::class, 'index'])
        ->name('services.index');

    Route::get('/consent-forms/{key}/preview', [ServiceController::class, 'previewConsentForm'])
        ->name('consent-forms.preview');

    Route::post('/services', [ServiceController::class, 'store'])
        ->name('services.store');

    Route::put('/services/{id}', [ServiceController::class, 'update'])
        ->name('services.update');

    Route::delete('/services/{id}', [ServiceController::class, 'destroy'])
        ->name('services.destroy');


});

/*
|--------------------------------------------------------------------------
| APPOINTMENT PAYMENTS
|--------------------------------------------------------------------------
*/
Route::post('/appointments/{id}/payment', [AppointmentPaymentController::class, 'store'])
    ->middleware(['auth', 'role:admin,management,reception'])
    ->name('appointments.payment.store');

/*
|--------------------------------------------------------------------------
| RECEIPT
|--------------------------------------------------------------------------
*/
Route::get('/invoices/{id}/receipt', [InvoiceController::class, 'receipt'])
    ->middleware(['auth', 'role:admin,management,reception'])
    ->name('invoices.receipt');

/*
|--------------------------------------------------------------------------
| REPORTS
|--------------------------------------------------------------------------
| Admin / Management Only
*/
Route::middleware(['auth', 'role:admin,management'])->group(function () {

    Route::get('/reports', [ReportController::class, 'index'])
        ->name('reports.index');

    Route::get('/reports/customer-services', [ReportController::class, 'customerServices'])
        ->name('reports.customer-services');

    Route::get('/reports/download', [ReportController::class, 'downloadReport'])
        ->name('reports.download');
});

/*
|--------------------------------------------------------------------------
| GALLERY MODULE
|--------------------------------------------------------------------------
*/
Route::prefix('gallery')
    ->name('gallery.')
    ->middleware(['auth', 'role:admin,management,reception'])
    ->group(function () {

        Route::get('/', [GalleryController::class, 'index'])
            ->name('index');

        Route::post('/', [GalleryController::class, 'store'])
            ->name('store');

        Route::patch('/{image}/toggle-publish', [GalleryController::class, 'togglePublish'])
            ->name('togglePublish');

        Route::delete('/{image}', [GalleryController::class, 'destroy'])
            ->name('destroy');
    });

/*
|--------------------------------------------------------------------------
| PROFILE
|--------------------------------------------------------------------------
*/
Route::middleware('auth')->group(function () {

    Route::get('/profile', [ProfileController::class, 'edit'])
        ->name('profile.edit');

    Route::patch('/profile', [ProfileController::class, 'update'])
        ->name('profile.update');

    Route::delete('/profile', [ProfileController::class, 'destroy'])
        ->name('profile.destroy');
});

/*
|--------------------------------------------------------------------------
| LOGOUT
|--------------------------------------------------------------------------
*/
Route::post('/logout', function (Request $request) {
    Auth::logout();

    $request->session()->invalidate();
    $request->session()->regenerateToken();

    return redirect('/login');
})->middleware('auth')->name('logout');

require __DIR__.'/auth.php';
