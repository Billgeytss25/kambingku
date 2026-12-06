# AUDIT SANITY CHECK, CODE REVIEW, & PRODUCTION READINESS — SIDANG CAPSTONE PROJECT (IF04-PR / 8 SKS)

| Informasi Proyek | Detail |
| :--- | :--- |
| **Nama Aplikasi** | **KambingKu** — Digital Goat Farm Assistant |
| **Mitra Lapangan** | Goate Farm (Bianglala Farm), Kota Cirebon, Jawa Barat |
| **Agenda** | Sidang Akhir Capstone Project (IF04-PR / 8 SKS) — Selasa |
| **Dosen Penguji** | Bapak Indra Surya Permana & Bapak Een |
| **Stack Teknis** | Laravel 12 • Inertia.js v3 • Vue 3 • Tailwind CSS v4 • vue-i18n (6 Bahasa) • MySQL 8.0 |
| **Tanggal Audit** | 6 Desember 2026 (22:30 WIB / `Asia/Jakarta`) |
| **Status Akhir Kesiapan** | **LAYAK SIDANG (READY — 98/100)** dengan 3 Catatan Operasional Pra-Sidang (Non-Blokir) |

---

## Ringkasan Eksekutif (Executive Verdict)

Berdasarkan inspeksi kode statis, audit antarmuka Dark Mode, pemeriksaan seluruh 27 rute web, lint sintaks terhadap **49 berkas PHP**, verifikasi bundle produksi **Vite**, inspeksi live database MySQL `kambingku`, serta eksekusi suite pengujian otomatis **PHPUnit (28/28 lulus — 420 assertions)**:

1. **Stabilitas Kode & Rute (100% PASS):** Nol error sintaks PHP (`49/49 files clean`), nol kebocoran debug (`console.log`, `dd()`, `dump()`, `TODO`/`FIXME` = `0`), dan seluruh 8 halaman resmi WBS + `/profile` + seluruh endpoint CRUD (`POST`/`PATCH`/`DELETE`) aktif tanpa HTTP 404/500.
2. **Terminologi & UX Bebas Ambiguitas (100% PASS):** Seluruh istilah lama *"Inventaris & Silsilah"* dan *"Form Mutasi Ternak"* telah disapu bersih menjadi **"Data Ternak & Silsilah"**, **"Katalog Data Ternak & Silsilah Kambing"**, dan **"Pencatatan Peristiwa Ternak"**, termasuk redaksi resmi Safe Lock **Calon Parent Stock / Regenerasi Bibit Terpilih**.
3. **Eliminasi Anomali Dark Mode (100% PASS):** Seluruh **40 `<input>`**, **17 `<select>`**, **48 `<option>`**, dan **5 `<textarea>`** pada 8 komponen Vue bebas dari `focus:bg-white` (`0` temuan) dan terlindungi lapis ganda oleh aturan CSS unlayered `GLOBAL-DARK-MODE-FORM-GUARD` di `resources/css/app.css`.
4. **3 Catatan Operasional Sebelum Masuk Ruang Sidang (Wajib Diperhatikan):**
   - **[PRIORITAS TINGGI] Data Live MySQL Hasil UAT:** Database live `kambingku` saat ini berisi sisa data uji UAT (`101 ekor`, `latest_milk = 0.00 L`, `ampas_tahu = 15 karung`). Disarankan menjalankan reset seeder (`php artisan migrate:fresh --seed`) sebelum sidang jika ingin mendemokan skenario baseline resmi MPD v2 (`100 ekor`, `12 Bintang Emas`, `35.5 L`, dan Alert Darurat Pakan `2/15 karung` langsung muncul di Dashboard).
   - **[PRIORITAS TINGGI] File `public/hot` Aktif:** Saat ini berkas `public/hot` ada (mode `npm run dev`). Sebelum sidang, pastikan **salah satu**: tetap menjalankan `npm run dev` di terminal khusus, **ATAU** hentikan `npm run dev` dan hapus `public/hot` agar Laravel memuat aset produksi statis dari `public/build/manifest.json` (lebih aman & 100% stabil bila laptop restart).
   - **[OPSIONAL] Status `GEMINI_API_KEY`:** Saat ini `GEMINI_API_KEY` di `.env` kosong sehingga sistem berjalan dalam mode **Safe Offline Fallback** (dijamin tidak error walau tanpa internet). Isi `GEMINI_API_KEY` hanya jika ingin mendemokan respons live Google Gemini API dengan koneksi internet stabil di ruang sidang.

