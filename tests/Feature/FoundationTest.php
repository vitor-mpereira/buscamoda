<?php

namespace Tests\Feature;

use Inertia\Testing\AssertableInertia;
use Tests\TestCase;

class FoundationTest extends TestCase
{
    public function test_guest_can_open_the_public_home(): void
    {
        $this->withoutVite();
        $this->get('/')->assertOk()
            ->assertSee('name="csrf-token"', false)
            ->assertInertia(fn (AssertableInertia $page) => $page
                ->component('Foundation')
                ->where('appName', 'BuscaModa Atacado')
            );
    }

    public function test_application_health_endpoint_is_available(): void
    {
        $this->get('/up')->assertOk();
    }
}
