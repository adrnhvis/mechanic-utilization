# Volvo Workshop Dashboard — Mechanic Utilization

Dashboard operasional bengkel truk Volvo (PT Indo Truck Utama, cabang SOH) untuk mengubah Daily Report Excel harian dan input kerja manual menjadi metrik utilisasi, efisiensi, status MO, kualitas data, serta rekomendasi jumlah mekanik. Proyek PJBL dua mata kuliah:

- **Pengembangan Sistem Enterprise** — aplikasi web Laravel 13 + Filament 5: impor Excel, input kerja manual, parser, dashboard, audit, autentikasi, antrean, pengelolaan karyawan dan akun mobile.
- **Kecerdasan Artifisial** — pengelompokan hari kerja dengan K-Means (PHP `bdelespierre/php-kmeans`) + Silhouette dan pemilihan k manual, lalu rumus kapasitas deterministik menghitung kebutuhan mekanik dari profil tiap kelompok.

Spesifikasi rinci ada di `PRD.md` dan `docs/features/`; ringkasan operasional ada di dokumen ini.

---

## 1. Masalah dan solusi

SOH menerima Daily Report Excel tiap hari: satu sheet per tanggal (`01`–`31`), berisi baris pekerjaan per mekanik per shift. Formatnya tidak rapi — header bisa di baris 4–8, mekanik tidak ditulis ulang setelah baris kosong, waktu ditulis macam-macam (pecahan hari Excel, `HH:MM`, `HH.MM`, `HHMM`). Rekap manual lambat dan rawan salah.

Sistem ini mengimpor Excel itu (atau menerima input kerja manual), mem-parsing-nya menjadi `work_logs`, menyusun `job_blocks` dan `work_orders`, menghitung metrik periodik, lalu mengelompokkan hari historis menjadi kelompok beban untuk menyarankan jumlah mekanik per shift.

### Sumber data Excel

- **`Import Excel` (`/admin/imports`)** membaca **Daily Report mentah**: sheet bernomor `01`–`31` dan sheet `Mekanik`, kolom A–N. Halaman ini bukan pembaca workbook rekap `Utilization Report`.
- Workbook `Utilization Report` milik SOH adalah **rujukan tampilan/angka**, bukan file yang diubah atau diunggah aplikasi. Dashboard menyusun angka yang sepadan dari data mentah yang sudah diimpor ditambah asumsi kontrak di menu **Asumsi Kontrak** (misalnya jam kerja, jumlah mekanik, standar troubleshooting, dan `day_basis`).
- Panel **Troubleshooting vs Standar** membaca `Activity Type` yang mengandung `troubleshoot` dari data impor. Kolom validasi supervisor atas T/S melebihi standar belum tersedia di format impor mentah, sehingga widget menampilkannya sebagai batasan data.

---

## 2. Pembagian peran AI

**K-Means tidak menghasilkan angka rekomendasi.** Angka kebutuhan mekanik dihitung rumus deterministik, bukan machine learning.

| Komponen | Perannya | Bukan perannya |
|---|---|---|
| K-Means (PHP) | Mengelompokkan hari historis menjadi k kelompok beban yang mirip | Tidak menghasilkan angka rekomendasi |
| Silhouette Score & Inersia | Membandingkan kandidat k; pengguna memilih k sendiri | Tidak mengukur akurasi prediksi |
| `CapacityCalculator` (PHP) | Mengubah centroid (satuan asli) menjadi "butuh N mekanik per shift" | Bukan machine learning |

Kalimat baku yang tampil di UI:

> "K-Means mengelompokkan pola beban historis; angka kebutuhan mekanik dihitung dengan rumus kapasitas dari profil rata-rata tiap kelompok. Ini estimasi deskriptif, bukan prediksi pasti dan bukan penilaian kinerja resmi."

---

## 3. Stack

| Lapisan | Teknologi |
|---|---|
| Bahasa | PHP 8.3 |
| Framework | Laravel 13, Filament 5 (Livewire 4, Tailwind 4) |
| Database | SQLite (session, queue, cache juga di database) |
| Excel | PhpSpreadsheet |
| Audit | spatie/laravel-activitylog |
| AI / clustering | bdelespierre/php-kmeans 2.2 (mesin PHP, tanpa runtime Python) |
| API mobile | Laravel Sanctum (v1 manajer, v2 karyawan) |
| Uji | PHPUnit 12 |