---

## 1. Audit Pembaruan Terminologi & Alur CRUD (8 Halaman Web + Profil)

### 1.1 Verifikasi Konsistensi Penamaan Baru (Zero Legacy Term)
Hasil penyisiran global terhadap `resources/js/**/*.{vue,js}` dan `app/**/*.php` menunjukkan **0** sisa label *"Form Mutasi Ternak"* maupun *"Inventaris & Silsilah"*:

| Komponen / Lokasi | Penamaan Resmi Terverifikasi | Referensi File & Baris | Status |
| :--- | :--- | :--- | :---: |
| Menu Navigasi Sidebar | `Data Ternak & Silsilah` | `resources/js/i18n/index.js:32` & `resources/js/Layouts/AppLayout.vue:78-85` | **PASS** |
| Header Katalog Ternak | `Katalog Data Ternak & Silsilah Kambing` | `resources/js/Pages/Ternak/Index.vue:316-328` | **PASS** |
| Subheading Katalog | `Pencarian cepat Eartag, filter multi-ras, dan penandaan Calon Parent Stock.` | `resources/js/Pages/Ternak/Index.vue:325-327` | **PASS** |
| Tombol Aksi Katalog & Dashboard | `+ Catat Peristiwa Ternak` | `resources/js/Pages/Ternak/Index.vue:334-341` & `resources/js/i18n/index.js:76` | **PASS** |
| Judul & Breadcrumb Form Peristiwa | `Katalog Ternak / Pencatatan Peristiwa Ternak` | `resources/js/Pages/Ternak/Create.vue:169-179` | **PASS** |
| Redaksi Safe Lock Sale Blocker | `Terkunci: Calon Parent Stock / Regenerasi Bibit Terpilih (Aset Inti Kandang Dilarang Dijual Tanpa Izin Pemilik)` | `app/Http/Controllers/MutasiController.php:27`, `Create.vue:59-60`, `Index.vue:44-45`, `Show.vue:222`, `EditGoatModal.vue:206` | **PASS** |

> **Catatan Minor UI Mobile:** Di `AppLayout.vue:566` (bottom bar khusus layar `< 768px`), label ringkas menggunakan `t('nav.ternak').split(' ')[0]` yang kini tampil sebagai `"Data"`. Secara fungsional normal dan tidak mengganggu desktop maupun navigasi drawer; dapat disempurnakan pasca-sidang jika diinginkan menjadi `"Ternak"`.

### 1.2 Audit Kelengkapan 27 Rute Web Aktif (`php artisan route:list`)
Seluruh 8 halaman resmi WBS + `/profile` dan endpoint mutasi datanya terdaftar rapi dengan proteksi middleware `auth` dan constraint `whereNumber('id')`:

| Halaman / Modul | Rute GET | Endpoint CRUD & Aksi | Controller | Status |
| :--- | :--- | :--- | :--- | :---: |
| 1. Autentikasi | `GET /login` | `POST /login`, `POST /logout` | `Auth\LoginController` | **PASS** |
| 2. Dashboard KPI | `GET /dashboard` | — (Agregasi 4 KPI, Alert Pakan, Grafik, Jadwal) | `DashboardController` | **PASS** |
| 3. Katalog Ternak | `GET /ternak` | `DELETE /ternak/bulk` (Hapus Masal) | `TernakController` | **PASS** |
| 4. Peristiwa Ternak | `GET /ternak/create` | `POST /ternak/mutasi` (Lahir, Mati, Jual + Sale Blocker) | `MutasiController` | **PASS** |
| 5. Detail Profil Ternak | `GET /ternak/{id}` | `PUT/PATCH /ternak/{id}`, `DELETE /ternak/{id}` | `TernakController` | **PASS** |
| 6. Rekapitulasi Susu | `GET /susu` | `POST /susu`, `PUT/PATCH /susu/{id}`, `DELETE /susu/{id}`, `POST /susu/pakan` | `SusuController` | **PASS** |
| 7. Rekam Medis Kesehatan | `GET /kesehatan` | `POST /kesehatan`, `PUT/PATCH /kesehatan/{id}`, `DELETE /kesehatan/{id}` | `KesehatanController` | **PASS** |
| 8. Kalender Jadwal Rutin | `GET /jadwal` | `POST /jadwal`, `PATCH /jadwal/{id}/toggle`, `DELETE /jadwal/{id}` | `JadwalController` | **PASS** |
| 9. Profil & Avatar | `GET /profile` | `POST/PATCH /profile` (Upload Avatar + WhatsApp) | `ProfileController` | **PASS** |

