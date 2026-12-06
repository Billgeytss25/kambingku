<?php

/**
 * [PAGE-DESCRIPTION] Service Integrasi Google Gemini API (Bab 6.0 Aturan 3 MPD v2): menganalisis anjloknya produksi susu harian (> 10 Liter / > 20% dari target 35L atau rata-rata 7 hari) dengan fallback analisis taktis aman agar tidak pernah error 500.
 * [CTRL+F ANCHOR] SERVICE-GEMINI-MILK-DIAGNOSIS
 * [IMAGE-PLACEHOLDER] Hasil diagnosis ditampilkan pada kotak Bento khusus Gemini AI di halaman /susu.
 */

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

class GeminiMilkDiagnosisService
{
    public function shouldTrigger(float $totalLiters, float $sevenDayAvg, float $targetLiters = 35.0): bool
    {
        // Trigger 1: Anjlok >= 10 Liter dari target normal 35L (<= 25.0 L)
        if (($targetLiters - $totalLiters) >= 10.0) {
            return true;
        }

        // Trigger 2: Anjlok > 10 Liter atau > 20% dibanding rata-rata 7 hari sebelumnya
        if ($sevenDayAvg > 0) {
            $dropFromAvg = $sevenDayAvg - $totalLiters;
            if ($dropFromAvg >= 10.0 || ($dropFromAvg / $sevenDayAvg) > 0.20) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param array{
     *   record_date: string,
     *   session_morning: float,
     *   session_afternoon: float,
     *   total_liters: float,
     *   target_liters: float,
     *   seven_day_avg: float,
     *   ampas_tahu_bags: int,
     *   active_mastitis_count: int,
     *   active_sick_count: int,
     *   weather_condition: ?string,
     *   feed_notes: ?string
     * } $context
     * @return array{diagnosis: string, source: string}
     */
    public function analyzeDrop(array $context): array
    {
        $apiKey = trim((string) config('kambingku.gemini_api_key', ''));
        $model = trim((string) config('kambingku.gemini_model', 'gemini-2.5-flash'));

        if ($apiKey !== '') {
            try {
                $prompt = $this->buildPrompt($context);
                $endpoint = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key={$apiKey}";

                $response = Http::timeout(12)
                    ->acceptJson()
                    ->post($endpoint, [
                        'contents' => [
                            [
                                'parts' => [
                                    ['text' => $prompt],
                                ],
                            ],
                        ],
                        'generationConfig' => [
                            'temperature' => 0.4,
                            'maxOutputTokens' => 450,
                        ],
                    ]);

                if ($response->successful()) {
                    $text = trim((string) data_get($response->json(), 'candidates.0.content.parts.0.text', ''));
                    if ($text !== '') {
                        return [
                            'diagnosis' => $text,
                            'source' => 'gemini_api',
                        ];
                    }
                }

                Log::warning('Gemini API non-success response, falling back to tactical analysis.', [
                    'status' => $response->status(),
                ]);
            } catch (Throwable $e) {
                Log::warning('Gemini API request failed, using safe fallback diagnosis.', [
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return [
            'diagnosis' => $this->buildFallbackDiagnosis($context),
            'source' => 'fallback_smart',
        ];
    }

    /**
     * @param array<string, mixed> $context
     */
    private function buildPrompt(array $context): string
    {
        $total = number_format((float) $context['total_liters'], 1);
        $morning = number_format((float) $context['session_morning'], 1);
        $afternoon = number_format((float) $context['session_afternoon'], 1);
        $target = number_format((float) $context['target_liters'], 1);
        $avg = number_format((float) $context['seven_day_avg'], 1);
        $bags = (int) $context['ampas_tahu_bags'];
        $mastitis = (int) $context['active_mastitis_count'];
        $sick = (int) $context['active_sick_count'];
        $weather = $context['weather_condition'] ?: 'Tidak dicatat';
        $feedNotes = $context['feed_notes'] ?: 'Tidak ada catatan khusus';

        return <<<PROMPT
Kamu adalah Konsultan Nutrisi & Kesehatan Peternakan Kambing Perah untuk Goate Farm Cirebon (100 ekor: Saanen, Sapera, PE, Pigmi).
Produksi susu harian hari ini anjlok signifikan. Analisis ringkas penyebab utama dan berikan 3–4 rekomendasi taktis yang langsung bisa dieksekusi Mas Dwi (Manajer Kandang) hari ini.

Data Kandang ({$context['record_date']}):
- Produksi hari ini: {$total} Liter (Pagi 10:00: {$morning} L, Sore: {$afternoon} L)
- Target normal: {$target} Liter/hari | Rata-rata 7 hari terakhir: {$avg} Liter/hari
- Sisa stok ampas tahu: {$bags} karung (batas kritis < 3 karung dari standar 15 karung/minggu)
- Ternak karantina/sakit aktif: {$sick} ekor (indikasi mastitis aktif: {$mastitis} ekor)
- Kondisi cuaca Cirebon: {$weather}
- Catatan pakan/kandang: {$feedNotes}

Format jawaban dalam Bahasa Indonesia yang ringkas, padat, maksimal 4 poin aksi taktis tanpa basa-basi.
PROMPT;
    }

    /**
     * @param array<string, mixed> $context
     */
    private function buildFallbackDiagnosis(array $context): string
    {
        $total = (float) $context['total_liters'];
        $target = (float) $context['target_liters'];
        $drop = max(0, round($target - $total, 1));
        $bags = (int) $context['ampas_tahu_bags'];
        $mastitis = (int) $context['active_mastitis_count'];
        $weather = trim((string) ($context['weather_condition'] ?? ''));
        $feedNotes = trim((string) ($context['feed_notes'] ?? ''));

        $lines = [];
        $lines[] = "Terdeteksi penurunan produksi susu sebesar {$drop} Liter dari target normal {$target} L/hari (total hari ini: " . number_format($total, 1) . ' L).';

        if ($bags < 3) {
            $lines[] = "1. Prioritas Pakan Kritis: Sisa ampas tahu hanya {$bags} karung (< 3 karung). Segera hubungi supir pabrik tahu (0895806523737) untuk pengiriman kloter berikutnya dan pastikan rasio protein hijauan/konsentrat tidak berkurang.";
        } else {
            $lines[] = "1. Evaluasi Kualitas & Jadwal Pakan: Stok ampas tahu ({$bags} karung) mencukupi, namun cek kesegaran/fermentasi ampas tahu serta pastikan air minum bersih tersedia ad libitum sebelum sesi perah 10:00 dan 16:00.";
        }

        if ($mastitis > 0) {
            $lines[] = "2. Skrining Mastitis Subklinis: Terdapat {$mastitis} ekor terindikasi mastitis aktif. Lakukan uji CMT/cek kehangatan ambing pada blok Saanen & Sapera laktasi, pisahkan hasil perahan ternak suspek, dan lakukan dipping antiseptik pasca-perah.";
        } else {
            $lines[] = '2. Pemeriksaan Kesehatan Ambing & Rumen: Cek tanda awal mastitis subklinis atau kembung ringan pada indukan perah utama yang volumenya turun paling tajam.';
        }

        if ($weather !== '') {
            $lines[] = "3. Adaptasi Cuaca ({$weather}): Jaga ventilasi kandang panggung, berikan elektrolit/vitamin B-kompleks untuk meredam stres panas atau lembap, dan pertahankan jadwal perah konsisten.";
        } else {
            $lines[] = '3. Stabilisasi Stres & Hidrasi: Pastikan ventilasi kandang optimal, tambahkan mineral mix/vitamin penunjang laktasi, dan evaluasi ulang volume pada sesi perah besok pagi jam 10:00.';
        }

        if ($feedNotes !== '') {
            $lines[] = "4. Catatan Lapangan Dipertimbangkan: \"{$feedNotes}\" — pantau respons laktasi dalam 24–48 jam setelah penyesuaian ransum.";
        }

        $lines[] = '[Mode Analisis Taktis Offline — isi GEMINI_API_KEY di .env untuk respons langsung Google Gemini API]';

        return implode("\n", $lines);
    }
}
