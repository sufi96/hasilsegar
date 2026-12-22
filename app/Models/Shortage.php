<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Shortage extends Model
{
    protected $guarded = [];

    protected $casts = ['delivery_date' => 'immutable_date'];

    public function crop(): BelongsTo
    {
        return $this->belongsTo(Crop::class);
    }
}
