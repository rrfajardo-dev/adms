<?php

namespace App\Models;

use App\Support\ApplicantLocation;
use App\Support\PersonName;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ApplicantProfile extends Model
{
    public const GENDERS = ['Male', 'Female', 'Other'];

    /** field => label of the fields an applicant must fill in before applying. */
    public const REQUIRED = [
        'fname'  => 'First Name',
        'lname'  => 'Last Name',
        'bdate'  => 'Birth Date',
        'gender' => 'Gender',
        'phone'  => 'Phone',
    ];

    protected $fillable = [
        'applicant_id',
        'fname', 'mname', 'lname', 'qual',
        'bdate', 'gender', 'phone', 'email',
        'address', 'muni', 'province',
        'region_id', 'province_id', 'special_area_id',
        'municipality_id', 'city_id', 'sub_municipality_id', 'barangay_id',
        'educ', 'eligibility',
    ];

    protected function casts(): array
    {
        return ['bdate' => 'date'];
    }

    public function applicant(): BelongsTo
    {
        return $this->belongsTo(Applicant::class);
    }

    public function region(): BelongsTo
    {
        return $this->belongsTo(Region::class);
    }

    public function provinceRecord(): BelongsTo
    {
        return $this->belongsTo(Province::class, 'province_id');
    }

    public function specialArea(): BelongsTo
    {
        return $this->belongsTo(SpecialArea::class);
    }

    public function municipality(): BelongsTo
    {
        return $this->belongsTo(Municipality::class);
    }

    public function city(): BelongsTo
    {
        return $this->belongsTo(City::class);
    }

    public function subMunicipality(): BelongsTo
    {
        return $this->belongsTo(SubMunicipality::class);
    }

    public function barangay(): BelongsTo
    {
        return $this->belongsTo(Barangay::class);
    }

    public function provinceAreaValue(): ?string
    {
        return ApplicantLocation::provinceAreaValue(
            $this->province_id,
            $this->special_area_id,
            $this->region_id,
            $this->city_id,
            $this->municipality_id
        );
    }

    public function localityValue(): ?string
    {
        return ApplicantLocation::localityValue($this->city_id, $this->municipality_id);
    }

    // Names are stored in title case, the same rule used for HR users (App\Support\PersonName).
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

    public function getFullNameAttribute(): string
    {
        return implode(' ', array_filter([$this->fname, $this->mname, $this->lname, $this->qual]));
    }

    /** Labels of mandatory fields that are still empty. */
    public function missingFields(): array
    {
        return collect(self::REQUIRED)
            ->filter(fn ($label, $field) => blank($this->{$field}))
            ->values()
            ->all();
    }

    public function isComplete(): bool
    {
        return $this->exists && $this->missingFields() === [];
    }
}
