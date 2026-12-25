<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Region extends Model
{
    public $timestamps = false;

    protected $fillable = ['code', 'name', 'old_name'];

    public function provinces(): HasMany
    {
        return $this->hasMany(Province::class);
    }

    public function specialAreas(): HasMany
    {
        return $this->hasMany(SpecialArea::class);
    }

    public function cities(): HasMany
    {
        return $this->hasMany(City::class);
    }

    public function municipalities(): HasMany
    {
        return $this->hasMany(Municipality::class);
    }
}
