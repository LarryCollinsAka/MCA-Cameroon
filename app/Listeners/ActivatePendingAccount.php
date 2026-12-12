<?php

namespace App\Listeners;

use App\Models\User;
use App\Services\Identity\AccountLifecycle;
use Illuminate\Auth\Events\PasswordReset;

/**
 * An invited account becomes active when its owner sets a password through
 * the activation link. Receiving that link proves control of the email address.
 */
class ActivatePendingAccount
{
    public function __construct(private readonly AccountLifecycle $lifecycle) {}

    public function handle(PasswordReset $event): void
    {
        $user = $event->user;

        if (! $user instanceof User || $user->status !== 'pending_activation') {
            return;
        }

        if ($user->email_verified_at === null) {
            $user->forceFill(['email_verified_at' => now()])->save();
        }

        $this->lifecycle->transition($user, 'active', 'Password set through the activation link.', null, 'system');
    }
}
