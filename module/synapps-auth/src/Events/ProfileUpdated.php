<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Events;

use Illuminate\Foundation\Events\Dispatchable;
use VmEngine\SynAuth\Models\User;

/**
 * ProfileUpdated Event
 *
 * Fired after a user's profile has been updated.
 */
class ProfileUpdated
{
    use Dispatchable;

    /**
     * The user whose profile was updated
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
