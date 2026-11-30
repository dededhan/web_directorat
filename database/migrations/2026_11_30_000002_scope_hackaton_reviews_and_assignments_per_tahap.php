<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. hackaton_submission_reviewer: add hackaton_tahap_id & update unique constraint
        Schema::table('hackaton_submission_reviewer', function (Blueprint $table) {
            $table->foreignId('hackaton_tahap_id')
                ->nullable()
                ->after('hackaton_submission_id')
                ->constrained('hackaton_tahap', 'id', 'fk_h_sub_rev_tahap')
                ->cascadeOnDelete();
        });

        // Backfill existing rows with the first tahap of their session
        $existingAssignments = DB::table('hackaton_submission_reviewer')
            ->whereNull('hackaton_tahap_id')
            ->get();
        foreach ($existingAssignments as $row) {
            $sessionId = DB::table('hackaton_submissions')->where('id', $row->hackaton_submission_id)->value('hackaton_session_id');
            $firstTahapId = $sessionId
                ? DB::table('hackaton_tahap')->where('hackaton_session_id', $sessionId)->orderBy('tahap_ke')->value('id')
                : null;
            if ($firstTahapId) {
                DB::table('hackaton_submission_reviewer')->where('id', $row->id)->update(['hackaton_tahap_id' => $firstTahapId]);
            }
        }

        Schema::table('hackaton_submission_reviewer', function (Blueprint $table) {
            $table->dropUnique('hackaton_sub_rev_type_unique');
            $table->unique(
                ['hackaton_submission_id', 'hackaton_tahap_id', 'review_type'],
                'h_sub_tahap_rev_type_unique'
            );
        });

        // 2. hackaton_admin_reviews: add hackaton_tahap_id & update unique constraint
        Schema::table('hackaton_admin_reviews', function (Blueprint $table) {
            $table->foreignId('hackaton_tahap_id')
                ->nullable()
                ->after('hackaton_submission_id')
                ->constrained('hackaton_tahap', 'id', 'fk_h_admin_rev_tahap')
                ->cascadeOnDelete();
            $table->index('hackaton_submission_id', 'h_admin_rev_sub_idx');
        });

        $existingAdminReviews = DB::table('hackaton_admin_reviews')->whereNull('hackaton_tahap_id')->get();
        foreach ($existingAdminReviews as $row) {
            $sessionId = DB::table('hackaton_submissions')->where('id', $row->hackaton_submission_id)->value('hackaton_session_id');
            $firstTahapId = $sessionId
                ? DB::table('hackaton_tahap')->where('hackaton_session_id', $sessionId)->orderBy('tahap_ke')->value('id')
                : null;
            if ($firstTahapId) {
                DB::table('hackaton_admin_reviews')->where('id', $row->id)->update(['hackaton_tahap_id' => $firstTahapId]);
            }
        }

        Schema::table('hackaton_admin_reviews', function (Blueprint $table) {
            $table->dropUnique('h_admin_rev_sub_unique');
            $table->unique(
                ['hackaton_submission_id', 'hackaton_tahap_id'],
                'h_admin_rev_sub_tahap_unique'
            );
        });

        // 3. hackaton_substantif_reviews: add hackaton_tahap_id & update unique constraint
        Schema::table('hackaton_substantif_reviews', function (Blueprint $table) {
            $table->foreignId('hackaton_tahap_id')
                ->nullable()
                ->after('hackaton_submission_id')
                ->constrained('hackaton_tahap', 'id', 'fk_h_sub_rev_hdr_tahap')
                ->cascadeOnDelete();
            $table->index('hackaton_submission_id', 'h_sub_rev_hdr_sub_idx');
        });

        $existingSubReviews = DB::table('hackaton_substantif_reviews')->whereNull('hackaton_tahap_id')->get();
        foreach ($existingSubReviews as $row) {
            $sessionId = DB::table('hackaton_submissions')->where('id', $row->hackaton_submission_id)->value('hackaton_session_id');
            $firstTahapId = $sessionId
                ? DB::table('hackaton_tahap')->where('hackaton_session_id', $sessionId)->orderBy('tahap_ke')->value('id')
                : null;
            if ($firstTahapId) {
                DB::table('hackaton_substantif_reviews')->where('id', $row->id)->update(['hackaton_tahap_id' => $firstTahapId]);
            }
        }

        Schema::table('hackaton_substantif_reviews', function (Blueprint $table) {
            $table->dropUnique('h_sub_rev_header_unique');
            $table->unique(
                ['hackaton_submission_id', 'hackaton_tahap_id'],
                'h_sub_rev_sub_tahap_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::table('hackaton_substantif_reviews', function (Blueprint $table) {
            $table->dropUnique('h_sub_rev_sub_tahap_unique');
            $table->unique('hackaton_submission_id', 'h_sub_rev_header_unique');
            $table->dropForeign('fk_h_sub_rev_hdr_tahap');
            $table->dropColumn('hackaton_tahap_id');
            $table->dropIndex('h_sub_rev_hdr_sub_idx');
        });

        Schema::table('hackaton_admin_reviews', function (Blueprint $table) {
            $table->dropUnique('h_admin_rev_sub_tahap_unique');
            $table->unique('hackaton_submission_id', 'h_admin_rev_sub_unique');
            $table->dropForeign('fk_h_admin_rev_tahap');
            $table->dropColumn('hackaton_tahap_id');
            $table->dropIndex('h_admin_rev_sub_idx');
        });

        Schema::table('hackaton_submission_reviewer', function (Blueprint $table) {
            $table->dropUnique('h_sub_tahap_rev_type_unique');
            $table->unique(['hackaton_submission_id', 'review_type'], 'hackaton_sub_rev_type_unique');
            $table->dropForeign('fk_h_sub_rev_tahap');
            $table->dropColumn('hackaton_tahap_id');
        });
    }
};
