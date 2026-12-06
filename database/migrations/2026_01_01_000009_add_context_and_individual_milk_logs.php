<?php

/**
 * [PAGE-DESCRIPTION] Migrasi Sprint 3: Menambah kolom konteks pakan/cuaca pada rekap_susu (untuk analisis Gemini AI) dan membuat tabel log_susu_individu untuk pencatatan per ekor betina laktasi.
 * [CTRL+F ANCHOR] MIGRATION-SPRINT-3-SUSU-INDIVIDU
 * [IMAGE-PLACEHOLDER] Tidak memuat gambar langsung; menyimpan data untuk grafik tren susu dan diagnosis Gemini AI.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rekap_susu', function (Blueprint $table) {
            $table->string('weather_condition', 50)->nullable()->after('ampas_tahu_bags');
            $table->string('feed_notes', 255)->nullable()->after('weather_condition');
        });

        Schema::create('log_susu_individu', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kambing_id')->constrained('kambing')->cascadeOnDelete();
            $table->date('record_date');
            $table->decimal('session_morning', 5, 2)->default(0.00);
            $table->decimal('session_afternoon', 5, 2)->default(0.00);
            $table->decimal('total_liters', 5, 2)->storedAs('session_morning + session_afternoon');
            $table->string('notes', 255)->nullable();
            $table->timestamps();

            $table->unique(['kambing_id', 'record_date']);
            $table->index('record_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('log_susu_individu');

        Schema::table('rekap_susu', function (Blueprint $table) {
            $table->dropColumn(['weather_condition', 'feed_notes']);
        });
    }
};
