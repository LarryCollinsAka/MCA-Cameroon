
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
|--------------------------------------------------------------------------
| CMS media library
|--------------------------------------------------------------------------
|
| Stores uploaded images, documents, videos and audio files.
| Descriptive metadata is translated independently for each locale.
|
| All entity and association identifiers use UUIDs.
| Media files are retained when their database records are soft-deleted.
|
*/

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('media_assets', function (Blueprint $table) {
            $table->uuid('id')->primary();

            $table->string('disk', 50)->default('public');
            $table->string('path', 500);
            $table->string('original_name', 255);
            $table->string('mime_type', 120);
            $table->string('extension', 10);

            // image | document | video | audio
            $table->string('kind', 12);

            $table->unsignedBigInteger('size_bytes');
            $table->unsignedInteger('width')->nullable();
            $table->unsignedInteger('height')->nullable();
            $table->unsignedInteger('duration_seconds')->nullable();

            $table->string('checksum', 64)->nullable();

            $table->foreignUuid('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();
            $table->softDeletes();

            $table->index(['kind', 'created_at']);
            $table->index('checksum');
        });

        Schema::create('media_asset_translations', function (Blueprint $table) {
            $table->uuid('id')->primary();

            $table->foreignUuid('media_asset_id')
                ->constrained('media_assets')
                ->restrictOnDelete();

            $table->string('locale', 10);
            $table->foreign('locale')
                ->references('code')
                ->on('locales')
                ->restrictOnDelete();

            $table->string('title')->nullable();
            $table->string('alt')->nullable();
            $table->text('caption')->nullable();

            $table->timestamps();

            $table->unique(['media_asset_id', 'locale']);
        });

        /*
         * Post attachments.
         *
         * Each association has its own UUID so it can be independently
         * referenced and audited. A post cannot attach the same asset twice.
         */
        Schema::create('post_media', function (Blueprint $table) {
            $table->uuid('id')->primary();

            $table->foreignUuid('post_id')
                ->constrained('posts')
                ->cascadeOnDelete();

            $table->foreignUuid('media_asset_id')
                ->constrained('media_assets')
                ->restrictOnDelete();

            $table->unsignedInteger('sort_order')->default(0);

            $table->timestamps();

            $table->unique(['post_id', 'media_asset_id']);
            $table->index(['post_id', 'sort_order']);
            $table->index('media_asset_id');
        });

        /*
         * A post may have one cover asset.
         * Removing the media record reference must not remove the post.
         */
        Schema::table('posts', function (Blueprint $table) {
            $table->foreignUuid('cover_media_id')
                ->nullable()
                ->constrained('media_assets')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        // Remove the posts dependency before dropping media_assets.
        Schema::table('posts', function (Blueprint $table) {
            $table->dropConstrainedForeignId('cover_media_id');
        });

        Schema::dropIfExists('post_media');
        Schema::dropIfExists('media_asset_translations');
        Schema::dropIfExists('media_assets');
    }
};
