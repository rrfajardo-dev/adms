<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Rank extends Model
{
    protected $fillable = [
        'rank',
        'code'
    ];

    /**
     * Get the users with this rank.
     */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }
}
