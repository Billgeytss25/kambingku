<?php

/**
 * [PAGE-DESCRIPTION] Model Eloquent Tabel 2: kambing — Inventaris 100 Ekor Ternak & Relasi Silsilah (Bab 4.2 MPD v2).
 * [CTRL+F ANCHOR] MODEL-KAMBING
 * [IMAGE-PLACEHOLDER] Visualisasi ternak berbasis ikon ras (Saanen, Sapera, PE, Pigmi) dan badge Bintang Emas.
 */

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Kambing extends Model
{
    use HasFactory;

    protected $table = 'kambing';

    protected $fillable = [
        'tag_number',
        'name',
        'breed',
        'gender',
        'birth_date',
        'status',
        'body_weight',
        'barn_location',
        'is_superior_breeding',
        'dam_id',
        'sire_id',
    ];

    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            'body_weight' => 'decimal:2',
            'is_superior_breeding' => 'boolean',
        ];
    }

    public function dam(): BelongsTo
    {
        return $this->belongsTo(self::class, 'dam_id');
    }

    public function sire(): BelongsTo
    {
        return $this->belongsTo(self::class, 'sire_id');
    }

    public function offspringAsDam(): HasMany
    {
        return $this->hasMany(self::class, 'dam_id');
    }

    public function offspringAsSire(): HasMany
    {
        return $this->hasMany(self::class, 'sire_id');
    }

    public function mutasi(): HasMany
    {
        return $this->hasMany(MutasiTernak::class, 'kambing_id');
    }

    public function rekamMedis(): HasMany
    {
        return $this->hasMany(RekamMedis::class, 'kambing_id');
    }
}
