<?php

namespace Tests\Feature\Admin;

use App\Models\JamPelajaran;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class JamPelajaranCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_non_admin_cannot_access_jam_pelajaran_management(): void
    {
        $guru = User::factory()->withRole(User::ROLE_GURU)->create();

        $this->actingAs($guru)
            ->get(route('admin.jam-pelajaran.index'))
            ->assertForbidden();

        $this->actingAs($guru)
            ->getJson(route('admin.jam-pelajaran.data'))
            ->assertForbidden();
    }

    public function test_admin_can_search_filter_and_see_jam_pelajaran_list(): void
    {
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();

        JamPelajaran::create([
            'urutan' => 1,
            'nama_kegiatan' => 'Matematika',
            'tipe' => JamPelajaran::TIPE_PELAJARAN,
            'jam_mulai' => '07:00',
            'jam_selesai' => '08:30',
            'kbm_menit' => 90,
            'hari' => ['senin', 'selasa'],
            'status' => JamPelajaran::STATUS_AKTIF,
        ]);
        JamPelajaran::create([
            'urutan' => 2,
            'nama_kegiatan' => 'Istirahat Pertama',
            'tipe' => JamPelajaran::TIPE_ISTIRAHAT,
            'jam_mulai' => '08:30',
            'jam_selesai' => '09:00',
            'kbm_menit' => 0,
            'hari' => ['senin'],
            'status' => JamPelajaran::STATUS_AKTIF,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.jam-pelajaran.index'))
            ->assertOk()
            ->assertSee('Jam Pelajaran')
            ->assertSee('Tambah Jam Pelajaran')
            ->assertSee('Matematika')
            ->assertSee('Istirahat Pertama')
            ->assertSee('1 Jam 30 Menit')
            ->assertSee('07:00 - 08:30');

        $this->actingAs($admin)
            ->get(route('admin.jam-pelajaran.index', ['search' => 'Istirahat']))
            ->assertOk()
            ->assertSee('Istirahat Pertama')
            ->assertDontSee('Matematika');

        $this->actingAs($admin)
            ->get(route('admin.jam-pelajaran.index', ['tipe' => JamPelajaran::TIPE_ISTIRAHAT]))
            ->assertOk()
            ->assertSee('Istirahat Pertama')
            ->assertDontSee('>Matematika<', false);

        $this->actingAs($admin)
            ->get(route('admin.jam-pelajaran.index', ['hari' => 'selasa']))
            ->assertOk()
            ->assertSee('Matematika')
            ->assertDontSee('Istirahat Pertama');

        $this->actingAs($admin)
            ->get(route('admin.jam-pelajaran.index', ['status' => 'nonaktif']))
            ->assertOk()
            ->assertDontSee('Istirahat Pertama');
    }

    public function test_admin_can_create_edit_update_and_delete_on_separate_pages(): void
    {
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();

        $this->actingAs($admin)
            ->get(route('admin.jam-pelajaran.create'))
            ->assertOk()
            ->assertSee('Tambah Jam Pelajaran')
            ->assertSee('Nama Kegiatan')
            ->assertSee('Durasi KBM');

        $this->actingAs($admin)
            ->post(route('admin.jam-pelajaran.store'), [
                'urutan' => 1,
                'nama_kegiatan' => 'Pelajaran Pertama',
                'tipe' => JamPelajaran::TIPE_PELAJARAN,
                'jam_mulai' => '07:00',
                'jam_selesai' => '08:30',
                'kbm_jam' => 1,
                'kbm_menit' => 30,
                'hari' => ['senin', 'rabu'],
                'status' => JamPelajaran::STATUS_AKTIF,
            ])
            ->assertRedirect(route('admin.jam-pelajaran.index'))
            ->assertSessionHas('toast_success');

        $jam = JamPelajaran::firstOrFail();
        $this->assertSame(90, $jam->kbm_menit);
        $this->assertSame(['senin', 'rabu'], $jam->hariList());

        $this->actingAs($admin)
            ->get(route('admin.jam-pelajaran.edit', ['jamPelajaran' => $jam]))
            ->assertOk()
            ->assertSee('Edit Jam Pelajaran')
            ->assertSee('Pelajaran Pertama');

        $this->actingAs($admin)
            ->put(route('admin.jam-pelajaran.update', $jam), [
                'urutan' => 2,
                'nama_kegiatan' => 'Istirahat',
                'tipe' => JamPelajaran::TIPE_ISTIRAHAT,
                'jam_mulai' => '08:30',
                'jam_selesai' => '09:00',
                'kbm_jam' => 5,
                'kbm_menit' => 30,
                'hari' => ['senin'],
                'status' => JamPelajaran::STATUS_NONAKTIF,
                'filter_tipe' => JamPelajaran::TIPE_PELAJARAN,
            ])
            ->assertRedirect(route('admin.jam-pelajaran.index', ['tipe' => JamPelajaran::TIPE_PELAJARAN]))
            ->assertSessionHas('toast_success');

        $jam->refresh();
        $this->assertSame('Istirahat', $jam->nama_kegiatan);
        $this->assertSame(0, $jam->kbm_menit);
        $this->assertSame(JamPelajaran::TIPE_ISTIRAHAT, $jam->tipe);
        $this->assertSame(JamPelajaran::STATUS_NONAKTIF, $jam->status);

        $this->actingAs($admin)
            ->delete(route('admin.jam-pelajaran.destroy', $jam))
            ->assertRedirect(route('admin.jam-pelajaran.index'))
            ->assertSessionHas('toast_success');

        $this->assertDatabaseMissing('jam_pelajaran', ['id' => $jam->id]);
    }

    public function test_validation_requires_valid_time_range_and_hari(): void
    {
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();

        $this->actingAs($admin)
            ->post(route('admin.jam-pelajaran.store'), [
                'urutan' => 1,
                'nama_kegiatan' => 'Salah Waktu',
                'tipe' => JamPelajaran::TIPE_PELAJARAN,
                'jam_mulai' => '08:00',
                'jam_selesai' => '07:00',
                'kbm_jam' => 1,
                'kbm_menit' => 0,
                'hari' => [],
                'status' => JamPelajaran::STATUS_AKTIF,
            ])
            ->assertSessionHasErrors(['jam_selesai', 'hari']);
    }

    public function test_non_admin_cannot_move_jam_pelajaran(): void
    {
        $guru = User::factory()->withRole(User::ROLE_GURU)->create();
        $jam = JamPelajaran::create([
            'urutan' => 1,
            'nama_kegiatan' => 'Pelajaran Pertama',
            'tipe' => JamPelajaran::TIPE_PELAJARAN,
            'jam_mulai' => '07:00',
            'jam_selesai' => '08:00',
            'kbm_menit' => 60,
            'hari' => ['senin'],
            'status' => JamPelajaran::STATUS_AKTIF,
        ]);

        $this->actingAs($guru)
            ->postJson(route('admin.jam-pelajaran.move', $jam), ['arah' => 'turun'])
            ->assertForbidden();
    }

    public function test_admin_can_move_jam_pelajaran_up_and_down_via_json_without_redirect(): void
    {
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();
        $pertama = JamPelajaran::create([
            'urutan' => 1,
            'nama_kegiatan' => 'Kegiatan Pertama',
            'tipe' => JamPelajaran::TIPE_PELAJARAN,
            'jam_mulai' => '07:00',
            'jam_selesai' => '08:00',
            'kbm_menit' => 60,
            'hari' => ['senin'],
            'status' => JamPelajaran::STATUS_AKTIF,
        ]);
        $kedua = JamPelajaran::create([
            'urutan' => 2,
            'nama_kegiatan' => 'Kegiatan Kedua',
            'tipe' => JamPelajaran::TIPE_PELAJARAN,
            'jam_mulai' => '08:00',
            'jam_selesai' => '09:00',
            'kbm_menit' => 60,
            'hari' => ['senin'],
            'status' => JamPelajaran::STATUS_AKTIF,
        ]);
        $ketiga = JamPelajaran::create([
            'urutan' => 3,
            'nama_kegiatan' => 'Kegiatan Ketiga',
            'tipe' => JamPelajaran::TIPE_PELAJARAN,
            'jam_mulai' => '09:00',
            'jam_selesai' => '10:00',
            'kbm_menit' => 60,
            'hari' => ['senin'],
            'status' => JamPelajaran::STATUS_AKTIF,
        ]);

        $response = $this->actingAs($admin)
            ->postJson(route('admin.jam-pelajaran.move', $kedua), ['arah' => 'naik']);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonStructure(['success', 'message', 'tbody_html', 'pagination_html']);

        $this->assertStringContainsString('data-jam-move', $response->json('tbody_html'));
        $this->assertStringContainsString('Kegiatan Kedua', $response->json('tbody_html'));
        $this->assertStringNotContainsString('/geser', (string) $response->json('pagination_html'));
        $this->assertSame(1, $kedua->fresh()->urutan);
        $this->assertSame(2, $pertama->fresh()->urutan);
        $this->assertSame(3, $ketiga->fresh()->urutan);

        $this->actingAs($admin)
            ->postJson(route('admin.jam-pelajaran.move', $kedua), ['arah' => 'turun'])
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertSame(2, $kedua->fresh()->urutan);
        $this->assertSame(1, $pertama->fresh()->urutan);

        $this->actingAs($admin)
            ->postJson(route('admin.jam-pelajaran.move', $pertama), ['arah' => 'naik'])
            ->assertStatus(422)
            ->assertJsonPath('success', false);

        $this->actingAs($admin)
            ->postJson(route('admin.jam-pelajaran.move', $ketiga), ['arah' => 'turun'])
            ->assertStatus(422)
            ->assertJsonPath('success', false);
    }

    public function test_admin_can_load_sorted_and_filtered_list_as_json_without_redirect(): void
    {
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();
        JamPelajaran::create([
            'urutan' => 1,
            'nama_kegiatan' => 'Kegiatan Alfa',
            'tipe' => JamPelajaran::TIPE_PELAJARAN,
            'jam_mulai' => '07:00',
            'jam_selesai' => '08:00',
            'kbm_menit' => 60,
            'hari' => ['senin'],
            'status' => JamPelajaran::STATUS_AKTIF,
        ]);
        JamPelajaran::create([
            'urutan' => 2,
            'nama_kegiatan' => 'Istirahat Beta',
            'tipe' => JamPelajaran::TIPE_ISTIRAHAT,
            'jam_mulai' => '08:00',
            'jam_selesai' => '08:30',
            'kbm_menit' => 0,
            'hari' => ['senin'],
            'status' => JamPelajaran::STATUS_AKTIF,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.jam-pelajaran.index'))
            ->assertOk()
            ->assertSee('data-sort-link="nama_kegiatan"', false)
            ->assertSee('jam-pelajaran-filter-form', false)
            ->assertSee('data-jam-move', false);

        $sorted = $this->actingAs($admin)
            ->getJson(route('admin.jam-pelajaran.data', [
                'sort' => 'nama_kegiatan',
                'direction' => 'desc',
            ]));

        $sorted->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('sort', 'nama_kegiatan')
            ->assertJsonPath('direction', 'desc')
            ->assertJsonPath('total', 2)
            ->assertJsonStructure(['tbody_html', 'pagination_html', 'total', 'total_all', 'page']);

        $tbody = (string) $sorted->json('tbody_html');
        $this->assertStringContainsString('Istirahat Beta', $tbody);
        $this->assertLessThan(strpos($tbody, 'Istirahat Beta'), strpos($tbody, 'Kegiatan Alfa'));

        $filtered = $this->actingAs($admin)
            ->getJson(route('admin.jam-pelajaran.data', [
                'search' => 'Alfa',
                'tipe' => JamPelajaran::TIPE_PELAJARAN,
            ]));

        $filtered->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('total', 1);

        $filteredTbody = (string) $filtered->json('tbody_html');
        $this->assertStringContainsString('Kegiatan Alfa', $filteredTbody);
        $this->assertStringNotContainsString('Istirahat Beta', $filteredTbody);
    }

    public function test_move_normalizes_duplicate_urutan_values(): void
    {
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();
        $pertama = JamPelajaran::create([
            'urutan' => 1,
            'nama_kegiatan' => 'Duplikat Pertama',
            'tipe' => JamPelajaran::TIPE_PELAJARAN,
            'jam_mulai' => '07:00',
            'jam_selesai' => '08:00',
            'kbm_menit' => 60,
            'hari' => ['senin'],
            'status' => JamPelajaran::STATUS_AKTIF,
        ]);
        $kedua = JamPelajaran::create([
            'urutan' => 1,
            'nama_kegiatan' => 'Duplikat Kedua',
            'tipe' => JamPelajaran::TIPE_PELAJARAN,
            'jam_mulai' => '08:00',
            'jam_selesai' => '09:00',
            'kbm_menit' => 60,
            'hari' => ['senin'],
            'status' => JamPelajaran::STATUS_AKTIF,
        ]);

        $this->actingAs($admin)
            ->postJson(route('admin.jam-pelajaran.move', $kedua), ['arah' => 'naik'])
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->assertSame(1, $kedua->fresh()->urutan);
        $this->assertSame(2, $pertama->fresh()->urutan);
    }
}
