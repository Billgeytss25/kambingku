<?php

/**
 * [PAGE-DESCRIPTION] Migrasi Tabel 2: kambing — Inventaris 100 Ekor Ternak Aktif Goate Farm (Bab 4.2 MPD v2).
 * [CTRL+F ANCHOR] MIGRATION-TABLE-KAMBING
 * [IMAGE-PLACEHOLDER] Tabel ini berelasi dengan ikon ras dan badge Bintang Emas indukan unggul.
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kambing', function (Blueprint $table) {
            $table->id();
            $table->string('tag_number', 50)->unique();
            $table->string('name', 100);
            $table->enum('breed', ['Saanen', 'Sapera', 'PE', 'Pigmi']);
            $table->enum('gender', ['Jantan', 'Betina']);
            $table->date('birth_date');
            $table->enum('status', [
                'Perah Aktif',
                'Bunting',
                'Cempe Lepas Susu',
                'Pejantan',
                'Karantina',
                'Mati',
                'Terjual',
            ])->default('Perah Aktif');
            $table->boolean('is_superior_breeding')->default(false);
            $table->foreignId('dam_id')->nullable()->constrained('kambing')->nullOnDelete();
            $table->foreignId('sire_id')->nullable()->constrained('kambing')->nullOnDelete();
            $table->timestamps();

            $table->index(['breed', 'status']);
            $table->index('is_superior_breeding');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kambing');
    }
};
