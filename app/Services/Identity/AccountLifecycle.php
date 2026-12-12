<?php

namespace App\Services\Identity;

use App\Models\Person;
use App\Models\User;
use App\Support\RoleCatalog;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;

class AccountLifecycle
{
    public const TRANSITIONS = [
        'pending_activation' => ['active', 'deactivated'],
        'active' => ['suspended', 'deactivated'],
        'suspended' => ['active', 'deactivated'],
        'deactivated' => ['active'],
    ];

    public const STATUSES = [
        'pending_activation',
        'active',
        'suspended',
        'deactivated',
    ];

    public function canTransition(string $from, string $to): bool
    {
        return in_array($to, self::TRANSITIONS[$from] ?? [], true);
    }

    public function provision(string $name, string $email, ?User $actor): User
    {
        return DB::transaction(function () use ($name, $email, $actor): User {
            $person = Person::query()->create([
                'full_name' => $name,
            ]);

            $user = new User([
                'name' => $name,
                'email' => $email,
                'password' => Str::random(48),
            ]);

            $user->forceFill([
                'person_id' => $person->id,
                'status' => 'pending_activation',
                'status_changed_at' => now(),
            ])->save();

            $this->record(
                $user,
                null,
                'pending_activation',
                'Account provisioned.',
                $actor,
                'user',
            );

            return $user;
        }, 3);
    }

    public function transition(
        User $user,
        string $to,
        ?string $reason,
        ?User $actor,
        string $source = 'user',
    ): void {
        if (! in_array($source, ['user', 'system'], true)) {
            throw new InvalidArgumentException('Invalid account status change source.');
        }

        if (in_array($to, ['suspended', 'deactivated'], true) && trim((string) $reason) === '') {
            throw new InvalidArgumentException(__('A reason is required.'));
        }

        DB::transaction(function () use ($user, $to, $reason, $actor, $source): void {
            // All operations that can affect the final Super Admin serialize here.
            $this->lockSuperAdminRole();

            $lockedUser = User::query()
                ->whereKey($user->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $from = (string) $lockedUser->status;

            if (! $this->canTransition($from, $to)) {
                throw new InvalidArgumentException(
                    __('This account cannot move from :from to :to.', [
                        'from' => $from,
                        'to' => $to,
                    ])
                );
            }

            if (
                in_array($to, ['suspended', 'deactivated'], true)
                && $this->isLastActiveSuperAdmin($lockedUser)
            ) {
                throw new InvalidArgumentException(
                    __('The last active Super Administrator cannot be suspended or deactivated.')
                );
            }

            $lockedUser->forceFill([
                'status' => $to,
                'status_changed_at' => now(),
            ])->save();

            $this->record($lockedUser, $from, $to, $reason, $actor, $source);

            $user->forceFill([
                'status' => $to,
                'status_changed_at' => $lockedUser->status_changed_at,
            ]);
        }, 3);

        if (in_array($to, ['suspended', 'deactivated'], true)) {
            $this->endSessions($user);
        }
    }

    /**
     * Acquire the shared lock used by account and role changes.
     * Call inside a database transaction.
     */
   public function lockSuperAdminRole(): void
{
    $role = DB::table('roles')
        ->where('name', RoleCatalog::SUPER_ADMIN)
        ->where('guard_name', 'web')
        ->lockForUpdate()
        ->first();

    if ($role === null) {
        throw new RuntimeException(
            'The Super Administrator role is missing. Account and role changes are blocked.'
        );
    }
}

    public function isLastActiveSuperAdmin(User $user): bool
    {
        if (
            $user->status !== 'active'
            || ! $user->roles()
                ->where('name', RoleCatalog::SUPER_ADMIN)
                ->where('guard_name', 'web')
                ->exists()
        ) {
            return false;
        }

        return User::query()
            ->where('status', 'active')
            ->whereHas('roles', function ($query): void {
                $query->where('name', RoleCatalog::SUPER_ADMIN)
                    ->where('guard_name', 'web');
            })
            ->count() <= 1;
    }

    private function record(
        User $user,
        ?string $from,
        string $to,
        ?string $reason,
        ?User $actor,
        string $source,
    ): void {
        DB::table('user_account_status_history')->insert([
            'id' => (string) Str::uuid7(),
            'user_id' => $user->id,
            'from_status' => $from,
            'to_status' => $to,
            'reason' => $reason,
            'changed_by_user_id' => $actor?->id,
            'change_source' => $source,
            'metadata' => null,
            'created_at' => now(),
        ]);
    }

    private function endSessions(User $user): void
    {
        $user->tokens()->delete();

        $table = config('session.table', 'sessions');

        if (
            config('session.driver') === 'database'
            && Schema::hasTable($table)
        ) {
            DB::table($table)->where('user_id', $user->id)->delete();
        }
    }
}