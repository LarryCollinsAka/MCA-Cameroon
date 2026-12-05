<?php

namespace Tests\Feature;

use App\Models\Passkey;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AuthenticationUuidTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Verify that persisted user identifiers are UUIDv7 values.
     */
    public function test_user_ids_are_uuid_v7(): void
    {
        $user = User::factory()->create();

        $this->assertMatchesRegularExpression(
            '/^[0-9a-f]{8}-[0-9a-f]{4}-7[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i',
            $user->id
        );
    }

    /**
     * Verify that passkey identifiers are UUIDv7 values.
     */
    public function test_passkey_ids_are_uuid_v7(): void
    {
        $user = User::factory()->create();

        $passkey = $user->passkeys()->create([
            'name' => 'Test authenticator',
            'credential_id' => 'test-credential-001',
            'credential' => [
                'aaguid' => '00000000-0000-0000-0000-000000000000',
            ],
        ]);

        $this->assertMatchesRegularExpression(
            '/^[0-9a-f]{8}-[0-9a-f]{4}-7[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i',
            $passkey->id
        );
    }

    /**
     * Verify that passkeys reference their owning users through UUIDs.
     */
    public function test_passkeys_are_associated_with_their_users(): void
    {
        $user = User::factory()->create();

        $passkey = $user->passkeys()->create([
            'name' => 'Test authenticator',
            'credential_id' => 'test-credential-002',
            'credential' => ['test' => true],
        ]);

        $this->assertSame($user->id, $passkey->user_id);
        $this->assertTrue($user->passkeys()->whereKey($passkey->id)->exists());
        $this->assertSame($user->id, $passkey->user->id);
    }

    /**
     * Verify that deleting a user removes their dependent passkeys.
     */
    public function test_deleting_a_user_cascades_to_their_passkeys(): void
    {
        $user = User::factory()->create();

        $passkey = $user->passkeys()->create([
            'name' => 'Test authenticator',
            'credential_id' => 'test-credential-003',
            'credential' => ['test' => true],
        ]);

        $passkeyId = $passkey->id;

        $user->delete();

        $this->assertDatabaseMissing('passkeys', [
            'id' => $passkeyId,
        ]);
    }

    /**
     * Verify that authentication identifier columns use PostgreSQL UUIDs.
     */
    public function test_authentication_identifier_columns_use_uuid_type(): void
    {
        $columns = DB::select(
            "SELECT table_name, column_name, udt_name
             FROM information_schema.columns
             WHERE table_schema = current_schema()
               AND (
                   (table_name = 'users' AND column_name = 'id')
                   OR (table_name = 'passkeys' AND column_name IN ('id', 'user_id'))
                   OR (table_name = 'sessions' AND column_name = 'user_id')
               )"
        );

        $types = [];

        foreach ($columns as $column) {
            $types[$column->table_name.'.'.$column->column_name] = $column->udt_name;
        }

        $this->assertSame('uuid', $types['users.id']);
        $this->assertSame('uuid', $types['passkeys.id']);
        $this->assertSame('uuid', $types['passkeys.user_id']);
        $this->assertSame('uuid', $types['sessions.user_id']);
    }
}
