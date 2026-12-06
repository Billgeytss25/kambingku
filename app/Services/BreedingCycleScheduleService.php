<?php

/**
 * [PAGE-DESCRIPTION] Service Otomasi Siklus Koloni Kawin (~150 Hari Masa Bunting): secara otomatis men-generate 3 agenda pengingat penting ke tabel jadwal_rutin setiap kali kelahiran cempe baru dicatat.
 * [CTRL+F ANCHOR] SERVICE-BREEDING-CYCLE-AUTOMATION
 * [IMAGE-PLACEHOLDER] Agenda otomatis ditampilkan dengan lencana kategori Siklus Koloni Kawin pada halaman /jadwal & Dashboard.
 */

namespace App\Services;

use App\Models\JadwalRutin;
use App\Models\Kambing;
use Illuminate\Support\Carbon;

class BreedingCycleScheduleService
{
    /**
     * Generate 3 automatic breeding-colony milestones after a newborn birth:
     * 1. +18 hari (2-3 minggu): Pemisahan Pejantan Pemacek agar indukan fokus menyusui.
     * 2. +60 hari (2 bulan): Penyapihan Anakan agar belajar pakan mandiri & susu optimal.
     * 3. +75 hari (2-3 bulan): Pemisahan Koloni Jantan & Betina Muda cegah inbreeding.
     *
     * @return list<JadwalRutin>
     */
    public function generateForNewborn(Kambing $newborn, string $birthDate): array
    {
        $baseDate = Carbon::parse($birthDate);
        $label = "{$newborn->tag_number} ({$newborn->name})";

        $milestones = [
            [
                'activity_name' => "Pemisahan Pejantan Pemacek — Indukan {$label}",
                'category' => 'koloni_kawin',
                'kambing_id' => $newborn->id,
                'target_date' => $baseDate->copy()->addDays(18)->format('Y-m-d'),
                'recurrence' => 'insidental',
                'is_completed' => false,
                'notes' => 'Usia cempe 2–3 minggu: pisahkan pejantan pemacek agar indukan fokus menyusui & pemulihan pasca-bunting (~150 hari).',
            ],
            [
                'activity_name' => "Penyapihan Anakan — {$label}",
                'category' => 'koloni_kawin',
                'kambing_id' => $newborn->id,
                'target_date' => $baseDate->copy()->addDays(60)->format('Y-m-d'),
                'recurrence' => 'insidental',
                'is_completed' => false,
                'notes' => 'Usia cempe 2 bulan: mulai penyapihan bertahap agar cempe belajar pakan mandiri dan produksi susu indukan kembali optimal.',
            ],
            [
                'activity_name' => "Pemisahan Koloni Jantan & Betina Muda — {$label}",
                'category' => 'koloni_kawin',
                'kambing_id' => $newborn->id,
                'target_date' => $baseDate->copy()->addDays(75)->format('Y-m-d'),
                'recurrence' => 'insidental',
                'is_completed' => false,
                'notes' => 'Usia 2–3 bulan: pisahkan koloni jantan dan betina muda guna mencegah inbreeding (kawin sedarah) dan kehamilan dini.',
            ],
        ];

        $created = [];
        foreach ($milestones as $item) {
            $created[] = JadwalRutin::create($item);
        }

        return $created;
    }
}
