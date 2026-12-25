<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * An applicant's application for exactly one job position. (Named JobApplication to stay clear of
 * Illuminate's Application class; the table is `applications`.) It intentionally has no status.
 */
class JobApplication extends Model
{
    protected $table = 'applications';

    protected $fillable = ['applicant_id', 'job_position_id', 'submitted_at'];

    protected function casts(): array
    {
        return ['submitted_at' => 'datetime'];
    }

    public function applicant(): BelongsTo
    {
        return $this->belongsTo(Applicant::class);
    }

    public function jobPosition(): BelongsTo
    {
        return $this->belongsTo(JobPosition::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(ApplicantDocument::class, 'application_id');
    }

    public function isSubmitted(): bool
    {
        return $this->submitted_at !== null;
    }

    /** Required document types of the position that have no uploaded file yet. */
    public function missingRequiredDocumentTypes()
    {
        $uploaded = $this->documents->pluck('document_type_id')->unique();

        return $this->jobPosition->requiredDocumentTypes()->reject(fn ($type) => $uploaded->contains($type->id));
    }
}
