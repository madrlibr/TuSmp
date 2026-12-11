<?php

namespace Tests\Feature\Admin;

use App\Models\StudentDocument;
use App\Models\StudentDocumentSubmission;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class StudentDocumentManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_non_admin_cannot_access_student_document_management(): void
    {
        $guru = User::factory()->withRole(User::ROLE_GURU)->create();

        $this->actingAs($guru)
            ->get(route('admin.documents.index'))
            ->assertForbidden();
    }

    public function test_admin_can_view_search_filter_paginate_and_see_submission_counts_without_n_plus_one(): void
    {
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();
        $students = User::factory()->withRole(User::ROLE_SISWA)->count(4)->create();

        $kk = StudentDocument::factory()->create([
            'name' => 'Kartu Keluarga (KK)',
            'description' => 'Scan KK terbaru',
            'max_size_mb' => 2,
            'is_required' => true,
        ]);

        $kip = StudentDocument::factory()->optional()->create([
            'name' => 'Kartu Indonesia Pintar (KIP)',
            'description' => 'Berkas bantuan opsional',
            'max_size_mb' => 1.5,
        ]);

        foreach ($students->take(3) as $student) {
            StudentDocumentSubmission::create([
                'student_document_id' => $kk->id,
                'user_id' => $student->id,
                'submitted_at' => now(),
            ]);
        }

        // Add 10 more documents to trigger pagination (12 total -> 2 pages)
        for ($i = 1; $i <= 10; $i++) {
            StudentDocument::factory()->create([
                'name' => 'Lampiran Tambahan '.str_pad((string) $i, 2, '0', STR_PAD_LEFT),
            ]);
        }

        DB::enableQueryLog();
        $response = $this->actingAs($admin)->get(route('admin.documents.index'));
        $queryCount = count(DB::getQueryLog());
        DB::disableQueryLog();

        $response->assertOk()
            ->assertSee('Document Siswa')
            ->assertSee('Kelola Document Siswa')
            ->assertSee('Kartu Keluarga (KK)')
            ->assertSee('2 MB')
            ->assertSee('3')
            ->assertSee('/ 4 siswa')
            ->assertSee('Total:')
            ->assertSee('12')
            ->assertSee('Menampilkan')
            ->assertSee('?page=2');

        // Bounded queries prove no N+1 across 10 paginated rows
        $this->assertLessThanOrEqual(8, $queryCount);

        // Search by name
        $this->actingAs($admin)
            ->get(route('admin.documents.index', ['search' => 'Kartu Keluarga']))
            ->assertOk()
            ->assertSee('Kartu Keluarga (KK)')
            ->assertDontSee('Kartu Indonesia Pintar (KIP)');

        // Filter wajib
        $this->actingAs($admin)
            ->get(route('admin.documents.index', ['required' => 'wajib']))
            ->assertOk()
            ->assertSee('Kartu Keluarga (KK)')
            ->assertDontSee('Kartu Indonesia Pintar (KIP)');

        // Filter optional
        $this->actingAs($admin)
            ->get(route('admin.documents.index', ['required' => 'optional']))
            ->assertOk()
            ->assertSee('Kartu Indonesia Pintar (KIP)')
            ->assertSee('1.5 MB')
            ->assertSee('Opsional')
            ->assertDontSee('Kartu Keluarga (KK)');
    }

    public function test_admin_can_create_edit_update_and_delete_student_documents_on_separate_pages(): void
    {
        $admin = User::factory()->withRole(User::ROLE_ADMIN)->create();
        $student = User::factory()->withRole(User::ROLE_SISWA)->create();

        // Separate create page
        $this->actingAs($admin)
            ->get(route('admin.documents.create'))
            ->assertOk()
            ->assertSee('Tambah Document Siswa')
            ->assertSee('Nama Document')
            ->assertSee('Sifat Berkas')
            ->assertSee('Batas Ukuran File (MB)');

        $this->actingAs($admin)
            ->post(route('admin.documents.store'), [
                'name' => 'Pas Foto 3x4',
                'description' => 'Foto formal terbaru',
                'max_size_mb' => 2,
                'is_required' => '1',
            ])
            ->assertRedirect(route('admin.documents.index'))
            ->assertSessionHas('toast_success');

        $document = StudentDocument::where('name', 'Pas Foto 3x4')->firstOrFail();
        $this->assertTrue($document->is_required);
        $this->assertSame(2.0, $document->max_size_mb);

        StudentDocumentSubmission::create([
            'student_document_id' => $document->id,
            'user_id' => $student->id,
            'submitted_at' => now(),
        ]);

        // Separate edit page preserving filters
        $this->actingAs($admin)
            ->get(route('admin.documents.edit', ['document' => $document, 'search' => 'Foto', 'required' => 'wajib']))
            ->assertOk()
            ->assertSee('Edit Document Siswa')
            ->assertSee('Pas Foto 3x4')
            ->assertSee('1 siswa');

        $this->actingAs($admin)
            ->put(route('admin.documents.update', $document), [
                'name' => 'Pas Foto Warna 3x4',
                'description' => 'Opsional jika sudah ada di sistem',
                'max_size_mb' => 5,
                'is_required' => '0',
                'filter_search' => 'Foto',
                'filter_required' => 'optional',
            ])
            ->assertRedirect(route('admin.documents.index', ['search' => 'Foto', 'required' => 'optional']))
            ->assertSessionHas('toast_success');

        $document->refresh();
        $this->assertSame('Pas Foto Warna 3x4', $document->name);
        $this->assertFalse($document->is_required);
        $this->assertSame(5.0, $document->max_size_mb);

        // Delete document and cascade submissions
        $this->actingAs($admin)
            ->delete(route('admin.documents.destroy', $document))
            ->assertRedirect(route('admin.documents.index'))
            ->assertSessionHas('toast_success');

        $this->assertDatabaseMissing('student_documents', ['id' => $document->id]);
        $this->assertDatabaseMissing('student_document_submissions', ['student_document_id' => $document->id]);
    }
}
