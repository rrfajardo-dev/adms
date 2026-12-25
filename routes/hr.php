<?php

use App\Http\Controllers\Hr\ApplicantController;
use App\Http\Controllers\Hr\ApplicantDocumentController;
use App\Http\Controllers\Hr\AuditLogController;
use App\Http\Controllers\Hr\JobPositionController;
use App\Http\Controllers\Hr\StationController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| HR: job positions and applicant document management
|--------------------------------------------------------------------------
| Same guard and middleware as the rest of the HR area (auth + 2fa on the "web" guard), plus a
| Spatie permission per action. Applicants authenticate on a different guard and can never pass `auth`.
*/

Route::middleware(['auth:web', '2fa'])->prefix('hr')->name('hr.')->group(function () {

    // ----------------------------- Job positions -----------------------------
    Route::controller(JobPositionController::class)->prefix('job-positions')->name('positions.')->group(function () {
        Route::get('/', 'index')->middleware('permission:view job positions')->name('index');
        Route::get('create', 'create')->middleware('permission:create job positions')->name('create');
        Route::post('/', 'store')->middleware('permission:create job positions')->name('store');
        Route::get('{jobPosition}', 'show')->whereNumber('jobPosition')->middleware('permission:view job positions')->name('show');
        Route::get('{jobPosition}/edit', 'edit')->whereNumber('jobPosition')->middleware('permission:edit job positions')->name('edit');
        Route::put('{jobPosition}', 'update')->whereNumber('jobPosition')->middleware('permission:edit job positions')->name('update');
        Route::put('{jobPosition}/documents', 'updateDocuments')->whereNumber('jobPosition')->middleware('permission:edit job positions')->name('documents');
            Route::post('{jobPosition}/state', 'transition')->whereNumber('jobPosition')->middleware('permission:publish job positions')->name('state');
    });

    // ------------------------------- Stations --------------------------------
    Route::controller(StationController::class)->prefix('stations')->name('stations.')->group(function () {
        Route::get('/', 'index')->middleware('permission:view stations')->name('index');
        Route::get('create', 'create')->middleware('permission:create stations')->name('create');
        Route::post('/', 'store')->middleware('permission:create stations')->name('store');
        Route::get('{station}/edit', 'edit')->whereNumber('station')->middleware('permission:edit stations')->name('edit');
        Route::put('{station}', 'update')->whereNumber('station')->middleware('permission:edit stations')->name('update');
        Route::delete('{station}', 'destroy')->whereNumber('station')->middleware('permission:delete stations')->name('destroy');
    });

    // ------------------------------- Applicants -------------------------------
    Route::prefix('applicants')->name('applicants.')->group(function () {
        Route::get('/', [ApplicantController::class, 'index'])->middleware('permission:view applicants')->name('index');
        Route::get('export', [ApplicantController::class, 'export'])->middleware('permission:export applicants')->name('export');
        Route::put('{applicant}/status', [ApplicantController::class, 'updateStatus'])->whereNumber('applicant')->middleware('permission:disable applicant accounts')->name('status');

        Route::scopeBindings()->group(function () {
            Route::get('{applicant}', [ApplicantController::class, 'show'])->whereNumber('applicant')->middleware('permission:view applicants')->name('show');

            Route::get('{applicant}/documents/archive', [ApplicantDocumentController::class, 'archive'])
                ->whereNumber('applicant')->middleware('permission:download applicant documents')->name('documents.archive');
            Route::get('{applicant}/documents/{document}', [ApplicantDocumentController::class, 'show'])
                ->whereNumber(['applicant', 'document'])->middleware('permission:view applicant documents')->name('documents.show');
            Route::get('{applicant}/documents/{document}/download', [ApplicantDocumentController::class, 'download'])
                ->whereNumber(['applicant', 'document'])->middleware('permission:download applicant documents')->name('documents.download');
        });
    });

    // -------------------------------- Audit logs -------------------------------
    Route::controller(AuditLogController::class)->prefix('audit-logs')->name('audit-logs.')->middleware(['audit-logs', 'permission:view audit logs'])->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('{auditLog}', 'show')->whereNumber('auditLog')->name('show');
    });
});
