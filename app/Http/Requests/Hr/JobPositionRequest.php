<?php

namespace App\Http\Requests\Hr;

use App\Http\Requests\Hr\Concerns\SelectsPositionDocuments;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Validates create and update of a job position, including its list of requested documents. */
class JobPositionRequest extends FormRequest
{
    use SelectsPositionDocuments;

    public function authorize(): bool
    {
        $permission = $this->route('jobPosition') ? 'edit job positions' : 'create job positions';

        return (bool) $this->user()?->can($permission);
    }

    protected function prepareForValidation(): void
    {
        if ($this->input('salary') === '') {
            $this->merge(['salary' => null]);
        }
    }

    public function rules(): array
    {
        $position = $this->route('jobPosition');

        return [
            'title'                => ['required', 'string', 'max:255'],
            'item_number'          => ['nullable', 'string', 'max:50', Rule::unique('job_positions', 'item_number')->ignore($position)],
            'station_id'           => ['required', 'integer', 'exists:stations,id'],
            'office_id'            => ['required', 'integer', 'exists:offices,id'],
            'salary_grade'         => ['required', 'string', 'max:50'],
            'salary'               => ['nullable', 'numeric', 'min:0'],
            'training'             => ['nullable', 'string'],
            'experience'           => ['nullable', 'string'],
            'eligibility'          => ['nullable', 'string'],
            'competency'           => ['nullable', 'string'],
            'description'          => ['required', 'string', 'max:20000'],
            'qualifications'       => ['required', 'string', 'max:20000'],
            'closing_date'         => ['nullable', 'date', $position ? 'after:2000-01-01' : 'after_or_equal:today'],
        ] + $this->documentSelectionRules();
    }

    public function attributes(): array
    {
        return [
            'item_number'    => 'item number',
            'station_id'     => 'station',
            'office_id'      => 'office',
            'salary_grade'   => 'salary grade',
            'salary'         => 'annual salary',
            'closing_date'   => 'closing date',
        ];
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
