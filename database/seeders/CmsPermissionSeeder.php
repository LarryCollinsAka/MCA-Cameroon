<?php

namespace Database\Seeders;

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Seeder;
use Spatie\Permission\PermissionRegistrar;

/**
 * Creates the CMS permissions and the Super Administrator role.
 *
 * Authorization is explicit: the role holds a list of permissions, and no
 * permission is inferred from a title, appointment or membership. More
 * permissions (pages, posts, menus, languages...) are added together with
 * the screens that use them.
 */
class CmsPermissionSeeder extends Seeder
{
    public const SUPER_ADMIN_ROLE = \App\Support\RoleCatalog::SUPER_ADMIN;

    /** @var list<string> */
    public const PERMISSIONS = [
        'cms.settings.manage',
        'cms.pages.manage',
        'cms.posts.manage',
        'cms.media.manage',
        // Approve and publish content. Editors without it can only save drafts
        // and send content for review.
        'cms.content.publish',        'cms.menus.manage',
        'cms.languages.manage',
        'cms.users.manage',
        'cms.roles.manage',
    ];

    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (self::PERMISSIONS as $name) {
            Permission::query()->firstOrCreate(['name' => $name, 'guard_name' => 'web']);
        }

        Role::query()
            ->firstOrCreate(['name' => self::SUPER_ADMIN_ROLE, 'guard_name' => 'web'])
            ->syncPermissions(self::PERMISSIONS);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
