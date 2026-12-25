<?php

namespace App\Http\Requests\Hr;

use App\Http\Requests\Hr\Concerns\SelectsPositionDocuments;
use Illuminate\Foundation\Http\FormRequest;

/** Validates a documents-only update for an existing job position. */
class JobPositionDocumentsRequest extends FormRequest
{
    use SelectsPositionDocuments;

    public function authorize(): bool
    {
        return (bool) $this->user()?->can('edit job positions');
    }

    public function rules(): array
    {
        return $this->documentSelectionRules();
    }

    public function after(): array
    {
        return [
            function ($validator) {
                $this->validateDocumentSelection($validator);
            },
        ];
    }
}
