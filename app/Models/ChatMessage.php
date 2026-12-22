<?php

namespace App\Models;

use App\Support\BusinessClock;
use Illuminate\Database\Eloquent\Model;

class ChatMessage extends Model
{
    protected $guarded = [];

    protected $casts = ['from_admin' => 'boolean', 'sent_at' => 'immutable_datetime', 'read_at' => 'immutable_datetime'];

    public static function post(int $threadUserId, bool $fromAdmin, string $body): void
    {
        static::create(['thread_user_id' => $threadUserId, 'from_admin' => $fromAdmin, 'body' => $body, 'sent_at' => app(BusinessClock::class)->now()]);
    }

    public static function markRead(int $threadUserId, bool $fromAdmin): void
    {
        static::where(['thread_user_id' => $threadUserId, 'from_admin' => $fromAdmin])->whereNull('read_at')->update(['read_at' => app(BusinessClock::class)->now()]);
    }
}
