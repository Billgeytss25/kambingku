<?php

/**
 * [PAGE-DESCRIPTION] Model Eloquent Tabel 3: mutasi_ternak — Log Peristiwa Populasi Ternak (Bab 4.3 MPD v2).
 * [CTRL+F ANCHOR] MODEL-MUTASI-TERNAK
 * [IMAGE-PLACEHOLDER] Tidak memuat file gambar langsung; terhubung ke profil ternak kambing.
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MutasiTernak extends Model
{
    use HasFactory;

    protected $table = 'mutasi_ternak';

    protected $fillable = [
        'kambing_id',
        'event_type',
        'event_date',
        'price',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'event_date' => 'date',
            'price' => 'decimal:2',
        ];
    }

    public function kambing(): BelongsTo
    {
        return $this->belongsTo(Kambing::class, 'kambing_id');
    }
}
