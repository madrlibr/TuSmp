<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_screen_can_be_rendered(): void
    {
        $response = $this->get('/login');

        $response->assertStatus(200);
        $response->assertDontSee('login-split-error');
        $response->assertSee('Selamat datang di Sistem TU SMPN 3 Cipatat');
        $response->assertSee('toggle-password-visibility');
        $response->assertSee('Kembali ke halaman utama');
        $response->assertSee('href="' . url('/') . '"', false);
        $response->assertDontSee('Forgot password?');
        $response->assertDontSee('GitHub');
        $response->assertDontSee('Month-end close');
    }

    public function test_users_can_authenticate_using_the_login_screen(): void
    {
        $roles = [
            User::ROLE_ADMIN => 'admin.dashboard',
            User::ROLE_GURU => 'guru.dashboard',
            User::ROLE_TENDIK => 'tendik.dashboard',
            User::ROLE_SISWA => 'siswa.dashboard',
        ];

        foreach ($roles as $role => $expectedRoute) {
            $user = User::factory()->withRole($role)->create();

            $response = $this->post('/login', [
                'email' => $user->email,
                'password' => 'password',
            ]);

            $this->assertAuthenticatedAs($user);
            $response->assertRedirect(route($expectedRoute, absolute: false));

            $this->post('/logout');
        }
    }

    public function test_users_cannot_access_other_role_dashboards(): void
    {
        $guru = User::factory()->withRole(User::ROLE_GURU)->create();

        $this->actingAs($guru)
            ->get(route('guru.dashboard'))
            ->assertOk()
            ->assertSee('Dashboard Guru')
            ->assertSee('Hadir Hari Ini')
            ->assertSee('Total Siswa')
            ->assertSee('Alpa Hari Ini')
            ->assertSee('Kehadiran')
            ->assertSee('topbar-user-menu-button')
            ->assertSee('Profile')
            ->assertSee('Setting')
            ->assertSee('Logout')
            ->assertDontSee('Status Portal');

        $this->actingAs($guru)
            ->get(route('admin.dashboard'))
            ->assertForbidden();

        $this->actingAs($guru)
            ->get(route('tendik.dashboard'))
            ->assertForbidden();

        $this->actingAs($guru)
            ->get(route('siswa.dashboard'))
            ->assertForbidden();
    }

    public function test_users_can_not_authenticate_with_invalid_password(): void
    {
        $user = User::factory()->create();

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ]);

        $this->assertGuest();
    }

    public function test_users_can_logout(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/logout');

        $this->assertGuest();
        $response->assertRedirect('/')
            ->assertSessionHas('toast_success', 'Anda berhasil logout.');
    }
}
