<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Events;

use Illuminate\Foundation\Events\Dispatchable;
use VmEngine\SynAuth\Models\User;

/**
 * UserDeleting Event
 *
 * Fired before a user is deleted.
 * Listeners can perform cleanup or prevent deletion.
 */
class UserDeleting
{
    use Dispatchable;

    /**
     * The user being deleted
     */
    public User $user;

    /**
     * Create a new event instance.
     */
    public function __construct(User $user)
    {
        $this->user = $user;
    }
}
