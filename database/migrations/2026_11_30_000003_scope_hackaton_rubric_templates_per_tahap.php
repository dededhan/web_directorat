<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. hackaton_admin_checklist_items: add hackaton_tahap_id
        Schema::table('hackaton_admin_checklist_items', function (Blueprint $table) {
            $table->foreignId('hackaton_tahap_id')
                ->nullable()
                ->after('hackaton_session_id')
                ->constrained('hackaton_tahap', 'id', 'fk_h_admin_chk_tahap')
                ->cascadeOnDelete();

            $table->index(['hackaton_tahap_id', 'urutan'], 'h_admin_chk_tahap_urutan_idx');
        });

        // Backfill existing items to the first tahap of their session
        $existingAdminItems = DB::table('hackaton_admin_checklist_items')->whereNull('hackaton_tahap_id')->get();
        foreach ($existingAdminItems as $row) {
            $firstTahapId = DB::table('hackaton_tahap')
                ->where('hackaton_session_id', $row->hackaton_session_id)
                ->orderBy('tahap_ke')
                ->value('id');
            if ($firstTahapId) {
                DB::table('hackaton_admin_checklist_items')
                    ->where('id', $row->id)
                    ->update(['hackaton_tahap_id' => $firstTahapId]);
            }
        }

        // 2. hackaton_substantif_kriterias: add hackaton_tahap_id
        Schema::table('hackaton_substantif_kriterias', function (Blueprint $table) {
            $table->foreignId('hackaton_tahap_id')
                ->nullable()
                ->after('hackaton_session_id')
                ->constrained('hackaton_tahap', 'id', 'fk_h_sub_krit_tahap')
                ->cascadeOnDelete();

            $table->index(['hackaton_tahap_id', 'urutan'], 'h_sub_krit_tahap_urutan_idx');
        });

        // Backfill existing kriterias to the first tahap of their session
        $existingKriterias = DB::table('hackaton_substantif_kriterias')->whereNull('hackaton_tahap_id')->get();
        foreach ($existingKriterias as $row) {
            $firstTahapId = DB::table('hackaton_tahap')
                ->where('hackaton_session_id', $row->hackaton_session_id)
                ->orderBy('tahap_ke')
                ->value('id');
            if ($firstTahapId) {
                DB::table('hackaton_substantif_kriterias')
                    ->where('id', $row->id)
                    ->update(['hackaton_tahap_id' => $firstTahapId]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('hackaton_substantif_kriterias', function (Blueprint $table) {
            $table->dropIndex('h_sub_krit_tahap_urutan_idx');
            $table->dropForeign('fk_h_sub_krit_tahap');
            $table->dropColumn('hackaton_tahap_id');
        });

        Schema::table('hackaton_admin_checklist_items', function (Blueprint $table) {
            $table->dropIndex('h_admin_chk_tahap_urutan_idx');
            $table->dropForeign('fk_h_admin_chk_tahap');
            $table->dropColumn('hackaton_tahap_id');
        });
    }
};
