<?php

/**
 * [PAGE-DESCRIPTION] Controller Halaman 7 (/kesehatan): Rekam Medis & Kesehatan Ternak berbasis Icon-Based Triage (Kembung/Darurat, Mastitis, Medis/Vitamin/Buduk), sakelar otomatis status Karantina, koreksi dosis/status Sembuh, dan hapus riwayat ganda.
 * [CTRL+F ANCHOR] CONTROLLER-KESEHATAN-REKAM-MEDIS
 * [IMAGE-PLACEHOLDER] Menggunakan Icon-Based SVG Triage ringan tanpa upload gambar berat agar waktu muat halaman < 2 detik.
 */

namespace App\Http\Controllers;

use App\Models\Kambing;
use App\Models\RekamMedis;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class KesehatanController extends Controller
{
    public function index(): Response
    {
        $goats = Kambing::query()
            ->select(['id', 'tag_number', 'name', 'breed', 'gender', 'status', 'is_superior_breeding'])
            ->whereNotIn('status', ['Mati', 'Terjual'])
            ->orderBy('tag_number')
            ->get()
            ->map(fn ($g) => [
                'id' => $g->id,
                'tag_number' => $g->tag_number,
                'name' => $g->name,
                'breed' => $g->breed,
                'gender' => $g->gender,
                'status' => $g->status,
                'is_superior_breeding' => (bool) $g->is_superior_breeding,
            ])
            ->values()
            ->all();

        $rows = RekamMedis::with('kambing:id,tag_number,name,breed,gender,status')
            ->orderByDesc('record_date')
            ->orderByDesc('id')
            ->get();

        $records = [];
        $activeCases = 0;
        $quarantinedCases = 0;
        $healedCases = 0;

        foreach ($rows as $row) {
            $isActive = $row->healing_status === 'dalam_perawatan';
            $isQuarantined = (bool) $row->is_quarantined;

            if ($isActive) {
                $activeCases++;
                if ($isQuarantined) {
                    $quarantinedCases++;
                }
            } else {
                $healedCases++;
            }

            $date = Carbon::parse($row->record_date);
            $records[] = [
                'id' => $row->id,
                'kambing_id' => $row->kambing_id,
                'tag_number' => $row->kambing?->tag_number ?? '-',
                'goat_name' => $row->kambing?->name ?? '-',
                'breed' => $row->kambing?->breed ?? '-',
                'goat_status' => $row->kambing?->status ?? '-',
                'diagnosis_category' => $row->diagnosis_category,
                'clinical_symptoms' => $row->clinical_symptoms,
                'treatment_notes' => $row->treatment_notes,
                'medicine_dosage' => $row->medicine_dosage ?? '',
                'medical_officer' => $row->medical_officer ?: 'Dwi Sis Setya',
                'is_quarantined' => $isQuarantined,
                'healing_status' => $row->healing_status,
                'record_date' => $date->format('Y-m-d'),
                'display_date' => $date->translatedFormat('d M Y'),
            ];
        }

        return Inertia::render('Kesehatan/Index', [
            'goats' => $goats,
            'records' => $records,
            'stats' => [
                'activeCases' => $activeCases,
                'quarantined' => $quarantinedCases,
                'healed' => $healedCases,
                'total' => count($records),
            ],
            'todayDate' => Carbon::now()->format('Y-m-d'),
            'defaultOfficer' => 'Dwi Sis Setya',
        ]);
    }

    // [CTRL+F ANCHOR] CONTROLLER-KESEHATAN-STORE
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'kambing_id' => ['required', 'integer', 'exists:kambing,id'],
            'diagnosis_category' => ['required', Rule::in(['kembung', 'mastitis', 'lainnya'])],
            'record_date' => ['required', 'date', 'before_or_equal:today'],
            'clinical_symptoms' => ['required', 'string', 'max:1000'],
            'treatment_notes' => ['required', 'string', 'max:1000'],
            'medicine_dosage' => ['nullable', 'string', 'max:255'],
            'medical_officer' => ['required', 'string', 'max:100'],
            'is_quarantined' => ['required', 'boolean'],
        ], [
            'record_date.before_or_equal' => 'Tanggal pemeriksaan tidak boleh di masa depan.',
            'kambing_id.required' => 'Pilih ID Eartag ternak terlebih dahulu.',
        ]);

        $goat = Kambing::findOrFail($validated['kambing_id']);

        DB::transaction(function () use ($goat, $validated) {
            RekamMedis::create([
                'kambing_id' => $goat->id,
                'diagnosis_category' => $validated['diagnosis_category'],
                'clinical_symptoms' => trim($validated['clinical_symptoms']),
                'treatment_notes' => trim($validated['treatment_notes']),
                'medicine_dosage' => isset($validated['medicine_dosage']) && trim((string) $validated['medicine_dosage']) !== ''
                    ? trim((string) $validated['medicine_dosage'])
                    : null,
                'medical_officer' => trim($validated['medical_officer']) ?: 'Dwi Sis Setya',
                'photo_path' => null,
                'is_quarantined' => (bool) $validated['is_quarantined'],
                'healing_status' => 'dalam_perawatan',
                'record_date' => Carbon::parse($validated['record_date'])->format('Y-m-d'),
            ]);

            if ((bool) $validated['is_quarantined'] && ! in_array($goat->status, ['Mati', 'Terjual'], true)) {
                $goat->update(['status' => 'Karantina']);
            }
        });

        $quarantineInfo = (bool) $validated['is_quarantined']
            ? ' Status ternak otomatis diubah menjadi Dalam Karantina.'
            : '';

        return redirect()
            ->route('kesehatan.index')
            ->with('success', "Tindakan medis untuk {$goat->tag_number} ({$goat->name}) berhasil dicatat.{$quarantineInfo}");
    }

    // [CTRL+F ANCHOR] CONTROLLER-KESEHATAN-UPDATE
    public function update(Request $request, int $id): RedirectResponse
    {
        $record = RekamMedis::with('kambing')->findOrFail($id);

        $validated = $request->validate([
            'diagnosis_category' => ['required', Rule::in(['kembung', 'mastitis', 'lainnya'])],
            'clinical_symptoms' => ['required', 'string', 'max:1000'],
            'treatment_notes' => ['required', 'string', 'max:1000'],
            'medicine_dosage' => ['nullable', 'string', 'max:255'],
            'medical_officer' => ['required', 'string', 'max:100'],
            'is_quarantined' => ['required', 'boolean'],
            'healing_status' => ['required', Rule::in(['dalam_perawatan', 'sembuh'])],
        ]);

        DB::transaction(function () use ($record, $validated) {
            $isHealed = $validated['healing_status'] === 'sembuh';
            $isQuarantined = $isHealed ? false : (bool) $validated['is_quarantined'];

            $record->fill([
                'diagnosis_category' => $validated['diagnosis_category'],
                'clinical_symptoms' => trim($validated['clinical_symptoms']),
                'treatment_notes' => trim($validated['treatment_notes']),
                'medicine_dosage' => isset($validated['medicine_dosage']) && trim((string) $validated['medicine_dosage']) !== ''
                    ? trim((string) $validated['medicine_dosage'])
                    : null,
                'medical_officer' => trim($validated['medical_officer']) ?: 'Dwi Sis Setya',
                'is_quarantined' => $isQuarantined,
                'healing_status' => $validated['healing_status'],
            ]);
            $record->save();

            $this->syncGoatStatusFromMedical($record->kambing);
        });

        $msg = $validated['healing_status'] === 'sembuh'
            ? 'Rekam medis diperbarui ke status Sembuh dan status ternak dikembalikan menjadi aktif.'
            : 'Data rekam medis berhasil diperbarui.';

        return redirect()
            ->route('kesehatan.index')
            ->with('success', $msg);
    }

    // [CTRL+F ANCHOR] CONTROLLER-KESEHATAN-DESTROY
    public function destroy(int $id): RedirectResponse
    {
        $record = RekamMedis::with('kambing')->findOrFail($id);
        $goat = $record->kambing;

        DB::transaction(function () use ($record, $goat) {
            $record->delete();
            $this->syncGoatStatusFromMedical($goat);
        });

        return redirect()
            ->route('kesehatan.index')
            ->with('success', 'Data rekam medis berhasil dihapus.');
    }

    private function syncGoatStatusFromMedical(?Kambing $goat): void
    {
        if (! $goat || in_array($goat->status, ['Mati', 'Terjual'], true)) {
            return;
        }

        $hasActiveQuarantine = RekamMedis::where('kambing_id', $goat->id)
            ->where('healing_status', 'dalam_perawatan')
            ->where('is_quarantined', true)
            ->exists();

        if ($hasActiveQuarantine) {
            if ($goat->status !== 'Karantina') {
                $goat->update(['status' => 'Karantina']);
            }

            return;
        }

        if ($goat->status === 'Karantina') {
            $restoredStatus = $goat->gender === 'Jantan' ? 'Pejantan' : 'Perah Aktif';
            $goat->update(['status' => $restoredStatus]);
        }
    }
}
