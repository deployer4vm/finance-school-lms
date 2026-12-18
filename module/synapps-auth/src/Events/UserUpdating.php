<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Events;

use Illuminate\Foundation\Events\Dispatchable;
use VmEngine\SynAuth\Models\User;

/**
 * UserUpdating Event
 *
 * Fired before a user is updated.
 * Listeners can modify the data array by reference.
 */
class UserUpdating
{
    use Dispatchable;

    /**
     * The user being updated
     */
    public User $user;

    /**
     * User data array (modifiable by reference)
     *
     * @var array<string, mixed>
     */
    public array $data;

    /**
     * Create a new event instance.
     *
     * @param  array<string, mixed>  $data  User data (passed by reference)
     */
    public function __construct(User $user, array &$data)
    {
        $this->user = $user;
        $this->data = &$data;
    }
}
