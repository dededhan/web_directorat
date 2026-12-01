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

        $this->post(route('admin_hackaton.sessions.rubric.admin_items.load_default', $session), [
            'hackaton_tahap_id' => $tahap1->id,
        ])->assertRedirect();
        $this->assertEquals(12, $tahap1->adminChecklistItems()->count());
        $this->assertEquals(0, $tahap2->adminChecklistItems()->count());

        $this->post(route('admin_hackaton.sessions.rubric.admin_items.store', $session), [
            'hackaton_tahap_id' => $tahap2->id,
            'komponen'          => 'Slide Pitching Final',
            'ketentuan'         => 'Wajib format PDF/PPTX maksimal 15 slide.',
            'sifat'             => 'wajib',
        ])->assertRedirect();
        $this->assertEquals(12, $tahap1->adminChecklistItems()->count());
        $this->assertEquals(1, $tahap2->adminChecklistItems()->count());

        $this->post(route('admin_hackaton.sessions.rubric.substantif.load_default', $session), [
            'hackaton_tahap_id' => $tahap1->id,
        ])->assertRedirect();

        $kriteriasT1 = $tahap1->substantifKriterias()->with('items')->get();
        $this->assertCount(5, $kriteriasT1);
        $this->assertEquals(100.0, (float) $kriteriasT1->sum('bobot'));
        $this->assertEquals(29, $kriteriasT1->flatMap->items->count());
        $this->assertEquals(0, $tahap2->substantifKriterias()->count());
    }

    public function test_multiple_reviewers_per_tahap_administratif_and_isolation(): void
    {
        $admin = $this->createUser('admin_hackaton', 'admin');
        $revT1A = $this->createUser('reviewer_hackaton', 'rev_t1_a');
        $revT1B = $this->createUser('reviewer_hackaton', 'rev_t1_b');
        $revT2 = $this->createUser('reviewer_hackaton', 'rev_t2');
        $pengusul = $this->createUser('hackaton_dosen', 'pengusul');
        [$session, $tahap1, $tahap2, $submission] = $this->createSessionWithTwoTahapAndSubmission($pengusul);

        $this->actingAs($admin);
        $this->post(route('admin_hackaton.sessions.rubric.admin_items.load_default', $session), [
            'hackaton_tahap_id' => $tahap1->id,
        ]);
        $this->post(route('admin_hackaton.sessions.rubric.admin_items.load_default', $session), [
            'hackaton_tahap_id' => $tahap2->id,
        ]);

        // Assign TWO administratif reviewers to Tahap 1, and ONE to Tahap 2
        $this->patch(route('admin_hackaton.submissions.assignReviewer', [$session, $submission]), [
            'hackaton_tahap_id'          => $tahap1->id,
            'administratif_reviewer_ids' => [$revT1A->id, $revT1B->id],
            'substantif_reviewer_ids'    => [],
        ])->assertRedirect();

        $this->patch(route('admin_hackaton.submissions.assignReviewer', [$session, $submission]), [
            'hackaton_tahap_id'          => $tahap2->id,
            'administratif_reviewer_ids' => [$revT2->id],
            'substantif_reviewer_ids'    => [],
        ])->assertRedirect();

        $this->assertEquals(2, HackatonSubmissionReviewer::where('hackaton_submission_id', $submission->id)
            ->where('hackaton_tahap_id', $tahap1->id)
            ->where('review_type', 'administratif')
            ->count());

        // revT1A submits 8/12 (66.67%) on Tahap 1
        $this->actingAs($revT1A);
        $payload8 = [];
        foreach ($tahap1->adminChecklistItems()->get() as $idx => $item) {
            $payload8[$item->id] = ['is_ada' => $idx < 8 ? 1 : 0, 'catatan' => $idx < 8 ? 'Ada' : 'Kurang'];
        }
        $this->post(route('hackaton.reviewer.assignments.administratif.store', [$submission, $tahap1]), [
            'items' => $payload8,
        ])->assertRedirect();

        // revT1B independently submits 10/12 (83.33%) on Tahap 1 without overwriting revT1A
        $this->actingAs($revT1B);
        $payload10 = [];
        foreach ($tahap1->adminChecklistItems()->get() as $idx => $item) {
            $payload10[$item->id] = ['is_ada' => $idx < 10 ? 1 : 0, 'catatan' => 'Cek'];
        }
        $this->post(route('hackaton.reviewer.assignments.administratif.store', [$submission, $tahap1]), [
            'items' => $payload10,
        ])->assertRedirect();

        $this->assertDatabaseHas('hackaton_admin_reviews', [
            'hackaton_submission_id' => $submission->id,
            'hackaton_tahap_id'      => $tahap1->id,
            'reviewer_id'            => $revT1A->id,
            'terpenuhi_count'        => 8,
            'persentase'             => 66.67,
        ]);
        $this->assertDatabaseHas('hackaton_admin_reviews', [
            'hackaton_submission_id' => $submission->id,
            'hackaton_tahap_id'      => $tahap1->id,
            'reviewer_id'            => $revT1B->id,
            'terpenuhi_count'        => 10,
            'persentase'             => 83.33,
        ]);

        // revT1A still CANNOT submit review on Tahap 2 (403 — isolated per Tahap!)
        $this->actingAs($revT1A);
        $this->post(route('hackaton.reviewer.assignments.administratif.store', [$submission, $tahap2]), [
            'items' => $payload8,
        ])->assertStatus(403);
    }

    public function test_multiple_substantif_reviewers_averaging_and_conflict_handling(): void
    {
        $admin = $this->createUser('admin_hackaton', 'admin');
        $rev1 = $this->createUser('reviewer_hackaton', 'rev1');
        $rev2 = $this->createUser('reviewer_hackaton', 'rev2');
        $rev3 = $this->createUser('reviewer_hackaton', 'rev3');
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

        // Assign 3 substantif reviewers to Tahap 1
        $this->actingAs($admin);
        $this->patch(route('admin_hackaton.submissions.assignReviewer', [$session, $submission]), [
            'hackaton_tahap_id'          => $tahap1->id,
            'administratif_reviewer_ids' => [],
            'substantif_reviewer_ids'    => [$rev1->id, $rev2->id, $rev3->id],
        ])->assertRedirect();

        // rev1 declares conflict of interest
        $this->actingAs($rev1);
        $this->post(route('hackaton.reviewer.assignments.substantif.conflict', [$submission, $tahap1]), [
            'bebas_konflik'  => 0,
            'konflik_alasan' => 'Konflik kepentingan.',
        ])->assertRedirect();

        // rev2 submits scores -> 90.00 / 100
        $this->actingAs($rev2);
        $this->post(route('hackaton.reviewer.assignments.substantif.conflict', [$submission, $tahap1]), [
            'bebas_konflik' => 1,
        ])->assertRedirect();

        $scoresRev2 = [];
        foreach ($k1Items as $it) {
            $scoresRev2[$it->id] = 2; // 10/20 * 20% = 10.00
        }
        foreach ($k2Items as $it) {
            $scoresRev2[$it->id] = 4; // 8/8 * 80% = 80.00
        }
        $this->post(route('hackaton.reviewer.assignments.substantif.store', [$submission, $tahap1]), [
            'scores' => $scoresRev2,
        ])->assertRedirect();

        // rev3 submits scores -> 70.00 / 100
        $this->actingAs($rev3);
        $this->post(route('hackaton.reviewer.assignments.substantif.conflict', [$submission, $tahap1]), [
            'bebas_konflik' => 1,
        ])->assertRedirect();

        $scoresRev3 = [];
        foreach ($k1Items as $it) {
            $scoresRev3[$it->id] = 2; // 10.00
        }
        foreach ($k2Items as $it) {
            $scoresRev3[$it->id] = 3; // 6/8 * 80% = 60.00
        }
        $this->post(route('hackaton.reviewer.assignments.substantif.store', [$submission, $tahap1]), [
            'scores' => $scoresRev3,
        ])->assertRedirect();

        // Both reviews coexist independently
        $this->assertDatabaseHas('hackaton_substantif_reviews', [
            'hackaton_submission_id' => $submission->id,
            'hackaton_tahap_id'      => $tahap1->id,
            'reviewer_id'            => $rev2->id,
            'total_nilai'            => 90.00,
        ]);
        $this->assertDatabaseHas('hackaton_substantif_reviews', [
            'hackaton_submission_id' => $submission->id,
            'hackaton_tahap_id'      => $tahap1->id,
            'reviewer_id'            => $rev3->id,
            'total_nilai'            => 70.00,
        ]);

        // Admin Ranking averages rev2 (90.00) and rev3 (70.00) -> 80.00
        $this->actingAs($admin);
        $this->get(route('admin_hackaton.submissions.show', [$session, $submission]))
            ->assertStatus(200)
            ->assertSee('80.00');

        $this->get(route('admin_hackaton.submissions.scores', ['session' => $session, 'tahap_id' => $tahap1->id]))
            ->assertStatus(200)
            ->assertSee('80.00');

        $this->get(route('admin_hackaton.submissions.scores.export', ['session' => $session, 'tahap_id' => $tahap1->id]))
            ->assertStatus(200);
    }
}
