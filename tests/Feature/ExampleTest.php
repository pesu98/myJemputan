<?php

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_home_routes_to_management(): void
    {
        $this->get('/')->assertRedirect('/urus');
    }
}
