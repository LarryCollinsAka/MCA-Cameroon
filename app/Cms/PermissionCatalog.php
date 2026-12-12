<?php

namespace App\Cms;

/**
 * Human labels for the CMS permissions, grouped for the Roles screen.
 *
 * The permissions themselves are created by CmsPermissionSeeder. A permission
 * is only ever granted explicitly (through a role or individually); nothing
 * is granted because of a title or appointment.
 */
final class PermissionCatalog
{
    /** @return array<string, array{group: string, label: string}> */
    public static function all(): array
    {
        return [
            'cms.pages.manage' => ['group' => 'Website content', 'label' => 'Create and edit pages (page builder)'],
            'cms.posts.manage' => ['group' => 'Website content', 'label' => 'Create and edit posts'],
            'cms.media.manage' => ['group' => 'Website content', 'label' => 'Manage the media library'],
            'cms.menus.manage' => ['group' => 'Website content', 'label' => 'Manage menus and mega menus'],
            'cms.content.publish' => ['group' => 'Website content', 'label' => 'Approve and publish content'],
            'cms.settings.manage' => ['group' => 'Website settings', 'label' => 'Change site settings and branding'],
            'cms.languages.manage' => ['group' => 'Website settings', 'label' => 'Manage languages'],
            'cms.users.manage' => ['group' => 'Access control', 'label' => 'Manage user accounts'],
            'cms.roles.manage' => ['group' => 'Access control', 'label' => 'Manage roles and permissions'],
        ];
    }

    public static function label(string $permission): string
    {
        return self::all()[$permission]['label'] ?? $permission;
    }

    public static function group(string $permission): string
    {
        return self::all()[$permission]['group'] ?? 'Other';
    }
}
