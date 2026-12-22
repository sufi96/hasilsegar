<?php

namespace App\Livewire\Concerns;

use App\Enums\Role;
use App\Exceptions\RuleBroken;

/** Shared by every role page: checks the role on each request and shows one result message. */
trait RolePage
{
    public ?string $message = null;

    public bool $failed = false;

    /** Changes with every message, so the same words can appear twice. */
    public int $messageId = 0;

    public function bootRolePage(): void
    {
        abort_unless(in_array(auth()->user()?->role, $this->roles(), true), 403);
    }

    /** @return list<Role> */
    protected function roles(): array
    {
        return [Role::from(strtolower(explode('\\', static::class)[2]))]; // App\Livewire\Farm\Today is for farms
    }

    /** Runs an action; a broken business rule becomes a message instead of an error page. */
    protected function attempt(callable $action, ?string $success = null): bool
    {
        $this->messageId++;
        try {
            $result = $action();
            $this->failed = false;
            $this->message = is_string($result) ? $result : $success;

            return true;
        } catch (RuleBroken $e) {
            $this->failed = true;
            $this->message = $e->getMessage();

            return false;
        }
    }
}
