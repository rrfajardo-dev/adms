<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Barangay extends Model
{
    public $timestamps = false;

    protected $fillable = ['municipality_id', 'city_id', 'sub_municipality_id', 'code', 'name', 'old_name'];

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
}
