<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_root_url_redirects_to_the_preferred_language(): void
    {
        $response = $this->get(route('home'));

        $response->assertRedirect('/en');
    }
}
