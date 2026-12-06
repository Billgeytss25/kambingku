<?php

/**
 * [PAGE-DESCRIPTION] Controller Halaman 2 (/dashboard): Agregasi 4 KPI Manajerial, Alert Pakan Kritis (< 3 karung), Komposisi Ras, Rekam Medis Aktif, dan Checklist Harian.
 * [CTRL+F ANCHOR] CONTROLLER-DASHBOARD-KPI
 * [IMAGE-PLACEHOLDER] Menggunakan layout AppLayout dengan logo KambingKu & lencana /images/partners/logo_goate.jpeg.
 */

namespace App\Http\Controllers;

use App\Models\JadwalRutin;
use App\Models\Kambing;
use App\Models\RekamMedis;
use App\Models\RekapSusu;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function index(): Response
    {
        $population = $this->getPopulationMetrics();
        $milk = $this->getMilkMetrics();
        $medical = $this->getMedicalMetrics();

        return Inertia::render('Dashboard', [
            'kpi' => [
                'activePopulation' => $population['activePopulation'],
                'superiorCount' => $population['superiorCount'],
                'milkTodayTotal' => $milk['milkTodayTotal'],
                'milkTodayMorning' => $milk['milkTodayMorning'],
                'milkTodayAfternoon' => $milk['milkTodayAfternoon'],
                'milkTarget' => 35.0,
                'sickCount' => $medical['sickCount'],
                'quarantinedCount' => $medical['quarantinedCount'],
                'ampasTahuBags' => $milk['ampasTahuBags'],
                'ampasTahuWeeklyStandard' => 15,
                'isFeedCritical' => $milk['ampasTahuBags'] < 3,
                'latestMilkDate' => $milk['latestMilkDate'],
            ],
            'breedBreakdown' => $population['breedBreakdown'],
            'milkHistory' => $milk['history'],
            'activeMedical' => $medical['records'],
            'schedules' => $this->getUpcomingSchedules(),
        ]);
    }

    /**
     * @return array{activePopulation: int, superiorCount: int, breedBreakdown: list<array<string, mixed>>}
     */
    private function getPopulationMetrics(): array
    {
        $activePopulation = Kambing::whereNotIn('status', ['Mati', 'Terjual'])->count();
        $superiorCount = Kambing::where('is_superior_breeding', true)
            ->whereNotIn('status', ['Mati', 'Terjual'])
            ->count();

        $breedRows = Kambing::query()
            ->select(
                'breed',
                DB::raw('COUNT(*) as total'),
                DB::raw('SUM(CASE WHEN is_superior_breeding = 1 THEN 1 ELSE 0 END) as superior_count')
            )
            ->whereNotIn('status', ['Mati', 'Terjual'])
            ->groupBy('breed')
            ->get()
            ->keyBy('breed');

        $breedBreakdown = [];
        foreach (['Saanen', 'Sapera', 'PE', 'Pigmi'] as $breed) {
            $row = $breedRows->get($breed);
            $count = (int) ($row->total ?? 0);

            $breedBreakdown[] = [
                'breed' => $breed,
                'count' => $count,
                'superiorCount' => (int) ($row->superior_count ?? 0),
                'percentage' => $activePopulation > 0 ? round(($count / $activePopulation) * 100, 1) : 0,
            ];
        }

        return [
            'activePopulation' => $activePopulation,
            'superiorCount' => $superiorCount,
            'breedBreakdown' => $breedBreakdown,
        ];
    }

    /**
     * @return array{milkTodayTotal: float, milkTodayMorning: float, milkTodayAfternoon: float, ampasTahuBags: int, latestMilkDate: string, history: list<array<string, mixed>>}
     */
    private function getMilkMetrics(): array
    {
        $rows = RekapSusu::orderByDesc('record_date')->limit(7)->get();
        $latest = $rows->first();

        $history = [];
        foreach ($rows as $row) {
            $date = Carbon::parse($row->record_date);
            $bags = (int) $row->ampas_tahu_bags;

            $history[] = [
                'id' => $row->id,
                'record_date' => $date->format('Y-m-d'),
                'display_date' => $date->translatedFormat('d M Y'),
                'session_morning' => (float) $row->session_morning,
                'session_afternoon' => (float) $row->session_afternoon,
                'total_liters' => (float) $row->total_liters,
                'ampas_tahu_bags' => $bags,
                'is_critical' => $bags < 3,
            ];
        }

        $latestDate = $latest && $latest->record_date
            ? Carbon::parse($latest->record_date)->translatedFormat('d M Y')
            : Carbon::now()->translatedFormat('d M Y');

        return [
            'milkTodayTotal' => $latest ? (float) $latest->total_liters : 0.0,
            'milkTodayMorning' => $latest ? (float) $latest->session_morning : 0.0,
            'milkTodayAfternoon' => $latest ? (float) $latest->session_afternoon : 0.0,
            'ampasTahuBags' => $latest ? (int) $latest->ampas_tahu_bags : 0,
            'latestMilkDate' => $latestDate,
            'history' => $history,
        ];
    }

    /**
     * @return array{sickCount: int, quarantinedCount: int, records: list<array<string, mixed>>}
     */
    private function getMedicalMetrics(): array
    {
        $rows = RekamMedis::with('kambing:id,tag_number,name,breed,status')
            ->where('healing_status', 'dalam_perawatan')
            ->orderByDesc('record_date')
            ->get();

        $records = [];
        $quarantinedCount = 0;

        foreach ($rows as $record) {
            $isQuarantined = (bool) $record->is_quarantined;
            if ($isQuarantined) {
                $quarantinedCount++;
            }

            $records[] = [
                'id' => $record->id,
                'tag_number' => $record->kambing?->tag_number ?? '-',
                'goat_name' => $record->kambing?->name ?? '-',
                'breed' => $record->kambing?->breed ?? '-',
                'diagnosis_category' => $record->diagnosis_category,
                'clinical_symptoms' => $record->clinical_symptoms,
                'treatment_notes' => $record->treatment_notes,
                'is_quarantined' => $isQuarantined,
                'record_date' => Carbon::parse($record->record_date)->translatedFormat('d M Y'),
            ];
        }

        return [
            'sickCount' => count($records),
            'quarantinedCount' => $quarantinedCount,
            'records' => $records,
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function getUpcomingSchedules(): array
    {
        $rows = JadwalRutin::orderBy('is_completed')
            ->orderBy('target_date')
            ->limit(5)
            ->get();

        $schedules = [];
        foreach ($rows as $item) {
            $schedules[] = [
                'id' => $item->id,
                'activity_name' => $item->activity_name,
                'target_date' => Carbon::parse($item->target_date)->translatedFormat('d M Y'),
                'recurrence' => $item->recurrence,
                'is_completed' => (bool) $item->is_completed,
                'notes' => $item->notes,
            ];
        }

        return $schedules;
    }
}
