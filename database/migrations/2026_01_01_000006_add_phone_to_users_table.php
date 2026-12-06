<?php

/**
 * [PAGE-DESCRIPTION] Migrasi tambahan kolom phone pada tabel users untuk nomor HP/WhatsApp pemicu notifikasi darurat pakan ampas tahu.
 * [CTRL+F ANCHOR] MIGRATION-USERS-ADD-PHONE
 * [IMAGE-PLACEHOLDER] Tidak memuat file gambar langsung; terhubung ke halaman /profile dan alert WhatsApp Dashboard.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('phone', 25)->nullable()->after('email');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('phone');
        });
    }
};
