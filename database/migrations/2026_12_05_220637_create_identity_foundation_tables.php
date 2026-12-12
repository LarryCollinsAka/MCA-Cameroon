<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        /*
         * PEOPLE
         *
         * A person is the real-world individual, independently of whether
         * that individual has a platform account.
         */
        Schema::create('people', function (Blueprint $table) {
            $table->uuid('id')->primary();

            // Preserve the person's name as recorded, without forcing
            // every name into a particular cultural naming convention.
            $table->string('full_name');

            // Optional structured name components for search and display.
            $table->string('given_name')->nullable();
            $table->string('middle_name')->nullable();
            $table->string('family_name')->nullable();
            $table->string('preferred_name')->nullable();
            $table->string('name_suffix', 50)->nullable();

            $table->timestamps();

            $table->index('full_name');
            $table->index('family_name');
        });

        /*
         * USER PROFILES
         *
         * Optional contact and profile information belongs to the person,
         * not directly to the authentication account.
         */
        Schema::create('user_profiles', function (Blueprint $table) {
            $table->uuid('id')->primary();

            $table->uuid('person_id')->unique();
            $table->foreign('person_id')
                ->references('id')
                ->on('people')
                ->restrictOnDelete();

            $table->string('phone', 30)->nullable();
            $table->string('alternate_phone', 30)->nullable();

            $table->string('address_line_1')->nullable();
            $table->string('address_line_2')->nullable();
            $table->string('city')->nullable();
            $table->string('region')->nullable();
            $table->string('postal_code', 30)->nullable();
            $table->char('country_code', 2)->nullable();

            $table->string('timezone', 64)->nullable();
            $table->string('avatar_path')->nullable();

            $table->timestamps();
        });

        /*
         * AUTHENTICATION ACCOUNT EXTENSION
         *
         * Keep existing authentication columns and UUID primary keys.
         * The nullable person_id allows accounts to be provisioned before
         * a person's full identity record has been linked.
         */
        Schema::table('users', function (Blueprint $table) {
            $table->uuid('person_id')->nullable()->unique();
            $table->string('status', 24)->default('active')->index();
            $table->timestampTz('status_changed_at')->useCurrent();

            $table->foreign('person_id')
                ->references('id')
                ->on('people')
                ->restrictOnDelete();
        });

        /*
         * ACCOUNT STATUS HISTORY
         *
         * Records lifecycle transitions without deleting or overwriting
         * earlier status events.
         */
        Schema::create('user_account_status_history', function (Blueprint $table) {
            $table->uuid('id')->primary();

            $table->foreignUuid('user_id')
                ->constrained('users')
                ->restrictOnDelete();

            $table->string('from_status', 24)->nullable();
            $table->string('to_status', 24);

            $table->text('reason')->nullable();

            // Null actor is permitted for system-generated transitions.
            $table->foreignUuid('changed_by_user_id')
                ->nullable()
                ->constrained('users')
                ->restrictOnDelete();

            $table->string('change_source', 20)->default('user');
            $table->json('metadata')->nullable();

            // History entries are append-only; no updated_at column.
            $table->timestampTz('created_at')->useCurrent();

            $table->index(['user_id', 'created_at']);
            $table->index(['to_status', 'created_at']);
        });

        /*
         * Record the baseline status of accounts that existed before
         * lifecycle tracking was introduced.
         */
        DB::table('users')
            ->orderBy('id')
            ->chunk(100, function ($users): void {
                foreach ($users as $user) {
                    DB::table('user_account_status_history')->insert([
                        'id' => (string) Str::uuid7(),
                        'user_id' => $user->id,
                        'from_status' => null,
                        'to_status' => $user->status,
                        'reason' => 'Initial status recorded when account lifecycle tracking was introduced.',
                        'changed_by_user_id' => null,
                        'change_source' => 'system',
                        'metadata' => null,
                        'created_at' => $user->status_changed_at,
                    ]);
                }
            });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_account_status_history');

        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['person_id']);
            $table->dropUnique(['person_id']);
            $table->dropIndex(['status']);
            $table->dropColumn([
                'person_id',
                'status',
                'status_changed_at',
            ]);
        });

        Schema::dropIfExists('user_profiles');
        Schema::dropIfExists('people');
    }
};
