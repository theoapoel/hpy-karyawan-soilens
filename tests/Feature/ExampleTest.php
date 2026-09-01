<?php

namespace Tests\Feature;

// use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    /**
     * Halaman masuk dapat diakses tamu; beranda mengalihkan ke login.
     */
    public function test_the_application_returns_a_successful_response(): void
    {
        // Permintaan pertama selalu 404 karena APP_URL memakai sub-path.
        $this->get('/login');

        $this->get('/login')->assertStatus(200);
        $this->get('/')->assertRedirect();
    }
}
