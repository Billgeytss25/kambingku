<?php

/**
 * [PAGE-DESCRIPTION] Migrasi Sprint 4: Menambah kolom medical_officer pada rekam_medis dan kolom category serta kambing_id pada jadwal_rutin untuk mendukung otomasi Siklus Koloni Kawin (~150 hari masa bunting).
 * [CTRL+F ANCHOR] MIGRATION-SPRINT-4-KESEHATAN-JADWAL
 * [IMAGE-PLACEHOLDER] Tidak memuat file gambar; mendukung Icon-Based UI pada /kesehatan dan /jadwal.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rekam_medis', function (Blueprint $table) {
            $table->string('medical_officer', 100)->default('Dwi Sis Setya')->after('medicine_dosage');
        });

        Schema::table('jadwal_rutin', function (Blueprint $table) {
            $table->string('category', 50)->default('sanitasi')->after('activity_name');
            $table->foreignId('kambing_id')->nullable()->after('category')->constrained('kambing')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('jadwal_rutin', function (Blueprint $table) {
            $table->dropConstrainedForeignId('kambing_id');
            $table->dropColumn('category');
        });

        Schema::table('rekam_medis', function (Blueprint $table) {
            $table->dropColumn('medical_officer');
        });
    }
};
