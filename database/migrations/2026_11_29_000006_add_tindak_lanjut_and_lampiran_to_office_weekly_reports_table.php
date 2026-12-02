<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('office_weekly_reports', function (Blueprint $table) {
            $table->text('tindak_lanjut')->nullable()->after('kendala');
            $table->string('lampiran_path')->nullable()->after('tindak_lanjut');
        });
    }

    public function down(): void
    {
        Schema::table('office_weekly_reports', function (Blueprint $table) {
            $table->dropColumn(['tindak_lanjut', 'lampiran_path']);
        });
    }
};
