<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Kolom tambahan untuk pemetaan pengguna portal ke data ERP HPY.
 * Kata sandi tidak disimpan di portal: autentikasi sepenuhnya di ERP HPY.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('full_name')->nullable()->after('name');
            $table->string('employee_id')->nullable()->index()->after('email');
            $table->string('employee_name')->nullable()->after('employee_id');
            $table->string('role', 32)->default('employee')->index()->after('employee_name');
            $table->json('erp_roles')->nullable()->after('role');
            $table->string('company')->nullable()->after('erp_roles');
            $table->string('department')->nullable()->after('company');
            $table->string('designation')->nullable()->after('department');
            $table->string('avatar_url')->nullable()->after('designation');
            $table->timestamp('last_login_at')->nullable()->after('avatar_url');
            $table->timestamp('erp_sid_cached_at')->nullable()->after('last_login_at');
            $table->string('password')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'full_name', 'employee_id', 'employee_name', 'role', 'erp_roles',
                'company', 'department', 'designation', 'avatar_url',
                'last_login_at', 'erp_sid_cached_at',
            ]);
        });
    }
};
