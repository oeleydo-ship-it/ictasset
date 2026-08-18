<?php

namespace Tests\Feature;

use App\Models\PlatformSetting;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_the_application_returns_a_successful_response(): void
    {
        PlatformSetting::set('landing_enabled', '1');
        PlatformSetting::set('deployment_mode', 'saas');

        $response = $this->get('/');

        $response->assertStatus(200);
    }
}
