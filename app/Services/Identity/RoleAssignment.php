<?php

namespace App\Services\Identity;

use App\Models\Role;
use App\Models\User;
use App\Support\RoleCatalog;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class RoleAssignment
{
    public function __construct(
        private readonly AccountLifecycle $lifecycle,
    ) {}

    /** @return list<string> */
    public function permissionsOf(User $user): array
    {
        return $user->getAllPermissions()->pluck('name')->all();
    }

    public function canManage(User $actor, User $target): bool
    {
        if ($actor->is($target)) {
            return true;
        }

        return array_diff(
            $this->permissionsOf($target),
            $this->permissionsOf($actor),
        ) === [];
    }

    /** @return Collection<int, Role> */
    public function assignableRoles(User $actor): Collection
    {
        $held = $this->permissionsOf($actor);

        return Role::query()
            ->with('permissions')
            ->where('guard_name', 'web')
            ->orderBy('name')
            ->get()
            ->filter(
                fn (Role $role): bool => array_diff(
                    $role->permissions->pluck('name')->all(),
                    $held,
                ) === []
            )
            ->values();
    }

    /**
     * @param list<string> $requested
     */
    public function sync(User $actor, User $target, array $requested): void
    {
        if ($actor->is($target)) {
            throw new InvalidArgumentException(__('You cannot change your own roles.'));
        }

        foreach ($requested as $roleName) {
            if (! is_string($roleName) || $roleName === '') {
                throw new InvalidArgumentException(__('One or more selected roles are invalid.'));
            }
        }

        if (count($requested) !== count(array_unique($requested))) {
            throw new InvalidArgumentException(__('Duplicate roles were selected.'));
        }

        DB::transaction(function () use ($actor, $target, $requested): void {
            // Must be acquired before the target-user lock in every role/status operation.
            $this->lifecycle->lockSuperAdminRole();

            $lockedTarget = User::query()
                ->whereKey($target->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if (! $this->canManage($actor, $lockedTarget)) {
                throw new InvalidArgumentException(
                    __('You cannot manage an account that holds permissions you do not have.')
                );
            }

            $assignable = $this->assignableRoles($actor)
                ->pluck('name')
                ->all();

            if (array_diff($requested, $assignable) !== []) {
                throw new InvalidArgumentException(
                    __('You cannot assign one or more of the selected roles.')
                );
            }

            $current = $lockedTarget->roles()
                ->pluck('name')
                ->all();

            // Preserve roles the actor does not have authority to grant or remove.
            $kept = array_values(array_diff($current, $assignable));

            $final = array_values(array_unique(array_merge(
                $kept,
                $requested,
            )));

            $losesSuperAdmin = in_array(RoleCatalog::SUPER_ADMIN, $current, true)
                && ! in_array(RoleCatalog::SUPER_ADMIN, $final, true);

            if (
                $losesSuperAdmin
                && $this->lifecycle->isLastActiveSuperAdmin($lockedTarget)
            ) {
                throw new InvalidArgumentException(
                    __('The last active Super Administrator cannot lose that role.')
                );
            }

            $lockedTarget->syncRoles($final);
        }, 3);
    }
}