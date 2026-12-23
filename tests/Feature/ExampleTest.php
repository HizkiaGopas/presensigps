<?php

namespace Tests\Feature;

// use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * A basic test example.
     */
    public function test_the_application_returns_a_successful_response(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
    }

    public function test_assets_use_https_when_behind_https_proxy(): void
    {
        $response = $this->withHeaders([
            'X-Forwarded-Host' => 'example.trycloudflare.com',
            'X-Forwarded-Proto' => 'https',
            'X-Forwarded-Port' => '443',
        ])->get('/');

        $response->assertStatus(200);
        $response->assertSee('https://example.trycloudflare.com/assets/css/portal-theme.css', false);
    }
}
