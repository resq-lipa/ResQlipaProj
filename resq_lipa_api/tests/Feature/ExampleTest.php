<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_application_returns_a_successful_response(): void
    {
        $response = $this->get('/up');

        $response->assertStatus(200);
    }

    /** The public pages must render (a typo in a Blade view shows up here, not only on the live site). */
    public function test_public_pages_render(): void
    {
        $this->get('/')->assertOk()->assertSee('ResQ-Lipa')
            ->assertSee('images/screens/home.webp?v=', false); // new screenshots aren't hidden by the browser cache
        $this->get('/login')->assertOk();
        $this->get('/forgot-password')->assertOk();
    }
}
