<?php

namespace App\Models;

use App\Notifications\ApplicantResetPassword;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * A job applicant account. Authenticates through the "applicant" guard; HR staff live in `users`.
 */
class Applicant extends Authenticatable
{
    use Notifiable;

    protected $fillable = [
        'email',
        'password',
        'theme_preference',
        'is_active',
    ];

    protected $attributes = [
        'is_active' => true,
    ];

    /**
     * Secrets never leave the model through serialization. The two-factor columns are also left out of
     * $fillable and are only ever written with forceFill() by TwoFactorService.
     */
    protected $hidden = [
        'password',
        'remember_token',
        'google2fa_secret',
        'google2fa_last_timestamp',
        'recovery_codes',
    ];

    protected function casts(): array
    {
        return [
            'password'               => 'hashed',
            'is_active'              => 'boolean',
            'google2fa_secret'       => 'encrypted',
            'google2fa_enabled'      => 'boolean',
            'google2fa_confirmed_at' => 'datetime',
            'recovery_codes'         => 'array',
            'last_login_at'          => 'datetime',
        ];
    }

    public function setEmailAttribute(string $value): void
    {
        $this->attributes['email'] = mb_strtolower(trim($value));
    }

    public function profile(): HasOne
    {
        return $this->hasOne(ApplicantProfile::class);
    }

    public function consents(): HasMany
    {
        return $this->hasMany(ApplicantConsent::class);
    }

    public function applications(): HasMany
    {
        return $this->hasMany(JobApplication::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(ApplicantDocument::class);
    }

    /** The profile row, created on first use so callers never have to null-check it. */
    public function profileOrNew(): ApplicantProfile
    {
        // Always read the current row. A previously loaded empty relation would otherwise hide
        // information the applicant has just saved.
        $this->unsetRelation('profile');

        return $this->profile()->firstOrNew([]);
    }

    public function getDisplayNameAttribute(): string
    {
        $profile = $this->profile;

        return $profile && filled($profile->fname) ? $profile->full_name : $this->email;
    }

    public function hasTwoFactorEnabled(): bool
    {
        return $this->google2fa_enabled && filled($this->google2fa_secret);
    }

    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new ApplicantResetPassword($token));
    }
}
