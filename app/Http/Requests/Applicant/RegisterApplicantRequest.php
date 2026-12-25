<?php

namespace App\Http\Requests\Applicant;

use App\Models\PrivacyNotice;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

class RegisterApplicantRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['email' => mb_strtolower(trim((string) $this->input('email')))]);
    }

    public function rules(): array
    {
        return [
            'email'          => ['required', 'string', 'email:rfc', 'max:255', 'unique:applicants,email'],
            'password'       => ['required', 'string', 'confirmed', Password::min(8)->letters()->numbers()],
            // Consent is mandatory: the box must be ticked, and it must refer to the notice that is current now.
            'consent'        => ['accepted'],
            'notice_version' => ['required', 'string'],
        ];
    }

    public function after(): array
    {
        return [
            function ($validator) {
                $notice = PrivacyNotice::current();

                if (! $notice) {
                    $validator->errors()->add('consent', 'Registration is temporarily unavailable because no Privacy Notice has been published.');
                } elseif ($this->input('notice_version') !== $notice->version) {
                    $validator->errors()->add('consent', 'The Privacy Notice was updated. Please review it and tick the box again.');
                }
            },
        ];
    }

    public function messages(): array
    {
        return [
            'email.unique'     => 'An account with this email address already exists.',
            'email.email'      => 'Enter a valid email address.',
            'consent.accepted' => 'You must read and accept the Privacy Notice and give your consent to register.',
        ];
    }
}