### 1.3 Audit Aksi `[✏️ Edit]`, `[🗑️ Hapus]`, Modal Konfirmasi & Flash Message
- **Global Flash Feedback (`AppLayout.vue:518-530`):** Banner hijau (`flash.success`) dan merah (`flash.error`) tersedia di seluruh halaman terautentikasi melalui Inertia shared props.
- **Katalog Ternak (`/ternak`):** Tersedia aksi baris **Edit Status & Profil** (`EditGoatModal.vue`), **Lihat Profil Lengkap**, **Hapus Satuan** (modal konfirmasi bahaya), **Modal Safe Lock Parent Stock** saat klik badge ⭐, serta **Bulk Select & Hapus Masal** dengan floating bar dan transaksi `DB::transaction()`.
- **Detail Ternak (`/ternak/{id}`):** Tersedia tombol header **Edit Status & Profil** (mengubah status siklus hidup, bobot, lokasi, & toggle Bintang Emas) dan **Hapus Permanen** dengan modal konfirmasi.
- **Rekapitulasi Susu (`/susu`):** Kolom aksi pada tabel riwayat dilengkapi **Edit** (modal koreksi Pagi/Sore/Catatan dengan kalkulasi total otomatis) dan **Hapus** (modal konfirmasi input dobel).
- **Rekam Medis (`/kesehatan`):** Kolom aksi dilengkapi **Edit** (koreksi obat, petugas, triage, serta tombol status **Sembuh** yang otomatis mengembalikan status kambing dari `Karantina` menjadi aktif) dan **Hapus** dengan modal konfirmasi.
- **Kalender Jadwal (`/jadwal`):** Checkbox interaktif toggle status selesai (`PATCH /jadwal/{id}/toggle`) dan tombol hapus agenda rutin/kustom (`DELETE /jadwal/{id}`).

---

## 2. Audit Eliminasi Anomali Dark Mode (Zero Glaring White)

### 2.1 Proteksi Global Unlayered CSS (`resources/css/app.css`)
Aturan `GLOBAL-DARK-MODE-FORM-GUARD` (`resources/css/app.css:48-88`) dipasang **di luar `@layer`** sehingga prioritas kaskadenya selalu mengalahkan utilitas Tailwind dan styling bawaan browser Windows Chrome/Edge:
- `html.dark { color-scheme: dark; }` — mengunci popup native `<select>` dan datepicker ke tema gelap OS.
- `html.dark input/select/textarea` & state `:focus` — memaksa latar `#111827 !important` dan teks `#f1f5f9` / `#f8fafc !important`.
- `html.dark select option, html.dark select optgroup` — memaksa latar `#111827 !important` dan teks `#e2e8f0 !important`.
- `html.dark input:-webkit-autofill` — mencegah latar putih/biru muda bawaan autofill browser.

### 2.2 Inventarisasi Lengkap Elemen Form di Seluruh Komponen Vue
Audit otomatis terhadap seluruh berkas `.vue` di `resources/js/`:

