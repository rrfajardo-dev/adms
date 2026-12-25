<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class JobPosition extends Model
{
    public const DRAFT = 'draft';
    public const PUBLISHED = 'published';
    public const CLOSED = 'closed';
    public const ARCHIVED = 'archived';

    public const STATES = [self::DRAFT, self::PUBLISHED, self::CLOSED, self::ARCHIVED];

    protected $fillable = [
        'title', 'item_number', 'station_id', 'office_id',
        'salary_grade', 'salary', 'training', 'experience', 'eligibility', 'competency',
        'description', 'qualifications', 'closing_date', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'closing_date' => 'date',
            'published_at' => 'datetime',
            'closed_at'    => 'datetime',
            'salary'       => 'decimal:2',
        ];
    }

    /** Positions applicants can see and apply for: published and not past the closing date. */
    public function scopeOpen(Builder $query): Builder
    {
        return $query->where('state', self::PUBLISHED)
            ->where(fn (Builder $q) => $q->whereNull('closing_date')->orWhereDate('closing_date', '>=', today()));
    }

    public function isOpen(): bool
    {
        return $this->state === self::PUBLISHED
            && ($this->closing_date === null || $this->closing_date->endOfDay()->isFuture());
    }

    public function getStateLabelAttribute(): string
    {
        if ($this->state === self::PUBLISHED && ! $this->isOpen()) {
            return 'Deadline passed';
        }

        return ucfirst($this->state);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function station(): BelongsTo
    {
        return $this->belongsTo(Station::class);
    }

    public function office(): BelongsTo
    {
        return $this->belongsTo(Office::class)->withTrashed();
    }

    public function documentTypes(): BelongsToMany
    {
        return $this->belongsToMany(DocumentType::class)->withPivot('is_required')->orderBy('sort_order');
    }

    public function applications(): HasMany
    {
        return $this->hasMany(JobApplication::class);
    }

    public function requiredDocumentTypes()
    {
        return $this->documentTypes->filter(fn ($type) => (bool) $type->pivot->is_required);
    }
}
