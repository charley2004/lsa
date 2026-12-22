<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminPanelTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_user_can_open_the_panel_in_production(): void
    {
        $this->app['env'] = 'production'; // Filament only blocks non-FilamentUser users outside local

        $this->actingAs(User::factory()->admin()->create())->get('/admin')->assertOk();
    }

    public function test_guest_is_sent_to_login(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
    }
}
