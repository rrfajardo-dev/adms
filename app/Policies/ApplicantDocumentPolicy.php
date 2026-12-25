<?php

namespace App\Policies;

use App\Models\Applicant;
use App\Models\ApplicantDocument;
use App\Models\User;

class ApplicantDocumentPolicy
{
    public function view(Applicant|User $actor, ApplicantDocument $document): bool
    {
        return $actor instanceof Applicant
            ? $document->applicant_id === $actor->id
            : $actor->can('view applicant documents');
    }

    public function download(Applicant|User $actor, ApplicantDocument $document): bool
    {
        return $actor instanceof Applicant
            ? $document->applicant_id === $actor->id
            : $actor->can('download applicant documents');
    }

    /** Replace or delete: owner only, and only while the position is still open. */
    public function update(Applicant|User $actor, ApplicantDocument $document): bool
    {
        return $actor instanceof Applicant
            && $document->applicant_id === $actor->id
            && $document->application->jobPosition->isOpen();
    }

    public function delete(Applicant|User $actor, ApplicantDocument $document): bool
    {
        return $this->update($actor, $document);
    }
}
