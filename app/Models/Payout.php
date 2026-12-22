<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Payout extends Model
{
    protected $guarded = [];

    protected $casts = ['paid_on' => 'immutable_date', 'gross' => 'float', 'commission' => 'float', 'refunds' => 'float', 'net' => 'float'];
}
