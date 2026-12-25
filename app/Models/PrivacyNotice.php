<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PrivacyNotice extends Model
{
    protected $fillable = ['version', 'title', 'content', 'content_hash', 'is_active', 'effective_at'];

    protected function casts(): array
    {
        return [
            'is_active'    => 'boolean',
            'effective_at' => 'datetime',
        ];
    }

    /** The notice applicants must accept when registering. */
    public static function current(): ?self
    {
        return static::query()->where('is_active', true)->latest('effective_at')->latest('id')->first();
    }

    public static function hashFor(string $content): string
    {
        return hash('sha256', $content);
    }

    public function consents(): HasMany
    {
        return $this->hasMany(ApplicantConsent::class);
    }
}
