<?php

use App\Http\Controllers\Bookings\BookingCancellationController;
use App\Http\Controllers\Bookings\BookingController;
use App\Http\Controllers\Bookings\ClassSessionBookingController;
use App\Http\Controllers\Credits\CreditHistoryController;
use App\Http\Controllers\Credits\MemberCreditController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Demo\DemoLoginController;
use App\Http\Controllers\Invitations\StaffInvitationAcceptanceController;
use App\Http\Controllers\Invitations\StaffInvitationController;
use App\Http\Controllers\Payments\CreditPackCheckoutController;
use App\Http\Controllers\Payments\CreditPackController;
use App\Http\Controllers\Payments\StripeWebhookController;
use App\Http\Controllers\PublicTimetable\PublicTimetableController;
use App\Http\Controllers\Register\AttendanceController;
use App\Http\Controllers\Register\ClassRegisterController;
use App\Http\Controllers\Register\TeachingController;
use App\Http\Controllers\Reports\StudioOverviewController;
use App\Http\Controllers\Studios\StudioController;
use App\Http\Controllers\Studios\StudioInvitationController;
use App\Http\Controllers\Studios\StudioMemberController;
use App\Http\Controllers\Studios\StudioMembershipController;
use App\Http\Controllers\Studios\StudioSettingsController;
use App\Http\Controllers\Timetable\ClassScheduleController;
use App\Http\Controllers\Timetable\ClassScheduleEndController;
use App\Http\Controllers\Timetable\ClassSessionCancellationController;
use App\Http\Controllers\Timetable\ClassSessionController;
use App\Http\Controllers\Timetable\ClassTypeController;
use App\Http\Controllers\Waitlist\WaitlistEntryController;
use App\Http\Middleware\SetCurrentStudio;
use Illuminate\Support\Facades\Route;

Route::inertia('/', 'Home')->name('home');

Route::get('studios/{studio}/timetable', PublicTimetableController::class)->name('timetable.show');

// Signed links from the invitation email. Viewing works signed out; accepting needs the invited account.
Route::get('invitations/{invitation}', [StaffInvitationController::class, 'show'])
    ->middleware('signed')
    ->name('invitations.show');
Route::post('invitations/{invitation}/accept', [StaffInvitationAcceptanceController::class, 'store'])
    ->middleware(['signed', 'auth', 'verified'])
    ->name('invitations.accept');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', DashboardController::class)->name('dashboard');

    Route::get('studios/create', [StudioController::class, 'create'])->name('studios.create');
    Route::post('studios', [StudioController::class, 'store'])->name('studios.store');
    Route::post('studios/{studio}/membership', [StudioMembershipController::class, 'store'])->name('studios.membership.store');

    // /s/{studio} itself is kept for the public timetable.
    Route::prefix('s/{studio}')
        ->middleware(SetCurrentStudio::class)
        ->name('studios.')
        ->group(function () {
            Route::get('credits', [CreditHistoryController::class, 'index'])->name('credits.index');
            Route::post('credit-packs/{creditPack}/checkout', [CreditPackCheckoutController::class, 'store'])
                ->middleware('throttle:10,1')
                ->name('credit-packs.checkout');
            Route::post('sessions/{session}/bookings', [ClassSessionBookingController::class, 'store'])
                ->middleware('throttle:30,1')
                ->name('sessions.bookings.store');
            Route::post('sessions/{session}/waitlist', [WaitlistEntryController::class, 'store'])
                ->middleware('throttle:30,1')
                ->name('sessions.waitlist.store');
            Route::delete('sessions/{session}/waitlist', [WaitlistEntryController::class, 'destroy'])
                ->name('sessions.waitlist.destroy');

            Route::get('bookings', [BookingController::class, 'index'])->name('bookings.index');
            Route::post('bookings/{booking}/cancel', [BookingCancellationController::class, 'store'])
                ->can('cancel', 'booking')
                ->name('bookings.cancel');

            Route::get('settings', [StudioSettingsController::class, 'edit'])
                ->can('update', 'studio')
                ->name('settings.edit');
            Route::patch('settings', [StudioSettingsController::class, 'update'])
                ->can('update', 'studio')
                ->name('settings.update');

            Route::get('members', [StudioMemberController::class, 'index'])
                ->can('viewMembers', 'studio')
                ->name('members.index');
            Route::post('members/{member}/credits', [MemberCreditController::class, 'store'])
                ->can('grantCredits', 'studio')
                ->name('members.credits.store');

            Route::post('invitations', [StudioInvitationController::class, 'store'])
                ->can('invite', 'studio')
                ->middleware('throttle:20,1')
                ->name('invitations.store');

            Route::resource('class-types', ClassTypeController::class)
                ->only(['index', 'create', 'store', 'edit', 'update'])
                ->parameters(['class-types' => 'classType'])
                ->middleware('can:manageTimetable,studio');

            Route::resource('credit-packs', CreditPackController::class)
                ->only(['index', 'create', 'store', 'edit', 'update'])
                ->parameters(['credit-packs' => 'creditPack'])
                ->middleware('can:manageCreditPacks,studio');

            Route::resource('schedules', ClassScheduleController::class)
                ->only(['index', 'create', 'store'])
                ->middleware('can:manageTimetable,studio');

            Route::get('overview', [StudioOverviewController::class, 'index'])
                ->can('viewReports', 'studio')
                ->name('overview.index');

            Route::get('teaching', [TeachingController::class, 'index'])
                ->can('teach', 'studio')
                ->name('teaching.index');
            Route::get('teaching/{session}', [ClassRegisterController::class, 'show'])
                ->middleware(['can:teach,studio', 'can:takeRegister,session'])
                ->name('teaching.show');
            Route::put('teaching/{session}/bookings/{booking}', [AttendanceController::class, 'update'])
                ->middleware(['can:teach,studio', 'can:takeRegister,session'])
                ->name('teaching.attendance.update');

            Route::get('sessions', [ClassSessionController::class, 'index'])
                ->can('manageTimetable', 'studio')
                ->name('sessions.index');
            Route::post('sessions/{session}/cancel', [ClassSessionCancellationController::class, 'store'])
                ->can('manageTimetable', 'studio')
                ->name('sessions.cancel');

            Route::post('schedules/{schedule}/end', [ClassScheduleEndController::class, 'store'])
                ->can('manageTimetable', 'studio')
                ->name('schedules.end');
        });
});

require __DIR__.'/settings.php';

Route::post('demo-login/{role}', [DemoLoginController::class, 'store'])
    ->middleware('throttle:20,1')
    ->name('demo-login.store');

// Signed by Stripe rather than a CSRF token or a login.
Route::post('stripe/webhook', StripeWebhookController::class)->name('stripe.webhook');
