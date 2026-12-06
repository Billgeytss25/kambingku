<?php

/**
 * [PAGE-DESCRIPTION] Controller kerangka rute Sprint 1 untuk 6 halaman lanjutan (Bab 5.0 MPD v2) agar seluruh navigasi 8 halaman aktif tanpa 404.
 * [CTRL+F ANCHOR] CONTROLLER-MODULE-PLACEHOLDER
 * [IMAGE-PLACEHOLDER] Menggunakan AppLayout dengan logo KambingKu & lencana Goate Farm (/images/partners/logo_goate.jpeg).
 */

namespace App\Http\Controllers;

use App\Models\Kambing;
use Inertia\Inertia;
use Inertia\Response;

class ModulePlaceholderController extends Controller
{
    public function ternak(): Response
    {
        return Inertia::render('ModulePlaceholder', [
            'moduleKey' => 'ternak',
            'routePath' => '/ternak',
            'accessNote' => 'Mas Dwi & Bu Hesti',
            'summary' => 'Katalog 100 ekor ternak berbasis ikon ras (38 Saanen, 34 Sapera, 27 PE, 1 Pigmi), filter ras, dan penanda Bintang Emas (12 indukan unggul).',
            'recordCount' => Kambing::count(),
        ]);
    }

    public function mutasiCreate(): Response
    {
        return Inertia::render('ModulePlaceholder', [
            'moduleKey' => 'mutasi',
            'routePath' => '/ternak/create',
            'accessNote' => 'Khusus Mas Dwi (Manajer Kandang)',
            'summary' => 'Form pencatatan mutasi ternak (kelahiran auto +1, kematian, pembelian, penjualan) dilengkapi proteksi Sale Blocker untuk indukan Bintang Emas.',
            'recordCount' => null,
        ]);
    }

    public function ternakDetail(int $id): Response
    {
        $kambing = Kambing::find($id);

        return Inertia::render('ModulePlaceholder', [
            'moduleKey' => 'detailTernak',
            'routePath' => '/ternak/' . $id,
            'accessNote' => 'Mas Dwi & Bu Hesti',
            'summary' => $kambing
                ? "Detail profil {$kambing->tag_number} ({$kambing->name} • Ras {$kambing->breed}): pohon silsilah ayah-ibu, histori perahan individu, dan rekam medis."
                : 'Halaman profil individu ternak: pohon silsilah ayah-ibu, grafik susu individu, dan riwayat medis.',
            'recordCount' => null,
        ]);
    }

    public function susu(): Response
    {
        return Inertia::render('ModulePlaceholder', [
            'moduleKey' => 'susu',
            'routePath' => '/susu',
            'accessNote' => 'Mas Dwi & Bu Hesti',
            'summary' => 'Input 2 sesi perah (10:00 & 16:00), kalkulator konversi botol 200 ml / 1 Liter, pemantauan stok ampas tahu, dan diagnosis otomatis Google Gemini API.',
            'recordCount' => null,
        ]);
    }

    public function kesehatan(): Response
    {
        return Inertia::render('ModulePlaceholder', [
            'moduleKey' => 'kesehatan',
            'routePath' => '/kesehatan',
            'accessNote' => 'Khusus Mas Dwi (Manajer Kandang)',
            'summary' => 'Rekam medis penyakit lapangan dengan preset darurat kembung/mastitis dan upload foto langsung dari kamera belakang HP.',
            'recordCount' => null,
        ]);
    }

    public function jadwal(): Response
    {
        return Inertia::render('ModulePlaceholder', [
            'moduleKey' => 'jadwal',
            'routePath' => '/jadwal',
            'accessNote' => 'Mas Dwi & Bu Hesti',
            'summary' => 'Kalender sanitasi kandang 2–3x/minggu, jadwal mandi koloni, potong kuku, dan cukur bulu.',
            'recordCount' => null,
        ]);
    }
}