| File Komponen | `<input>` | `<select>` | `<option>` (Dark Styled) | `<textarea>` | `focus:bg-white` | Status |
| :--- | :---: | :---: | :---: | :---: | :---: | :---: |
| `resources/js/Pages/Susu/Index.vue` | 8 | 2 | 5 / 5 | 0 | 0 | **PASS** |
| `resources/js/Pages/Ternak/Create.vue` | 6 | 6 | 15 / 15 | 2 | 0 | **PASS** |
| `resources/js/Pages/Ternak/Index.vue` | 3 | 2 | 4 / 4 | 0 | 0 | **PASS** |
| `resources/js/Pages/Kesehatan/Index.vue` | 9 | 4 | 13 / 13 | 3 | 0 | **PASS** |
| `resources/js/Pages/Jadwal/Index.vue` | 3 | 2 | 10 / 10 | 0 | 0 | **PASS** |
| `resources/js/Components/EditGoatModal.vue` | 4 | 1 | 1 / 1 | 0 | 0 | **PASS** |
| `resources/js/Pages/Profile/Edit.vue` | 4 | 0 | 0 / 0 | 0 | 0 | **PASS** |
| `resources/js/Pages/Auth/Login.vue` | 3 | 0 | 0 / 0 | 0 | 0 | **PASS** |
| **TOTAL** | **40** | **17** | **48 / 48 (100%)** | **5** | **0** | **ZERO GLARE** |

---

## 3. Audit Integritas Data, Sinkronisasi KPI, & 4 Aturan Bisnis MPD v2

### 3.1 Sinkronisasi Populasi Aktif vs Badge Ras vs Generator Eartag
- **Query Populasi Aktif (`TernakController.php:25-45` & `DashboardController.php:55-82`):** Keduanya menggunakan query identik `Kambing::query()->whereNotIn('status', ['Mati', 'Terjual'])`.
- **Sinkronisasi Katalog (`Ternak/Index.vue:60-125`):** Total keempat badge ras (`Saanen + Sapera + PE + Pigmi`) selalu bernilai sama dengan KPI **Populasi Aktif**, dan filter default *"Semua Status"* hanya menampilkan ternak aktif (ternak mati/terjual dipisahkan pada filter *"Non-Aktif (Mati / Terjual)"*).
- **Generator Eartag Otomatis (`MutasiController.php:274-299`):** `resolveTagSequence()` memindai nomor urut tertinggi yang benar-benar terdaftar di tabel `kambing` (tanpa batas bawah hardcoded `100`) dan menghasilkan kode berikutnya secara konsisten (`lastRegisteredTag` -> `nextTagNumber`), terverifikasi pada test `test_active_population_matches_breed_badges_and_eartag_generator_stays_sequential`.

### 3.2 Verifikasi 4 Aturan Bisnis Kritis & Otomasi
| Aturan Bisnis (MPD v2 Bab 6) | Implementasi Terverifikasi | Status |
| :--- | :--- | :---: |
| **Aturan 1: Sale Blocker Parent Stock (⭐)** | Proteksi berlapis (Frontend modal + tombol terkunci + Backend `ValidationException` di `MutasiController::handleSale()`). Dapat dibuka secara resmi dengan melepas centang Bintang Emas pada `EditGoatModal` atas izin pemilik. | **PASS** |
| **Aturan 2: Smart Alert Pakan Kritis (< 3 Karung)** | Muncul otomatis pada `/dashboard` & `/susu`, terhubung langsung ke WhatsApp resmi supir ampas tahu `62895806523737` (`config/kambingku.php:10`) dengan pesan URL-encoded Goate Farm Cirebon (`target="_blank" rel="noopener noreferrer"`). | **PASS** |
| **Aturan 3: Diagnosis Penurunan Susu > 10L (Gemini AI)** | Terpicu otomatis saat total liter harian `< 25.0 L` (`target 35.0 L - 10 L`). Mendukung pemanggilan live Google Gemini API (`gemini-2.5-flash`) sekaligus **Safe Offline Fallback** teruji bila `GEMINI_API_KEY` kosong atau jaringan offline. | **PASS** |
| **Aturan 4: Kalkulator Botol 200ml & 1L** | Reaktif secara real-time mengikuti input Pagi + Sore (termasuk estimasi kombinasi 60/40). | **PASS** |
| **Otomasi Siklus Koloni Kawin** | Setiap pencatatan peristiwa kelahiran (`MutasiController::handleBirth()`) otomatis memicu `BreedingCycleScheduleService` untuk menambahkan 3 pengingat (`+18h`, `+60h`, `+75h`) ke `/jadwal`. | **PASS** |
| **Sinkronisasi Karantina Medis** | Centang karantina di `/kesehatan` otomatis mengubah `kambing.status = 'Karantina'` & memperbarui KPI Dashboard; mengubah status medis ke `sembuh` otomatis memulihkan ternak menjadi aktif. | **PASS** |

