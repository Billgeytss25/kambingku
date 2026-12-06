# MASTER PROJECT DOCUMENT (MPD)
## Sistem Informasi & Pemantauan Peternakan Kambing Perah "KambingKu"
**Cetak Biru Arsitektur, Skema Database, Desain Antarmuka, dan Panduan Prompt Antigravity**
*Single Source of Truth (SSOT) untuk Pengembangan Perangkat Lunak Mandiri (8 SKS)*

---

## 1.0 Ringkasan Eksekutif & Identitas Proyek
- **Nama Produk Perangkat Lunak:** **KambingKu**
- **Subheading / Tagline Resmi:** **Digital Goat Farm Assistant**
- **Studi Kasus / Mitra Lapangan:** Goate Farm (Bianglala Farm), Kota Cirebon, Jawa Barat
- **Target Pengguna Utama & Karakteristik Perangkat (Device Profiling):**
  1. **Manajer Kandang (Operasional Lapangan & Kantor Kandang):** **Mas Dwi (26 tahun)** — Pengguna operasional penuh (*heavy data entry* & kontrol harian). Cenderung aktif menggunakan **Laptop** (di meja kantor kandang untuk manajemen silsilah, input detail, dan evaluasi laporan), serta **Mobile (HP Android) & Tablet** (saat berkeliling di lorong kandang untuk pencatatan susu perah jam 10:00, cek karung ampas tahu, dan dokumentasi foto medis).
  2. **Pemilik Peternakan (Monitoring Eksekutif Jarak Jauh):** **Bu Hesti (35–40 tahun)** — Pengawas eksekutif dari Jakarta dengan mobilitas tinggi. Cenderung menggunakan **Mobile (Smartphone) & Tablet** untuk memantau ringkasan 4 Kartu KPI Dashboard, grafik tren perahan susu harian, dan notifikasi banner merah pakan darurat secara cepat di sela kesibukan.
- **Tujuan Terukur Sistem:**
  1. Menjaga stabilitas kuota produksi susu perah ~35 Liter/hari.
  2. Mengeliminasi risiko kekurangan pasokan pakan ampas tahu melalui peringatan dini batas kritis (< 3 karung dari standar 15 karung/minggu atau 750 kg).
  3. Menghentikan kesalahan fatal penjualan calon indukan unggul (Grade A) melalui sistem Sale Blocker.
  4. Mendigitalkan rekam medis penyakit lapangan (penanganan darurat kembung dan mastitis berkamera).

---

## 2.0 Tech Stack & Konfigurasi Lingkungan (Environment)
- **Framework Backend:** Laravel 11.x (PHP 8.2+ pada Laragon 6.0)
- **Arsitektur Rendering:** Monolith Modern via **Inertia.js** (Inertia v1/v2)
- **Framework Frontend:** **Vue 3 (Composition API / <script setup>)**
- **Sistem Styling & Desain:** **Tailwind CSS v3.x**
- **Manajemen Tema (Dark/Light):** Tailwind Dark Mode Variant (class="dark") tersimpan di localStorage.
- **Dukungan Multi-Bahasa:** vue-i18n (Bahasa Indonesia id, English US en-US, Arabic ar, Japanese ja, Korean ko, Chinese zh-CN).
- **Database Server:** **MySQL 8.0** (Port 3306 pada Laragon)
- **Web Server Lokal:** **Apache / Nginx** (Virtual Host Laragon: kambingku.test atau localhost:8000)
- **Integrasi Kecerdasan Buatan:** **Google Gemini API** (Menganalisis anjloknya produksi susu > 10 Liter).

---

## 3.0 Desain Visual, Palet Warna, & Penempatan Aset Resmi

### 3.1 Palet Warna Resmi (Tailwind Config)
```javascript
// tailwind.config.js
module.exports = {
  darkMode: "class",
  theme: {
    extend: {
      colors: {
        forest: {
          50: "#f2f9f4",
          100: "#e1f2e6",
          500: "#2E7D32", // Emerald Green Utama
          700: "#1E5E2E", // Deep Forest Meadow Green (Warna Identitas Resmi)
          900: "#14401f",
        },
        amberGold: {
          500: "#F59E0B", // Bintang Emas Indukan Unggul
        },
        charcoal: {
          800: "#1E293B", // Background Card Dark Mode
          900: "#0F172A", // Background Body Dark Mode
        }
      }
    }
  }
}
```

