<?php

namespace Tests\Feature;

// use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * A basic test example.
     *
     * @return void
     */
    public function test_the_application_returns_a_successful_response()
    {
        config(['license.hq_enabled' => false]); // "/" على جهاز الكاشير (على سيرفر المالك بقت الموقع العام)
        $this->get('/')->assertRedirect('/login');
        $this->getJson('/api/orders/archive')->assertUnauthorized();
    }
}
