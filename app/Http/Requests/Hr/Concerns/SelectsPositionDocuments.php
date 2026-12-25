<?php

namespace App\Http\Requests\Hr\Concerns;

use App\Models\DocumentType;

trait SelectsPositionDocuments
{
    /** @return array<string, list<string>> */
    protected function documentSelectionRules(): array
    {
        return [
            'documents'            => ['required', 'array'],
            'documents.*.include'  => ['nullable', 'boolean'],
            'documents.*.required' => ['nullable', 'boolean'],
        ];
    }

    protected function validateDocumentSelection($validator): void
    {
        $selected = $this->selectedDocuments();

        if ($selected === []) {
            $validator->errors()->add('documents', 'Select at least one document that applicants must submit.');

            return;
        }

        $valid = DocumentType::active()->whereIn('id', array_keys($selected))->count();
        if ($valid !== count($selected)) {
            $validator->errors()->add('documents', 'One of the selected documents is not valid.');
        }
    }

    /**
     * The documents ticked on the form as [document_type_id => ['is_required' => bool]], ready for sync().
     *
     * @return array<int, array{is_required: bool}>
     */
    public function selectedDocuments(): array
    {
        $selected = [];

        foreach ((array) $this->input('documents', []) as $typeId => $row) {
            if (! empty($row['include']) && ctype_digit((string) $typeId)) {
                $selected[(int) $typeId] = ['is_required' => ! empty($row['required'])];
            }
        }

        return $selected;
    }
}
