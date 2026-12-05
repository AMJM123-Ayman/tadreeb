<?php

namespace App\Listeners;

use App\Support\Audit;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Laravel\Fortify\Fortify;

class RecordAuthEvent
{
    public function handleLogin(Login $event): void
    {
        Audit::record('login', userId: $event->user->getAuthIdentifier());
    }

    public function handleFailed(Failed $event): void
    {
        $email = $event->credentials[Fortify::username()] ?? null;

        Audit::record('login_failed', new: ['email' => $email]);
    }

    public function handleLogout(Logout $event): void
    {
        if ($event->user) {
            Audit::record('logout', userId: $event->user->getAuthIdentifier());
        }
    }
}
