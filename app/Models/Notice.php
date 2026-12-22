<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Notice extends Model
{
    protected $guarded = [];

    protected $casts = ['sent_at' => 'immutable_datetime', 'read_at' => 'immutable_datetime'];
}
