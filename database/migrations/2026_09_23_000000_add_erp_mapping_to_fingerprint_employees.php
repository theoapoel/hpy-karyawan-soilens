<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pemetaan karyawan mesin absensi ke Employee ERP HPY.
 * Daftar dari mesin hanya memuat karyawan yang memakai finger, jadi setiap
 * PIN harus dipetakan ke ID Employee ERP sebelum rekap bisa dikirim ke ERP.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('fingerprint_employees', function (Blueprint $table) {
            $table->string('erp_employee')->nullable()->index()->after('privilege');      // ID Employee ERP (HR-EMP-xxxxx)
            $table->string('erp_employee_name')->nullable()->after('erp_employee');      // nama lengkap di ERP (salinan tampilan)
            $table->string('keterangan')->nullable()->after('erp_employee_name');        // catatan dari daftar (mis. "out")
            $table->boolean('aktif')->default(true)->after('keterangan');                // false bila sudah keluar
        });
    }

    public function down(): void
    {
        Schema::table('fingerprint_employees', function (Blueprint $table) {
            $table->dropColumn(['erp_employee', 'erp_employee_name', 'keterangan', 'aktif']);
        });
    }
};
