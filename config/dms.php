<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Applicant document uploads
    |--------------------------------------------------------------------------
    | Files are stored on the private "local" disk (storage/app/private) and are only ever
    | delivered through authorised controller routes. Keep max_upload_kb at or below the PHP
    | upload_max_filesize / post_max_size limits of the web server.
    */
    'documents' => [
        'disk'          => env('DMS_DOCUMENT_DISK', 'local'),
        'directory'     => 'applicants',
        'max_upload_kb' => (int) env('DMS_MAX_UPLOAD_KB', 5120),
    ],

    /*
    |--------------------------------------------------------------------------
    | Applicant two-factor authentication
    |--------------------------------------------------------------------------
    | Applicant 2FA is skipped when either switch is false:
    | TWO_FACTOR_ENABLED (HR and applicants) or APPLICANT_TWO_FACTOR_ENABLED (applicants only).
    */
    'applicant_two_factor' => [
        'enabled'        => filter_var(env('TWO_FACTOR_ENABLED', true), FILTER_VALIDATE_BOOLEAN)
            && filter_var(env('APPLICANT_TWO_FACTOR_ENABLED', true), FILTER_VALIDATE_BOOLEAN),
        'recovery_codes' => 8,
        'window'         => 1,
    ],

    /*
    |--------------------------------------------------------------------------
    | Audit logs
    |--------------------------------------------------------------------------
    | AUDIT_LOGS_ENABLED=false stops new audit rows and hides the HR audit screens.
    */
    'audit_logs' => [
        'enabled' => filter_var(env('AUDIT_LOGS_ENABLED', true), FILTER_VALIDATE_BOOLEAN),
    ],

    'themes' => ['light', 'dark'],
];