---

## 4. Cara menjalankan

Prasyarat: PHP 8.3, Composer. Detail troubleshooting ada di `engineering.md`.

```bash
# 1. Dependensi
composer install
npm install
npm run build

# 2. Konfigurasi
cp .env.example .env
php artisan key:generate
php artisan filament:assets

# 3. Database + akun + settings default (+ data demo di local/testing)
php artisan migrate --seed          # SohUserSeeder memakai SOH_EMAIL/SOH_PASSWORD di .env
                                    # DemoKaryawanSeeder + DemoWorkSeeder membuat data kerja Sep–Nov 2026

# 4. Jalankan (dua terminal)
php artisan serve                    # http://127.0.0.1:8000/admin
php artisan queue:work               # impor Excel & K-Means berjalan di queue

# 5. Data contoh Excel (opsional, selain data kerja demo)
php artisan app:generate-daily-report 2026 11 --seed=42
# lalu impor file hasilnya lewat menu Import Excel
```

`DemoWorkSeeder` (`php artisan db:seed --class=DemoWorkSeeder`) membangkitkan data kerja deterministik lewat jalur `WorkLogEnricher` + `ImportPersister` untuk periode yang belum punya import aktif, sehingga langsung bisa dipakai di halaman K-Means Clustering. Periode yang sudah terisi tidak ditimpa.

Login panel di `/admin`. Tidak ada registrasi publik; akun manajer dibuat lewat seeder atau `php artisan soh:create-user {email} {name}`. Akun karyawan (aplikasi mobile) dibuat dari menu **Karyawan** atau aksi akun di tabel karyawan.

---

## 5. Alur sistem

### 5a. Impor Excel / input manual → metrik

```
Upload .xlsx
  → ProcessImportJob (queue, WithoutOverlapping)
      → WorkbookReader (sheet 01–31 + Mekanik, kolom A–N)
      → HeaderLocator (header baris 4–8; Activity Type → job_category)
      → RowResolver (carry-forward) + ValueParser + DurationCalculator
      → KeywordClassifier (status MO, waiting/travel)
      → ImportPersister (satu transaksi atomik)
          → JobBlockBuilder → WorkOrderAggregator → AnomalyDetector
          → DailyWorkloadBuilder (daily_workloads)
      → MetricsCache::bump()

Input Kerja manual
  → WorkLog divalidasi, lalu agregat blok/status/anomali/workload dan cache dibangun ulang

Dashboard: MetricsService::forPeriod() — cache berversi 1 jam
```

### 5b. K-Means PHP → rekomendasi kapasitas

```
Halaman K-Means Clustering (pilih rentang, fitur, target utilisasi)
  → Hitung Perbandingan k (inersia + silhouette untuk k kandidat)
  → pengguna memilih sendiri nilai k
  → RunClusteringJob (queue)
      → DatasetBuilder (daily_workloads → titik fitur)
      → PhpKMeansRunner (z-score, k-means++ multi-init, silhouette, label)
      → ClusteringRunPersister (k_scores, centroid, hasil per hari)
          → ClusterLabeler (urut centroid → label Ringan..Puncak)
          → CapacityCalculator (centroid → mekanik/shift)  ← rumus, bukan AI
Halaman Hasil Analisis: silhouette per k, scatter, profil cluster, rekomendasi, saran kapasitas
```

**Pemisahan tegas:** `PhpKMeansRunner` hanya menerima matriks dan parameter lalu mengembalikan skor k, centroid, dan label. Laravel yang menyimpan ke database, memberi label, dan menghitung kapasitas.

---

## 6. Panel, fitur, dan API

### Panel `/admin`

- **Executive Dashboard** — dikelompokkan per bagian: ringkasan KPI dan cakupan data; Kontrak & Utilisasi (billing, per shift); Penyelesaian MO; Efisiensi & Troubleshooting; Analisis Mekanik & Tren Periode; Kualitas Data & Kapasitas. Empty state global saat periode tidak punya data.
- **Data Management**: Import Excel, Karyawan (termasuk pembuatan akun mobile opsional), Input Kerja manual, Job Summary (blok pekerjaan + edit VST), Anomali Data, Asumsi Kontrak (termasuk standar jam T/S).
- **Artificial Intelligence**: K-Means Clustering (pilih k manual), Hasil Analisis (riwayat run, chart, profil cluster, rekomendasi kapasitas, saran periode/beban baru).

