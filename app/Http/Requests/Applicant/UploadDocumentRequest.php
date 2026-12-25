<?php

namespace App\Http\Requests\Applicant;

use App\Rules\SafePdf;
use Illuminate\Foundation\Http\FormRequest;

class UploadDocumentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('applicant') !== null;
    }

    public function rules(): array
    {
        return [
            'file' => [
                'required',
                'file',
                'max:' . config('dms.documents.max_upload_kb'),
                'extensions:pdf',
                'mimetypes:application/pdf',
                new SafePdf(),
            ],
        ];
    }

    public function attributes(): array
    {
        return ['file' => 'document'];
    }

    public function messages(): array
    {
        return [
            'file.required'   => 'Choose a PDF file to upload.',
            'file.max'        => 'The document may not be larger than ' . round(config('dms.documents.max_upload_kb') / 1024, 1) . ' MB.',
            'file.extensions' => 'The document must be a PDF file.',
            'file.mimetypes'  => 'The document must be a PDF file.',
            'file.uploaded'   => 'The document could not be uploaded. It may be larger than the server allows.',
        ];
    }
}
