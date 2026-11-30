<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Clean up any partial tables if a previous run failed mid-way
        if (!Schema::hasTable('hackaton_substantif_review_notes')) {
            Schema::dropIfExists('hackaton_substantif_items');
            Schema::dropIfExists('hackaton_substantif_kriterias');
            Schema::dropIfExists('hackaton_admin_checklist_items');
        }

        // 1. Tahap 1: Admin Checklist Items (per Session)
        Schema::create('hackaton_admin_checklist_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hackaton_session_id')
                ->constrained('hackaton_sessions', 'id', 'fk_h_admin_chk_session')
                ->cascadeOnDelete();
            $table->string('komponen');
            $table->text('ketentuan');
            $table->enum('sifat', ['wajib', 'opsional'])->default('wajib');
            $table->unsignedSmallInteger('urutan')->default(1);
            $table->timestamps();

            $table->index(['hackaton_session_id', 'urutan'], 'h_admin_chk_sess_urutan_idx');
        });

        // 2. Tahap 2: Substantif Kriteria / Set (K1..K5, per Session)
        Schema::create('hackaton_substantif_kriterias', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hackaton_session_id')
                ->constrained('hackaton_sessions', 'id', 'fk_h_sub_krit_session')
                ->cascadeOnDelete();
            $table->string('kode', 20);
            $table->string('nama');
            $table->decimal('bobot', 5, 2)->default(0);
            $table->unsignedSmallInteger('urutan')->default(1);
            $table->timestamps();

            $table->index(['hackaton_session_id', 'urutan'], 'h_sub_krit_sess_urutan_idx');
        });

        // 3. Tahap 2: Substantif Items (Butir Penilaian per Kriteria)
        Schema::create('hackaton_substantif_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hackaton_substantif_kriteria_id')
                ->constrained('hackaton_substantif_kriterias', 'id', 'fk_h_sub_item_krit')
                ->cascadeOnDelete();
            $table->string('kode', 20)->nullable();
            $table->string('butir_penilaian');
            $table->text('acuan_penilaian');
            $table->unsignedSmallInteger('urutan')->default(1);
            $table->timestamps();

            $table->index(['hackaton_substantif_kriteria_id', 'urutan'], 'h_sub_item_krit_urutan_idx');
        });

        // 4. Alter hackaton_submission_reviewer to support review_type (max 1 per stage per submission) & conflict of interest
        if (!Schema::hasColumn('hackaton_submission_reviewer', 'review_type')) {
            Schema::table('hackaton_submission_reviewer', function (Blueprint $table) {
                $table->enum('review_type', ['administratif', 'substantif'])
                    ->default('substantif')
                    ->after('user_id');
                $table->boolean('bebas_konflik')->nullable()->after('review_type');
                $table->text('konflik_alasan')->nullable()->after('bebas_konflik');
                $table->timestamp('konflik_responded_at')->nullable()->after('konflik_alasan');
            });

            // Deduplicate any existing multi-reviewer rows per submission before adding unique(submission_id, review_type)
            $duplicates = DB::table('hackaton_submission_reviewer')
                ->select('hackaton_submission_id', 'review_type', DB::raw('MIN(id) as keep_id'))
                ->groupBy('hackaton_submission_id', 'review_type')
                ->havingRaw('COUNT(*) > 1')
                ->get();

            foreach ($duplicates as $dup) {
                DB::table('hackaton_submission_reviewer')
                    ->where('hackaton_submission_id', $dup->hackaton_submission_id)
                    ->where('review_type', $dup->review_type)
                    ->where('id', '!=', $dup->keep_id)
                    ->delete();
            }

            // MySQL requires an index on hackaton_submission_id & user_id before dropping the composite unique used by FKs
            Schema::table('hackaton_submission_reviewer', function (Blueprint $table) {
                $table->index('hackaton_submission_id', 'h_sub_rev_sub_idx');
                $table->index('user_id', 'h_sub_rev_user_idx');
            });

            Schema::table('hackaton_submission_reviewer', function (Blueprint $table) {
                $table->dropUnique('hackaton_sub_rev_unique');
                $table->unique(['hackaton_submission_id', 'review_type'], 'hackaton_sub_rev_type_unique');
            });
        }

        // 5. Tahap 1: Admin Review Results (Header per Submission)
        Schema::create('hackaton_admin_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hackaton_submission_id')
                ->constrained('hackaton_submissions', 'id', 'fk_h_admin_rev_sub')
                ->cascadeOnDelete();
            $table->foreignId('reviewer_id')
                ->constrained('users', 'id', 'fk_h_admin_rev_user')
                ->cascadeOnDelete();
            $table->unsignedSmallInteger('total_items')->default(0);
            $table->unsignedSmallInteger('terpenuhi_count')->default(0);
            $table->decimal('persentase', 5, 2)->default(0);
            $table->unsignedSmallInteger('wajib_total')->default(0);
            $table->unsignedSmallInteger('wajib_terpenuhi')->default(0);
            $table->text('catatan_umum')->nullable();
            $table->timestamps();

            $table->unique('hackaton_submission_id', 'h_admin_rev_sub_unique');
        });

        // 6. Tahap 1: Admin Review Item Checks
        Schema::create('hackaton_admin_review_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hackaton_admin_review_id')
                ->constrained('hackaton_admin_reviews', 'id', 'fk_h_admin_ri_rev')
                ->cascadeOnDelete();
            $table->foreignId('hackaton_admin_checklist_item_id')
                ->constrained('hackaton_admin_checklist_items', 'id', 'fk_h_admin_ri_chk')
                ->cascadeOnDelete();
            $table->boolean('is_ada')->default(false);
            $table->text('catatan')->nullable();
            $table->timestamps();

            $table->unique(
                ['hackaton_admin_review_id', 'hackaton_admin_checklist_item_id'],
                'h_admin_rev_item_unique'
            );
        });

        // 7. Tahap 2: Substantif Review Results (Header per Submission)
        Schema::create('hackaton_substantif_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hackaton_submission_id')
                ->constrained('hackaton_submissions', 'id', 'fk_h_sub_rev_sub')
                ->cascadeOnDelete();
            $table->foreignId('reviewer_id')
                ->constrained('users', 'id', 'fk_h_sub_rev_user')
                ->cascadeOnDelete();
            $table->decimal('total_nilai', 6, 2)->default(0);
            $table->decimal('rata_rata_skala_4', 4, 2)->default(0);
            $table->text('catatan_akhir')->nullable();
            $table->timestamps();

            $table->unique('hackaton_submission_id', 'h_sub_rev_header_unique');
        });

        // 8. Tahap 2: Substantif Review Scores (per Butir 1-4)
        Schema::create('hackaton_substantif_review_scores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hackaton_substantif_review_id')
                ->constrained('hackaton_substantif_reviews', 'id', 'fk_h_sub_rs_rev')
                ->cascadeOnDelete();
            $table->foreignId('hackaton_substantif_item_id')
                ->constrained('hackaton_substantif_items', 'id', 'fk_h_sub_rs_item')
                ->cascadeOnDelete();
            $table->unsignedTinyInteger('nilai');
            $table->timestamps();

            $table->unique(
                ['hackaton_substantif_review_id', 'hackaton_substantif_item_id'],
                'h_sub_rev_score_unique'
            );
        });

        // 9. Tahap 2: Substantif Review Notes (optional per Kriteria)
        Schema::create('hackaton_substantif_review_notes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hackaton_substantif_review_id')
                ->constrained('hackaton_substantif_reviews', 'id', 'fk_h_sub_rn_rev')
                ->cascadeOnDelete();
            $table->foreignId('hackaton_substantif_kriteria_id')
                ->constrained('hackaton_substantif_kriterias', 'id', 'fk_h_sub_rn_krit')
                ->cascadeOnDelete();
            $table->text('catatan')->nullable();
            $table->timestamps();

            $table->unique(
                ['hackaton_substantif_review_id', 'hackaton_substantif_kriteria_id'],
                'h_sub_rev_note_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hackaton_substantif_review_notes');
        Schema::dropIfExists('hackaton_substantif_review_scores');
        Schema::dropIfExists('hackaton_substantif_reviews');
        Schema::dropIfExists('hackaton_admin_review_items');
        Schema::dropIfExists('hackaton_admin_reviews');

        if (Schema::hasColumn('hackaton_submission_reviewer', 'review_type')) {
            Schema::table('hackaton_submission_reviewer', function (Blueprint $table) {
                $table->dropUnique('hackaton_sub_rev_type_unique');
                $table->unique(['hackaton_submission_id', 'user_id'], 'hackaton_sub_rev_unique');
            });

            Schema::table('hackaton_submission_reviewer', function (Blueprint $table) {
                $table->dropIndex('h_sub_rev_sub_idx');
                $table->dropIndex('h_sub_rev_user_idx');
                $table->dropColumn(['review_type', 'bebas_konflik', 'konflik_alasan', 'konflik_responded_at']);
            });
        }

        Schema::dropIfExists('hackaton_substantif_items');
        Schema::dropIfExists('hackaton_substantif_kriterias');
        Schema::dropIfExists('hackaton_admin_checklist_items');
    }
};
