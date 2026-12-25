<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApplicantConsent extends Model
{
    protected $fillable = [
        'applicant_id', 'privacy_notice_id', 'notice_version', 'notice_hash',
        'accepted_at', 'ip_address', 'user_agent',
    ];

    protected function casts(): array
    {
        return ['accepted_at' => 'datetime'];
    }

    public function applicant(): BelongsTo
    {
        return $this->belongsTo(Applicant::class);
    }

    public function privacyNotice(): BelongsTo
    {
        return $this->belongsTo(PrivacyNotice::class);
    }

    /** True when the stored hash still matches the notice text that was accepted. */
    public function isVerified(): bool
    {
        return $this->privacyNotice
            && hash_equals($this->notice_hash, PrivacyNotice::hashFor($this->privacyNotice->content));
    }
}
