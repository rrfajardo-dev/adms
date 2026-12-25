<?php

use Illuminate\Support\Facades\Route;

// Public landing page: applicants and HR personnel each go to their own sign-in.
Route::get('/', function () {
    return view('welcome');
})->name('welcome');

Auth::routes();

Route::group(['namespace' => 'App\Http\Controllers\Auth'],function()
{
    // -----------------------------login----------------------------------------//
    Route::controller(LoginController::class)->group(function () {
        Route::get('/login', 'login')->name('login');
        Route::post('/login', 'authenticate');
        Route::get('/logout', 'logout')->name('logout');
        Route::get('logout/page', 'logoutPage')->name('logout/page');
    });
Route::middleware(['auth:web', 'second'])->group(function () {
    
});
    // ------------------------------ register ----------------------------------//
    Route::controller(RegisterController::class)->group(function () {
        Route::get('/register', 'register')->name('register');
        Route::post('/register','storeUser')->name('register');    
    });

    // ----------------------------- forget password ----------------------------//
    Route::controller(ForgotPasswordController::class)->group(function () {
        Route::get('forget-password', 'showLinkRequestForm')->name('forget-password');
        Route::post('forget-password', 'sendResetLinkEmail');
    });

    // ----------------------------- reset password -----------------------------//
    Route::controller(ResetPasswordController::class)->group(function () {
        Route::get('reset-password/{token}', 'showResetForm');
        Route::post('reset-password', 'reset');
    });

    // ----------------------------- 2FA setup / verify -----------------------//
    Route::middleware('auth:web')->controller(TwoFactorController::class)->group(function () {
        Route::get('2fa/setup', 'show')->name('2fa/setup');
        Route::post('2fa/enable', 'enable')->name('2fa/enable');
        Route::post('2fa/disable', 'disable')->name('2fa/disable');
        Route::get('2fa/verify', 'showVerifyForm')->name('2fa/verify');
        Route::post('2fa/verify', 'verify')->name('2fa/verify.post');
    });
});

Route::group(['namespace' => 'App\Http\Controllers'],function()
{
    Route::middleware(['auth:web', '2fa'])->group(function () {
        // --------------------- main dashboard ------------------//
        Route::controller(HomeController::class)->group(function () {
            Route::get('/home', 'index')->name('home');
            Route::get('profile', 'profile')->name('profile');
            Route::get('settings', 'settings')->name('settings');
            Route::put('profile', 'updateProfile')->name('profile/update');
            Route::post('profile/theme', 'updateTheme')->name('profile/theme');
            Route::post('profile/avatar', 'updateAvatar')->name('profile/avatar');
            Route::delete('profile/avatar', 'removeAvatar')->name('profile/avatar.remove');
        });
    });



    // ------------------------ Transfer ------------------------//
    Route::middleware(['auth:web', '2fa'])->prefix('transfer')->group(function () {
        Route::controller(TransferController::class)->group(function () {
            Route::get('list', 'list')->name('transfer/list');
            Route::get('add', 'add')->name('transfer/add');
            Route::get('import', 'import')->name('transfer/import');
        });
    });
    // ------------------------ Application ------------------------//
    Route::middleware(['auth:web', '2fa'])->prefix('application')->group(function () {
        Route::controller(ApplicationController::class)->group(function () {
            Route::get('chat', 'chat')->name('application/chat');
            Route::get('calendar', 'calendar')->name('application/calendar');
            Route::get('email', 'email')->name('application/email');
        });
    });
    // ------------------------- User -----------------------------//
    Route::middleware(['auth:web', '2fa'])->prefix('user')->group(function () {
        Route::controller(UserController::class)->group(function () {
            // Each action needs its Spatie permission (the sidebar hides what the user cannot do).
            Route::get('list', 'list')->middleware('permission:view user')->name('user/list');
            Route::get('new', 'new')->middleware('permission:create user')->name('user/new');
            Route::post('/', 'store')->middleware('permission:create user')->name('user/store');
            Route::get('{user}', 'show')->middleware('permission:view user')->name('user/show');
            Route::get('{user}/edit', 'edit')->middleware('permission:edit user')->name('user/edit');
            Route::put('{user}', 'update')->middleware('permission:edit user')->name('user/update');
            Route::delete('{user}', 'destroy')->middleware('permission:delete user')->name('user/destroy');
        });
    });
    // ----------------------- Settings ----------------------------//
    Route::middleware(['auth:web', '2fa'])->prefix('setting')->group(function () {
        Route::controller(SettingsController::class)->group(function () {
            Route::get('general', 'general')->name('setting/general');
            Route::get('email', 'email')->name('setting/email');
            Route::get('payment', 'payment')->name('setting/payment');
            Route::get('currency', 'currency')->name('setting/currency');
            Route::get('grouppermissions', 'groupperMissions')->name('setting/grouppermissions');
            Route::get('createpermission', 'createpermission')->name('setting/createpermission');
            Route::get('taxrates', 'taxrates')->name('setting/taxrates');
        });
    });
});