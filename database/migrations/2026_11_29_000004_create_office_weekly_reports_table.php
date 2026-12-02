<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('office_weekly_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('weekly_plan_id')->nullable()->constrained('office_weekly_plans')->nullOnDelete();
            $table->string('minggu', 30);
            $table->unsignedSmallInteger('tahun')->default(2026);
            $table->date('tanggal_lapor');
            $table->string('subdirektorat', 120);
            $table->text('kegiatan_terlaksana');
            $table->string('capaian_output');
            $table->text('kendala')->nullable();
            $table->foreignId('pelapor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('pelapor_name', 120);
            $table->enum('status_verifikasi', ['Menunggu Cek', 'Terverifikasi', 'Perlu Perbaikan'])->default('Menunggu Cek');
            $table->text('catatan_verifikasi')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['minggu', 'tahun']);
            $table->index('status_verifikasi');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('office_weekly_reports');
    }
};
