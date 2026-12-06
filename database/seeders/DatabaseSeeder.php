<?php

/**
 * [PAGE-DESCRIPTION] DatabaseSeeder resmi KambingKu sesuai Bab 4.7 MASTER_PROJECT_DOCUMENT-v2.md (SSOT):
 *   - 2 Akun Pengguna: Mas Dwi (manager_kandang) & Bu Hesti (owner)
 *   - 100 Ekor Populasi Ternak Riil: 38 Saanen, 34 Sapera, 27 PE, 1 Pigmi (12 Bintang Emas Indukan Unggul)
 *   - Histori 14 hari Produksi Susu Harian (~35 Liter/hari) & Stok Pakan Ampas Tahu
 *   - Histori Mutasi Ternak, Rekam Medis Lapangan, dan Jadwal Rutin Sanitasi Kandang
 * [CTRL+F ANCHOR] SEEDER-DATABASE-KAMBINGKU
 * [IMAGE-PLACEHOLDER] Data seeder berpasangan dengan aset /images/partners/logo_goate.jpeg & logo resmi KambingKu.
 */

namespace Database\Seeders;

use App\Models\JadwalRutin;
use App\Models\Kambing;
use App\Models\MutasiTernak;
use App\Models\RekamMedis;
use App\Models\RekapSusu;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedUsers();
        $this->seedKambingPopulation();
        $this->seedMutasiTernak();
        $this->seedRekapSusu();
        $this->seedRekamMedis();
        $this->seedJadwalRutin();
    }

    // [CTRL+F ANCHOR] SEEDER-USERS-KAMBINGKU-2026
    private function seedUsers(): void
    {
        User::updateOrCreate(
            ['email' => 'dwi@kambingku.id'],
            [
                'name' => 'Mas Dwi',
                'phone' => '081234567890',
                'password' => Hash::make('kambingku2026'),
                'role' => User::ROLE_MANAGER,
                'email_verified_at' => now(),
            ]
        );

        User::updateOrCreate(
            ['email' => 'hesti@kambingku.id'],
            [
                'name' => 'Bu Hesti',
                'phone' => '081298765432',
                'password' => Hash::make('kambingku2026'),
                'role' => User::ROLE_OWNER,
                'email_verified_at' => now(),
            ]
        );
    }

    private function seedKambingPopulation(): void
    {
        if (Kambing::count() >= 100) {
            return;
        }

        $femaleNames = [
            'Sari', 'Melati', 'Rania', 'Kirana', 'Lestari', 'Nadia', 'Putri', 'Ayu', 'Cinta', 'Mawar',
            'Dewi', 'Wulan', 'Citra', 'Intan', 'Bunga', 'Tania', 'Sinta', 'Ratu', 'Dinda', 'Sekar',
            'Arum', 'Puspita', 'Naila', 'Safira', 'Zahra', 'Hana', 'Alya', 'Raisa', 'Nisa', 'Salma',
            'Gita', 'Bella', 'Clara', 'Luna', 'Fiona', 'Mona', 'Rina', 'Laras', 'Ningsih', 'Kania',
        ];

        $maleNames = [
            'Bima', 'Arjuna', 'Raja', 'Gatot', 'Sena', 'Bagas', 'Wira', 'Satria', 'Jaya', 'Tegar',
            'Raka', 'Damar', 'Bayu', 'Prabu',
        ];

        // Komposisi Ras Riil Goate Farm (Total tepat 100 ekor, tepat 12 Bintang Emas)
        $breedBlueprints = [
            ['breed' => 'Saanen', 'count' => 38, 'superior' => 5, 'males' => 4],
            ['breed' => 'Sapera', 'count' => 34, 'superior' => 4, 'males' => 3],
            ['breed' => 'PE', 'count' => 27, 'superior' => 3, 'males' => 3],
            ['breed' => 'Pigmi', 'count' => 1, 'superior' => 0, 'males' => 0],
        ];

        $counter = 1;
        $sireByBreed = [];
        $damByBreed = [];

        foreach ($breedBlueprints as $plan) {
            $breed = $plan['breed'];
            $total = $plan['count'];
            $superiorTarget = $plan['superior'];
            $maleTarget = $plan['males'];

            $sireByBreed[$breed] = [];
            $damByBreed[$breed] = [];

            for ($i = 1; $i <= $total; $i++) {
                $tag = sprintf('KB-%03d', $counter);

                if ($breed === 'Pigmi') {
                    $name = 'Mochi Pigmi';
                    $gender = 'Betina';
                    $status = 'Perah Aktif';
                    $isSuperior = false;
                    $birthDate = Carbon::now()->subMonths(18)->toDateString();
                    $damId = null;
                    $sireId = null;
                } else {
                    $isMale = $i <= $maleTarget;
                    $gender = $isMale ? 'Jantan' : 'Betina';

                    if ($isMale) {
                        $name = $maleNames[($counter + $i) % count($maleNames)] . ' ' . $breed;
                        $status = $i <= max(1, $maleTarget - 1) ? 'Pejantan' : 'Cempe Lepas Susu';
                        $isSuperior = false;
                        $ageMonths = $status === 'Pejantan' ? 30 + ($i * 4) : 7;
                    } else {
                        $femaleIndex = $i - $maleTarget;
                        $name = $femaleNames[($counter + $i) % count($femaleNames)] . ' ' . $breed;
                        $isSuperior = $femaleIndex <= $superiorTarget;

                        if ($femaleIndex <= (int) floor(($total - $maleTarget) * 0.65)) {
                            $status = 'Perah Aktif';
                            $ageMonths = 22 + (($counter * 3) % 24);
                        } elseif ($femaleIndex <= (int) floor(($total - $maleTarget) * 0.85)) {
                            $status = 'Bunting';
                            $ageMonths = 18 + (($counter * 2) % 16);
                        } else {
                            $status = 'Cempe Lepas Susu';
                            $ageMonths = 5 + ($counter % 6);
                        }
                    }

                    $birthDate = Carbon::now()->subMonths($ageMonths)->subDays(($counter * 7) % 28)->toDateString();

                    // Tautkan silsilah untuk ternak muda (Cempe Lepas Susu & sebagian betina muda)
                    $damId = null;
                    $sireId = null;
                    if ($status === 'Cempe Lepas Susu' && ! empty($damByBreed[$breed]) && ! empty($sireByBreed[$breed])) {
                        $damId = $damByBreed[$breed][$i % count($damByBreed[$breed])];
                        $sireId = $sireByBreed[$breed][$i % count($sireByBreed[$breed])];
                    }
                }

                $kambing = Kambing::create([
                    'tag_number' => $tag,
                    'name' => $name,
                    'breed' => $breed,
                    'gender' => $gender,
                    'birth_date' => $birthDate,
                    'status' => $status,
                    'is_superior_breeding' => $isSuperior,
                    'dam_id' => $damId,
                    'sire_id' => $sireId,
                ]);

                if ($gender === 'Jantan' && $status === 'Pejantan') {
                    $sireByBreed[$breed][] = $kambing->id;
                } elseif ($gender === 'Betina' && $status === 'Perah Aktif') {
                    $damByBreed[$breed][] = $kambing->id;
                }

                $counter++;
            }
        }

        // Tandai 2 ekor sebagai Karantina untuk sinkronisasi dengan Rekam Medis aktif
        Kambing::whereIn('tag_number', ['KB-018', 'KB-055'])->update(['status' => 'Karantina']);
    }

    private function seedMutasiTernak(): void
    {
        if (MutasiTernak::count() > 0) {
            return;
        }

        $samples = [
            ['tag' => 'KB-001', 'type' => 'pembelian', 'days_ago' => 420, 'price' => 6500000, 'notes' => 'Pengadaan pejantan unggul Saanen dari peternakan mitra Jawa Barat.'],
            ['tag' => 'KB-035', 'type' => 'kelahiran', 'days_ago' => 150, 'price' => null, 'notes' => 'Kelahiran cempe betina Saanen sehat, bobot lahir 3.4 kg.'],
            ['tag' => 'KB-039', 'type' => 'pembelian', 'days_ago' => 380, 'price' => 5200000, 'notes' => 'Pejantan Sapera grade A untuk perbaikan genetik kandang Cirebon.'],
            ['tag' => 'KB-070', 'type' => 'kelahiran', 'days_ago' => 120, 'price' => null, 'notes' => 'Kelahiran normal pagi hari di blok kandang laktasi B.'],
            ['tag' => 'KB-096', 'type' => 'kelahiran', 'days_ago' => 95, 'price' => null, 'notes' => 'Anakan PE dari indukan Bintang Emas, pertumbuhan sangat baik.'],
            ['tag' => 'KB-100', 'type' => 'pembelian', 'days_ago' => 240, 'price' => 3800000, 'notes' => 'Maskot Pigmi untuk program edukasi kunjungan anak sekolah di Goate Farm.'],
        ];

        foreach ($samples as $item) {
            $kambing = Kambing::where('tag_number', $item['tag'])->first();
            if (! $kambing) {
                continue;
            }

            MutasiTernak::create([
                'kambing_id' => $kambing->id,
                'event_type' => $item['type'],
                'event_date' => Carbon::now()->subDays($item['days_ago'])->toDateString(),
                'price' => $item['price'],
                'notes' => $item['notes'],
            ]);
        }
    }

    private function seedRekapSusu(): void
    {
        if (RekapSusu::count() > 0) {
            return;
        }

        // Histori 14 hari terakhir (~35 Liter/hari) dengan siklus stok pakan 15 karung/minggu
        $history = [
            ['days_ago' => 13, 'morning' => 19.80, 'afternoon' => 15.10, 'bags' => 15, 'diag' => null],
            ['days_ago' => 12, 'morning' => 20.10, 'afternoon' => 15.40, 'bags' => 13, 'diag' => null],
            ['days_ago' => 11, 'morning' => 19.60, 'afternoon' => 14.90, 'bags' => 11, 'diag' => null],
            ['days_ago' => 10, 'morning' => 20.50, 'afternoon' => 15.20, 'bags' => 9, 'diag' => null],
            ['days_ago' => 9,  'morning' => 19.90, 'afternoon' => 15.00, 'bags' => 7, 'diag' => null],
            ['days_ago' => 8,  'morning' => 20.20, 'afternoon' => 15.30, 'bags' => 5, 'diag' => null],
            ['days_ago' => 7,  'morning' => 19.40, 'afternoon' => 14.80, 'bags' => 3, 'diag' => null],
            ['days_ago' => 6,  'morning' => 20.60, 'afternoon' => 15.60, 'bags' => 15, 'diag' => null],
            ['days_ago' => 5,  'morning' => 20.30, 'afternoon' => 15.10, 'bags' => 13, 'diag' => null],
            ['days_ago' => 4,  'morning' => 19.90, 'afternoon' => 15.20, 'bags' => 10, 'diag' => null],
            ['days_ago' => 3,  'morning' => 20.40, 'afternoon' => 15.30, 'bags' => 8, 'diag' => null],
            ['days_ago' => 2,  'morning' => 19.70, 'afternoon' => 14.90, 'bags' => 6, 'diag' => null],
            ['days_ago' => 1,  'morning' => 20.10, 'afternoon' => 15.00, 'bags' => 4, 'diag' => null],
            ['days_ago' => 0,  'morning' => 20.40, 'afternoon' => 15.10, 'bags' => 2, 'diag' => null],
        ];

        foreach ($history as $row) {
            RekapSusu::create([
                'record_date' => Carbon::now()->subDays($row['days_ago'])->toDateString(),
                'session_morning' => $row['morning'],
                'session_afternoon' => $row['afternoon'],
                'ampas_tahu_bags' => $row['bags'],
                'gemini_diagnosis' => $row['diag'],
            ]);
        }
    }

    private function seedRekamMedis(): void
    {
        if (RekamMedis::count() > 0) {
            return;
        }

        $cases = [
            [
                'tag' => 'KB-018',
                'category' => 'kembung',
                'symptoms' => 'Perut sisi kiri membesar kencang, napas cepat, nafsu makan menurun pasca konsumsi hijauan basah.',
                'treatment' => 'Tindakan darurat pemasangan selang uap lambung, pemberian minyak nabati hangat, dan pemijatan rumen.',
                'dosage' => 'Bloat-X Oral 25 ml + Vitamin B-Kompleks 3 ml IM',
                'quarantined' => true,
                'status' => 'dalam_perawatan',
                'days_ago' => 1,
            ],
            [
                'tag' => 'KB-055',
                'category' => 'mastitis',
                'symptoms' => 'Ambing kanan terasa hangat, bengkak ringan, dan hasil perahan menunjukkan gumpalan halus.',
                'treatment' => 'Kompres air hangat 3x sehari, pemerahan tuntas terpisah, dan sanitasi puting dengan larutan antiseptik.',
                'dosage' => 'Intramammary Antibiotic Tube 1x/hari selama 3 hari',
                'quarantined' => true,
                'status' => 'dalam_perawatan',
                'days_ago' => 0,
            ],
            [
                'tag' => 'KB-077',
                'category' => 'lainnya',
                'symptoms' => 'Luka gores ringan pada kuku kaki belakang akibat celah lantai panggung.',
                'treatment' => 'Pembersihan luka dengan NaCl fisiologis, semprot antiseptik, dan perbaikan bilah kandang.',
                'dosage' => 'Spray Povidone Iodine 2x/hari',
                'quarantined' => false,
                'status' => 'sembuh',
                'days_ago' => 9,
            ],
            [
                'tag' => 'KB-012',
                'category' => 'kembung',
                'symptoms' => 'Kembung ringan sore hari setelah perubahan rasio konsentrat.',
                'treatment' => 'Pemberian larutan anti-bloat dan observasi 12 jam di kandang terpisah.',
                'dosage' => 'Tympanol 20 ml oral',
                'quarantined' => false,
                'status' => 'sembuh',
                'days_ago' => 14,
            ],
        ];

        foreach ($cases as $case) {
            $kambing = Kambing::where('tag_number', $case['tag'])->first();
            if (! $kambing) {
                continue;
            }

            RekamMedis::create([
                'kambing_id' => $kambing->id,
                'diagnosis_category' => $case['category'],
                'clinical_symptoms' => $case['symptoms'],
                'treatment_notes' => $case['treatment'],
                'medicine_dosage' => $case['dosage'],
                'photo_path' => null,
                'is_quarantined' => $case['quarantined'],
                'healing_status' => $case['status'],
                'record_date' => Carbon::now()->subDays($case['days_ago'])->toDateString(),
            ]);
        }
    }

    private function seedJadwalRutin(): void
    {
        if (JadwalRutin::count() > 0) {
            return;
        }

        $today = Carbon::now()->toDateString();
        $tomorrow = Carbon::now()->addDay()->toDateString();
        $nextWeek = Carbon::now()->addDays(4)->toDateString();

        $schedules = [
            [
                'activity_name' => 'Perah Susu Sesi Pagi (10:00 WIB) & Sanitasi Ambing',
                'target_date' => $today,
                'recurrence' => 'harian',
                'is_completed' => true,
                'notes' => 'Target minimal 20 Liter untuk menjaga kuota harian 35 L.',
            ],
            [
                'activity_name' => 'Pengecekan Stok Karung Ampas Tahu & Pemberian Pakan Sore',
                'target_date' => $today,
                'recurrence' => 'harian',
                'is_completed' => false,
                'notes' => 'Batas aman minimal 3 karung; koordinasi pabrik tahu Cirebon bila kritis.',
            ],
            [
                'activity_name' => 'Semprot Disinfektan Lantai Panggung & Selokan Kandang',
                'target_date' => $today,
                'recurrence' => 'mingguan',
                'is_completed' => false,
                'notes' => 'Jadwal sanitasi 2-3x per minggu di blok Saanen & Sapera.',
            ],
            [
                'activity_name' => 'Mandi Koloni & Pemeriksaan Kebersihan Bulu Kambing Perah',
                'target_date' => $tomorrow,
                'recurrence' => 'mingguan',
                'is_completed' => false,
                'notes' => 'Prioritaskan blok laktasi aktif dan kandang karantina.',
            ],
            [
                'activity_name' => 'Potong Kuku & Cukur Bulu Rutin Indukan Bintang Emas',
                'target_date' => $nextWeek,
                'recurrence' => 'bulanan',
                'is_completed' => false,
                'notes' => 'Pastikan 12 indukan unggul tercatat rapi setelah perawatan.',
            ],
        ];

        foreach ($schedules as $schedule) {
            JadwalRutin::create($schedule);
        }
    }
}
