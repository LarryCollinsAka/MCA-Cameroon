<?php

namespace App\Console\Commands;

use App\Models\User;
use Database\Seeders\CmsPermissionSeeder;
use Illuminate\Console\Command;

/**
 * Gives an EXISTING account the Super Administrator role.
 *
 * There is no public registration, so accounts are created through the
 * controlled provisioning process; this command only assigns the role.
 */
class MakeSuperAdmin extends Command
{
    protected $signature = 'cms:make-super-admin {email : Email address of an existing user}';

    protected $description = 'Assign the CMS Super Administrator role to an existing user';

    public function handle(): int
    {
        $user = User::query()->where('email', $this->argument('email'))->first();

        if ($user === null) {
            $this->error('No user with that email address exists.');

            return self::FAILURE;
        }

        $this->callSilent('db:seed', ['--class' => CmsPermissionSeeder::class, '--force' => true]);

        $user->assignRole(CmsPermissionSeeder::SUPER_ADMIN_ROLE);

        $this->info("{$user->email} is now a Super Administrator.");

        return self::SUCCESS;
    }
}
