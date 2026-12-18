<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Events;

use Illuminate\Foundation\Events\Dispatchable;
use VmEngine\SynAuth\Models\User;

/**
 * ProfileUpdating Event
 *
 * Fired before a user's profile is updated.
 * Listeners can modify the data array by reference.
 */
class ProfileUpdating
{
    use Dispatchable;

    /**
     * The user whose profile is being updated
     */
    public User $user;

    /**
     * Profile data array (modifiable by reference)
     *
     * @var array<string, mixed>
     */
    public array $data;

    /**
     * Create a new event instance.
     *
     * @param  array<string, mixed>  $data  Profile data (passed by reference)
     */
    public function __construct(User $user, array &$data)
    {
        $this->user = $user;
        $this->data = &$data;
    }
}
