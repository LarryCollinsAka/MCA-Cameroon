
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
|--------------------------------------------------------------------------
| CMS foundation (Release 1)
|--------------------------------------------------------------------------
|
| ADDITIVE ONLY: creates new tables and never alters existing ones.
| Review against the detailed database blueprint before running.
|
| Rules applied (blueprint section 23.1):
| - UUID (v7 via HasUuids) primary and foreign keys.
| - Institutional content lives in dedicated *_translations tables.
| - Every translation carries its own publication state.
| - No casual cascade deletes of official content (restrict + soft deletes).
|
*/

return new class extends Migration
{
    public function up(): void
    {
        /*
         * Locales
         */
        Schema::create('locales', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('code', 10)->unique();
            $table->string('name');
            $table->string('native_name');
            $table->string('direction', 3)->default('ltr');
            $table->boolean('is_active')->default(true);
            $table->boolean('is_default')->default(false);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        if (DB::getDriverName() === 'pgsql') {
            // At most one default language.
            DB::statement(
                'CREATE UNIQUE INDEX locales_single_default
                 ON locales (is_default)
                 WHERE is_default = true'
            );
        }

        /*
         * Pages
         *
         * parent_id is initially a UUID column. Its self-referencing
         * foreign key is added after the table and primary key exist.
         */
        Schema::create('pages', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('key', 64)->nullable()->unique();
            $table->string('template', 32)->default('standard');
            $table->uuid('parent_id')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->foreignUuid('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->foreignUuid('updated_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });

        // Add the page hierarchy relationship after the pages primary key exists.
        Schema::table('pages', function (Blueprint $table) {
            $table->foreign('parent_id')
                ->references('id')
                ->on('pages')
                ->nullOnDelete();
        });

        /*
         * Page translations
         */
        Schema::create('page_translations', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('page_id')
                ->constrained('pages')
                ->restrictOnDelete();
            $table->string('locale', 10);
            $table->foreign('locale')
                ->references('code')
                ->on('locales')
                ->restrictOnDelete();
            $table->string('status', 20)->default('draft');
            $table->string('slug', 190);
            $table->string('title');
            $table->text('summary')->nullable();
            $table->longText('body')->nullable();
            $table->string('meta_title')->nullable();
            $table->string('meta_description', 320)->nullable();
            $table->timestampTz('published_at')->nullable();
            $table->foreignUuid('approved_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestampTz('approved_at')->nullable();
            $table->foreignUuid('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->foreignUuid('updated_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamps();

            $table->unique(['page_id', 'locale']);
            $table->unique(['locale', 'slug']);
            $table->index(['locale', 'status', 'published_at']);
        });

        /*
         * Content blocks
         */
        Schema::create('content_blocks', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('key', 64)->nullable()->unique();
            $table->string('type', 40);
            $table->json('settings')->nullable();
            $table->boolean('is_active')->default(true);
            $table->foreignUuid('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->foreignUuid('updated_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamps();

            $table->index('type');
        });

        /*
         * Content block translations
         */
        Schema::create('content_block_translations', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('content_block_id')
                ->constrained('content_blocks')
                ->restrictOnDelete();
            $table->string('locale', 10);
            $table->foreign('locale')
                ->references('code')
                ->on('locales')
                ->restrictOnDelete();
            $table->string('status', 20)->default('draft');
            $table->json('content')->nullable();
            $table->timestampTz('published_at')->nullable();
            $table->foreignUuid('approved_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestampTz('approved_at')->nullable();
            $table->timestamps();

            $table->unique(['content_block_id', 'locale']);
            $table->index(['locale', 'status']);
        });

        /*
         * Page-to-block assignments
         */
        Schema::create('page_block_assignments', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('page_id')
                ->constrained('pages')
                ->cascadeOnDelete();
            $table->foreignUuid('content_block_id')
                ->constrained('content_blocks')
                ->cascadeOnDelete();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['page_id', 'content_block_id']);
            $table->index(['page_id', 'sort_order']);
        });

        /*
         * Posts
         */
        Schema::create('posts', function (Blueprint $table) {
            $table->uuid('id')->primary();

            // news | press_release | event | blog
            $table->string('type', 32);
            $table->boolean('is_featured')->default(false);
            $table->boolean('is_active')->default(true);
            $table->string('cover_image_path')->nullable();
            $table->timestampTz('starts_at')->nullable();
            $table->timestampTz('ends_at')->nullable();
            $table->foreignUuid('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->foreignUuid('updated_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['type', 'is_featured']);
        });

        /*
         * Post translations
         */
        Schema::create('post_translations', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('post_id')
                ->constrained('posts')
                ->restrictOnDelete();
            $table->string('locale', 10);
            $table->foreign('locale')
                ->references('code')
                ->on('locales')
                ->restrictOnDelete();
            $table->string('status', 20)->default('draft');
            $table->string('slug', 190);
            $table->string('title');
            $table->text('summary')->nullable();
            $table->longText('body')->nullable();
            $table->string('cover_alt')->nullable();
            $table->string('venue')->nullable();
            $table->string('meta_title')->nullable();
            $table->string('meta_description', 320)->nullable();
            $table->timestampTz('published_at')->nullable();
            $table->foreignUuid('approved_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestampTz('approved_at')->nullable();
            $table->foreignUuid('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->foreignUuid('updated_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();
            $table->timestamps();

            $table->unique(['post_id', 'locale']);
            $table->unique(['locale', 'slug']);
            $table->index(['locale', 'status', 'published_at']);
        });

        /*
         * Menus
         */
        Schema::create('menus', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('key', 64)->unique();
            $table->string('name');
            $table->timestamps();
        });

        /*
         * Menu items
         *
         * parent_id is initially a UUID column. Its self-referencing
         * foreign key is added after the table and primary key exist.
         */
        Schema::create('menu_items', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('menu_id')
                ->constrained('menus')
                ->cascadeOnDelete();
            $table->uuid('parent_id')->nullable();
            $table->unsignedInteger('sort_order')->default(0);

            // none (heading) | page | route | url
            $table->string('link_type', 16)->default('none');
            $table->foreignUuid('page_id')
                ->nullable()
                ->constrained('pages')
                ->nullOnDelete();
            $table->string('route_name', 64)->nullable();
            $table->string('url', 2048)->nullable();

            // dropdown | columns | columns_featured (top-level items only)
            $table->string('layout', 24)->nullable();
            $table->boolean('open_in_new_tab')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['menu_id', 'parent_id', 'sort_order']);
        });

        // Add the menu hierarchy relationship after the menu_items primary key exists.
        Schema::table('menu_items', function (Blueprint $table) {
            $table->foreign('parent_id')
                ->references('id')
                ->on('menu_items')
                ->cascadeOnDelete();
        });

        /*
         * Menu item translations
         */
        Schema::create('menu_item_translations', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('menu_item_id')
                ->constrained('menu_items')
                ->cascadeOnDelete();
            $table->string('locale', 10);
            $table->foreign('locale')
                ->references('code')
                ->on('locales')
                ->restrictOnDelete();
            $table->string('status', 20)->default('draft');
            $table->string('label');
            $table->string('description')->nullable();
            $table->string('featured_title')->nullable();
            $table->string('featured_text')->nullable();
            $table->string('featured_label')->nullable();
            $table->timestamps();

            $table->unique(['menu_item_id', 'locale']);
        });

        /*
         * Site settings
         */
        Schema::create('site_settings', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('key', 96)->unique();
            $table->boolean('is_translatable')->default(false);
            $table->json('value')->nullable();
            $table->timestamps();
        });

        /*
         * Site setting translations
         */
        Schema::create('site_setting_translations', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('site_setting_id')
                ->constrained('site_settings')
                ->cascadeOnDelete();
            $table->string('locale', 10);
            $table->foreign('locale')
                ->references('code')
                ->on('locales')
                ->restrictOnDelete();
            $table->text('value')->nullable();
            $table->timestamps();

            $table->unique(['site_setting_id', 'locale']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('site_setting_translations');
        Schema::dropIfExists('site_settings');
        Schema::dropIfExists('menu_item_translations');
        Schema::dropIfExists('menu_items');
        Schema::dropIfExists('menus');
        Schema::dropIfExists('post_translations');
        Schema::dropIfExists('posts');
        Schema::dropIfExists('page_block_assignments');
        Schema::dropIfExists('content_block_translations');
        Schema::dropIfExists('content_blocks');
        Schema::dropIfExists('page_translations');
        Schema::dropIfExists('pages');
        Schema::dropIfExists('locales');
    }
};
