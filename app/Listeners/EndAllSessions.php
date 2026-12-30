<?php

namespace App\Listeners;

use App\Models\User;
use Mindtwo\LaravelIdentity\Contracts\LogoutEventListener;
use Mindtwo\LaravelIdentity\Events\UserLoggedOut;

/**
 * Central logout: ends the user's portal and Brand sessions on every device.
 */
class EndAllSessions implements LogoutEventListener
{
    public function handle(UserLoggedOut $event): void
    {
        if ($event->user instanceof User) {
            $event->user->revokeAllSessions();
        }
    }
}
