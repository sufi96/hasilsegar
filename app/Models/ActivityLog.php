<?php

namespace App\Models;

use App\Support\BusinessClock;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class ActivityLog extends Model
{
    protected $guarded = [];

    protected $casts = ['happened_at' => 'immutable_datetime', 'warning' => 'boolean'];

    public static function write(string $actor, string $message, bool $warning = false): void
    {
        static::create(['actor' => $actor, 'message' => Str::limit($message, 490), 'warning' => $warning, 'happened_at' => app(BusinessClock::class)->now()]);
    }
}
