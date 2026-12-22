<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Scan extends Model
{
    public const PLACES = [1 => 'Farm, packed', 2 => 'Brinchang point', 3 => 'Shah Alam hub', 4 => 'Delivered'];

    protected $guarded = [];

    protected $casts = ['scanned_at' => 'immutable_datetime', 'weight_kg' => 'float'];
}