### 3.2 Aset Gambar Statis Resmi & Lokasi Folder
Seluruh gambar resmi wajib diletakkan pada direktori `public/images/`:
1. **Logo Mode Terang:** `public/images/logo/light-toggle.png`
2. **Logo Mode Gelap:** `public/images/logo/dark-toggle-v2.png`
3. **Lencana Kemitraan Goate Farm:** `public/images/partners/logo_goate.jpeg`

---

### 3.3 Standar Desain Responsif & Adaptif Multi-Device (Mobile, Tablet, & Laptop)
Sesuai arahan penguji (Dr. Indra Surya Permana) dan pembimbing (Pak Ilyun), antarmuka KambingKu WAJIB menerapkan prinsip *Mobile-First & Fluid Multi-Device Design* untuk mengakomodasi kebutuhan Mas Dwi (Laptop, Mobile, Tablet) dan Bu Hesti (Mobile, Tablet):
1. **Breakpoints Standar Tailwind CSS:**
   - **Mobile Smartphone (`< 640px`):** Layout 1 kolom vertikal, padding ramah sentuhan jempol (`p-4`), target klik tombol minimal 48px (`h-12`). Form input perah/pakan menggunakan `inputmode="decimal"` untuk memunculkan keyboard angka besar.
   - **Tablet (`768px - 1023px`):** Grid metrik 2 kolom (`grid-cols-2`), collapsible sidebar navigation, ruang kerja lapang untuk tabel data kandang.
   - **Laptop / Desktop (`>= 1024px`):** Grid metrik 4 kolom penuh (`grid-cols-4`), sidebar permanen di sisi kiri, visualisasi data grafik penuh.
2. **Navigasi Adaptif (Bottom Bar vs Collapsible Sidebar):**
   - Pada layar smartphone (`< 768px`), navigasi utama beralih menjadi **Fixed Bottom Navigation Bar** (4 menu cepat: *Dashboard, Ternak, Susu, Profil*) agar mudah dioperasikan satu tangan di area kandang. Menu lengkap diakses via tombol Hamburger.
   - Pada layar tablet & laptop, navigasi menggunakan **Sidebar** kiri yang terstruktur rapi.
3. **Penyajian Tabel Data Aman Geser (*Horizontal Swipe Container*):**
   - Seluruh tabel panjang (Katalog 100 Ekor, Log Susu 30 Hari, dan Rekam Medis) wajib dibungkus `<div class="overflow-x-auto w-full">` agar dapat digeser (*swipe*) mulus tanpa merusak tata letak di layar HP/tablet.
4. **Integrasi Kamera HP untuk Penyakit Lapangan (Saran Pak Indra):**
   - Form rekam medis (`/kesehatan`) menyediakan input file ber-atribut:
     `<input type="file" accept="image/*" capture="environment" @change="handlePhotoUpload" />`
     Memungkinkan Mas Dwi langsung mengaktifkan kamera belakang HP/tablet saat menemukan kambing bergejala mastitis atau kembung.

---

## 4.0 Skema Database Relasional MySQL & Database Seeder

### 4.1 Tabel 1: `users` (Akun & Hak Akses)
- `id`: BIGINT UNSIGNED, Auto Increment, Primary Key
- `name`: VARCHAR(255) NOT NULL
- `email`: VARCHAR(255) UNIQUE NOT NULL
- `password`: VARCHAR(255) NOT NULL
- `role`: ENUM("manager_kandang", "owner") DEFAULT "manager_kandang"
- `timestamps`: `created_at`, `updated_at`

### 4.2 Tabel 2: `kambing` (Inventaris 100 Ekor Ternak Aktif)
- `id`: BIGINT UNSIGNED, Auto Increment, Primary Key
- `tag_number`: VARCHAR(50) UNIQUE NOT NULL (Contoh: KB-001 s.d KB-100)
- `name`: VARCHAR(100) NOT NULL
- `breed`: ENUM("Saanen", "Sapera", "PE", "Pigmi") NOT NULL
- `gender`: ENUM("Jantan", "Betina") NOT NULL
- `birth_date`: DATE NOT NULL
- `status`: ENUM("Perah Aktif", "Bunting", "Cempe Lepas Susu", "Pejantan", "Karantina", "Mati", "Terjual") DEFAULT "Perah Aktif"
- `is_superior_breeding`: BOOLEAN DEFAULT FALSE (Flagging Bintang Emas WBS 8.0)
- `dam_id`: BIGINT UNSIGNED NULL (Foreign Key ke `kambing.id`, Induk Betina)
- `sire_id`: BIGINT UNSIGNED NULL (Foreign Key ke `kambing.id`, Pejantan)
- `timestamps`: `created_at`, `updated_at`