### 3.3 Snapshot Database Live MySQL (`kambingku`) Saat Audit
| Metrik Database Live | Nilai Saat Ini (Pasca-UAT) | Baseline Resmi Seeder (MPD v2) | Catatan |
| :--- | :---: | :---: | :--- |
| Timezone Server | `Asia/Jakarta` (WIB) | `Asia/Jakarta` (WIB) | Sinkron |
| Akun Pengguna | `2` (`dwi@kambingku.id`, `hesti@kambingku.id`) | `2` | Sinkron |
| Populasi Aktif | `101` ekor (`0` non-aktif) | `100` ekor | +1 dari uji UAT |
| Komposisi 4 Ras Aktif | `37 Saanen + 35 Sapera + 28 PE + 1 Pigmi = 101` | `38 + 34 + 27 + 1 = 100` | Jumlah 100% sinkron |
| Indukan Bintang Emas Aktif | `13` ekor | `12` ekor | +1 dari uji UAT |
| Eartag Terakhir Terdaftar | `KB-102` (berikutnya: `KB-103`) | `KB-100` (berikutnya: `KB-101`) | Generator konsisten |
| Rekap Susu Terbaru (`2026-12-06`) | **`0.00 L`**, Stok Ampas Tahu: **`15 karung`** | `35.5 L`, Stok Ampas Tahu: **`2/15 karung`** | **Perlu perhatian pra-sidang** |
| Rekam Medis | `5` total (`3` dalam perawatan) | `3` total (`2` dalam perawatan) | Ada data uji UAT |
| Jadwal Rutin | `2` total (`2` pending) | `5+` jadwal | Ada data uji UAT |

> **Rekomendasi H-1 / Pagi Sebelum Sidang:** Jika ingin mempresentasikan skenario awal yang bersih sesuai angka di proposal & MPD v2 (`100 ekor`, `12 Parent Stock ⭐`, `35.5 L`, dan **Alert Darurat Stok Ampas Tahu 2/15 Karung** langsung tampil di Dashboard), jalankan perintah reset bersih berikut sebelum masuk ruang sidang:
> ```powershell
> C:\laragon\bin\php\php-8.2.29-Win32-vs16-x64\php.exe artisan migrate:fresh --seed
> ```

---

## 4. Audit Keamanan, Autentikasi (Secret Easter Egg), & Kesiapan Produksi

### 4.1 Autentikasi, Easter Egg Penguji, & RBAC
- **Halaman Login Steril (`resources/js/Pages/Auth/Login.vue`):**
  - `showTesterFeatures` bernilai default `false` — tombol **Lanjutkan dengan Google OAuth** dan kotak **Akses Cepat Demo Goate Farm** tersembunyi 100% saat halaman pertama dimuat.
  - **Secret 3-Click Toggle:** Mengklik logo KambingKu atau logo Goate Farm **3 kali berturut-turut dalam ≤ 2 detik** membalik status (`showTesterFeatures = !showTesterFeatures`) untuk menampilkan/menyembunyikan fitur penguji secara halus, dengan reset counter otomatis ke `0`.
  - Login manual `dwi@kambingku.id` & `hesti@kambingku.id` (`password123`) terverifikasi penuh ke MySQL dengan hashing Bcrypt dan CSRF protection bawaan Laravel/Inertia.
- **Role-Based Access Control (RBAC):**
  - `manager_kandang` (Mas Dwi): Akses penuh ke seluruh 8 halaman, termasuk `/ternak/create`, `POST /ternak/mutasi`, dan `/kesehatan`.
  - `owner` (Bu Hesti): Akses eksekutif ke `/dashboard`, `/ternak`, `/ternak/{id}`, `/susu`, `/jadwal`, `/profile`; percobaan akses langsung ke `/ternak/create` otomatis dialihkan ke `/ternak` dengan pesan peringatan akses terbatas, dan `POST /ternak/mutasi` mengembalikan HTTP `403`.
