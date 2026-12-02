<?php

namespace Tests\Feature;

use Database\Seeders\DevelopmentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class SmokeTest extends TestCase
{
    use RefreshDatabase;

    public function test_homepage_renders_the_welcome_page(): void
    {
        $this->withoutVite();

        $this->get('/')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Welcome')
                ->where('appName', 'HKW Platform'));
    }

    public function test_web_health_endpoint_is_healthy(): void
    {
        $this->get('/up')->assertOk();
    }

    public function test_versioned_api_health_endpoint_returns_json(): void
    {
        $this->getJson('/api/v1/health')
            ->assertOk()
            ->assertExactJson(['status' => 'ok']);
    }

    public function test_framework_migrations_and_synthetic_seed_data_are_available(): void
    {
        $this->assertTrue(Schema::hasTable('users'));

        $this->seed(DevelopmentSeeder::class);

        $this->assertDatabaseCount('users', 10);
        $this->assertDatabaseMissing('users', ['email' => 'test@example.com']);
    }
}
