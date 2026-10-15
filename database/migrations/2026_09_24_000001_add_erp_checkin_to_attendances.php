<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Jejak Employee Checkin (IN/OUT) yang dibuat di ERP HPY dari rekap harian. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('attendances', function (Blueprint $table) {
            $table->string('erp_absensi_in')->nullable()->after('erp_attendance');   // dokumen Absensi (ABSyymm-xxxxx)
            $table->string('erp_absensi_out')->nullable()->after('erp_absensi_in');
            $table->string('erp_checkin_in')->nullable()->after('erp_absensi_out');  // Employee Checkin (EMP-CKIN-...)
            $table->string('erp_checkin_out')->nullable()->after('erp_checkin_in');
        });

        Schema::table('fingerprint_employees', function (Blueprint $table) {
            $table->string('machine_sn', 32)->nullable()->after('aktif'); // nomor seri mesin (dari nama file attlog)
        });
    }

    public function down(): void
    {
        Schema::table('attendances', fn (Blueprint $t) => $t->dropColumn(['erp_absensi_in', 'erp_absensi_out', 'erp_checkin_in', 'erp_checkin_out']));
        Schema::table('fingerprint_employees', fn (Blueprint $t) => $t->dropColumn('machine_sn'));
    }
};