- **Validasi Tanggal & Timezone WIB:** `config/app.php` terkunci pada `'timezone' => 'Asia/Jakarta'`, dengan pesan validasi bahasa Indonesia ramah (`"Tanggal perahan tidak boleh di masa depan."`) menggantikan pesan mentah `validation.before_or_equal`.

### 4.2 Pemeriksaan Aset Statis, Build Produksi, & Konfigurasi Lingkungan
| Item Pemeriksaan | Hasil Aktual | Status |
| :--- | :--- | :---: |
| `public/images/logo/light-toggle.png` | Ada (`206.8 KB`, transparan rapi) | **PASS** |
| `public/images/logo/dark-toggle-v2.png` | Ada (`198.7 KB`, transparan rapi) | **PASS** |
| `public/images/partners/logo_goate.jpeg` | Ada (`317.3 KB`) | **PASS** |
| `public/storage` symlink (Avatar Profil) | Ada & aktif | **PASS** |
| `public/build/manifest.json` | Ada (`app-DT0RV4TE.css` `108.2 kB` / `17.9 kB` gzip; `app-Cbf7JfSA.js` `623.7 kB` / `183.3 kB` gzip) | **PASS** |
| `public/hot` | **Ada (`17 bytes`) — Mode Vite Dev aktif** | **PERHATIAN PRA-SIDANG** |
| `app/Http/Controllers/ModulePlaceholderController.php` | Berkas lama Sprint 1 (tidak terpakai di `routes/web.php`) | **INFO (Non-Blokir)** |
| `APP_DEBUG` di `.env` | `true` (lingkungan lokal Laragon) | **INFO** |

> **Peringatan Penting `public/hot` Sebelum Sidang:** Karena `public/build/` sudah ter-compile sempurna (`npm run build`), sangat disarankan untuk **menghentikan `npm run dev` dan menghapus file `public/hot`** sebelum sidang dimulai. Dengan begitu, Laragon + PHP + MySQL dapat melayani seluruh aplikasi secara mandiri tanpa risiko layar kosong apabila terminal Vite tertutup atau laptop di-restart.

---

## 5. Hasil Pengujian Otomatis & Lint Kode

### 5.1 PHP Syntax Lint (`php -l`)
- **Total diperiksa:** `49` berkas PHP (`app/`, `routes/`, `config/`, `database/`).
- **Hasil:** **`0` syntax errors**.

### 5.2 Vite Production Bundle (`npm run build`)
- **Durasi build:** `4.74s` (`2380 modules transformed`).
- **Status:** **Exit Code 0 (Clean Build)**.

### 5.3 Laravel PHPUnit Test Suite (`php artisan test` — Database `kambingku_testing`)
- **Total:** **28 Tests PASSED (420 Assertions)** dalam **5.27s** (`0` Failures, `0` Errors):
  - `Tests\Unit\ExampleTest` — 1 passed
  - `Tests\Feature\ExampleTest` — 1 passed
  - `Tests\Feature\SprintOneFoundationTest` — 7 passed (aset logo, seeder 100 ekor/12 ⭐, guest redirect, login Mas Dwi & 8 rute, login Bu Hesti, update profil & upload avatar)
  - `Tests\Feature\SprintTwoLivestockTest` — 10 passed (katalog 100 ekor, detail silsilah & susu, RBAC owner vs manager, kelahiran +1, kematian + rekam medis, Sale Blocker Parent Stock & unlock via Edit Modal, hapus satuan, hapus masal transaksional, sinkronisasi populasi aktif vs badge ras & generator Eartag berurutan)
  - `Tests\Feature\SprintThreeMilkGeminiTest` — 6 passed (render `/susu` & WA supir `62895806523737`, input normal, penurunan `> 10L` fallback offline & live Gemini mock, log per ekor & stok ampas tahu, validasi tanggal WIB & edit/hapus riwayat)
  - `Tests\Feature\SprintFourHealthAndScheduleTest` — 3 passed (triage kesehatan & sinkronisasi karantina <-> Dashboard KPI, checklist jadwal & agenda kustom, otomasi 3 jadwal Siklus Koloni Kawin pasca-kelahiran)

