<?php

use App\Http\Controllers\Applicant\Auth\LoginController;
use App\Http\Controllers\Applicant\Auth\PasswordResetController;
use App\Http\Controllers\Applicant\Auth\RegisterController;
use App\Http\Controllers\Applicant\Auth\TwoFactorController;
use App\Http\Controllers\Applicant\ApplicationController;
use App\Http\Controllers\Applicant\DashboardController;
use App\Http\Controllers\Applicant\DocumentController;
use App\Http\Controllers\Applicant\JobPositionController;
use App\Http\Controllers\Applicant\LocationController;
use App\Http\Controllers\Applicant\ProfileController;
use App\Http\Controllers\Applicant\SettingsController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Applicant portal
|--------------------------------------------------------------------------
| Everything lives under /applicant and uses the separate "applicant" guard.
| HR routes (routes/web.php, routes/hr.php) use the default "web" guard, so neither audience can
| reach the other's pages.
*/

Route::prefix('applicant')->name('applicant.')->group(function () {

    // ---------------------------- Public / guests ----------------------------
    Route::get('privacy-notice', [RegisterController::class, 'privacy'])->name('privacy');

    Route::middleware('guest:applicant')->group(function () {
        Route::get('register', [RegisterController::class, 'create'])->name('register');
        Route::post('register', [RegisterController::class, 'store'])->middleware('throttle:applicant-register')->name('register.store');

        Route::get('login', [LoginController::class, 'create'])->name('login');
        Route::post('login', [LoginController::class, 'store'])->middleware('throttle:applicant-login')->name('login.store');

        Route::get('forgot-password', [PasswordResetController::class, 'request'])->name('password.request');
        Route::post('forgot-password', [PasswordResetController::class, 'email'])->middleware('throttle:applicant-password')->name('password.email');
        Route::get('reset-password/{token}', [PasswordResetController::class, 'reset'])->name('password.reset');
        Route::post('reset-password', [PasswordResetController::class, 'update'])->middleware('throttle:applicant-password')->name('password.update');
    });

    // ------------------- Signed in, two-factor not necessarily done ----------------
    Route::middleware(['auth:applicant', 'applicant.active'])->group(function () {
        Route::post('logout', [LoginController::class, 'destroy'])->name('logout');

        Route::prefix('two-factor')->name('2fa.')->controller(TwoFactorController::class)->group(function () {
            Route::get('/', 'intro')->name('intro');
            Route::get('setup', 'setup')->name('setup');
            Route::post('confirm', 'confirm')->middleware('throttle:applicant-2fa')->name('confirm');
            Route::get('challenge', 'challenge')->name('challenge');
            Route::post('challenge', 'verify')->middleware('throttle:applicant-2fa')->name('verify');
        });
    });

    // ------------------ Signed in AND two-factor verified ------------------
    Route::middleware(['auth:applicant', 'applicant.active', 'applicant.2fa'])->group(function () {
        Route::get('/', fn () => redirect()->route('applicant.dashboard'));
        Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');

        Route::get('personal-information', [ProfileController::class, 'edit'])->name('profile');
        Route::put('personal-information', [ProfileController::class, 'update'])->name('profile.update');
        Route::get('locations/provinces', [LocationController::class, 'provinces'])->name('locations.provinces');
        Route::get('locations/localities', [LocationController::class, 'localities'])->name('locations.localities');
        Route::get('locations/sub-municipalities', [LocationController::class, 'subMunicipalities'])->name('locations.sub-municipalities');
        Route::get('locations/barangays', [LocationController::class, 'barangays'])->name('locations.barangays');

        Route::get('jobs', [JobPositionController::class, 'index'])->name('jobs.index');
        Route::get('jobs/{position}', [JobPositionController::class, 'show'])->whereNumber('position')->name('jobs.show');
        Route::post('jobs/{position}/apply', [JobPositionController::class, 'apply'])->whereNumber('position')->name('jobs.apply');

        Route::get('applications', [ApplicationController::class, 'index'])->name('applications.index');
        Route::get('applications/{application}', [ApplicationController::class, 'show'])->whereNumber('application')->name('applications.show');
        Route::post('applications/{application}/submit', [ApplicationController::class, 'submit'])->whereNumber('application')->name('applications.submit');
        Route::delete('applications/{application}', [ApplicationController::class, 'destroy'])->whereNumber('application')->name('applications.destroy');

        Route::get('documents', [DocumentController::class, 'index'])->name('documents.index');
        Route::post('applications/{application}/documents/{type}', [DocumentController::class, 'store'])
            ->whereNumber(['application', 'type'])->name('documents.store');
        Route::get('documents/{document}', [DocumentController::class, 'show'])->whereNumber('document')->name('documents.show');
        Route::get('documents/{document}/download', [DocumentController::class, 'download'])->whereNumber('document')->name('documents.download');
        Route::put('documents/{document}', [DocumentController::class, 'replace'])->whereNumber('document')->name('documents.replace');
        Route::delete('documents/{document}', [DocumentController::class, 'destroy'])->whereNumber('document')->name('documents.destroy');

        Route::get('settings', [SettingsController::class, 'edit'])->name('settings');
        Route::post('settings/theme', [SettingsController::class, 'updateTheme'])->name('theme');
        Route::put('settings/password', [SettingsController::class, 'updatePassword'])->name('settings.password');
        Route::post('settings/recovery-codes', [SettingsController::class, 'regenerateRecoveryCodes'])->middleware('throttle:applicant-2fa')->name('settings.recovery-codes');
        Route::post('settings/reset-authenticator', [SettingsController::class, 'resetAuthenticator'])->middleware('throttle:applicant-2fa')->name('settings.reset-authenticator');
    });
});
