<?php

/**
 * [PAGE-DESCRIPTION] Controller Halaman 3 (/ternak) & Halaman 5 (/ternak/{id}): Katalog 100 Ekor Ternak Icon-Based & Detail Profil Individu (Silsilah Genetik, Riwayat Medis, Histori Susu Betina Produktif).
 * [CTRL+F ANCHOR] CONTROLLER-TERNAK-INVENTORY
 * [IMAGE-PLACEHOLDER] Katalog menggunakan ikon siluet ras ringan (SVG) dan lencana Bintang Emas tanpa beban aset berat.
 */

namespace App\Http\Controllers;

use App\Models\Kambing;
use App\Models\RekapSusu;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class TernakController extends Controller
{
    public function index(): Response
    {
        // [CTRL+F ANCHOR] QUERY-POPULASI-AKTIF-TERNAK
        $activeQuery = Kambing::query()->whereNotIn('status', ['Mati', 'Terjual']);
        $activeCount = (clone $activeQuery)->count();
        $superiorCount = (clone $activeQuery)->where('is_superior_breeding', true)->count();
        $dairyActiveCount = (clone $activeQuery)->where('status', 'Perah Aktif')->count();
        $quarantineCount = (clone $activeQuery)->where('status', 'Karantina')->count();

        $breedRows = (clone $activeQuery)
            ->select('breed', DB::raw('COUNT(*) as total'))
            ->groupBy('breed')
            ->pluck('total', 'breed');

        $breedCounts = [
            'Saanen' => (int) ($breedRows['Saanen'] ?? 0),
            'Sapera' => (int) ($breedRows['Sapera'] ?? 0),
            'PE' => (int) ($breedRows['PE'] ?? 0),
            'Pigmi' => (int) ($breedRows['Pigmi'] ?? 0),
        ];

        $allGoats = Kambing::query()
            ->select([
                'id',
                'tag_number',
                'name',
                'breed',
                'gender',
                'birth_date',
                'status',
                'body_weight',
                'barn_location',
                'is_superior_breeding',
            ])
            ->orderBy('tag_number')
            ->get();

        $goats = [];
        foreach ($allGoats as $goat) {
            $birth = Carbon::parse($goat->birth_date);
            $isActive = ! in_array(mb_strtolower(trim((string) $goat->status)), ['mati', 'terjual'], true);

            $goats[] = [
                'id' => $goat->id,
                'tag_number' => $goat->tag_number,
                'name' => $goat->name,
                'breed' => $goat->breed,
                'gender' => $goat->gender,
                'birth_date' => $birth->format('Y-m-d'),
                'display_birth_date' => $birth->translatedFormat('d M Y'),
                'age_label' => $this->formatAge($birth),
                'status' => $goat->status,
                'body_weight' => $goat->body_weight !== null ? (float) $goat->body_weight : null,
                'barn_location' => $goat->barn_location,
                'is_active' => $isActive,
                'is_superior_breeding' => (bool) $goat->is_superior_breeding,
            ];
        }

        return Inertia::render('Ternak/Index', [
            'goats' => $goats,
            'stats' => [
                'total' => count($goats),
                'active' => $activeCount,
                'superior' => $superiorCount,
                'dairyActive' => $dairyActiveCount,
                'quarantine' => $quarantineCount,
                'breeds' => $breedCounts,
            ],
        ]);
    }

    public function show(int $id): Response
    {
        $relations = [
            'dam:id,tag_number,name,breed,is_superior_breeding,status',
            'sire:id,tag_number,name,breed,is_superior_breeding,status',
            'offspringAsDam:id,tag_number,name,breed,gender,birth_date,status,is_superior_breeding',
            'offspringAsSire:id,tag_number,name,breed,gender,birth_date,status,is_superior_breeding',
            'rekamMedis' => fn ($q) => $q->orderByDesc('record_date')->orderByDesc('id'),
            'mutasi' => fn ($q) => $q->orderByDesc('event_date')->orderByDesc('id'),
        ];

        $goat = Kambing::with($relations)->find($id);
        if (! $goat && $id === 1) {
            $goat = Kambing::with($relations)->orderBy('tag_number')->first();
        }
        abort_if(! $goat, 404);

        $birth = Carbon::parse($goat->birth_date);

        $offspring = $goat->offspringAsDam
            ->merge($goat->offspringAsSire)
            ->unique('id')
            ->values()
            ->map(fn ($child) => [
                'id' => $child->id,
                'tag_number' => $child->tag_number,
                'name' => $child->name,
                'breed' => $child->breed,
                'gender' => $child->gender,
                'status' => $child->status,
                'is_superior_breeding' => (bool) $child->is_superior_breeding,
                'display_birth_date' => Carbon::parse($child->birth_date)->translatedFormat('d M Y'),
            ])
            ->all();

        $medicalHistory = [];
        foreach ($goat->rekamMedis as $record) {
            $medicalHistory[] = [
                'id' => $record->id,
                'diagnosis_category' => $record->diagnosis_category,
                'clinical_symptoms' => $record->clinical_symptoms,
                'treatment_notes' => $record->treatment_notes,
                'medicine_dosage' => $record->medicine_dosage,
                'is_quarantined' => (bool) $record->is_quarantined,
                'healing_status' => $record->healing_status,
                'record_date' => Carbon::parse($record->record_date)->translatedFormat('d M Y'),
            ];
        }

        $mutationHistory = [];
        foreach ($goat->mutasi as $event) {
            $mutationHistory[] = [
                'id' => $event->id,
                'event_type' => $event->event_type,
                'event_date' => Carbon::parse($event->event_date)->translatedFormat('d M Y'),
                'price' => $event->price !== null ? (float) $event->price : null,
                'notes' => $event->notes,
            ];
        }

        $isProductiveFemale = $goat->gender === 'Betina'
            && in_array($goat->status, ['Perah Aktif', 'Bunting', 'Karantina'], true);

        return Inertia::render('Ternak/Show', [
            'goat' => [
                'id' => $goat->id,
                'tag_number' => $goat->tag_number,
                'name' => $goat->name,
                'breed' => $goat->breed,
                'gender' => $goat->gender,
                'birth_date' => $birth->format('Y-m-d'),
                'display_birth_date' => $birth->translatedFormat('d M Y'),
                'age_label' => $this->formatAge($birth),
                'status' => $goat->status,
                'body_weight' => $goat->body_weight !== null ? (float) $goat->body_weight : null,
                'barn_location' => $goat->barn_location,
                'is_superior_breeding' => (bool) $goat->is_superior_breeding,
                'is_productive_female' => $isProductiveFemale,
            ],
            'pedigree' => [
                'sire' => $goat->sire ? [
                    'id' => $goat->sire->id,
                    'tag_number' => $goat->sire->tag_number,
                    'name' => $goat->sire->name,
                    'breed' => $goat->sire->breed,
                    'status' => $goat->sire->status,
                    'is_superior_breeding' => (bool) $goat->sire->is_superior_breeding,
                ] : null,
                'dam' => $goat->dam ? [
                    'id' => $goat->dam->id,
                    'tag_number' => $goat->dam->tag_number,
                    'name' => $goat->dam->name,
                    'breed' => $goat->dam->breed,
                    'status' => $goat->dam->status,
                    'is_superior_breeding' => (bool) $goat->dam->is_superior_breeding,
                ] : null,
                'offspring' => $offspring,
            ],
            'medicalHistory' => $medicalHistory,
            'mutationHistory' => $mutationHistory,
            'milkHistory' => $isProductiveFemale
                ? $this->buildIndividualMilkEstimate($goat)
                : [],
        ]);
    }

    // [CTRL+F ANCHOR] CONTROLLER-TERNAK-UPDATE-LIFECYCLE
    public function update(Request $request, int $id): RedirectResponse
    {
        $goat = Kambing::findOrFail($id);

        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:100'],
            'status' => [
                'required',
                Rule::in(['Cempe Lepas Susu', 'Perah Aktif', 'Bunting', 'Karantina', 'Pejantan']),
            ],
            'is_superior_breeding' => ['required', 'boolean'],
            'body_weight' => ['nullable', 'numeric', 'min:1', 'max:250'],
            'barn_location' => ['nullable', 'string', 'max:100'],
        ], [
            'name.required' => 'Nama atau alias kambing tidak boleh kosong.',
            'body_weight.numeric' => 'Bobot badan harus berupa angka dalam satuan kg.',
            'body_weight.min' => 'Bobot badan minimal 1 kg.',
            'body_weight.max' => 'Bobot badan maksimal 250 kg.',
        ]);

        $payload = [
            'status' => $validated['status'],
            'is_superior_breeding' => (bool) $validated['is_superior_breeding'],
            'body_weight' => isset($validated['body_weight']) && $validated['body_weight'] !== ''
                ? round((float) $validated['body_weight'], 2)
                : null,
            'barn_location' => isset($validated['barn_location']) && trim((string) $validated['barn_location']) !== ''
                ? trim((string) $validated['barn_location'])
                : null,
        ];

        if (array_key_exists('name', $validated)) {
            $payload['name'] = trim((string) $validated['name']);
        }

        $goat->fill($payload);
        $goat->save();

        $badgeMsg = $goat->is_superior_breeding
            ? 'Terkunci: Calon Parent Stock / Regenerasi Bibit Terpilih (Aset Inti Kandang Dilarang Dijual Tanpa Izin Pemilik).'
            : 'Status Bintang Emas non-aktif (terbuka untuk penjualan reguler).';

        return back()->with(
            'success',
            "Data {$goat->tag_number} ({$goat->name}) berhasil diperbarui ke status \"{$goat->status}\". {$badgeMsg}"
        );
    }

    // [CTRL+F ANCHOR] CONTROLLER-TERNAK-DESTROY
    public function destroy(int $id): RedirectResponse
    {
        $goat = Kambing::findOrFail($id);
        $goat->delete();

        return redirect()
            ->route('ternak.index')
            ->with('success', 'Data ternak berhasil dihapus.');
    }

    // [CTRL+F ANCHOR] CONTROLLER-TERNAK-BULK-DESTROY
    public function bulkDestroy(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:kambing,id'],
        ], [
            'ids.required' => 'Pilih minimal 1 data ternak untuk dihapus.',
            'ids.min' => 'Pilih minimal 1 data ternak untuk dihapus.',
        ]);

        $ids = array_values(array_unique(array_map('intval', $validated['ids'])));

        $deletedCount = DB::transaction(function () use ($ids): int {
            return (int) Kambing::whereIn('id', $ids)->delete();
        });

        return redirect()
            ->route('ternak.index')
            ->with('success', "{$deletedCount} data ternak berhasil dihapus.");
    }

    private function formatAge(Carbon $birthDate): string
    {
        $months = max(0, (int) $birthDate->diffInMonths(Carbon::now()));
        $years = intdiv($months, 12);
        $remMonths = $months % 12;

        if ($years > 0 && $remMonths > 0) {
            return "{$years} thn {$remMonths} bln";
        }
        if ($years > 0) {
            return "{$years} thn";
        }

        return "{$remMonths} bln";
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function buildIndividualMilkEstimate(Kambing $goat): array
    {
        $activeDairyCount = max(1, Kambing::where('gender', 'Betina')->where('status', 'Perah Aktif')->count());
        $breedMultiplier = match ($goat->breed) {
            'Saanen' => 1.15,
            'Sapera' => 1.05,
            'PE' => 0.92,
            default => 0.45,
        };
        if ((bool) $goat->is_superior_breeding) {
            $breedMultiplier += 0.18;
        }
        if ($goat->status === 'Karantina') {
            $breedMultiplier *= 0.6;
        }

        $recentBarnMilk = RekapSusu::orderByDesc('record_date')->limit(7)->get();
        $result = [];

        foreach ($recentBarnMilk as $row) {
            $morning = round(((float) $row->session_morning / $activeDairyCount) * $breedMultiplier, 2);
            $afternoon = round(((float) $row->session_afternoon / $activeDairyCount) * $breedMultiplier, 2);

            $result[] = [
                'id' => $row->id,
                'display_date' => Carbon::parse($row->record_date)->translatedFormat('d M Y'),
                'morning' => $morning,
                'afternoon' => $afternoon,
                'total' => round($morning + $afternoon, 2),
            ];
        }

        return $result;
    }
}
