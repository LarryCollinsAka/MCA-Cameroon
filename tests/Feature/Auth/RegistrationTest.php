<?php

namespace Tests\Feature\Auth;

use Tests\TestCase;

/**
 * Ensure that public self-registration remains disabled.
 *
 * Account creation must happen through an authorized provisioning
 * or invitation workflow, not through public registration endpoints.
 */
class RegistrationTest extends TestCase
{
    /**
     * Verify that visitors cannot access a registration page.
     */
    public function test_public_registration_screen_is_unavailable(): void
    {
        $this->get('/register')
            ->assertNotFound();
    }

    /**
     * Verify that visitors cannot create accounts through registration.
     */
    public function test_public_registration_submission_is_unavailable(): void
    {
        $this->post('/register', [
            'name' => 'Unauthorized User',
            'email' => 'unauthorized@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertNotFound();
    }
}