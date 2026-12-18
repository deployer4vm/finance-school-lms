<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Events;

use Illuminate\Foundation\Events\Dispatchable;

/**
 * UserCreating Event
 *
 * Fired before a user is created.
 * Listeners can modify the data array by reference.
 */
class UserCreating
{
    use Dispatchable;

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
    public function __construct(array &$data)
    {
        $this->data = &$data;
    }
}
