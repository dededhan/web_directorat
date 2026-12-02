<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('office_letters', function (Blueprint $table) {
            $table->id();
            $table->string('kode_tracking', 50)->unique();
            $table->string('nomor_surat', 100)->nullable()->unique();
            $table->string('jenis_surat', 80);
            $table->string('perihal');
            $table->string('unit', 120);
            $table->string('tujuan_penerima');
            $table->text('ringkasan_isi');
            $table->longText('isi_surat')->nullable();
            $table->string('lampiran_path')->nullable();
            $table->enum('prioritas', ['Normal', 'Segera', 'Sangat Segera'])->default('Normal');
            $table->enum('stage', ['request', 'review', 'revisi', 'approve', 'print'])->default('request');
            $table->string('penandatangan', 150)->default('Direktur DITISIP UNJ');
            $table->date('tanggal_pengajuan');
            $table->date('tenggat_waktu')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('printed_at')->nullable();
            $table->foreignId('requester_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('pic_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('reviewer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approver_id')->nullable()->constrained('users')->nullOnDelete();
            $table->text('catatan_reviewer')->nullable();
            $table->timestamps();

            $table->index(['stage', 'tenggat_waktu']);
            $table->index('unit');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('office_letters');
    }
};
