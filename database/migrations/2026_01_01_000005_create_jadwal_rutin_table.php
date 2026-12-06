<?php

/**
 * [PAGE-DESCRIPTION] Migrasi Tabel 6: jadwal_rutin — Sanitasi Kandang & Siklus Perawatan Koloni (Bab 4.6 MPD v2).
 * [CTRL+F ANCHOR] MIGRATION-TABLE-JADWAL-RUTIN
 * [IMAGE-PLACEHOLDER] Tidak memuat file gambar langsung; menampilkan checklist rutin di Dashboard & Kalender.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('jadwal_rutin', function (Blueprint $table) {
            $table->id();
            $table->string('activity_name', 255);
            $table->date('target_date');
            $table->enum('recurrence', ['harian', 'mingguan', 'bulanan', 'insidental']);
            $table->boolean('is_completed')->default(false);
            $table->string('notes', 255)->nullable();
            $table->timestamps();

            $table->index(['target_date', 'is_completed']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('jadwal_rutin');
    }
};
