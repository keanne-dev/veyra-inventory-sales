<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * The root URL is a router, not a page: guests go to sign-in.
     * Authenticated users land on the dashboard (covered elsewhere once the
     * domain features exist).
     */
    public function test_guests_are_redirected_to_login(): void
    {
        $this->get('/')->assertRedirect(route('login'));
    }
}
