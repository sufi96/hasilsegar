<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TemperatureReading extends Model
{
    protected $guarded = [];

    protected $casts = ['celsius' => 'float', 'read_at' => 'immutable_datetime'];

    public function inRange(): bool
    {
        return $this->celsius >= 2 && $this->celsius <= 8;
    }
}
