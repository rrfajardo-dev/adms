<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApplicantDocument extends Model
{
    protected $fillable = [
        'applicant_id', 'application_id', 'document_type_id',
        'original_name', 'stored_name', 'path', 'mime_type', 'size', 'checksum',
    ];

    /** The storage path is internal and must never be sent to a browser. */
    protected $hidden = ['path', 'stored_name'];

    public function applicant(): BelongsTo
    {
        return $this->belongsTo(Applicant::class);
    }

    public function application(): BelongsTo
    {
        return $this->belongsTo(JobApplication::class, 'application_id');
    }

    public function documentType(): BelongsTo
    {
        return $this->belongsTo(DocumentType::class);
    }

    public function getSizeForHumansAttribute(): string
    {
        $size = (int) $this->size;

        return $size >= 1048576
            ? number_format($size / 1048576, 1) . ' MB'
            : number_format(max($size, 1) / 1024, 0) . ' KB';
    }
}
