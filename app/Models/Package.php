<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Package extends Model
{
    protected $guarded = [];

    public function items(): HasMany
    {
        return $this->hasMany(PackageItem::class);
    }
}
