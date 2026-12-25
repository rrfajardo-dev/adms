<?php

namespace App\Http\Requests\Applicant;

use App\Models\ApplicantProfile;
use App\Support\ApplicantLocation;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('applicant') !== null;
    }

    public function rules(): array
    {
        return [
            'fname'               => ['required', 'string', 'max:100'],
            'mname'               => ['nullable', 'string', 'max:100'],
            'lname'               => ['required', 'string', 'max:100'],
            'qual'                => ['nullable', 'string', 'max:50'],
            'bdate'               => ['required', 'date', 'after:1900-01-01', 'before:today'],
            'gender'              => ['required', Rule::in(ApplicantProfile::GENDERS)],
            'phone'               => ['required', 'string', 'max:30', 'regex:/^\+?[0-9][0-9\s\-()]{6,28}$/'],
            'email'               => ['nullable', 'email:rfc', 'max:255'],
            'address'             => ['nullable', 'string', 'max:255'],
            'region_id'           => ['nullable', 'integer'],
            'province_area'       => ['nullable', 'string', 'max:30'],
            'locality'            => ['nullable', 'string', 'max:30'],
            'sub_municipality_id' => ['nullable', 'integer'],
            'barangay_id'         => ['nullable', 'integer'],
            'educ'                => ['nullable', 'string', 'max:255'],
            'eligibility'         => ['nullable', 'string', 'max:255'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            ApplicantLocation::validate($validator, $this->all());
        });
    }

    /** Personal fields plus the resolved location ids and the stored place names. */
    public function profileAttributes(): array
    {
        return array_merge(
            $this->safe()->only([
                'fname', 'mname', 'lname', 'qual', 'bdate', 'gender', 'phone', 'email', 'address', 'educ', 'eligibility',
            ]),
            ApplicantLocation::columnsFrom($this->validated())
        );
    }

    public function attributes(): array
    {
        return [
            'fname' => 'first name', 'mname' => 'middle name', 'lname' => 'last name',
            'qual' => 'qualifier', 'bdate' => 'birth date',
            'region_id' => 'region', 'province_area' => 'province', 'locality' => 'city or municipality',
            'sub_municipality_id' => 'district', 'barangay_id' => 'barangay',
            'educ' => 'education',
        ];
    }

    public function messages(): array
    {
        return [
            'phone.regex'   => 'Enter a valid phone number, e.g. 0917 123 4567 or +63 917 123 4567.',
            'bdate.before'  => 'The birth date must be a date in the past.',
        ];
    }
}
