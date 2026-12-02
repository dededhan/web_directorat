<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('office_letters', function (Blueprint $table) {
            $table->string('keperluan_surat')->nullable()->after('jenis_surat');
            $table->date('tanggal_surat')->nullable()->after('perihal');
            $table->string('waktu_surat', 80)->nullable()->after('tanggal_surat');
            $table->string('agenda')->nullable()->after('waktu_surat');
            $table->string('tempat')->nullable()->after('agenda');
            $table->text('pihak_diundang')->nullable()->after('tempat');
            $table->string('reviewer_unit', 80)->nullable()->after('reviewer_id');
            $table->boolean('is_locked')->default(false)->after('printed_at');
        });
    }

    public function down(): void
    {
        Schema::table('office_letters', function (Blueprint $table) {
            $table->dropColumn([
                'keperluan_surat',
                'tanggal_surat',
                'waktu_surat',
                'agenda',
                'tempat',
                'pihak_diundang',
                'reviewer_unit',
                'is_locked',
            ]);
        });
    }
};
