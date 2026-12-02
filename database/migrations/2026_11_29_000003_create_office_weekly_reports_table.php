<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('office_weekly_plans', function (Blueprint $table) {
            $table->id();
            $table->string('minggu', 30);
            $table->unsignedSmallInteger('tahun')->default(2026);
            $table->string('periode', 60);
            $table->string('subdirektorat', 120);
            $table->string('program_kerja');
            $table->string('target_output');
            $table->unsignedInteger('target_nilai')->default(100);
            $table->unsignedInteger('realisasi_nilai')->default(0);
            $table->foreignId('pic_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('pic_name', 120);
            $table->date('deadline')->nullable();
            $table->enum('prioritas', ['Tinggi', 'Sedang', 'Rendah'])->default('Sedang');
            $table->enum('status', ['Terjadwal', 'Berjalan', 'Selesai', 'Tertunda'])->default('Terjadwal');
            $table->timestamps();

            $table->index(['minggu', 'tahun']);
            $table->index('subdirektorat');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('office_weekly_plans');
    }
};
