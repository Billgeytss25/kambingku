<?php

/**
 * [PAGE-DESCRIPTION] Model Eloquent Tabel 6: jadwal_rutin — Sanitasi Kandang, Perawatan Fisik Rutin, & Otomasi Siklus Koloni Kawin (Bab 4.6 MPD v2).
 * [CTRL+F ANCHOR] MODEL-JADWAL-RUTIN
 * [IMAGE-PLACEHOLDER] Tidak memuat file gambar langsung; digunakan pada checklist harian Dashboard & halaman Kalender /jadwal.
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class JadwalRutin extends Model
{
    use HasFactory;

    protected $table = 'jadwal_rutin';

    protected $fillable = [
        'activity_name',
        'category',
        'kambing_id',
        'target_date',
        'recurrence',
        'is_completed',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'target_date' => 'date',
            'is_completed' => 'boolean',
        ];
    }

    public function kambing(): BelongsTo
    {
        return $this->belongsTo(Kambing::class, 'kambing_id');
    }
}
