<?php

declare(strict_types=1);

namespace VmEngine\SynAuth\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;
use VmEngine\SynAuth\Models\User;

class UserLoggedOut
{
    use Dispatchable, SerializesModels;

    /**
     * Create a new event instance.
     */
    public function __construct(
        public User $user
    ) {}
}
