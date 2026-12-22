<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Farm extends Model
{
    protected $guarded = [];

    public const AREAS = ['Brinchang', 'Kampung Raja', 'Tringkap', 'Ringlet'];

    protected $casts = ['mygap' => 'boolean', 'verified_at' => 'datetime'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function listings(): HasMany
    {
        return $this->hasMany(Listing::class);
    }

    public function records(): HasMany
    {
        return $this->hasMany(FarmRecord::class);
    }
}
