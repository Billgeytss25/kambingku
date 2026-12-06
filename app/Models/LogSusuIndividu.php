<?php

/**
 * [PAGE-DESCRIPTION] Model Eloquent log_susu_individu — Pencatatan produksi susu harian per ekor betina laktasi (KB-xxx) Goate Farm.
 * [CTRL+F ANCHOR] MODEL-LOG-SUSU-INDIVIDU
 * [IMAGE-PLACEHOLDER] Tidak memuat file gambar langsung; terhubung ke profil ternak kambing.
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LogSusuIndividu extends Model
{
    use HasFactory;

    protected $table = 'log_susu_individu';

    protected $fillable = [
        'kambing_id',
        'record_date',
        'session_morning',
        'session_afternoon',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'record_date' => 'date',
            'session_morning' => 'decimal:2',
            'session_afternoon' => 'decimal:2',
            'total_liters' => 'decimal:2',
        ];
    }

    public function kambing(): BelongsTo
    {
        return $this->belongsTo(Kambing::class, 'kambing_id');
    }
}
