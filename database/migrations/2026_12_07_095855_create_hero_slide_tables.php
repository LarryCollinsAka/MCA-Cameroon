<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
|--------------------------------------------------------------------------
| Hero slides
|--------------------------------------------------------------------------
|
| A hero block may contain one or more independently managed slides.
|
| Slide configuration and image attribution are language-neutral.
| Slide wording and image alternative text are stored per locale.
|
| Foreign keys deliberately use restrictive deletion rules. The CMS must
| explicitly remove child translations and slides before removing a hero
| block. Media assets cannot be deleted while a slide references them.
|
| All entity identifiers use UUIDs, generated as UUIDv7 by HasUuids.
|
*/

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hero_slides', function (Blueprint $table) {
            $table->uuid('id')->primary();

            $table->foreignUuid('content_block_id')
                ->constrained('content_blocks')
                ->restrictOnDelete();

            $table->foreignUuid('media_asset_id')
                ->nullable()
                ->constrained('media_assets')
                ->restrictOnDelete();

            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);

            // Image attribution is shared by all language versions.
            $table->string('image_credit')->nullable();
            $table->string('source_url', 2048)->nullable();
            $table->string('license_name', 120)->nullable();
            $table->string('license_url', 2048)->nullable();

            $table->foreignUuid('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->foreignUuid('updated_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();

            $table->index(['content_block_id', 'is_active', 'sort_order']);
            $table->index('media_asset_id');
        });

        Schema::create('hero_slide_translations', function (Blueprint $table) {
            $table->uuid('id')->primary();

            $table->foreignUuid('hero_slide_id')
                ->constrained('hero_slides')
                ->restrictOnDelete();

            $table->string('locale', 10);

            $table->foreign('locale')
                ->references('code')
                ->on('locales')
                ->restrictOnDelete();

            // draft | in_review | approved | published | archived
            $table->string('status', 20)->default('draft');

            // Holds kicker, title, intro, CTA labels/URLs and image_alt.
            $table->json('content')->nullable();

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

            $table->unique(['hero_slide_id', 'locale']);
            $table->index(['locale', 'status', 'published_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hero_slide_translations');
        Schema::dropIfExists('hero_slides');
    }
};