<?php

/**
 * [PAGE-DESCRIPTION] Controller Halaman 8 (/jadwal): Kalender & Jadwal Rutin Kandang (Mandi, Potong Kuku, Cukur Bulu, Sanitasi), Checklist Interaktif, Form Agenda Kustom, dan Pengingat Otomatis Siklus Koloni Kawin (~150 Hari Masa Bunting).
 * [CTRL+F ANCHOR] CONTROLLER-JADWAL-RUTIN
 * [IMAGE-PLACEHOLDER] Menggunakan Icon-Based SVG ringan untuk setiap kategori perawatan fisik & siklus koloni.
 */

namespace App\Http\Controllers;

use App\Models\JadwalRutin;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class JadwalController extends Controller
{
    public function index(): Response
    {
        $now = Carbon::now();
        $todayStr = $now->format('Y-m-d');

        $rows = JadwalRutin::with('kambing:id,tag_number,name,breed')
            ->orderBy('is_completed')
            ->orderBy('target_date')
            ->orderBy('id')
            ->get();

        $schedules = [];
        $completedCount = 0;
        $pendingCount = 0;
        $todayCount = 0;
        $breedingCycleCount = 0;

        foreach ($rows as $item) {
            $date = Carbon::parse($item->target_date);
            $dateStr = $date->format('Y-m-d');
            $isCompleted = (bool) $item->is_completed;
            $isToday = $dateStr === $todayStr;
            $isOverdue = ! $isCompleted && $dateStr < $todayStr;
            $category = $item->category ?: $this->inferCategory($item->activity_name);

            if ($isCompleted) {
                $completedCount++;
            } else {
                $pendingCount++;
            }
            if ($isToday) {
                $todayCount++;
            }
            if ($category === 'koloni_kawin') {
                $breedingCycleCount++;
            }

            $schedules[] = [
                'id' => $item->id,
                'activity_name' => $item->activity_name,
                'category' => $category,
                'kambing_id' => $item->kambing_id,
                'kambing_label' => $item->kambing
                    ? "{$item->kambing->tag_number} • {$item->kambing->name}"
                    : null,
                'target_date' => $dateStr,
                'display_date' => $date->translatedFormat('d M Y'),
                'recurrence' => $item->recurrence,
                'is_completed' => $isCompleted,
                'is_today' => $isToday,
                'is_overdue' => $isOverdue,
                'notes' => $item->notes ?? '',
            ];
        }

        $firstOfMonth = $now->copy()->startOfMonth();

        return Inertia::render('Jadwal/Index', [
            'schedules' => $schedules,
            'stats' => [
                'total' => count($schedules),
                'today' => $todayCount,
                'pending' => $pendingCount,
                'completed' => $completedCount,
                'breedingCycle' => $breedingCycleCount,
            ],
            'calendar' => [
                'monthLabel' => $now->translatedFormat('F Y'),
                'year' => (int) $now->year,
                'month' => (int) $now->month,
                'daysInMonth' => (int) $now->daysInMonth,
                'startOffset' => ((int) $firstOfMonth->dayOfWeekIso) - 1, // Monday = 0
                'todayDate' => $todayStr,
            ],
            'routineTemplates' => [
                [
                    'category' => 'mandi',
                    'activity_name' => 'Mandi Ternak Koloni Perah',
                    'recurrence' => 'mingguan',
                    'schedule_note' => 'Rutin 1x per minggu',
                    'notes' => 'Menjaga kebersihan bulu dan mencegah kutu/penyakit kulit di blok laktasi.',
                ],
                [
                    'category' => 'kuku',
                    'activity_name' => 'Potong Kuku Rutin Koloni',
                    'recurrence' => 'bulanan',
                    'schedule_note' => 'Rutin 1x per bulan',
                    'notes' => 'Mencegah kuku panjang menusuk daging dan menjaga kenyamanan lantai panggung.',
                ],
                [
                    'category' => 'cukur',
                    'activity_name' => 'Cukur Bulu Kambing Perah',
                    'recurrence' => 'bulanan',
                    'schedule_note' => 'Rutin tiap 2 bulan',
                    'notes' => 'Mencegah parasit eksternal dan menjaga higienitas area ambing saat perah.',
                ],
                [
                    'category' => 'sanitasi',
                    'activity_name' => 'Sanitasi & Disinfeksi Lantai Kandang',
                    'recurrence' => 'mingguan',
                    'schedule_note' => 'Rutin 2–3x per minggu',
                    'notes' => 'Semprot disinfektan lantai panggung, selokan kotoran, dan palung pakan.',
                ],
            ],
        ]);
    }

    // [CTRL+F ANCHOR] CONTROLLER-JADWAL-STORE
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'activity_name' => ['required', 'string', 'max:255'],
            'category' => ['required', Rule::in(['mandi', 'kuku', 'cukur', 'sanitasi', 'koloni_kawin', 'kustom'])],
            'target_date' => ['required', 'date'],
            'recurrence' => ['required', Rule::in(['harian', 'mingguan', 'bulanan', 'insidental'])],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        JadwalRutin::create([
            'activity_name' => trim($validated['activity_name']),
            'category' => $validated['category'],
            'target_date' => Carbon::parse($validated['target_date'])->format('Y-m-d'),
            'recurrence' => $validated['recurrence'],
            'is_completed' => false,
            'notes' => isset($validated['notes']) && trim((string) $validated['notes']) !== ''
                ? trim((string) $validated['notes'])
                : null,
        ]);

        return redirect()
            ->route('jadwal.index')
            ->with('success', 'Agenda jadwal kandang berhasil ditambahkan.');
    }

    // [CTRL+F ANCHOR] CONTROLLER-JADWAL-TOGGLE
    public function toggle(int $id): RedirectResponse
    {
        $schedule = JadwalRutin::findOrFail($id);
        $schedule->is_completed = ! (bool) $schedule->is_completed;
        $schedule->save();

        $statusLabel = $schedule->is_completed ? 'ditandai selesai.' : 'dikembalikan ke daftar menunggu.';

        return back()->with('success', "Agenda \"{$schedule->activity_name}\" {$statusLabel}");
    }

    // [CTRL+F ANCHOR] CONTROLLER-JADWAL-DESTROY
    public function destroy(int $id): RedirectResponse
    {
        $schedule = JadwalRutin::findOrFail($id);
        $schedule->delete();

        return redirect()
            ->route('jadwal.index')
            ->with('success', 'Agenda jadwal berhasil dihapus.');
    }

    private function inferCategory(string $activityName): string
    {
        $lower = strtolower($activityName);
        if (str_contains($lower, 'mandi')) {
            return 'mandi';
        }
        if (str_contains($lower, 'kuku')) {
            return 'kuku';
        }
        if (str_contains($lower, 'cukur')) {
            return 'cukur';
        }
        if (str_contains($lower, 'pemacek') || str_contains($lower, 'penyapihan') || str_contains($lower, 'koloni jantan')) {
            return 'koloni_kawin';
        }
        if (str_contains($lower, 'disinfektan') || str_contains($lower, 'sanitasi')) {
            return 'sanitasi';
        }

        return 'kustom';
    }
}
