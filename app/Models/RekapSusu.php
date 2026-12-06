<?php

/**
 * [PAGE-DESCRIPTION] Model Eloquent Tabel 4: rekap_susu — Rekapitulasi Susu Harian & Stok Pakan Ampas Tahu (Bab 4.4 MPD v2).
 * [CTRL+F ANCHOR] MODEL-REKAP-SUSU
 * [IMAGE-PLACEHOLDER] Tidak memuat file gambar langsung; menjadi sumber data KPI Susu & Pakan Dashboard.
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RekapSusu extends Model
{
    use HasFactory;

    protected $table = 'rekap_susu';

    protected $fillable = [
        'record_date',
        'session_morning',
        'session_afternoon',
        'ampas_tahu_bags',
        'weather_condition',
        'feed_notes',
        'gemini_diagnosis',
    ];

    protected function casts(): array
    {
        return [
            'record_date' => 'date',
            'session_morning' => 'decimal:2',
            'session_afternoon' => 'decimal:2',
            'total_liters' => 'decimal:2',
            'ampas_tahu_bags' => 'integer',
        ];
    }
}
