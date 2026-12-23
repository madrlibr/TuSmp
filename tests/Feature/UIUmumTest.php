<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class UIUmumTest extends TestCase
{
    use RefreshDatabase;

    public function test_command_palette_tersedia_dengan_shortcut_ctrl_k(): void
    {
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Cari menu...', false)
            ->assertSee('Ctrl K', false)
            ->assertSee('Cari menu, halaman, atau fitur...', false)
            ->assertSee('Ctrl K', false);
    }

    public function test_overlay_modal_menutupi_sidebar(): void
    {
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();

        $this->actingAs($admin)
            ->get(route('absensi.koreksi.index'))
            ->assertOk()
            ->assertSee('fixed inset-0 z-[100]', false);
    }
}
