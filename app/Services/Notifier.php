<?php

namespace App\Services;

use App\Models\Notice;
use App\Support\BusinessClock;

/** Simulated WhatsApp/SMS: messages are kept in the app. A real sender can replace this class. */
class Notifier
{
    public function __construct(private BusinessClock $clock) {}

    public function send(int $userId, string $body): void
    {
        Notice::create(['user_id' => $userId, 'body' => $body, 'sent_at' => $this->clock->now()]);
    }
}
