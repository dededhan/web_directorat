<?php

namespace Tests\Feature;

use App\Models\HackatonSession;
use App\Models\HackatonSubmission;
use App\Models\HackatonSubmissionReviewer;
use App\Models\HackatonSubstantifItem;
use App\Models\HackatonSubstantifKriteria;
use App\Models\HackatonTahap;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class HackatonReviewerEvaluationTest extends TestCase
{
    use DatabaseTransactions;

    private function createUser(string $role, string $prefix = 'user'): User
    {
        return User::factory()->create([
            'email'        => "{$prefix}_" . uniqid() . '@example.com',
            'role'         => $role,
            'phone_number' => '0812' . rand(10000000, 99999999),
        ]);
    }

    private function createSessionWithTwoTahapAndSubmission(User $pengusul): array
    {
        $session = HackatonSession::create([
            'nama_sesi'     => 'DeepTech UNJ 2026 Test',
            'periode_awal'  => now()->toDateString(),
            'periode_akhir' => now()->addDays(30)->toDateString(),
            'status'        => 'active',
        ]);

        $tahap1 = HackatonTahap::create([
            'hackaton_session_id' => $session->id,
            'nama_tahap'          => 'Tahap Proposal',
            'tahap_ke'            => 1,
        ]);

        $tahap2 = HackatonTahap::create([
            'hackaton_session_id' => $session->id,
            'nama_tahap'          => 'Tahap MVP / Pitching',
            'tahap_ke'            => 2,
        ]);

        $submission = HackatonSubmission::create([
            'hackaton_session_id' => $session->id,
            'user_id'             => $pengusul->id,
            'kategori'            => 'd-farm',
            'tema'                => 'D-FARM (DeepTech Food Acceleration Research to Market)',
            'status'              => 'diajukan',
        ]);

        return [$session, $tahap1, $tahap2, $submission];
    }

    public function test_admin_can_load_default_rubrics_and_customize_items_per_tahap(): void
    {
        $admin = $this->createUser('admin_hackaton', 'admin');
        $pengusul = $this->createUser('hackaton_dosen', 'pengusul');
        [$session, $tahap1, $tahap2] = $this->createSessionWithTwoTahapAndSubmission($pengusul);

        $this->actingAs($admin);

        $this->get(route('admin_hackaton.sessions.rubric.index', [$session, 'tahap_id' => $tahap1->id]))
            ->assertStatus(200);

        // Load default 12 administrative items ONLY into Tahap 1
        $this->post(route('admin_hackaton.sessions.rubric.admin_items.load_default', $session), [
            'hackaton_tahap_id' => $tahap1->id,
        ])->assertRedirect();
        $this->assertEquals(12, $tahap1->adminChecklistItems()->count());
        $this->assertEquals(0, $tahap2->adminChecklistItems()->count());

        // Add custom item into Tahap 2 independently
        $this->post(route('admin_hackaton.sessions.rubric.admin_items.store', $session), [
            'hackaton_tahap_id' => $tahap2->id,
            'komponen'          => 'Slide Pitching Final',
            'ketentuan'         => 'Wajib format PDF/PPTX maksimal 15 slide.',
            'sifat'             => 'wajib',
        ])->assertRedirect();
        $this->assertEquals(12, $tahap1->adminChecklistItems()->count());
        $this->assertEquals(1, $tahap2->adminChecklistItems()->count());

        // Load default 2026 Substantif Rubric ONLY into Tahap 1
        $this->post(route('admin_hackaton.sessions.rubric.substantif.load_default', $session), [
            'hackaton_tahap_id' => $tahap1->id,
        ])->assertRedirect();

        $kriteriasT1 = $tahap1->substantifKriterias()->with('items')->get();
        $this->assertCount(5, $kriteriasT1);
        $this->assertEquals(100.0, (float) $kriteriasT1->sum('bobot'));
        $this->assertEquals(29, $kriteriasT1->flatMap->items->count());
        $this->assertEquals(0, $tahap2->substantifKriterias()->count());
    }

    public function test_per_tahap_assignment_is_independent_and_isolated(): void
    {
        $admin = $this->createUser('admin_hackaton', 'admin');
        $revT1Admin = $this->createUser('reviewer_hackaton', 'rev_t1_admin');
        $revT2Admin = $this->createUser('reviewer_hackaton', 'rev_t2_admin');
        $pengusul = $this->createUser('hackaton_dosen', 'pengusul');
        [$session, $tahap1, $tahap2, $submission] = $this->createSessionWithTwoTahapAndSubmission($pengusul);

        $this->actingAs($admin);
        $this->post(route('admin_hackaton.sessions.rubric.admin_items.load_default', $session), [
            'hackaton_tahap_id' => $tahap1->id,
        ]);
        $this->post(route('admin_hackaton.sessions.rubric.admin_items.load_default', $session), [
            'hackaton_tahap_id' => $tahap2->id,
        ]);

        // Assign revT1Admin ONLY to Tahap 1, and revT2Admin ONLY to Tahap 2
        $this->patch(route('admin_hackaton.submissions.assignReviewer', [$session, $submission]), [
            'hackaton_tahap_id'         => $tahap1->id,
            'administratif_reviewer_id' => $revT1Admin->id,
            'substantif_reviewer_id'    => null,
        ])->assertRedirect();

        $this->patch(route('admin_hackaton.submissions.assignReviewer', [$session, $submission]), [
            'hackaton_tahap_id'         => $tahap2->id,
            'administratif_reviewer_id' => $revT2Admin->id,
            'substantif_reviewer_id'    => null,
        ])->assertRedirect();

        $this->assertDatabaseHas('hackaton_submission_reviewer', [
            'hackaton_submission_id' => $submission->id,
            'hackaton_tahap_id'      => $tahap1->id,
            'user_id'                => $revT1Admin->id,
            'review_type'            => 'administratif',
        ]);
        $this->assertDatabaseHas('hackaton_submission_reviewer', [
            'hackaton_submission_id' => $submission->id,
            'hackaton_tahap_id'      => $tahap2->id,
            'user_id'                => $revT2Admin->id,
            'review_type'            => 'administratif',
        ]);

        // revT1Admin submits 8/12 on Tahap 1
        $this->actingAs($revT1Admin);
        $this->get(route('hackaton.reviewer.dashboard'))->assertStatus(200);
        $this->get(route('hackaton.reviewer.assignments.index'))->assertStatus(200);
        $this->get(route('hackaton.reviewer.assignments.show', [$submission, 'tahap_id' => $tahap1->id]))->assertStatus(200);

        $itemsPayload = [];
        foreach ($tahap1->adminChecklistItems()->get() as $idx => $item) {
            $itemsPayload[$item->id] = [
                'is_ada'  => $idx < 8 ? 1 : 0,
                'catatan' => $idx < 8 ? 'Lengkap' : 'Belum diunggah',
            ];
        }

        $this->post(route('hackaton.reviewer.assignments.administratif.store', [$submission, $tahap1]), [
            'items'        => $itemsPayload,
            'catatan_umum' => 'Tahap 1 ceklis 8/12.',
        ])->assertRedirect();

        $this->assertDatabaseHas('hackaton_admin_reviews', [
            'hackaton_submission_id' => $submission->id,
            'hackaton_tahap_id'      => $tahap1->id,
            'reviewer_id'            => $revT1Admin->id,
            'total_items'            => 12,
            'terpenuhi_count'        => 8,
            'persentase'             => 66.67,
        ]);

        // revT1Admin CANNOT submit review on Tahap 2 (403 — not shared!)
        $this->post(route('hackaton.reviewer.assignments.administratif.store', [$submission, $tahap2]), [
            'items' => $itemsPayload,
        ])->assertStatus(403);

        // revT2Admin submits 12/12 on Tahap 2 independently
        $this->actingAs($revT2Admin);
        $fullPayload = [];
        foreach ($tahap2->adminChecklistItems()->get() as $item) {
            $fullPayload[$item->id] = ['is_ada' => 1, 'catatan' => 'OK'];
        }
        $this->post(route('hackaton.reviewer.assignments.administratif.store', [$submission, $tahap2]), [
            'items' => $fullPayload,
        ])->assertRedirect();

        $this->assertDatabaseHas('hackaton_admin_reviews', [
            'hackaton_submission_id' => $submission->id,
            'hackaton_tahap_id'      => $tahap2->id,
            'reviewer_id'            => $revT2Admin->id,
            'terpenuhi_count'        => 12,
            'persentase'             => 100.00,
        ]);
    }

    public function test_conflict_of_interest_and_substantif_weighted_formula_per_tahap(): void
    {
        $admin = $this->createUser('admin_hackaton', 'admin');
        $rev1 = $this->createUser('reviewer_hackaton', 'rev1');
        $rev2 = $this->createUser('reviewer_hackaton', 'rev2');
        $pengusul = $this->createUser('hackaton_dosen', 'pengusul');
        [$session, $tahap1, $tahap2, $submission] = $this->createSessionWithTwoTahapAndSubmission($pengusul);

        $k1 = HackatonSubstantifKriteria::create([
            'hackaton_session_id' => $session->id,
            'hackaton_tahap_id'   => $tahap1->id,
            'kode'                => 'K1',
            'nama'                => 'Kriteria 1',
            'bobot'               => 20,
            'urutan'              => 1,
        ]);
        $k1Items = [];
        for ($i = 1; $i <= 5; $i++) {
            $k1Items[] = HackatonSubstantifItem::create([
                'hackaton_substantif_kriteria_id' => $k1->id,
                'kode'                            => "1.{$i}",
                'butir_penilaian'                 => "Butir 1.{$i}",
                'acuan_penilaian'                 => "Acuan 1.{$i}",
                'urutan'                          => $i,
            ]);
        }

        $k2 = HackatonSubstantifKriteria::create([
            'hackaton_session_id' => $session->id,
            'hackaton_tahap_id'   => $tahap1->id,
            'kode'                => 'K2',
            'nama'                => 'Kriteria 2',
            'bobot'               => 80,
            'urutan'              => 2,
        ]);
        $k2Items = [];
        for ($i = 1; $i <= 2; $i++) {
            $k2Items[] = HackatonSubstantifItem::create([
                'hackaton_substantif_kriteria_id' => $k2->id,
                'kode'                            => "2.{$i}",
                'butir_penilaian'                 => "Butir 2.{$i}",
                'acuan_penilaian'                 => "Acuan 2.{$i}",
                'urutan'                          => $i,
            ]);
        }

        // Admin assigns rev1 to both administratif and substantif on Tahap 1
        $this->actingAs($admin);
        $this->patch(route('admin_hackaton.submissions.assignReviewer', [$session, $submission]), [
            'hackaton_tahap_id'         => $tahap1->id,
            'administratif_reviewer_id' => $rev1->id,
            'substantif_reviewer_id'    => $rev1->id,
        ])->assertRedirect();

        $this->assertEquals(2, HackatonSubmissionReviewer::where('hackaton_submission_id', $submission->id)
            ->where('hackaton_tahap_id', $tahap1->id)
            ->count());

        // rev1 declares conflict of interest on Tahap 1 Substantif
        $this->actingAs($rev1);
        $this->post(route('hackaton.reviewer.assignments.substantif.conflict', [$submission, $tahap1]), [
            'bebas_konflik'  => 0,
            'konflik_alasan' => 'Ketua tim adalah kolega satu laboratorium.',
        ])->assertRedirect();

        // Admin reassigns Tahap 1 Substantif to rev2
        $this->actingAs($admin);
        $this->patch(route('admin_hackaton.submissions.assignReviewer', [$session, $submission]), [
            'hackaton_tahap_id'         => $tahap1->id,
            'administratif_reviewer_id' => $rev1->id,
            'substantif_reviewer_id'    => $rev2->id,
        ])->assertRedirect();

        // rev2 confirms bebas konflik and submits scores on Tahap 1
        $this->actingAs($rev2);
        $this->post(route('hackaton.reviewer.assignments.substantif.conflict', [$submission, $tahap1]), [
            'bebas_konflik' => 1,
        ])->assertRedirect();

        $scores = [];
        foreach ($k1Items as $it) {
            $scores[$it->id] = 2; // sum 10 / max 20 * 20% = 10.00
        }
        foreach ($k2Items as $it) {
            $scores[$it->id] = 4; // sum 8 / max 8 * 80% = 80.00
        }

        $this->post(route('hackaton.reviewer.assignments.substantif.store', [$submission, $tahap1]), [
            'scores'        => $scores,
            'notes'         => [
                $k1->id => 'Cukup jelas, perlu data tambahan.',
                $k2->id => 'Sangat kuat secara teknis.',
            ],
            'catatan_akhir' => 'Direkomendasikan lanjut ke tahap berikutnya.',
        ])->assertRedirect();

        // rev2 CANNOT submit on Tahap 2 (403 — only assigned to Tahap 1!)
        $this->post(route('hackaton.reviewer.assignments.substantif.store', [$submission, $tahap2]), [
            'scores' => $scores,
        ])->assertStatus(403);

        $this->assertDatabaseHas('hackaton_substantif_reviews', [
            'hackaton_submission_id' => $submission->id,
            'hackaton_tahap_id'      => $tahap1->id,
            'reviewer_id'            => $rev2->id,
            'total_nilai'            => 90.00,
            'rata_rata_skala_4'      => 3.60,
        ]);

        // Verify Admin views: show, scores (filtered by tahap1), and Excel export all return 200
        $this->actingAs($admin);
        $this->get(route('admin_hackaton.submissions.show', [$session, $submission]))
            ->assertStatus(200)
            ->assertSee('90.00');

        $this->get(route('admin_hackaton.submissions.scores', ['session' => $session, 'tahap_id' => $tahap1->id]))
            ->assertStatus(200)
            ->assertSee('90.00');

        $this->get(route('admin_hackaton.submissions.scores.export', ['session' => $session, 'tahap_id' => $tahap1->id]))
            ->assertStatus(200);
    }
}
