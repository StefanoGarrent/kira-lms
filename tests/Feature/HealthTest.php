<?php

namespace Tests\Feature;

use Tests\TestCase;

class HealthTest extends TestCase
{
    public function test_home_redirects_to_registration_form(): void
    {
        $this->get('/')->assertRedirect('/daftar');
    }

    public function test_application_uses_jakarta_time(): void
    {
        $this->assertSame('Asia/Jakarta', config('app.timezone'));
    }
}
