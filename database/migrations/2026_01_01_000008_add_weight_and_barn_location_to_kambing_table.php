<?php

/**
 * [PAGE-DESCRIPTION] Migrasi tambahan kolom body_weight (bobot badan kg) dan barn_location (lokasi blok/kandang) pada tabel kambing untuk manajemen siklus hidup ternak.
 * [CTRL+F ANCHOR] MIGRATION-KAMBING-ADD-WEIGHT-LOCATION
 * [IMAGE-PLACEHOLDER] Tidak memuat file gambar langsung; terhubung ke Modal Edit Status & Data Ternak (/ternak & /ternak/{id}).
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kambing', function (Blueprint $table) {
            $table->decimal('body_weight', 5, 2)->nullable()->after('status');
            $table->string('barn_location', 100)->nullable()->after('body_weight');
        });
    }

    public function down(): void
    {
        Schema::table('kambing', function (Blueprint $table) {
            $table->dropColumn(['body_weight', 'barn_location']);
        });
    }
};
