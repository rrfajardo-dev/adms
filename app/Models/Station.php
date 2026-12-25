<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Station extends Model
{
    protected $fillable = ['name'];

    public function jobPositions(): HasMany
    {
        return $this->hasMany(JobPosition::class);
    }
}
