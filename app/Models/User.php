<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use App\Support\PersonName;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Traits\HasRoles;
use Illuminate\Database\Eloquent\SoftDeletes;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable, HasRoles;
    use SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'acct_nr',
        'rank_id',
        'lname',
        'fname',
        'mname',
        'qual',
        'badge',
        'gender',
        'bdate',
        'phone',
        'status',
        'email',
        'password',
        'office_id',
        'theme_preference',
        'current_session_id',
        'google2fa_secret',
        'google2fa_enabled',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'bdate' => 'date',
            'password' => 'hashed',
        ];
    }

    /**
     * Get the office the user belongs to.
     */
    public function office(): BelongsTo
    {
        return $this->belongsTo(Office::class);
    }

    /**
     * Get the rank of the user.
     */
    public function rank(): BelongsTo
    {
        return $this->belongsTo(Rank::class);
    }

    /*
     * Names are stored in title case whatever the capitalization typed (see App\Support\PersonName).
     */
    public function setFnameAttribute($value): void
    {
        $this->attributes['fname'] = PersonName::normalize($value);
    }

    public function setMnameAttribute($value): void
    {
        $this->attributes['mname'] = PersonName::normalize($value);
    }

    public function setLnameAttribute($value): void
    {
        $this->attributes['lname'] = PersonName::normalize($value);
    }

    public function setQualAttribute($value): void
    {
        $this->attributes['qual'] = PersonName::normalize($value);
    }

    /**
     * Officers (rank 9 and up) have their names displayed in UPPERCASE; everyone else in title case.
     * This only affects display; the stored value stays in title case.
     */
    public function usesUppercaseNames(): bool
    {
        return (int) $this->rank_id > 8;
    }

    public function getDisplayFnameAttribute(): string
    {
        return PersonName::display($this->fname, $this->usesUppercaseNames());
    }

    public function getDisplayMnameAttribute(): string
    {
        return PersonName::display($this->mname, $this->usesUppercaseNames());
    }

    public function getDisplayLnameAttribute(): string
    {
        return PersonName::display($this->lname, $this->usesUppercaseNames());
    }

    public function getDisplayQualAttribute(): string
    {
        return PersonName::display($this->qual, $this->usesUppercaseNames());
    }

    /**
     * Rank code exactly as stored in the ranks table, e.g. "PCOL", "1LT".
     */
    public function getRankCodeAttribute(): ?string
    {
        return $this->rank?->code;
    }

    /**
     * Full name for display, e.g. "Juan Santos Dela Cruz Jr" or, for officers, "JUAN SANTOS DELA CRUZ JR".
     */
    public function getNameAttribute(): string
    {
        $parts = array_filter([$this->display_fname, $this->display_mname, $this->display_lname, $this->display_qual]);
        return implode(' ', $parts);
    }

    /**
     * Set the name attribute (for backward compatibility).
     * Splits the name and sets fname and lname.
     */
    public function setNameAttribute($value): void
    {
        $parts = explode(' ', (string) $value, 2);
        $this->fname = $parts[0] ?? '';
        $this->lname = $parts[1] ?? '';
    }

    /**
     * The uploaded avatar if there is one, otherwise the rank/gender default.
     */
    public function getAvatarUrlAttribute(): string
    {
        $path = $this->uploadedAvatarPath();

        // asset() rather than Storage::url() so the link follows the host/port the site is opened on.
        return $path ? asset('storage/' . $path) : $this->default_avatar_url;
    }

    /**
     * Relative path of the uploaded avatar on the public disk, or null when none is set or the file is missing.
     */
    public function uploadedAvatarPath(): ?string
    {
        $path = trim((string) $this->avatar);

        return $path !== '' && Storage::disk('public')->exists($path) ? $path : null;
    }

    /**
     * Avatar by rank group (NUP: rank 1, PNCO: ranks 2-8, PCO: rank 9 and up) and gender.
     * Falls back to a generic avatar when the rank or gender is not set.
     */
    public function getDefaultAvatarUrlAttribute(): string
    {
        $suffix = match ($this->gender) {
            'Male'   => 'He',
            'Female' => 'She',
            default  => null,
        };

        $rankId = (int) $this->rank_id;

        $group = match (true) {
            $rankId < 1   => null,
            $rankId === 1 => 'NUP',
            $rankId < 9   => 'PNCO',
            default       => 'PCO',
        };

        $file = $group && $suffix ? "{$group}_{$suffix}.png" : 'Default.png';

        return asset("assets/img/profiles/{$file}");
    }

    /**
     * Rank code, last name and initials, e.g. "PMSG DELA CRUZ, JA".
     * Roy: trim(condition, true, false) if no fname and mname display only the RANK + LNAME
     */
    public function getDisplayNameAttribute(): string
    {
        $initials = mb_strtoupper(mb_substr((string) $this->fname, 0, 1) . mb_substr((string) $this->mname, 0, 1));
    
        $namePart = trim(implode(' ', array_filter([$this->rank_code, $this->display_lname])));
    
        return trim($initials !== '' ? "{$namePart}, {$initials}" : $namePart);
    }

    /**
     * Highest role as a label: Super Admin, Admin, Editor or User.
     */
    public function getRoleLabelAttribute(): string
    {
        $roles = $this->getRoleNames()->map(fn($role) => strtolower($role));

        foreach (['super admin', 'admin', 'editor', 'user'] as $role) {
            if ($roles->contains($role)) {
                return ucwords($role);
            }
        }

        return 'User';
    }

 



}
