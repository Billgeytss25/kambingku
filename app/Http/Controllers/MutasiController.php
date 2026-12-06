<?php

/**
 * [PAGE-DESCRIPTION] Controller Halaman 4 (/ternak/create & POST /ternak/mutasi): Pencatatan Peristiwa Ternak (Kelahiran auto +1, Kematian + Rekam Medis, Penjualan dengan proteksi Sale Blocker / Safe Lock Bintang Emas — Bab 6 Aturan 1 MPD v2).
 * [CTRL+F ANCHOR] CONTROLLER-MUTASI-SALE-BLOCKER
 * [IMAGE-PLACEHOLDER] Menggunakan AppLayout & tampilan Bento Alert Merah tegas saat Sale Blocker terpicu.
 */

namespace App\Http\Controllers;

use App\Models\Kambing;
use App\Models\MutasiTernak;
use App\Models\RekamMedis;
use App\Models\User;
use App\Services\BreedingCycleScheduleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class MutasiController extends Controller
{
    public const SALE_BLOCKER_MESSAGE = 'Terkunci: Calon Parent Stock / Regenerasi Bibit Terpilih (Aset Inti Kandang Dilarang Dijual Tanpa Izin Pemilik)';

    public function __construct(
        private readonly BreedingCycleScheduleService $breedingCycleService
    ) {}

    public function create(Request $request): Response|RedirectResponse
    {
        /** @var User|null $user */
        $user = $request->user();
        if (! $user || ! $user->isManager()) {
            return redirect('/ternak')->with(
                'error',
                'Akses terbatas: Pencatatan Peristiwa Ternak hanya dapat diakses oleh Manajer Kandang (Mas Dwi).'
            );
        }

        $activeGoats = Kambing::query()
            ->select(['id', 'tag_number', 'name', 'breed', 'gender', 'status', 'is_superior_breeding'])
            ->whereNotIn('status', ['Mati', 'Terjual'])
            ->orderBy('tag_number')
            ->get()
            ->map(fn ($goat) => [
                'id' => $goat->id,
                'tag_number' => $goat->tag_number,
                'name' => $goat->name,
                'breed' => $goat->breed,
                'gender' => $goat->gender,
                'status' => $goat->status,
                'is_superior_breeding' => (bool) $goat->is_superior_breeding,
            ])
            ->values()
            ->all();

        $sires = array_values(array_filter(
            $activeGoats,
            fn (array $g) => $g['gender'] === 'Jantan'
        ));

        $dams = array_values(array_filter(
            $activeGoats,
            fn (array $g) => $g['gender'] === 'Betina'
        ));

        $recentMutations = MutasiTernak::with('kambing:id,tag_number,name,breed,is_superior_breeding')
            ->orderByDesc('event_date')
            ->orderByDesc('id')
            ->limit(6)
            ->get()
            ->map(fn ($item) => [
                'id' => $item->id,
                'kambing_id' => $item->kambing_id,
                'tag_number' => $item->kambing?->tag_number ?? '-',
                'goat_name' => $item->kambing?->name ?? '-',
                'breed' => $item->kambing?->breed ?? '-',
                'event_type' => $item->event_type,
                'event_date' => Carbon::parse($item->event_date)->translatedFormat('d M Y'),
                'price' => $item->price !== null ? (float) $item->price : null,
                'notes' => $item->notes,
            ])
            ->all();

        $tagSequence = $this->resolveTagSequence();

        return Inertia::render('Ternak/Create', [
            'activeGoats' => $activeGoats,
            'sires' => $sires,
            'dams' => $dams,
            'nextTagNumber' => $tagSequence['next'],
            'lastRegisteredTag' => $tagSequence['last'],
            'todayDate' => Carbon::now()->format('Y-m-d'),
            'recentMutations' => $recentMutations,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        /** @var User|null $user */
        $user = $request->user();
        if (! $user || ! $user->isManager()) {
            abort(403, 'Hanya Manajer Kandang (Mas Dwi) yang berwenang mencatat peristiwa ternak.');
        }

        $eventType = (string) $request->input('event_type');

        if ($eventType === 'kelahiran') {
            return $this->handleBirth($request);
        }

        if ($eventType === 'kematian') {
            return $this->handleDeath($request);
        }

        if ($eventType === 'penjualan') {
            return $this->handleSale($request);
        }

        throw ValidationException::withMessages([
            'event_type' => 'Pilih jenis peristiwa ternak yang valid: Kelahiran, Kematian, atau Penjualan.',
        ]);
    }

    private function handleBirth(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'event_type' => ['required', Rule::in(['kelahiran'])],
            'event_date' => ['required', 'date', 'before_or_equal:today'],
            'tag_number' => ['required', 'string', 'max:50', 'unique:kambing,tag_number'],
            'name' => ['required', 'string', 'max:100'],
            'breed' => ['required', Rule::in(['Saanen', 'Sapera', 'PE', 'Pigmi'])],
            'gender' => ['required', Rule::in(['Jantan', 'Betina'])],
            'dam_id' => ['nullable', 'integer', 'exists:kambing,id'],
            'sire_id' => ['nullable', 'integer', 'exists:kambing,id'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ], [
            'tag_number.unique' => 'ID Eartag sudah terdaftar di inventaris Goate Farm. Gunakan kode Eartag lain.',
        ]);

        $newGoat = DB::transaction(function () use ($validated) {
            $goat = Kambing::create([
                'tag_number' => strtoupper(trim($validated['tag_number'])),
                'name' => trim($validated['name']),
                'breed' => $validated['breed'],
                'gender' => $validated['gender'],
                'birth_date' => $validated['event_date'],
                'status' => 'Cempe Lepas Susu',
                'is_superior_breeding' => false,
                'dam_id' => ! empty($validated['dam_id']) ? (int) $validated['dam_id'] : null,
                'sire_id' => ! empty($validated['sire_id']) ? (int) $validated['sire_id'] : null,
            ]);

            MutasiTernak::create([
                'kambing_id' => $goat->id,
                'event_type' => 'kelahiran',
                'event_date' => $validated['event_date'],
                'price' => null,
                'notes' => ! empty($validated['notes'])
                    ? trim((string) $validated['notes'])
                    : 'Pencatatan kelahiran baru di kandang Goate Farm.',
            ]);

            // [CTRL+F ANCHOR] HOOK-OTOMASI-SIKLUS-KOLONI-KAWIN (Auto-generate 3 agenda ke /jadwal)
            $this->breedingCycleService->generateForNewborn($goat, (string) $validated['event_date']);

            return $goat;
        });

        return redirect()
            ->route('ternak.show', ['id' => $newGoat->id])
            ->with('success', "Kelahiran {$newGoat->tag_number} ({$newGoat->name}) berhasil dicatat! Populasi +1 & 3 pengingat Siklus Koloni Kawin otomatis ditambahkan ke /jadwal.");
    }

    private function handleDeath(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'event_type' => ['required', Rule::in(['kematian'])],
            'kambing_id' => ['required', 'integer', 'exists:kambing,id'],
            'event_date' => ['required', 'date', 'before_or_equal:today'],
            'diagnosis_category' => ['nullable', Rule::in(['kembung', 'mastitis', 'lainnya'])],
            'cause_of_death' => ['required', 'string', 'max:1000'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ], [
            'cause_of_death.required' => 'Penyebab kematian wajib diisi untuk arsip rekam medis kandang.',
        ]);

        $goat = Kambing::findOrFail($validated['kambing_id']);

        if (in_array($goat->status, ['Mati', 'Terjual'], true)) {
            throw ValidationException::withMessages([
                'kambing_id' => 'Ternak yang dipilih sudah berstatus non-aktif.',
            ]);
        }

        DB::transaction(function () use ($goat, $validated) {
            $goat->update(['status' => 'Mati']);

            MutasiTernak::create([
                'kambing_id' => $goat->id,
                'event_type' => 'kematian',
                'event_date' => $validated['event_date'],
                'price' => null,
                'notes' => trim($validated['cause_of_death'] . ($validated['notes'] ? ' — ' . $validated['notes'] : '')),
            ]);

            RekamMedis::create([
                'kambing_id' => $goat->id,
                'diagnosis_category' => $validated['diagnosis_category'] ?: 'lainnya',
                'clinical_symptoms' => trim($validated['cause_of_death']),
                'treatment_notes' => $validated['notes']
                    ? 'Catatan peristiwa kematian: ' . trim($validated['notes'])
                    : 'Ternak dinyatakan mati dan status inventaris diubah menjadi non-aktif.',
                'medicine_dosage' => null,
                'photo_path' => null,
                'is_quarantined' => false,
                'healing_status' => 'sembuh',
                'record_date' => $validated['event_date'],
            ]);
        });

        return redirect()
            ->route('ternak.show', ['id' => $goat->id])
            ->with('success', "Peristiwa kematian {$goat->tag_number} ({$goat->name}) telah dicatat dan diarsipkan pada rekam medis.");
    }

    // [CTRL+F ANCHOR] LOGIC-SALE-BLOCKER-ATURAN-1
    private function handleSale(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'event_type' => ['required', Rule::in(['penjualan'])],
            'kambing_id' => ['required', 'integer', 'exists:kambing,id'],
            'event_date' => ['required', 'date', 'before_or_equal:today'],
            'price' => ['required', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ], [
            'price.required' => 'Harga penjualan wajib diisi.',
        ]);

        $goat = Kambing::findOrFail($validated['kambing_id']);

        if ((bool) $goat->is_superior_breeding) {
            throw ValidationException::withMessages([
                'kambing_id' => self::SALE_BLOCKER_MESSAGE,
            ]);
        }

        if (in_array($goat->status, ['Mati', 'Terjual'], true)) {
            throw ValidationException::withMessages([
                'kambing_id' => 'Ternak yang dipilih sudah berstatus non-aktif.',
            ]);
        }

        DB::transaction(function () use ($goat, $validated) {
            $goat->update(['status' => 'Terjual']);

            MutasiTernak::create([
                'kambing_id' => $goat->id,
                'event_type' => 'penjualan',
                'event_date' => $validated['event_date'],
                'price' => $validated['price'],
                'notes' => $validated['notes'] ?: 'Penjualan ternak reguler Goate Farm.',
            ]);
        });

        return redirect()
            ->route('ternak.index')
            ->with('success', "Penjualan {$goat->tag_number} ({$goat->name}) berhasil dicatat.");
    }

    // [CTRL+F ANCHOR] GENERATOR-EARTAG-SEQUENTIAL
    /**
     * @return array{last: string|null, next: string}
     */
    private function resolveTagSequence(): array
    {
        $maxNum = 0;
        $lastTag = null;
        $tags = Kambing::query()->pluck('tag_number');

        foreach ($tags as $tag) {
            $normalized = strtoupper(trim((string) $tag));
            if (preg_match('/^KB-(\d+)$/', $normalized, $matches) || preg_match('/(\d+)$/', $normalized, $matches)) {
                $num = (int) $matches[1];
                if ($num > $maxNum) {
                    $maxNum = $num;
                    $lastTag = $normalized;
                }
            }
        }

        $nextNumber = $maxNum + 1;
        $padLength = max(3, strlen((string) $nextNumber));

        return [
            'last' => $lastTag,
            'next' => sprintf('KB-%0' . $padLength . 'd', $nextNumber),
        ];
    }
}
