<?php

/**
 * [PAGE-DESCRIPTION] Migrasi Tabel 4: rekap_susu — Produksi Susu Harian (2 sesi) & Stok Pakan Ampas Tahu (Bab 4.4 MPD v2).
 * [CTRL+F ANCHOR] MIGRATION-TABLE-REKAP-SUSU
 * [IMAGE-PLACEHOLDER] Data tabel ini memicu visualisasi grafik susu dan banner peringatan pakan darurat.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rekap_susu', function (Blueprint $table) {
            $table->id();
            $table->date('record_date')->unique();
            $table->decimal('session_morning', 5, 2)->default(0.00);
            $table->decimal('session_afternoon', 5, 2)->default(0.00);
            $table->decimal('total_liters', 5, 2)->storedAs('session_morning + session_afternoon');
            $table->integer('ampas_tahu_bags')->default(15);
            $table->text('gemini_diagnosis')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rekap_susu');
    }
};
