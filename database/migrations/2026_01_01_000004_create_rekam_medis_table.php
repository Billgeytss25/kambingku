<?php

/**
 * [PAGE-DESCRIPTION] Migrasi Tabel 5: rekam_medis — Catatan Kesehatan Lapangan & Bukti Foto Kamera HP (Bab 4.5 MPD v2).
 * [CTRL+F ANCHOR] MIGRATION-TABLE-REKAM-MEDIS
 * [IMAGE-PLACEHOLDER] Kolom photo_path menyimpan path foto bukti ambing mastitis atau kembung dari kamera HP.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rekam_medis', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kambing_id')->constrained('kambing')->cascadeOnDelete();
            $table->enum('diagnosis_category', ['kembung', 'mastitis', 'lainnya']);
            $table->text('clinical_symptoms');
            $table->text('treatment_notes');
            $table->string('medicine_dosage', 255)->nullable();
            $table->string('photo_path', 255)->nullable();
            $table->boolean('is_quarantined')->default(false);
            $table->enum('healing_status', ['dalam_perawatan', 'sembuh'])->default('dalam_perawatan');
            $table->date('record_date');
            $table->timestamps();

            $table->index(['healing_status', 'is_quarantined']);
            $table->index('record_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rekam_medis');
    }
};
