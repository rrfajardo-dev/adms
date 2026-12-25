<?php

namespace App\Policies;

use App\Models\Applicant;
use App\Models\JobApplication;
use App\Models\User;

class JobApplicationPolicy
{
    /** Applicants see only their own applications; HR needs the applicant-viewing permission. */
    public function view(Applicant|User $actor, JobApplication $application): bool
    {
        return $actor instanceof Applicant
            ? $application->applicant_id === $actor->id
            : $actor->can('view applicants');
    }

    /** Uploading, replacing, deleting documents and submitting: owner only, and only while the position is open. */
    public function update(Applicant|User $actor, JobApplication $application): bool
    {
        return $actor instanceof Applicant
            && $application->applicant_id === $actor->id
            && $application->jobPosition->isOpen();
    }

    /** An application can only be withdrawn by its owner before it has been submitted. */
    public function delete(Applicant|User $actor, JobApplication $application): bool
    {
        return $actor instanceof Applicant
            && $application->applicant_id === $actor->id
            && ! $application->isSubmitted();
    }
}
