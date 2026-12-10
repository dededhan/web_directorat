<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('insentif_artikel_q1_reports', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('insentif_artikel_q1_session_id');
            $table->foreign('insentif_artikel_q1_session_id', 'fk_insentif_q1_reports_session_id')
                ->references('id')
                ->on('insentif_artikel_q1_sessions')
                ->onDelete('cascade');
            $table->foreignId('user_id')->constrained('users')->onDelete('cascade');
            $table->string('judul_artikel');
            $table->string('nama_jurnal');
            $table->string('jenis_artikel');
            $table->date('tanggal_terbit');
            $table->json('sdgs');
            $table->string('sebagai_luaran');
            $table->string('sebagai_luaran_lainnya')->nullable();
            $table->unsignedSmallInteger('sebagai_luaran_tahun');
            $table->text('url_artikel');
            $table->text('url_id_scopus');
            $table->string('surat_pernyataan_path');
            $table->string('status')->default('diajukan');
            $table->text('catatan_admin')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('insentif_artikel_q1_reports');
    }
};
