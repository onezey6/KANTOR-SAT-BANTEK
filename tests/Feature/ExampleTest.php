<?php

declare(strict_types=1);

namespace Tests\Feature;

use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_guest_accessing_root_is_redirected_to_login(): void
    {
        $response = $this->get('/');

        $response->assertRedirect('/login');
    }

    public function test_login_page_renders_command_center_interface(): void
    {
        $response = $this->get('/login');

        $response->assertOk();
        $response->assertSee('Sistem Komando Kantor');
    }
}