Struktur saat ini: 6 Resource, 3 Page custom, dan 17 Widget.

### Mobile API (Sanctum)

| Versi | Pengguna | Endpoint |
|---|---|---|
| `/api/v1` | Manajer (read-only) | `auth/token`, `auth/logout`, `me`, `dashboard`, `clustering-runs`, `clustering-runs/{run}`, `clustering-runs/{run}/results`, `anomalies`, `settings` |
| `/api/v2` | Karyawan/mekanik | `auth/token` (kode mekanik + kata sandi), `auth/logout`, `me`, `work`, `work/{work}` (hanya data milik mekanik pemilik token) |

Akun karyawan tidak bisa masuk panel `/admin`; panel hanya untuk akun manajer yang aktif.

### Daftar fitur

| FEAT | Ringkasan | Halaman / jalur |
|---|---|---|
| 01 | Setup, autentikasi panel, idle timeout, settings default | `/admin` |
| 02 | Generator Daily Report sintetis | `app:generate-daily-report` |
| 03 | Impor + parser Excel lewat queue | Import Excel |
| 04 | Blok kerja, status MO, 7 anomali, `daily_workloads` | — |
| 05 | Job Summary: lihat/filter blok, koreksi VST | Job Summary |
| 06 | Anomali Data: lihat, filter, telusur ke sheet/baris | Anomali Data |
| 07 | Asumsi Kontrak + audit perubahan | Asumsi Kontrak |
| 08 | Executive Dashboard | Executive Dashboard |
| 09 | K-Means PHP, perbandingan k, pilih k manual, label, kapasitas | K-Means Clustering |
| 10 | Hasil Analisis: chart, profil, riwayat, saran kapasitas | Hasil Analisis |
| 11 | Mobile API manajer `/api/v1` | route API |
| tambahan | Input Kerja manual, Karyawan + akun mobile, Mobile API karyawan `/api/v2` | Input Kerja, Karyawan, route API |

---

## 7. Pengujian

```bash
php artisan test --compact      # 338 tes, 4074 assertion (71 berkas)
vendor/bin/pint --format agent  # format kode
```

Tes memakai SQLite `:memory:`, queue `sync`, dan tidak membutuhkan runtime Python atau layanan eksternal.

---

## 8. Batasan yang perlu diketahui

- **Workbook rujukan tidak diubah.** Aplikasi tidak membaca workbook `Utilization Report` secara langsung; angka dashboard dihitung dari data mentah yang diimpor. Selisih dengan rekap manual bisa berasal dari data atau asumsi yang berbeda.
- **Validasi supervisor T/S belum ada di data impor.** Panel T/S vs Standar menampilkan perbandingan durasi terhadap standar; status "sudah divalidasi" tidak dikarang.
- **Data demo bersifat sintetis.** Angka efisiensi pada data sintetis tidak mewakili performa nyata.
- **SQLite untuk satu pengguna dan satu worker.** WAL belum diaktifkan; lihat `engineering.md` dan `PRD.md`.
- Versi `engine = python` hanya dipertahankan sebagai arsip run lama; mesin aktif adalah PHP.

---

## 9. Peta dokumen

| Dokumen | Isi |
|---|---|
| `PRD.md` | Spesifikasi lengkap: tujuan, scope, arsitektur, model data, rumus, modul AI, NFR, risiko. |
| `engineering.md` | Konvensi kode, cara menjalankan lokal, troubleshooting. |
| `todo.md` | Catatan checklist pengembangan dan penyimpangan. |
| `docs/features/FEAT-01..11` | Spesifikasi per fitur dan kriteria penerimaan. |
| `docs/verifikasi-demo.md` | Hasil pengukuran demo dan NFR. |
| `docs/revisi/` | Panduan memilih k dan catatan revisi web. |
| `docs/audit-konsistensi.md` | Audit silang antar dokumen. |

Dikembangkan untuk PJBL Semester 5 — PT Indo Truck Utama (Volvo), cabang SOH.
