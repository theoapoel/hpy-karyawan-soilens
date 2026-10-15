<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Jejak rekap harian yang sudah dikirim ke doctype Attendance ERP HPY. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('attendances', function (Blueprint $table) {
            $table->string('erp_attendance')->nullable()->index()->after('tap_count'); // nama dokumen Attendance ERP (HR-ATT-xxxxx)
            $table->timestamp('erp_dikirim_pada')->nullable()->after('erp_attendance');
        });
    }

    public function down(): void
    {
        Schema::table('attendances', function (Blueprint $table) {
            $table->dropColumn(['erp_attendance', 'erp_dikirim_pada']);
        });
    }
};
