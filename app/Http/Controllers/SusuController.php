<?php

/**
 * [PAGE-DESCRIPTION] Controller Halaman 6 (/susu): Rekapitulasi Susu 2 Sesi (Global & Per Ekor), Kalkulator Kemasan Botol, Grafik Tren 7–30 Hari, Pemantauan Stok Ampas Tahu (<3 Karung), & Integrasi Google Gemini API (Bab 6.0 Aturan 3 & 4 MPD v2).
 * [CTRL+F ANCHOR] CONTROLLER-SUSU-REKAP
 * [IMAGE-PLACEHOLDER] Data grafik tren, smart alert pakan WhatsApp, dan kotak Bento Gemini AI disajikan pada Susu/Index.vue.
 */

namespace App\Http\Controllers;

use App\Models\Kambing;
use App\Models\LogSusuIndividu;
use App\Models\RekamMedis;
use App\Models\RekapSusu;
use App\Services\GeminiMilkDiagnosisService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class SusuController extends Controller
{
    public function __construct(
        private readonly GeminiMilkDiagnosisService $geminiService
    ) {}

    public function index(): Response
    {
        $targetLiters = (float) config('kambingku.milk_daily_target_liters', 35.0);
        $todayString = Carbon::now()->format('Y-m-d');

        $rowsDesc = RekapSusu::orderByDesc('record_date')->limit(30)->get();
        $latestRecord = $rowsDesc->first();
        $todayRecord = $rowsDesc->first(fn ($row) => Carbon::parse($row->record_date)->format('Y-m-d') === $todayString);

        $historyDesc = [];
        foreach ($rowsDesc as $row) {
            $date = Carbon::parse($row->record_date);
            $total = (float) $row->total_liters;
            $bags = (int) $row->ampas_tahu_bags;

            $historyDesc[] = [
                'id' => $row->id,
                'record_date' => $date->format('Y-m-d'),
                'short_date' => $date->translatedFormat('d M'),
                'display_date' => $date->translatedFormat('d M Y'),
                'session_morning' => (float) $row->session_morning,
                'session_afternoon' => (float) $row->session_afternoon,
                'total_liters' => $total,
                'ampas_tahu_bags' => $bags,
                'weather_condition' => $row->weather_condition,
                'feed_notes' => $row->feed_notes,
                'gemini_diagnosis' => $row->gemini_diagnosis,
                'is_drop_alert' => $total <= ($targetLiters - 10.0),
                'is_feed_critical' => $bags < 3,
            ];
        }

        $sevenDaySlice = array_slice($historyDesc, 0, 7);
        $sevenDayAvg = count($sevenDaySlice) > 0
            ? round(array_sum(array_column($sevenDaySlice, 'total_liters')) / count($sevenDaySlice), 2)
            : 0.0;

        $thirtyDayAvg = count($historyDesc) > 0
            ? round(array_sum(array_column($historyDesc, 'total_liters')) / count($historyDesc), 2)
            : 0.0;

        $latestDiagnosisRecord = collect($historyDesc)->first(fn (array $item) => ! empty($item['gemini_diagnosis']));

        $currentFeedBags = $latestRecord ? (int) $latestRecord->ampas_tahu_bags : 0;

        return Inertia::render('Susu/Index', [
            'todayForm' => [
                'record_date' => $todayString,
                'session_morning' => $todayRecord ? (float) $todayRecord->session_morning : ($latestRecord ? (float) $latestRecord->session_morning : 0.0),
                'session_afternoon' => $todayRecord ? (float) $todayRecord->session_afternoon : ($latestRecord ? (float) $latestRecord->session_afternoon : 0.0),
                'ampas_tahu_bags' => $currentFeedBags,
                'weather_condition' => $todayRecord?->weather_condition ?? 'Cerah',
                'feed_notes' => $todayRecord?->feed_notes ?? '',
            ],
            'summary' => [
                'latestDate' => $latestRecord
                    ? Carbon::parse($latestRecord->record_date)->translatedFormat('d M Y')
                    : Carbon::now()->translatedFormat('d M Y'),
                'latestTotal' => $latestRecord ? (float) $latestRecord->total_liters : 0.0,
                'latestMorning' => $latestRecord ? (float) $latestRecord->session_morning : 0.0,
                'latestAfternoon' => $latestRecord ? (float) $latestRecord->session_afternoon : 0.0,
                'sevenDayAvg' => $sevenDayAvg,
                'thirtyDayAvg' => $thirtyDayAvg,
                'targetLiters' => $targetLiters,
                'currentFeedBags' => $currentFeedBags,
                'weeklyStandardBags' => 15,
                'isFeedCritical' => $currentFeedBags < 3,
                'isGeminiConfigured' => trim((string) config('kambingku.gemini_api_key', '')) !== '',
                'latestDiagnosis' => $latestDiagnosisRecord ? [
                    'display_date' => $latestDiagnosisRecord['display_date'],
                    'total_liters' => $latestDiagnosisRecord['total_liters'],
                    'ampas_tahu_bags' => $latestDiagnosisRecord['ampas_tahu_bags'],
                    'weather_condition' => $latestDiagnosisRecord['weather_condition'],
                    'text' => $latestDiagnosisRecord['gemini_diagnosis'],
                ] : null,
            ],
            'history' => $historyDesc,
            'lactatingFemales' => $this->getLactatingFemales(),
            'individualLogs' => $this->getRecentIndividualLogs(),
        ]);
    }

    // [CTRL+F ANCHOR] CONTROLLER-SUSU-STORE-AND-GEMINI-TRIGGER
    public function store(Request $request): RedirectResponse
    {
        $recordingMode = (string) $request->input('recording_mode', 'global');

        if ($recordingMode === 'individual') {
            return $this->storeIndividualLog($request);
        }

        $validated = $request->validate([
            'record_date' => ['required', 'date', 'before_or_equal:today'],
            'session_morning' => ['required', 'numeric', 'min:0', 'max:200'],
            'session_afternoon' => ['required', 'numeric', 'min:0', 'max:200'],
            'ampas_tahu_bags' => ['nullable', 'integer', 'min:0', 'max:100'],
            'weather_condition' => ['nullable', 'string', 'max:50'],
            'feed_notes' => ['nullable', 'string', 'max:255'],
        ], [
            'record_date.before_or_equal' => 'Tanggal perahan tidak boleh di masa depan.',
        ]);

        $recordDate = Carbon::parse($validated['record_date'])->format('Y-m-d');
        $morning = round((float) $validated['session_morning'], 2);
        $afternoon = round((float) $validated['session_afternoon'], 2);
        $totalLiters = round($morning + $afternoon, 2);

        $existing = RekapSusu::where('record_date', $recordDate)->first();
        $latestBags = RekapSusu::orderByDesc('record_date')->value('ampas_tahu_bags');

        $bags = array_key_exists('ampas_tahu_bags', $validated) && $validated['ampas_tahu_bags'] !== null
            ? (int) $validated['ampas_tahu_bags']
            : ($existing ? (int) $existing->ampas_tahu_bags : (int) ($latestBags ?? 15));

        $targetLiters = (float) config('kambingku.milk_daily_target_liters', 35.0);
        $previousSeven = RekapSusu::where('record_date', '<', $recordDate)
            ->orderByDesc('record_date')
            ->limit(7)
            ->get();

        $sevenDayAvg = $previousSeven->count() > 0
            ? round((float) $previousSeven->avg('total_liters'), 2)
            : $targetLiters;

        $diagnosisText = null;
        $diagnosisTriggered = false;

        if ($this->geminiService->shouldTrigger($totalLiters, $sevenDayAvg, $targetLiters)) {
            $activeSickCount = RekamMedis::where('healing_status', 'dalam_perawatan')->count();
            $activeMastitisCount = RekamMedis::where('healing_status', 'dalam_perawatan')
                ->where('diagnosis_category', 'mastitis')
                ->count();

            $analysis = $this->geminiService->analyzeDrop([
                'record_date' => $recordDate,
                'session_morning' => $morning,
                'session_afternoon' => $afternoon,
                'total_liters' => $totalLiters,
                'target_liters' => $targetLiters,
                'seven_day_avg' => $sevenDayAvg,
                'ampas_tahu_bags' => $bags,
                'active_mastitis_count' => $activeMastitisCount,
                'active_sick_count' => $activeSickCount,
                'weather_condition' => $validated['weather_condition'] ?? null,
                'feed_notes' => $validated['feed_notes'] ?? null,
            ]);

            $diagnosisText = $analysis['diagnosis'];
            $diagnosisTriggered = true;
        }

        RekapSusu::updateOrCreate(
            ['record_date' => $recordDate],
            [
                'session_morning' => $morning,
                'session_afternoon' => $afternoon,
                'ampas_tahu_bags' => $bags,
                'weather_condition' => isset($validated['weather_condition']) && trim((string) $validated['weather_condition']) !== ''
                    ? trim((string) $validated['weather_condition'])
                    : null,
                'feed_notes' => isset($validated['feed_notes']) && trim((string) $validated['feed_notes']) !== ''
                    ? trim((string) $validated['feed_notes'])
                    : null,
                'gemini_diagnosis' => $diagnosisText,
            ]
        );

        $formattedTotal = number_format($totalLiters, 1);
        $message = $diagnosisTriggered
            ? "Rekap susu {$formattedTotal} L tersimpan. Penurunan > 10L terdeteksi — Diagnosis & Rekomendasi Gemini AI telah dihasilkan!"
            : "Rekap perahan harian ({$formattedTotal} L) berhasil disimpan.";

        return redirect()->route('susu.index')->with('success', $message);
    }

    // [CTRL+F ANCHOR] CONTROLLER-SUSU-UPDATE
    public function update(Request $request, int $id): RedirectResponse
    {
        $record = RekapSusu::findOrFail($id);

        $validated = $request->validate([
            'session_morning' => ['required', 'numeric', 'min:0', 'max:200'],
            'session_afternoon' => ['required', 'numeric', 'min:0', 'max:200'],
            'weather_condition' => ['nullable', 'string', 'max:50'],
            'feed_notes' => ['nullable', 'string', 'max:255'],
        ]);

        $morning = round((float) $validated['session_morning'], 2);
        $afternoon = round((float) $validated['session_afternoon'], 2);
        $totalLiters = round($morning + $afternoon, 2);

        $recordDate = Carbon::parse($record->record_date)->format('Y-m-d');
        $targetLiters = (float) config('kambingku.milk_daily_target_liters', 35.0);
        $previousSeven = RekapSusu::where('record_date', '<', $recordDate)
            ->orderByDesc('record_date')
            ->limit(7)
            ->get();

        $sevenDayAvg = $previousSeven->count() > 0
            ? round((float) $previousSeven->avg('total_liters'), 2)
            : $targetLiters;

        $diagnosisText = null;
        if ($this->geminiService->shouldTrigger($totalLiters, $sevenDayAvg, $targetLiters)) {
            $activeSickCount = RekamMedis::where('healing_status', 'dalam_perawatan')->count();
            $activeMastitisCount = RekamMedis::where('healing_status', 'dalam_perawatan')
                ->where('diagnosis_category', 'mastitis')
                ->count();

            $analysis = $this->geminiService->analyzeDrop([
                'record_date' => $recordDate,
                'session_morning' => $morning,
                'session_afternoon' => $afternoon,
                'total_liters' => $totalLiters,
                'target_liters' => $targetLiters,
                'seven_day_avg' => $sevenDayAvg,
                'ampas_tahu_bags' => (int) $record->ampas_tahu_bags,
                'active_mastitis_count' => $activeMastitisCount,
                'active_sick_count' => $activeSickCount,
                'weather_condition' => $validated['weather_condition'] ?? $record->weather_condition,
                'feed_notes' => $validated['feed_notes'] ?? $record->feed_notes,
            ]);

            $diagnosisText = $analysis['diagnosis'];
        }

        $record->fill([
            'session_morning' => $morning,
            'session_afternoon' => $afternoon,
            'weather_condition' => array_key_exists('weather_condition', $validated) && trim((string) $validated['weather_condition']) !== ''
                ? trim((string) $validated['weather_condition'])
                : null,
            'feed_notes' => array_key_exists('feed_notes', $validated) && trim((string) $validated['feed_notes']) !== ''
                ? trim((string) $validated['feed_notes'])
                : null,
            'gemini_diagnosis' => $diagnosisText,
        ]);
        $record->save();

        return redirect()
            ->route('susu.index')
            ->with('success', 'Data perahan berhasil diperbarui.');
    }

    // [CTRL+F ANCHOR] CONTROLLER-SUSU-DESTROY
    public function destroy(int $id): RedirectResponse
    {
        $record = RekapSusu::findOrFail($id);
        $record->delete();

        return redirect()
            ->route('susu.index')
            ->with('success', 'Data perahan berhasil dihapus.');
    }

    // [CTRL+F ANCHOR] CONTROLLER-SUSU-UPDATE-AMPAS-TAHU
    public function updateFeedStock(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'action' => ['required', Rule::in(['restock', 'consume', 'set'])],
            'bags' => ['required', 'integer', 'min:0', 'max:100'],
            'feed_notes' => ['nullable', 'string', 'max:255'],
        ]);

        $todayString = Carbon::now()->format('Y-m-d');
        $todayRecord = RekapSusu::where('record_date', $todayString)->first();
        $latestRecord = RekapSusu::orderByDesc('record_date')->first();

        $currentBags = $todayRecord
            ? (int) $todayRecord->ampas_tahu_bags
            : ($latestRecord ? (int) $latestRecord->ampas_tahu_bags : 0);

        $delta = (int) $validated['bags'];
        $nextBags = match ($validated['action']) {
            'restock' => min(100, $currentBags + $delta),
            'consume' => max(0, $currentBags - $delta),
            default => $delta,
        };

        if ($todayRecord) {
            $todayRecord->ampas_tahu_bags = $nextBags;
            if (! empty($validated['feed_notes'])) {
                $todayRecord->feed_notes = trim((string) $validated['feed_notes']);
            }
            $todayRecord->save();
        } else {
            RekapSusu::create([
                'record_date' => $todayString,
                'session_morning' => 0.00,
                'session_afternoon' => 0.00,
                'ampas_tahu_bags' => $nextBags,
                'feed_notes' => ! empty($validated['feed_notes']) ? trim((string) $validated['feed_notes']) : null,
            ]);
        }

        $actionLabel = match ($validated['action']) {
            'restock' => "Penerimaan +{$delta} karung dicatat.",
            'consume' => "Konsumsi -{$delta} karung dicatat.",
            default => 'Stok ampas tahu diperbarui.',
        };

        $statusNote = $nextBags < 3
            ? " PERINGATAN KRITIS: Sisa {$nextBags} karung (< 3 karung)!"
            : " Sisa saat ini: {$nextBags} karung.";

        return redirect()->route('susu.index')->with('success', $actionLabel . $statusNote);
    }

    private function storeIndividualLog(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'kambing_id' => ['required', 'integer', 'exists:kambing,id'],
            'record_date' => ['required', 'date', 'before_or_equal:today'],
            'session_morning' => ['required', 'numeric', 'min:0', 'max:20'],
            'session_afternoon' => ['required', 'numeric', 'min:0', 'max:20'],
            'feed_notes' => ['nullable', 'string', 'max:255'],
        ], [
            'record_date.before_or_equal' => 'Tanggal perahan tidak boleh di masa depan.',
        ]);

        $goat = Kambing::findOrFail($validated['kambing_id']);
        $recordDate = Carbon::parse($validated['record_date'])->format('Y-m-d');
        $morning = round((float) $validated['session_morning'], 2);
        $afternoon = round((float) $validated['session_afternoon'], 2);

        LogSusuIndividu::updateOrCreate(
            [
                'kambing_id' => $goat->id,
                'record_date' => $recordDate,
            ],
            [
                'session_morning' => $morning,
                'session_afternoon' => $afternoon,
                'notes' => isset($validated['feed_notes']) && trim((string) $validated['feed_notes']) !== ''
                    ? trim((string) $validated['feed_notes'])
                    : null,
            ]
        );

        $total = number_format($morning + $afternoon, 2);

        return redirect()
            ->route('susu.index')
            ->with('success', "Perahan individu {$goat->tag_number} ({$goat->name}) sebesar {$total} L berhasil disimpan.");
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function getLactatingFemales(): array
    {
        $rows = Kambing::query()
            ->select(['id', 'tag_number', 'name', 'breed', 'status', 'is_superior_breeding'])
            ->where('gender', 'Betina')
            ->whereIn('status', ['Perah Aktif', 'Karantina', 'Bunting'])
            ->orderBy('tag_number')
            ->get();

        $result = [];
        foreach ($rows as $goat) {
            $result[] = [
                'id' => $goat->id,
                'tag_number' => $goat->tag_number,
                'name' => $goat->name,
                'breed' => $goat->breed,
                'status' => $goat->status,
                'is_superior_breeding' => (bool) $goat->is_superior_breeding,
            ];
        }

        return $result;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function getRecentIndividualLogs(): array
    {
        $rows = LogSusuIndividu::with('kambing:id,tag_number,name,breed')
            ->orderByDesc('record_date')
            ->orderByDesc('id')
            ->limit(15)
            ->get();

        $result = [];
        foreach ($rows as $log) {
            $result[] = [
                'id' => $log->id,
                'kambing_id' => $log->kambing_id,
                'tag_number' => $log->kambing?->tag_number ?? '-',
                'goat_name' => $log->kambing?->name ?? '-',
                'breed' => $log->kambing?->breed ?? '-',
                'display_date' => Carbon::parse($log->record_date)->translatedFormat('d M Y'),
                'session_morning' => (float) $log->session_morning,
                'session_afternoon' => (float) $log->session_afternoon,
                'total_liters' => (float) $log->total_liters,
                'notes' => $log->notes,
            ];
        }

        return $result;
    }
}
