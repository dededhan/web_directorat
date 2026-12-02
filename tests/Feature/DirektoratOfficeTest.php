<?php

namespace Tests\Feature;

use App\Models\DirektoratOffice\OfficeLetter;
use App\Models\DirektoratOffice\OfficeOutgoingArchive;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class DirektoratOfficeTest extends TestCase
{
    use DatabaseTransactions;

    public function test_dashboard_surat_and_kinerja_pages_load_successfully(): void
    {
        $this->get(route('direktorat_office.dashboard'))->assertStatus(200);
        $this->get(route('direktorat_office.surat.index'))->assertStatus(200);
        $this->get(route('direktorat_office.lacak.index'))->assertStatus(200);
        $this->get(route('direktorat_office.arsip.index'))->assertStatus(200);
        $this->get(route('direktorat_office.kinerja.index'))->assertStatus(200);
    }

    public function test_courier_tracking_page_scopes_requester_and_renders_timeline(): void
    {
        $fakultas = User::factory()->create(['role' => 'fakultas']);

        $ownLetter = OfficeLetter::create([
            'kode_tracking' => 'REQ-TEST-901',
            'jenis_surat' => 'Surat Tugas',
            'perihal' => 'Permohonan Surat Fakultas Test',
            'unit' => 'FIP UNJ',
            'tujuan_penerima' => 'Dekan FIP',
            'ringkasan_isi' => 'Uji pelacakan kurir.',
            'prioritas' => 'Normal',
            'stage' => 'review',
            'tanggal_pengajuan' => now()->toDateString(),
            'requester_id' => $fakultas->id,
        ]);

        $response = $this->actingAs($fakultas)->get(route('direktorat_office.lacak.index'));
        $response->assertStatus(200);
        $response->assertSee('Lacak Status Surat');
        $response->assertSee('REQ-TEST-901');
        $response->assertSee('Lacak Perjalanan Surat');
        $response->assertDontSee('REQ-2026-049');

        // Daftar Surat & Detail Surat juga dibatasi hanya milik akun pengaju
        $suratIndexResponse = $this->actingAs($fakultas)->get(route('direktorat_office.surat.index'));
        $suratIndexResponse->assertStatus(200);
        $suratIndexResponse->assertSee('REQ-TEST-901');
        $suratIndexResponse->assertDontSee('REQ-2026-049');

        $this->actingAs($fakultas)
            ->get(route('direktorat_office.surat.show', $ownLetter->id))
            ->assertStatus(200)
            ->assertSee('REQ-TEST-901')
            ->assertDontSee('Pengelolaan Draf');

        $otherLetter = OfficeLetter::where('kode_tracking', 'REQ-2026-049')->firstOrFail();
        $this->actingAs($fakultas)->get(route('direktorat_office.surat.show', $otherLetter->id))->assertStatus(403);
        $this->actingAs($fakultas)->get(route('direktorat_office.surat.pdf', $otherLetter->id))->assertStatus(403);

        $admin = User::factory()->create(['role' => 'admin_direktorat']);
        $adminResponse = $this->actingAs($admin)->get(route('direktorat_office.lacak.index', ['letter' => $ownLetter->id]));
        $adminResponse->assertStatus(200);
        $adminResponse->assertSee('REQ-TEST-901');
        $adminResponse->assertSee('REQ-2026-049');

        $this->actingAs($admin)
            ->get(route('direktorat_office.surat.show', $ownLetter->id))
            ->assertStatus(200)
            ->assertSee('Lacak Proses Surat');
    }

    public function test_letter_workflow_from_request_to_approve_without_auto_signature(): void
    {
        $admin = User::factory()->create(['role' => 'admin_direktorat']);

        $this->actingAs($admin)
            ->post(route('direktorat_office.surat.store'), [
                'jenis_surat' => 'Surat Tugas',
                'perihal' => 'Uji Alur Surat Resmi',
                'unit' => 'Divisi Sistem Informasi',
                'tujuan_penerima' => 'Tim Pengembang',
                'ringkasan_isi' => 'Pengujian alur 5 tahap persuratan.',
                'prioritas' => 'Normal',
            ])
            ->assertRedirect();

        $letter = OfficeLetter::where('perihal', 'Uji Alur Surat Resmi')->firstOrFail();
        $this->assertEquals('request', $letter->stage);
        $this->assertNull($letter->approved_at);
        $this->assertNull($letter->nomor_surat);

        // Submit for review
        $this->actingAs($admin)
            ->post(route('direktorat_office.surat.transition', $letter->id), ['action' => 'submit_review'])
            ->assertRedirect();
        $this->assertEquals('review', $letter->fresh()->stage);

        // Request revision
        $this->actingAs($admin)
            ->post(route('direktorat_office.surat.transition', $letter->id), [
                'action' => 'request_revision',
                'note' => 'Perbaiki redaksi paragraf pertama.',
            ])
            ->assertRedirect();
        $this->assertEquals('revisi', $letter->fresh()->stage);

        // Resubmit after revision
        $this->actingAs($admin)
            ->post(route('direktorat_office.surat.transition', $letter->id), ['action' => 'resubmit'])
            ->assertRedirect();
        $this->assertEquals('review', $letter->fresh()->stage);

        // Send to approval & approve
        $this->actingAs($admin)
            ->post(route('direktorat_office.surat.transition', $letter->id), ['action' => 'send_to_approval'])
            ->assertRedirect();
        $this->assertEquals('approve', $letter->fresh()->stage);

        $this->actingAs($admin)
            ->post(route('direktorat_office.surat.transition', $letter->id), ['action' => 'approve'])
            ->assertRedirect();

        $fresh = $letter->fresh();
        $this->assertEquals('print', $fresh->stage);
        $this->assertNotNull($fresh->approved_at);
        $this->assertNotNull($fresh->nomor_surat);

        // Print & save to Outgoing Archive
        $this->actingAs($admin)
            ->post(route('direktorat_office.surat.transition', $letter->id), ['action' => 'mark_printed'])
            ->assertRedirect();

        $archived = $letter->fresh();
        $this->assertTrue($archived->is_locked);
        $this->assertNotNull($archived->printed_at);
        $this->assertDatabaseHas('office_outgoing_archives', [
            'letter_id' => $letter->id,
            'nomor_surat' => $archived->nomor_surat,
        ]);
    }

    public function test_requester_dashboard_shows_workflow_guide_without_internal_data(): void
    {
        $fakultas = User::factory()->create(['role' => 'fakultas']);

        $response = $this->actingAs($fakultas)->get(route('direktorat_office.dashboard'));
        $response->assertStatus(200);
        $response->assertSee('images/direktorat_office/alur-persuratan.webp', false);
        $response->assertSee('Panduan Alur Sistem Persuratan Digital');
        $response->assertDontSee('Total Surat');
        $response->assertDontSee('Surat Membutuhkan Tindakan');
        $response->assertDontSee('Ringkasan Progres Kinerja');
        $response->assertDontSee('Statistik Kinerja Mingguan');
        $response->assertDontSee('Aktivitas Terbaru');
        $response->assertDontSee('Kinerja Direktorat');

        $admin = User::factory()->create(['role' => 'admin_direktorat']);
        $adminResponse = $this->actingAs($admin)->get(route('direktorat_office.dashboard'));
        $adminResponse->assertStatus(200);
        $adminResponse->assertSee('Total Surat');
        $adminResponse->assertSee('Surat Membutuhkan Tindakan');
        $adminResponse->assertSee('Ringkasan Progres Kinerja');
        $adminResponse->assertDontSee('images/direktorat_office/alur-persuratan.webp', false);
    }

    public function test_requester_cannot_approve_letter(): void
    {
        $requester = User::factory()->create(['role' => 'dosen']);
        $letter = OfficeLetter::firstOrFail();

        $this->actingAs($requester)
            ->post(route('direktorat_office.surat.transition', $letter->id), ['action' => 'approve'])
            ->assertStatus(403);
    }

    public function test_create_outgoing_letter_access_control_by_role(): void
    {
        // Guest redirected to login
        $this->get(route('direktorat_office.surat.create'))->assertRedirect(route('login'));

        // Admin & PIC can access
        $admin = User::factory()->create(['role' => 'admin_direktorat']);
        $pic = User::factory()->create(['role' => 'admin_pemeringkatan']);
        $this->actingAs($admin)->get(route('direktorat_office.surat.create'))->assertStatus(200);
        $this->actingAs($pic)->get(route('direktorat_office.surat.create'))->assertStatus(200);

        // Requester gets 403
        $requester = User::factory()->create(['role' => 'dosen']);
        $this->actingAs($requester)->get(route('direktorat_office.surat.create'))->assertStatus(403);
    }
}