### 4.3 Tabel 3: `mutasi_ternak` (Log Peristiwa Populasi)
- `id`: BIGINT UNSIGNED, Auto Increment, Primary Key
- `kambing_id`: BIGINT UNSIGNED NOT NULL (Foreign Key ke `kambing.id`)
- `event_type`: ENUM("kelahiran", "kematian", "penjualan", "pembelian") NOT NULL
- `event_date`: DATE NOT NULL
- `price`: DECIMAL(12,2) NULL (Harga jika transaksi jual/beli)
- `notes`: TEXT NULL
- `timestamps`: `created_at`, `updated_at`

### 4.4 Tabel 4: `rekap_susu` (Produksi Harian & Stok Pakan)
- `id`: BIGINT UNSIGNED, Auto Increment, Primary Key
- `record_date`: DATE UNIQUE NOT NULL
- `session_morning`: DECIMAL(5,2) NOT NULL DEFAULT 0.00 (Liter Jam 10:00)
- `session_afternoon`: DECIMAL(5,2) NOT NULL DEFAULT 0.00 (Liter Jam 16:00)
- `total_liters`: DECIMAL(5,2) STORED GENERATED (morning + afternoon)
- `ampas_tahu_bags`: INT NOT NULL DEFAULT 15 (Sisa karung fisik ampas tahu)
- `gemini_diagnosis`: TEXT NULL (Rekomendasi AI jika susu anjlok > 10 Liter)
- `timestamps`: `created_at`, `updated_at`

### 4.5 Tabel 5: `rekam_medis` (Catatan Kesehatan & Foto Kamera)
- `id`: BIGINT UNSIGNED, Auto Increment, Primary Key
- `kambing_id`: BIGINT UNSIGNED NOT NULL (Foreign Key ke `kambing.id`)
- `diagnosis_category`: ENUM("kembung", "mastitis", "lainnya") NOT NULL
- `clinical_symptoms`: TEXT NOT NULL
- `treatment_notes`: TEXT NOT NULL (Tindakan selang uap / kompres air hangat)
- `medicine_dosage`: VARCHAR(255) NULL
- `photo_path`: VARCHAR(255) NULL (Foto bukti ambing/penyakit dari kamera HP)
- `is_quarantined`: BOOLEAN DEFAULT FALSE
- `healing_status`: ENUM("dalam_perawatan", "sembuh") DEFAULT "dalam_perawatan"
- `record_date`: DATE NOT NULL
- `timestamps`: `created_at`, `updated_at`

### 4.6 Tabel 6: `jadwal_rutin` (Sanitasi Kandang & Siklus Koloni)
- `id`: BIGINT UNSIGNED, Auto Increment, Primary Key
- `activity_name`: VARCHAR(255) NOT NULL (Semprot Disinfektan, Mandi, Potong Kuku, Cukur)
- `target_date`: DATE NOT NULL
- `recurrence`: ENUM("harian", "mingguan", "bulanan", "insidental") NOT NULL
- `is_completed`: BOOLEAN DEFAULT FALSE
- `notes`: VARCHAR(255) NULL
- `timestamps`: `created_at`, `updated_at`

### 4.7 Spesifikasi Database Seeder (Populasi 100 Ekor Pas)
- **Akun Pengguna:**
  1. `dwi@kambingku.id` / `password123` (Role: `manager_kandang`)
  2. `hesti@kambingku.id` / `password123` (Role: `owner`)
- **Komposisi Ras 100 Ekor:**
  - Saanen: 38 ekor
  - Sapera: 34 ekor
  - Peranakan Etawa (PE): 27 ekor
  - Pigmi: 1 ekor (Ternak maskot edukasi anak-anak)
  - Calon Indukan Unggul (`is_superior_breeding = true`): 12 ekor (diberi tanda Bintang Emas ⭐).

---

## 5.0 Struktur 8 Halaman Web & Rute Vue-Inertia

