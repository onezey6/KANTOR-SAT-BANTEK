<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_accessing_root_sees_satuan_bantek_profile_portal(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('SATUAN BANTUAN TEKNIS');
        $response->assertSee('Profile');
        $response->assertSee('Mengenai');
        $response->assertSee('Modul');
        $response->assertSee(route('login'));
    }

    public function test_login_page_renders_command_center_interface(): void
    {
        $response = $this->get('/login');

        $response->assertOk();
        $response->assertSee('Sistem Komando Kantor');
    }
}
