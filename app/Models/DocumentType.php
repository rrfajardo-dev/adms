<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DocumentType extends Model
{
    protected $fillable = ['code', 'name', 'description', 'required_by_default', 'allows_multiple', 'max_files', 'sort_order', 'is_active'];

    protected function casts(): array
    {
        return [
            'required_by_default' => 'boolean',
            'allows_multiple' => 'boolean',
            'is_active'       => 'boolean',
        ];
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered($query)
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }

    public function jobPositions(): BelongsToMany
    {
        return $this->belongsToMany(JobPosition::class)->withPivot('is_required');
    }

    public function documents(): HasMany
    {
        return $this->hasMany(ApplicantDocument::class);
    }

    /** How many files an applicant may keep for this type within one application. */
    public function fileLimit(): int
    {
        return $this->allows_multiple ? max(1, (int) $this->max_files) : 1;
    }
}