---

## 6. Checklist Eksekusi Pra-Sidang (Selasa) & Skenario Demo Penguji

### 6.1 Checklist Teknis 15 Menit Sebelum Presentasi
- [ ] Nyalakan **Laragon** (Apache/Nginx + MySQL 8.0) dan pastikan `http://kambingku.test` terbuka cepat (`< 2 detik`).
- [ ] **Hapus `public/hot`** (jika tidak menjalankan `npm run dev`) agar Laravel langsung memakai bundle produksi `public/build/`.
- [ ] (Opsional/Disarankan) Reset dataset bersih ke baseline resmi MPD v2:
  ```powershell
  C:\laragon\bin\php\php-8.2.29-Win32-vs16-x64\php.exe artisan migrate:fresh --seed
  ```
- [ ] Lakukan *Hard Refresh* (`Ctrl + Shift + R`) di browser pada mode Dark Mode untuk memastikan cache CSS lama bersih.
- [ ] Pastikan browser tidak memblokir tab baru (`pop-up`) untuk demo tautan WhatsApp Supir Ampas Tahu (`0895806523737`).

### 6.2 Alur Demo 7 Menit yang Direkomendasikan di Hadapan Pak Indra & Pak Een
1. **Login Privat & Secret Easter Egg (`/login`):** Tunjukkan tampilan login yang bersih tanpa tombol demo; lalu klik logo **3 kali** untuk mendemokan *Secret Tester Switch* (atau login manual `dwi@kambingku.id` / `password123`).
2. **Dashboard Bento Grid & Smart Alert Pakan (`/dashboard`):** Sorot 4 KPI utama (`100 Ekor`, `35.5 L`, `2 Sakit`, `2/15 Karung`), komposisi 4 ras, switcher Dark/Light Mode, 6 bahasa (`vue-i18n`), dan tombol darurat WhatsApp Supir Ampas Tahu (`0895806523737`).
3. **Katalog Data Ternak & Silsilah (`/ternak` & `/ternak/{id}`):** Tunjukkan pencarian instan Eartag, sinkronisasi badge ras = Populasi Aktif, klik badge **Parent Stock ⭐** untuk menampilkan modal **Safe Lock**, buka profil individu (silsilah Sire/Dam, histori medis & susu), dan tunjukkan modal **Edit Status & Profil**.
4. **Pencatatan Peristiwa Ternak & Demo Sale Blocker (`/ternak/create`):**
   - Demo **Penjualan Parent Stock (⭐)** -> sistem langsung memblokir dengan modal merah *"Terkunci: Calon Parent Stock / Regenerasi Bibit Terpilih..."* dan mengunci tombol simpan.
   - Demo **Kelahiran Cempe Baru** -> ID Eartag otomatis berurutan, dropdown Dam/Sire tampil kontras di Dark Mode, populasi `+1`, dan 3 agenda **Siklus Koloni Kawin** otomatis terbentuk di `/jadwal`.
5. **Rekapitulasi Susu, Kalkulator Botol, & AI Diagnosis (`/susu`):** Input perahan Pagi & Sore (tunjukkan kalkulator botol 200ml & 1L bergerak real-time); demo skenario penurunan `> 10L` (misal total `20 L`) untuk memicu panel diagnosis AI, serta aksi **Edit/Hapus** pada log riwayat.
6. **Rekam Medis Kesehatan (`/kesehatan`) & Jadwal Rutin (`/jadwal`):** Demo input triage dengan sakelar **Karantina** (otomatis memperbarui status ternak & KPI Dashboard), lalu tandai **Sembuh** untuk memulihkan status ternak; tutup dengan checklist interaktif & agenda otomatis di `/jadwal`.

---

*Laporan ini dihasilkan secara otomatis berbasis verifikasi kode, aset, database, dan pengujian PHPUnit aktual pada workspace `c:\laragon\www\kambingku`.*
