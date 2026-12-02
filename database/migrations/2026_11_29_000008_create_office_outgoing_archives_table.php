<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('office_outgoing_archives', function (Blueprint $table) {
            $table->id();
            $table->foreignId('letter_id')->unique()->constrained('office_letters')->cascadeOnDelete();
            $table->string('nomor_surat', 100);
            $table->string('perihal');
            $table->string('keperluan_surat')->nullable();
            $table->string('jenis_surat', 80);
            $table->date('tanggal_surat')->nullable();
            $table->string('tujuan_penerima');
            $table->string('pembuat_surat', 150);
            $table->timestamp('tanggal_persetujuan')->nullable();
            $table->string('pdf_path')->nullable();
            $table->timestamp('archived_at')->useCurrent();
            $table->timestamps();

            $table->index('nomor_surat');
            $table->index('tanggal_surat');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('office_outgoing_archives');
    }
};
