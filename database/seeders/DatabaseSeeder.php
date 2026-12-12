<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Institutional CMS foundation: locales, pages, blocks,
        // navigation menus and site settings.
        $this->call([
            CmsFoundationSeeder::class,
            CmsPermissionSeeder::class,
        ]);
    }
}