| No | Nama Halaman Web | URL / Rute | Hak Akses | Komponen Kunci & Tindakan Pengguna |
| :---: | :--- | :--- | :--- | :--- |
| **1** | **Login Autentikasi** | `/login` | Publik | Form login email/password + tombol cepat Google OAuth |
| **2** | **Dashboard Manajerial** | `/dashboard` | Mas Dwi & Bu Hesti | 4 Kotak KPI Agregasi, Alert Merah Pakan, Checklist Harian |
| **3** | **Inventaris & Silsilah** | `/ternak` | Mas Dwi & Bu Hesti | Katalog 100 ekor Icon-Based, badge bintang emas, filter ras |
| **4** | **Form Mutasi Ternak** | `/ternak/create` | Khusus Mas Dwi | Form catat anak lahir (auto +1) & Sale Blocker indukan |
| **5** | **Detail Profil Ternak** | `/ternak/{id}` | Mas Dwi & Bu Hesti | Pohon silsilah ayah-ibu, grafik susu individu, riwayat medis |
| **6** | **Rekapitulasi Susu** | `/susu` | Mas Dwi & Bu Hesti | Input 2 sesi perah, kalkulator botol 200ml/1L, kotak pakan |
| **7** | **Rekam Medis Kesehatan**| `/kesehatan` | Khusus Mas Dwi | Preset darurat kembung/mastitis, upload foto kamera HP |
| **8** | **Kalender Jadwal Rutin** | `/jadwal` | Mas Dwi & Bu Hesti | Kalender sanitasi 2-3x/minggu, checklist mandi/kuku/cukur |

---

## 6.0 Logika Bisnis Kompleks (Business Rules)

1. **Aturan 1: Sale Blocker Indukan Bintang Emas (WBS 8.0)**  
   Pada `MutasiController@store`: Jika `event_type == "penjualan"` dan kambing yang dipilih memiliki `is_superior_breeding == true`, sistem WAJIB menolak transaksi dan mengembalikan respons validasi error: *"Aksi Ditolak! Kambing ini berstatus Calon Indukan Unggul. Penjualan dilarang tanpa izin tertulis Pemilik (Bu Hesti)."*
2. **Aturan 2: Ambang Batas Kritis Pakan Ampas Tahu (WBS 7.0)**  
   Pada Dashboard: Jika `ampas_tahu_bags < 3`, sistem memicu banner merah berkedip: *"Peringatan Darurat: Stok ampas tahu tersisa [N] karung! Segera hubungi pemasok pabrik tahu untuk mencegah anjloknya produksi susu!"* disertai tombol panggilan WhatsApp langsung.
3. **Aturan 3: Diagnosis Otomatis Google Gemini API (WBS 3.0)**  
   Pada `SusuController@store`: Jika `total_liters` hari ini anjlok > 20% (> 10 Liter) dibandingkan rata-rata 7 hari sebelumnya, kirim prompt ke Gemini API untuk menganalisis korelasi keterlambatan pakan dan potensi mastitis. Simpan hasilnya di kolom `gemini_diagnosis`.
4. **Aturan 4: Kalkulator Konversi Botol Kemasan Susu (Saran Pak Indra)**  
   Di frontend Vue `/susu`: Sistem otomatis menghitung `total_liters` menjadi simulasi kemasan botol:
   - Botol 200 ml = `(total_liters * 0.6) / 0.2` botol.
   - Botol 1 Liter = `(total_liters * 0.4) / 1.0` botol.
5. **Aturan 5: Kamera HP Dokumentasi Mastitis (Saran Pak Indra)**  
   Di form rekam medis: Input file kamera dengan atribut:
   `<input type="file" accept="image/*" capture="environment" @change="handlePhotoUpload" />`

---

## 7.0 Standar Komentar Kode & Anchor Placeholders (Wajib Ada di Setiap File)
Setiap file kodingan Vue 3 dan Laravel Controller WAJIB memuat komentar jangkar agar mudah dicari via Ctrl + F:
- `[PAGE-DESCRIPTION]`: Penjelasan ringkas fungsi halaman di baris paling atas.
- `[CTRL+F ANCHOR]`: Kata kunci jangkar komponen (misal: `COMPONENT-HEADER-NAVBAR`, `FORM-INPUT-SUSU`).
- `[IMAGE-PLACEHOLDER]`: Penanda lokasi aset gambar statis resmi.

---

---
*Dokumen ini sah terkunci sebagai Single Source of Truth (SSOT) Arsitektur & Spesifikasi Proyek KambingKu (Versi Bersih Tanpa Prompt Percakapan).*
