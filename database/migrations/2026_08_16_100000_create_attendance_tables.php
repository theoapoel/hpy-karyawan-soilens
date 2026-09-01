<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabel untuk data mesin absensi (fingerprint ZKTeco):
 * - fingerprint_employees : master karyawan dari tabel USERINFO mesin
 * - attendance_logs       : log tap mentah dari tabel CHECKINOUT mesin
 * - attendances           : rekap harian (tap pertama = masuk, tap terakhir = pulang)
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fingerprint_employees', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('machine_userid')->unique(); // USERID di mesin
            $table->string('badge_number')->index();                // Badgenumber (PIN di mesin)
            $table->string('name');
            $table->unsignedTinyInteger('privilege')->default(0);   // 0=user, 3=admin mesin
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete(); // link ke users portal (opsional)
            $table->timestamps();
        });

        Schema::create('attendance_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('machine_userid')->index();
            $table->dateTime('check_time');
            $table->string('check_type', 4)->nullable();  // I/O dari mesin (sering tidak akurat)
            $table->string('sensor_id', 16)->nullable();
            $table->string('machine_sn', 32)->nullable();
            $table->timestamps();

            // Cegah duplikat saat file yang sama di-import ulang
            $table->unique(['machine_userid', 'check_time']);
        });

        Schema::create('attendances', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('machine_userid')->index();
            $table->date('work_date');
            $table->dateTime('check_in')->nullable();
            $table->dateTime('check_out')->nullable();   // null jika hanya ada 1 tap hari itu
            $table->unsignedSmallInteger('tap_count')->default(0);
            $table->timestamps();

            $table->unique(['machine_userid', 'work_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attendances');
        Schema::dropIfExists('attendance_logs');
        Schema::dropIfExists('fingerprint_employees');
    }
};
