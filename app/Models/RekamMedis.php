<?php

/**
 * [PAGE-DESCRIPTION] Model Eloquent Tabel 5: rekam_medis — Catatan Kesehatan Lapangan & Bukti Foto (Bab 4.5 MPD v2).
 * [CTRL+F ANCHOR] MODEL-REKAM-MEDIS
 * [IMAGE-PLACEHOLDER] Atribut photo_path mereferensikan bukti foto klinis kamera HP di storage/app/public.
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RekamMedis extends Model
{
    use HasFactory;

    protected $table = 'rekam_medis';

    protected $fillable = [
        'kambing_id',
        'diagnosis_category',
        'clinical_symptoms',
        'treatment_notes',
        'medicine_dosage',
        'medical_officer',
        'photo_path',
        'is_quarantined',
        'healing_status',
        'record_date',
    ];

    protected function casts(): array
    {
        return [
            'is_quarantined' => 'boolean',
            'record_date' => 'date',
        ];
    }

    public function kambing(): BelongsTo
    {
        return $this->belongsTo(Kambing::class, 'kambing_id');
    }
}
