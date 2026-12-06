<?php

/**
 * [PAGE-DESCRIPTION] Migrasi Tabel 3: mutasi_ternak — Log Peristiwa Populasi (kelahiran, kematian, penjualan, pembelian) sesuai Bab 4.3 MPD v2.
 * [CTRL+F ANCHOR] MIGRATION-TABLE-MUTASI-TERNAK
 * [IMAGE-PLACEHOLDER] Tidak memuat file gambar langsung; terhubung ke profil ternak kambing.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mutasi_ternak', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kambing_id')->constrained('kambing')->cascadeOnDelete();
            $table->enum('event_type', ['kelahiran', 'kematian', 'penjualan', 'pembelian']);
            $table->date('event_date');
            $table->decimal('price', 12, 2)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['event_type', 'event_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mutasi_ternak');
    }
};
