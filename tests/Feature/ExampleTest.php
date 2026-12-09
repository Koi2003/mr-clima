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

        $response->assertStatus(200)
            ->assertSee('hy-header', false)
            ->assertSee('google.com/maps', false)
            ->assertSee('/terminos', false);
    }

    public function test_paginas_legales_devuelven_200(): void
    {
        foreach (['/terminos', '/aviso-legal', '/privacidad', '/cookies'] as $ruta) {
            $this->get($ruta)->assertStatus(200);
        }
    }
}
