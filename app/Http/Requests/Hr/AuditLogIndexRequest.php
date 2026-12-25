<?php

namespace App\Http\Requests\Hr;

use Illuminate\Foundation\Http\FormRequest;

class AuditLogIndexRequest extends FormRequest
{
    public function authorize(): bool
    {
        return config('dms.audit_logs.enabled') && (bool) $this->user()?->can('view audit logs');
    }

    public function rules(): array
    {
        return [
            'from'      => ['nullable', 'date'],
            'to'        => ['nullable', 'date', 'after_or_equal:from'],
            'actor'     => ['nullable', 'string', 'max:255'],
            'event'     => ['nullable', 'string', 'max:80'],
            'applicant' => ['nullable', 'string', 'max:255'],
            'document'  => ['nullable', 'string', 'max:255'],
        ];
    }
}
