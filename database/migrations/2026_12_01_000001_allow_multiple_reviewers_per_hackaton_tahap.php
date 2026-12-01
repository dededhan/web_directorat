<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. hackaton_submission_reviewer: allow multiple reviewers per (submission, tahap, review_type)
        Schema::table('hackaton_submission_reviewer', function (Blueprint $table) {
            $table->dropUnique('h_sub_tahap_rev_type_unique');
            $table->unique(
                ['hackaton_submission_id', 'hackaton_tahap_id', 'user_id', 'review_type'],
                'h_sub_tahap_user_rev_type_unique'
            );
        });

        // 2. hackaton_admin_reviews: allow 1 review per (submission, tahap, reviewer)
        Schema::table('hackaton_admin_reviews', function (Blueprint $table) {
            $table->dropUnique('h_admin_rev_sub_tahap_unique');
            $table->unique(
                ['hackaton_submission_id', 'hackaton_tahap_id', 'reviewer_id'],
                'h_admin_rev_sub_tahap_rev_unique'
            );
        });

        // 3. hackaton_substantif_reviews: allow 1 review per (submission, tahap, reviewer)
        Schema::table('hackaton_substantif_reviews', function (Blueprint $table) {
            $table->dropUnique('h_sub_rev_sub_tahap_unique');
            $table->unique(
                ['hackaton_submission_id', 'hackaton_tahap_id', 'reviewer_id'],
                'h_sub_rev_sub_tahap_rev_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::table('hackaton_substantif_reviews', function (Blueprint $table) {
            $table->dropUnique('h_sub_rev_sub_tahap_rev_unique');
            $table->unique(
                ['hackaton_submission_id', 'hackaton_tahap_id'],
                'h_sub_rev_sub_tahap_unique'
            );
        });

        Schema::table('hackaton_admin_reviews', function (Blueprint $table) {
            $table->dropUnique('h_admin_rev_sub_tahap_rev_unique');
            $table->unique(
                ['hackaton_submission_id', 'hackaton_tahap_id'],
                'h_admin_rev_sub_tahap_unique'
            );
        });

        Schema::table('hackaton_submission_reviewer', function (Blueprint $table) {
            $table->dropUnique('h_sub_tahap_user_rev_type_unique');
            $table->unique(
                ['hackaton_submission_id', 'hackaton_tahap_id', 'review_type'],
                'h_sub_tahap_rev_type_unique'
            );
        });
    }
};
