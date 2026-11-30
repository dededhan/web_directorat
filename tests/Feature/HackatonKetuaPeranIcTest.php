<?php

namespace Tests\Feature;

use App\Models\HackatonSession;
use App\Models\HackatonSubmission;
use App\Models\HackatonSubmissionMember;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class HackatonKetuaPeranIcTest extends TestCase
{
    use DatabaseTransactions;

    public function test_ketua_can_update_own_peran_ic()
    {
        $user = User::factory()->create([
            'email' => 'test_ketua_' . uniqid() . '@example.com',
            'role' => 'hackaton_dosen',
            'phone_number' => '0812' . rand(10000000, 99999999),
        ]);

        $session = HackatonSession::create([
            'nama_sesi' => 'Test Sesi',
            'periode_awal' => now()->toDateString(),
            'periode_akhir' => now()->addDays(30)->toDateString(),
            'is_active' => true,
        ]);

        $submission = HackatonSubmission::create([
            'hackaton_session_id' => $session->id,
            'user_id' => $user->id,
            'kategori' => 'd-farm',
            'tema' => 'D-FARM (DeepTech Food Acceleration Research to Market)',
            'status' => 'draft',
        ]);

        $ketuaMember = HackatonSubmissionMember::create([
            'hackaton_submission_id' => $submission->id,
            'user_id' => $user->id,
            'peran' => 'Ketua',
            'peran_ic' => 'Hacker',
            'tipe_anggota' => 'dosen',
            'nama_lengkap' => $user->name,
            'approval_status' => 'not_required',
        ]);

        $this->actingAs($user);

        $response = $this->put(route('hackaton.members.update', [$submission, $ketuaMember]), [
            'peran_ic' => 'Hustler',
            'deskripsi_peran' => 'Lead business strategy',
        ]);

        $response->assertSessionHas('success', 'Peran IC Ketua tim berhasil diperbarui.');
        $this->assertDatabaseHas('hackaton_submission_members', [
            'id' => $ketuaMember->id,
            'peran_ic' => 'Hustler',
            'deskripsi_peran' => 'Lead business strategy',
        ]);
    }

    public function test_ketua_peran_ic_can_be_updated_via_identitas_save()
    {
        $user = User::factory()->create([
            'email' => 'test_ketua_' . uniqid() . '@example.com',
            'role' => 'hackaton_dosen',
            'phone_number' => '0812' . rand(10000000, 99999999),
        ]);

        $session = HackatonSession::create([
            'nama_sesi' => 'Test Sesi 2',
            'periode_awal' => now()->toDateString(),
            'periode_akhir' => now()->addDays(30)->toDateString(),
            'is_active' => true,
        ]);

        $submission = HackatonSubmission::create([
            'hackaton_session_id' => $session->id,
            'user_id' => $user->id,
            'kategori' => 'd-farm',
            'tema' => 'D-FARM (DeepTech Food Acceleration Research to Market)',
            'status' => 'draft',
        ]);

        $ketuaMember = HackatonSubmissionMember::create([
            'hackaton_submission_id' => $submission->id,
            'user_id' => $user->id,
            'peran' => 'Ketua',
            'peran_ic' => 'Hacker',
            'tipe_anggota' => 'dosen',
            'nama_lengkap' => $user->name,
            'approval_status' => 'not_required',
        ]);

        $this->actingAs($user);

        $response = $this->post(route('hackaton.submissions.identitas.save', $submission), [
            'nama_produk' => 'Inovasi Cerdas',
            'skema_inovasi' => 'Hilirisasi Produk Riset Inovasi',
            'bidang_utama_produk' => 'Teknologi Informasi',
            'ketua_peran_ic' => 'Hipster',
        ]);

        $response->assertSessionHas('success', 'Identitas inovasi berhasil disimpan.');
        $this->assertDatabaseHas('hackaton_submission_members', [
            'id' => $ketuaMember->id,
            'peran_ic' => 'Hipster',
        ]);
    }

    public function test_proposal_creation_defaults_ketua_to_hacker()
    {
        $user = User::factory()->create([
            'email' => 'test_ketua_' . uniqid() . '@example.com',
            'role' => 'hackaton_dosen',
            'phone_number' => '0812' . rand(10000000, 99999999),
        ]);

        $session = HackatonSession::create([
            'nama_sesi' => 'Test Sesi 3',
            'periode_awal' => now()->toDateString(),
            'periode_akhir' => now()->addDays(30)->toDateString(),
            'status' => 'active',
        ]);

        $this->actingAs($user);

        $response = $this->post(route('hackaton.submissions.store', $session), [
            'kategori' => 'd-farm',
            'tema' => 'D-FARM (DeepTech Food Acceleration Research to Market)',
        ]);

        $response->assertStatus(302);

        $submission = HackatonSubmission::where('user_id', $user->id)->first();
        $this->assertNotNull($submission);

        $ketuaMember = $submission->members()->where('peran', 'Ketua')->first();
        $this->assertNotNull($ketuaMember);
        $this->assertEquals('Hacker', $ketuaMember->peran_ic);
    }

    public function test_admin_can_view_submission_detail()
    {
        $admin = User::factory()->create([
            'email' => 'test_admin_' . uniqid() . '@example.com',
            'role' => 'admin_hackaton',
            'phone_number' => '0812' . rand(10000000, 99999999),
        ]);

        $session = HackatonSession::create([
            'nama_sesi' => 'Test Sesi Admin',
            'periode_awal' => now()->toDateString(),
            'periode_akhir' => now()->addDays(30)->toDateString(),
            'is_active' => true,
        ]);

        $user = User::factory()->create([
            'email' => 'test_pengusul_' . uniqid() . '@example.com',
            'role' => 'hackaton_dosen',
            'phone_number' => '0812' . rand(10000000, 99999999),
        ]);

        $tahap1 = \App\Models\HackatonTahap::create([
            'hackaton_session_id' => $session->id,
            'nama_tahap' => 'Tahap 1 Proposal',
            'tahap_ke' => 1,
        ]);

        $field1 = \App\Models\HackatonTahapField::create([
            'hackaton_tahap_id' => $tahap1->id,
            'field_label' => 'Dokumen Proposal PDF',
            'field_name' => 'dokumen_proposal',
            'field_type' => 'file',
            'urutan' => 1,
            'is_required' => true,
        ]);

        $submission = HackatonSubmission::create([
            'hackaton_session_id' => $session->id,
            'user_id' => $user->id,
            'kategori' => 'd-farm',
            'tema' => 'D-FARM (DeepTech Food Acceleration Research to Market)',
            'status' => 'diajukan',
        ]);

        \App\Models\HackatonSubmissionFieldValue::create([
            'hackaton_submission_id' => $submission->id,
            'hackaton_tahap_id' => $tahap1->id,
            'hackaton_tahap_field_id' => $field1->id,
            'value' => 'hackaton/proposals/sample.pdf',
        ]);

        HackatonSubmissionMember::create([
            'hackaton_submission_id' => $submission->id,
            'user_id' => $user->id,
            'peran' => 'Ketua',
            'peran_ic' => 'Hacker',
            'tipe_anggota' => 'dosen',
            'nama_lengkap' => $user->name,
            'approval_status' => 'not_required',
        ]);

        $this->actingAs($admin);

        $response = $this->get(route('admin_hackaton.submissions.show', [$session, $submission]));
        $response->assertStatus(200);
        $response->assertSee('Tahap 1: Tahap 1 Proposal');
        $response->assertSee('Dokumen Proposal PDF');
        $response->assertSee('Preview Berkas');
        $response->assertDontSee('Nominal Dana Evaluasi');

        // Verify balanced div tags inside x-data="adminSubmissionDetails()"
        $html = $response->getContent();
        $this->assertEquals(substr_count($html, '<div'), substr_count($html, '</div>'), 'Unbalanced <div> tags in show.blade.php');

        $indexResponse = $this->get(route('admin_hackaton.submissions.index', [
            'session' => $session,
            'status' => 'submitted',
            'kategori' => 'd-farm',
        ]));
        $indexResponse->assertStatus(200);

        $exportListResponse = $this->get(route('admin_hackaton.submissions.export', [
            'session' => $session,
            'status' => 'submitted',
        ]));
        $exportListResponse->assertStatus(200);

        $exportSingleResponse = $this->get(route('admin_hackaton.submissions.export_single', [$session, $submission]));
        $exportSingleResponse->assertStatus(200);
    }
}
