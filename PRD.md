# PRD — Dashboard Operasional & Utilisasi Mekanik Volvo

| Atribut | Nilai |
|---|---|
| Kode proyek | `mechanic-utilization` |
| Pelanggan | PT Indo Truck Utama, bengkel Volvo; pengguna: Service Operation Head (SOH) |
| Versi dokumen | 3.0.0 |
| Tanggal | 2 Desember 2026 |
| Tim / tenggat | 1 developer (dibantu AI coding agent), **7 hari kerja** |
| Mata kuliah | Pengembangan Sistem Enterprise (wajib Filament) dan Kecerdasan Buatan (K-Means + Silhouette Score) |
| Zona waktu / locale | `Asia/Jakarta`, tampilan `id-ID` (ribuan memakai titik, desimal memakai koma) |
| Dokumen turunan | `docs/features/FEAT-01` s.d. `FEAT-11`, `engineering.md`, `todo.md`, `docs/audit-konsistensi.md` |

> **Sumber kebenaran.** Jika dokumen saling bertentangan, urutan yang berlaku adalah PRD.md, lalu FEAT-xx, lalu engineering.md, lalu todo.md. Kode yang menyimpang dari PRD dianggap bug.

### Asumsi dokumen

| ID | Asumsi | Dasar |
|---|---|---|
| AS-01 | Daily Report input berisi sheet `01`–`31` dan sheet `Mekanik`. Header ada di baris 4–8 dengan kolom Date, Shift, Mechanic, No., Unit Number, MO Number, Function Group, Description, Job Category, VST, Start, Finish, Mech. Avl. (hrs), Remarks. | Aturan bisnis PRD lama. **Belum ada file Daily Report riil** di repo (OQ-02) |
| AS-02 | Kode shift `S1`/`S2`/`S3` = Morning/Evening/Overnight. Waktu di Excel disimpan sebagai pecahan hari (0,2917 = 07:00). MO adalah angka 12 digit (contoh `201961661878`). Volume ±3.000 baris per bulan. | Diamati dari `Utilization Report Oktober 2026.xlsx` (sheet `Database`, hasil rekap manual SOH) |
| AS-03 | Jadwal shift: S1 07:00–15:00, S2 15:00–23:00, S3 23:00–07:00. Jadwal ini hanya dipakai untuk aturan overnight (§7.5); jam pastinya tidak memengaruhi rumus. | Asumsi, lihat OQ-03 |
| AS-04 | Selama pengembangan dipakai **data sintetis** dari generator FEAT-02. Semua hasil AI pada demo adalah hasil atas data sintetis. | Belum ada data riil multi-bulan |
| AS-05 | Keputusan tetap pada brief dianggap sama dengan isi `point.md`. Berkas `point.md` tidak ditemukan di folder proyek. | — |

---

## 1. Tujuan

### 1.1 Masalah dan solusi

SOH menyusun rekap utilisasi secara manual dari Daily Report Excel. Prosesnya lambat, rawan salah hitung, dan tidak menjawab pertanyaan kapasitas: **berapa mekanik per shift yang sebenarnya dibutuhkan agar pekerjaan selesai tepat waktu?**

Analoginya seperti sewa alat. Kontrak menyewakan kapasitas 2 mekanik/shift × 8 jam × 3 shift. Pekerjaan sering terlambat (MO Pending, Waiting Part, Hand Over, jam melebihi kontrak), sehingga kebutuhan kapasitas yang sebenarnya tidak terlihat.

Aplikasi ini:
1. Mengimpor Daily Report `.xlsx` lewat queue.
2. Menyusun hierarki data `baris Excel → work_logs → job_blocks → work_orders`.
3. Menghitung Utilization, Efficiency terhadap VST, status MO, dan anomali.
4. Mengelompokkan hari kerja dengan K-Means, lalu menghitung rekomendasi kapasitas memakai rumus dari centroid tiap kelompok.

### 1.2 Pembagian peran modul AI

Bagian ini wajib dipahami dan dijelaskan ke dosen.

| Komponen | Peran | Yang **bukan** perannya |
|---|---|---|
| K-Means (PHP, `bdelespierre/php-kmeans`) | Mengelompokkan hari historis menjadi k kelompok beban yang mirip | **Tidak** menghasilkan angka rekomendasi |
| Silhouette Score | Mengukur kualitas pemisahan cluster sebagai bahan perbandingan k | Tidak mengukur akurasi prediksi |
| `CapacityCalculator` (PHP, rumus deterministik) | Mengubah centroid (satuan asli) menjadi "butuh N mekanik per shift" | Bukan machine learning |

Kalimat baku untuk UI: *"K-Means mengelompokkan pola beban historis; angka kebutuhan mekanik dihitung dengan rumus kapasitas dari profil rata-rata tiap kelompok. Ini estimasi deskriptif, bukan prediksi pasti dan bukan penilaian kinerja resmi."*

### 1.3 Indikator keberhasilan

| ID | Indikator | Cara uji |
|---|---|---|
| G-1 | Import 1 file sintetis (3.000 baris) sampai dashboard siap ≤ 60 detik | Uji manual dengan stopwatch + log `imports.duration_ms` |
| G-2 | Golden dataset: Recorded Minutes, Billed, Utilization, dan Efficiency identik dengan hasil hitung tangan | `GoldenDatasetTest` |
| G-3 | 21 kasus uji keyword lolos 100% (17 kasus inti + 4 kasus negasi) | `KeywordClassifierTest` |
| G-4 | 0 menit dipotong. Setiap pelanggaran batas shift muncul sebagai `EXCEEDS_MAX_SHIFT_HOURS` | `ShiftLimitTest` |
| G-5 | Dua run K-Means dengan input dan parameter sama menghasilkan k, silhouette, dan partisi identik | `ClusteringReproducibilityTest` (mesin PHP) |

---

## 2. Ruang Lingkup

### 2.1 MVP (dikerjakan dalam 7 hari)

| FEAT | Isi |
|---|---|
| FEAT-01 | Setup proyek, login, profil/ganti password, idle timeout, rate limit, tabel `settings` + seeder |
| FEAT-02 | Generator Daily Report sintetis `.xlsx` (pola Ringan/Normal/Puncak + kasus kotor) |
| FEAT-03 | Upload + `ProcessImportJob` + parser (read filter, header fleksibel, carry-forward, waktu, durasi) |
| FEAT-04 | `job_blocks`, status MO (`work_orders`), 7 anomali, `daily_workloads` |
| FEAT-05 | Job Summary + edit VST manual |
| FEAT-06 | Anomali Data |
| FEAT-07 | Asumsi Kontrak + audit (activitylog) |
| FEAT-08 | Executive Dashboard |
| FEAT-09 | Halaman K-Means Clustering (form, perbandingan k, pilih k manual, status) dengan mesin PHP |
| FEAT-10 | Hasil Analisis + riwayat run + saran kapasitas periode baru |
| FEAT-11 | Mobile API read-only (Sanctum token, `/api/v1`) untuk aplikasi Android |

### 2.2 Fase 2 (di luar MVP; tidak boleh dikerjakan sebelum MVP selesai)

PDF Browsershot dan menu Laporan, Unit Ready/Overhandle per mekanik, bulk edit/CSV VST, pemecahan mekanik ganda (`MP/AR`), anomali tambahan (DUPLICATE_ROW, OVERLAPPING_SESSIONS, DATE_SHEET_MISMATCH, MULTI_UNIT_MO, INVALID_VST, dll.), lembur lintas tengah malam di luar shift S3, kolom validasi supervisor T/S pada impor, MySQL production, kontrak bertanggal efektif.

### 2.3 Tidak dikerjakan sama sekali

Multi-role/RBAC, registrasi publik, reset password via email, integrasi DMS Volvo, input laporan langsung di aplikasi, notifikasi, FastAPI, prediksi time-series, penilaian kinerja individual berbasis AI.

**Revisi 2026-12-05 (FEAT-11).** "Aplikasi mobile" dikeluarkan dari daftar ini. Yang dikerjakan adalah **API read-only** di `/api/v1` dengan token Sanctum, agar aplikasi Android dapat menampilkan dashboard, hasil K-Means, profil cluster, rekomendasi kapasitas, anomali, dan riwayat run. Aksi tulis — impor Excel, menjalankan K-Means, edit VST manual, dan ubah asumsi kontrak — **tetap hanya di panel web** karena memerlukan unggah berkas, antrean worker, dan jejak audit. Aplikasi Android-nya sendiri belum dikerjakan; rinciannya di `docs/features/FEAT-11-mobile-api.md`.

### 2.4 Pemetaan mata kuliah

| Mata kuliah | Bukti di sistem |
|---|---|
| Pengembangan Sistem Enterprise | Panel Filament 5: 6 Resource, 3 Page custom, 17 Widget. Queue database, audit log, autentikasi, input kerja manual, pengelolaan karyawan/akun, test PHPUnit, API Sanctum v1 (manajer) dan v2 (karyawan) |
| Kecerdasan Buatan | `PhpKMeansRunner` (K-Means + Silhouette, paket `bdelespierre/php-kmeans`), dipanggil dari `RunClusteringJob`. Pengguna membandingkan kandidat k lalu memilih k; scaler dan centroid disimpan per run; pelabelan deterministik; unit test PHPUnit |

---

## 3. Pengguna dan Autentikasi

Ada satu jenis pengguna (SOH atau wakilnya) dengan hak akses yang sama.

| Aturan | Spesifikasi |
|---|---|
| Panel | Satu panel Filament `admin` dengan path `/admin`. Root `/` redirect ke `/admin` |
| Login | Email + password, remember me (bawaan halaman login Filament) |
| Registrasi | Tidak diaktifkan. `/register` dan `/admin/register` menghasilkan 404 |
| Reset password | Tidak lewat email. Darurat: `php artisan soh:reset-password {email}` |
| Pembuatan akun | `SohUserSeeder` (dari `.env`: `SOH_NAME`, `SOH_EMAIL`, `SOH_PASSWORD`) dan `php artisan soh:create-user {email} {name}` (password diminta interaktif, minimal 8 karakter) |
| Ganti password | Halaman profil bawaan Filament, diakses dari menu user (bukan sidebar) |
| Idle timeout | `SESSION_DRIVER=database`, `SESSION_LIFETIME=120`. Sesi dengan remember me tetap mengikuti cookie remember (OQ-06) |
| Rate limit | 5 percobaan login gagal per menit per email+IP. Mekanisme throttle login Filament 5 **perlu diverifikasi di dokumentasi Filament 5**. Jika batasnya tidak bisa diatur, override halaman Login dan pakai `RateLimiter::tooManyAttempts($key, 5)` |
| Akses panel | `User implements FilamentUser`. Panel `/admin` hanya untuk akun manajer (`role = manager`) yang aktif; akun karyawan (`role = employee`) terikat ke satu mekanik dan hanya memakai API `/api/v2` |

---

## 4. Arsitektur

### 4.1 Stack

Stack: Laravel 13 (PHP ≥ 8.3), Filament 5 (Livewire 4, Tailwind 4), SQLite, PhpSpreadsheet, Queue `database`, `bdelespierre/php-kmeans` (mesin K-Means PHP, tanpa runtime Python), PHPUnit 12, `spatie/laravel-activitylog`, Laravel Sanctum, dan widget chart bawaan Filament.

### 4.2 Diagram alur

```
Browser (SOH) ── Filament 5 panel /admin (Livewire 4)
   │ upload .xlsx            │ buka dashboard              │ jalankan K-Means
   ▼                         ▼                             ▼
ImportResource (Create)   Dashboard + Widgets          KMeansManual (Page)
 ├ validasi .xlsx ≤20MB    └ MetricsService ◄─ cache    ├ validasi form
 ├ simpan private disk        (key berversi)            ├ DatasetBuilder (baca daily_workloads)
 ├ imports(status=queued)                               ├ clustering_runs(status=queued)
 └ dispatch ProcessImportJob                            └ dispatch RunClusteringJob
══════════════ queue: tabel `jobs` · 1 worker (php artisan queue:work --tries=2) ══════════════
[JALUR IMPORT] ProcessImportJob                     [JALUR K-MEANS PHP] RunClusteringJob
 1 WorkbookReader (read filter 01–31 + Mekanik)       1 PhpKMeansRunner::compare() untuk kandidat k
 2 MechanicDictionary (sheet Mekanik)                 2 pengguna memilih k manual di halaman web
 3 HeaderLocator (baris 4–8)                           3 PhpKMeansRunner::run() (PHP, tanpa proses luar)
 4 RowResolver (carry-forward 2 level)                 4 validasi skema keluaran
 5 ValueParser + DurationCalculator (menit)           5 ClusterLabeler + CapacityCalculator (PHP)
 6 KeywordClassifier                                  6 DB::transaction: k_scores, centroids, results
   (semua langkah 1–6 di memori, tanpa DB)            7 status completed | failed (+error_message)
 7 DB::transaction (singkat)
   ├ hapus data import aktif lama periode tsb.
   ├ bulk insert work_logs (chunk 500)
   ├ JobBlockBuilder → job_blocks (+ pulihkan VST manual)
   ├ WorkOrderAggregator → work_orders
   ├ AnomalyDetector → anomalies
   └ imports aktif ditukar
 8 DailyWorkloadBuilder → daily_workloads (rebuild penuh, transaksi terpisah)
 9 status completed / completed_with_warnings · naikkan versi cache
                         ▼
 SQLite (database/database.sqlite)
```

### 4.3 Prinsip

| ID | Prinsip |
|---|---|
| AP-1 | `app/Services/**` berisi PHP murni (tanpa Filament/Livewire). Semua angka dihitung di sini dan diuji dengan unit test PHPUnit |
| AP-2 | Durasi dan VST disimpan dalam **menit (INTEGER)**, uang dalam **rupiah (INTEGER)**, rasio dalam **basis point (INTEGER, 10000 = 100%)**. Konversi ke jam/persen hanya di lapisan tampilan |
| AP-3 | Mesin clustering hanya menerima matriks dan parameter lalu mengembalikan skor/centroid/label. Laravel yang menyimpan ke DB, memberi label, dan menghitung kapasitas |
| AP-4 | Tidak memakai fungsi SQL khusus MySQL maupun query ke dalam JSON. Kolom bantu (`period_year`, `period_month`, `iso_year`, `iso_week`) diisi oleh PHP |
| AP-5 | Enum disimpan sebagai `string` dan dipetakan ke PHP Backed Enum. JSON disimpan sebagai `text` dengan cast `array` |
| AP-6 | Cache memakai key berversi `metrics:v{n}:{scope}`, dengan `n` = kolom `settings.metrics_version` (dibaca via `SettingsRepository`, dinaikkan `MetricsCache::bump()`). Tidak memakai `Cache::tags` |

---

## 5. Navigasi dan Komponen Filament

| Grup (sort) | Item (label UI) | Komponen / class | Sort |
|---|---|---|---|
| — | Executive Dashboard | `App\Filament\Pages\Dashboard` | 1 |
| Data Management (1) | Karyawan | `App\Filament\Resources\MechanicResource` | 1 |
| | Input Kerja | `App\Filament\Resources\WorkLogResource` | 2 |
| | Import Excel | `App\Filament\Resources\ImportResource` | 1 (urut grup sesuai konfigurasi resource) |
| | Job Summary | `App\Filament\Resources\JobBlockResource` | 2 |
| | Anomali Data | `App\Filament\Resources\AnomalyResource` | 3 |
| | Asumsi Kontrak | `App\Filament\Pages\ContractSettings` (Page form untuk 1 baris `settings`) | 4 |
| Artificial Intelligence (2) | K-Means Clustering | `App\Filament\Pages\KMeansManual` | 1 |
| | Hasil Analisis | `App\Filament\Resources\ClusteringRunResource` (read-only: list = riwayat, view = hasil) | 2 |
| Laporan (3) | — | Fase 2, tidak didaftarkan | — |

Di luar panel: **Mobile API** `/api/v1` (manajer, read-only) dan `/api/v2` (karyawan, data kerja milik sendiri) berupa route API tanpa komponen Filament, autentikasi token Sanctum. Rincian API di `docs/features/FEAT-11-mobile-api.md` dan `routes/api.php`.

Menu user: Profil (ganti nama/password) dan Logout, keduanya bawaan Filament. Asumsi Kontrak memakai **Page**, bukan Resource, karena `settings` hanya 1 baris. Penyimpangan dari pola "Resource" ini disengaja. Rincian layar setiap item ada di FEAT terkait.

---

## 6. Model Data

### 6.1 ERD teks

```
users 1─* imports 1─* work_logs *─0..1 job_blocks *─1 mechanics
                 │ 1─* job_blocks            job_blocks.mo_number *─1 work_orders.mo_number
                 │ 1─* anomalies (*─0..1 work_logs, job_blocks, mechanics)
mechanics 1─* work_logs
users 1─* job_blocks (vst_manual_by) · users 1─* clustering_runs
clustering_runs 1─* clustering_k_scores · 1─* clustering_centroids · 1─* clustering_results
clustering_centroids 1─* clustering_results
daily_workloads (1 baris per tanggal; turunan, dibangun ulang) · settings (1 baris)
activity_log (spatie) ── subject → settings | job_blocks | clustering_runs ; causer → users
sistem: jobs, failed_jobs, job_batches, sessions, cache, cache_locks, password_reset_tokens
```

### 6.2 Tabel

Tipe ditulis dalam nama method migration Laravel. Semua tabel memiliki `id()` dan `timestamps()` kecuali dinyatakan lain.

**`settings`**: 1 baris; diakses lewat `SettingsRepository::current()`.

| Kolom | Tipe | Default | Validasi |
|---|---|---|---|
| weekly_fee_rupiah | unsignedBigInteger | 66000000 | > 0 |
| mechanics_per_shift | unsignedInteger | 2 | 1–20 |
| minutes_per_shift | unsignedInteger | 480 | 60–720, kelipatan 30 |
| shifts_per_day | unsignedInteger | 3 | 1–3 |
| days_per_week | unsignedInteger | 7 | 1–7 |
| default_vst_minutes | unsignedInteger | 180 | 6–1440 |
| target_utilization_bp | unsignedInteger | 8000 | 5000–10000 |
| day_basis | string(10) | `covered` | `covered` / `calendar` |
| metrics_version | unsignedInteger | 1 | Dinaikkan setiap kali data berubah |

**`mechanics`**

| Kolom | Tipe | Keterangan |
|---|---|---|
| code | string(20) unique | Uppercase, dari sheet `Mekanik` |
| name | string | Nama lengkap |
| name_normalized | string index | Lowercase, trim, spasi dikompres |
| is_registered | boolean | `false` jika hanya muncul di sheet tanggal |

**`imports`**

| Kolom | Tipe | Keterangan |
|---|---|---|
| user_id | foreignId → users | |
| original_filename, stored_path | string | |
| file_hash | string(64) index | SHA-256 |
| period_year, period_month | unsignedInteger | Index (period_year, period_month, is_active) |
| status | string(30) | `ImportStatus`: queued, processing, completed, completed_with_warnings, failed |
| is_active | boolean default false | Maksimal 1 aktif per periode |
| sheets_read, rows_read, work_logs_created, blocks_created, anomaly_count | unsignedInteger default 0 | |
| warnings | text nullable (array) | Catatan non-anomali |
| error_message | text nullable | Pesan ramah untuk SOH |
| started_at, finished_at | dateTime nullable | |
| duration_ms | unsignedInteger nullable | |

**`work_logs`**: 1 baris data Excel valid. Baris kosong template dan baris konteks tidak disimpan.

| Kolom | Tipe | Keterangan |
|---|---|---|
| import_id | foreignId → imports cascadeOnDelete | |
| job_block_id | foreignId nullable → job_blocks nullOnDelete | |
| sheet_name | string(2) | `01`–`31` |
| excel_row | unsignedInteger | |
| row_seq | unsignedInteger | Urutan dalam import |
| work_date | date | Tanggal shift dimulai |
| period_year, period_month, iso_year, iso_week | unsignedInteger | |
| shift | string(10) nullable | `Shift`: morning, evening, overnight |
| mechanic_id | foreignId nullable → mechanics | |
| mechanic_raw | string nullable | |
| unit_number, mo_number | string nullable | Ternormalisasi |
| function_group, job_category | string nullable | |
| description, remarks | text nullable | |
| vst_raw_minutes | unsignedInteger nullable | VST yang ditulis eksplisit di baris |
| start_minute, finish_minute | unsignedInteger nullable | 0–1440 (menit sejak 00:00) |
| start_at, finish_at | dateTime nullable | |
| duration_minutes | unsignedInteger default 0 | |
| is_duration_valid | boolean | |
| carried_fields | text nullable (array) | Contoh `["date","shift","mechanic"]` |
| status_hit | string(10) nullable | `StatusHit`: done, pending |
| pending_reason_hit | string(20) nullable | `PendingReason`: waiting_part, move_job, hand_over |
| is_waiting_travel | boolean default false | |

Index: (work_date), (mo_number), (mechanic_id, work_date), (work_date, shift, mechanic_id), (import_id), (job_block_id).

**`job_blocks`**: 1 mekanik × 1 tanggal × 1 shift × 1 MO.

| Kolom | Tipe | Keterangan |
|---|---|---|
| job_block_code | string(120) unique | `yyyy-mm-dd\|S1\|MP\|MO\|seq` |
| display_job_id | string(30) | `dd\|S1\|MP\|seq` |
| import_id | foreignId → imports cascadeOnDelete | |
| work_date | date | |
| period_year, period_month | unsignedInteger | |
| shift | string(10) nullable | |
| mechanic_id | foreignId → mechanics | |
| mo_number | string index | |
| unit_number | string nullable | Unit pertama dalam blok |
| seq | unsignedInteger | |
| entry_count | unsignedInteger | |
| first_start_at, last_finish_at | dateTime nullable | |
| total_minutes | unsignedInteger | |
| vst_excel_minutes | unsignedInteger nullable | SUM `vst_raw_minutes` |
| vst_excel_count | unsignedInteger default 0 | |
| vst_manual_minutes | unsignedInteger nullable | Tidak pernah ditimpa import |
| vst_manual_by | foreignId nullable → users | |
| vst_manual_at | dateTime nullable | |
| block_status | string(10) nullable | `status_hit` terakhir dalam blok |
| exceeds_shift_limit | boolean default false | |

Index: (work_date, mechanic_id), (work_date, shift, mechanic_id, seq), (period_year, period_month).

**`work_orders`**: 1 MO unik lintas semua import aktif.

| Kolom | Tipe | Keterangan |
|---|---|---|
| mo_number | string unique | |
| unit_number | string nullable | Unit pertama |
| current_status | string(10) | `WorkOrderStatus`: done, pending (status terkini) |
| current_pending_reason | string(20) nullable | waiting_part, move_job, hand_over, no_keyword |
| first_work_date, last_work_date | date | |
| status_date | date nullable | Tanggal keyword status terakhir |
| total_minutes, block_count, mechanic_count, entry_count | unsignedInteger | |

**`anomalies`**

| Kolom | Tipe | Keterangan |
|---|---|---|
| import_id | foreignId → imports cascadeOnDelete | |
| code | string(40) index | `AnomalyCode` (§8) |
| severity | string(10) | `Severity`: error, warning |
| sheet_name | string(2) nullable | |
| excel_row | unsignedInteger nullable | |
| work_date | date nullable index | |
| work_log_id | foreignId nullable → work_logs cascadeOnDelete | |
| job_block_id | foreignId nullable → job_blocks nullOnDelete | |
| mechanic_id | foreignId nullable → mechanics nullOnDelete | |
| message | string(500) | |
| context | text nullable (array) | |

**`daily_workloads`**: 1 baris per tanggal Covered. Dibangun ulang penuh setelah setiap import (§7.9). Tanpa timestamps; memakai `built_at`.

| Kolom | Tipe | Keterangan |
|---|---|---|
| work_date | date unique | |
| period_year, period_month, iso_year, iso_week | unsignedInteger | |
| has_data | boolean | Minimal 1 work_log pada hari itu |
| active_mo_count | unsignedInteger | F1 |
| vst_demand_minutes | unsignedInteger | F2 |
| vst_default_minutes | unsignedInteger | Bagian F2 yang bersumber dari Default |
| recorded_minutes | unsignedInteger | |
| waiting_travel_minutes | unsignedInteger | |
| waiting_travel_ratio_bp | unsignedInteger | F4 |
| backlog_pending_mo | unsignedInteger | F3 |
| backlog_vst_minutes | unsignedInteger | Atribut pendukung untuk kebutuhan |
| active_mechanic_count | unsignedInteger | F5 |
| billed_minutes | unsignedInteger | |
| utilization_bp | unsignedInteger | |
| is_censored | boolean | §9.8 |
| built_at | dateTime | |

**`clustering_runs`**

| Kolom | Tipe | Keterangan |
|---|---|---|
| uuid | uuid unique | |
| user_id | foreignId → users | |
| status | string(20) | `RunStatus`: queued, running, completed, failed |
| unit | string(10) | `AnalysisUnit`: daily, weekly |
| date_from, date_to | date | |
| exclude_incomplete | boolean | |
| requested_features, used_features, dropped_features | text (array) | |
| k_max_effective | unsignedInteger nullable | |
| n_points | unsignedInteger nullable | |
| selected_k | unsignedInteger nullable | |
| selection_reason | string(20) nullable | max_silhouette / tie_smaller_k |
| silhouette | double nullable | |
| quality_flag | string(10) nullable | ok / weak |
| random_state, n_init | unsignedInteger | 42, 10 |
| settings_snapshot | text (array) | {mechanics_per_shift, minutes_per_shift, shifts_per_day, target_utilization_bp, default_vst_minutes} |
| scaler_mean, scaler_scale | text nullable (array) | Urut sesuai `used_features` |
| warnings | text nullable (array) | |
| schema_version, script_version, sklearn_version | string(20) nullable | metadata kontrak keluaran mesin (`sklearn_version` diisi string versi paket, mis. `php-kmeans 2.2`) |
| error_code | string(30) nullable | §9.5 |
| error_message | text nullable | stderr, maksimal 10.000 karakter |
| exit_code | integer nullable | |
| started_at, finished_at | dateTime nullable | |
| duration_ms | unsignedInteger nullable | |

**`clustering_k_scores`**: clustering_run_id (FK cascade), k, silhouette (double), inertia (double), is_selected (boolean). Unique (clustering_run_id, k). Tanpa timestamps.

**`clustering_centroids`**

| Kolom | Tipe | Keterangan |
|---|---|---|
| clustering_run_id | foreignId cascadeOnDelete | |
| cluster_index | unsignedInteger | Indeks cluster internal mesin (tidak ditampilkan) |
| label_rank | unsignedInteger | 1 = beban terendah |
| label | string(20) | `ClusterLabel` |
| member_count | unsignedInteger | |
| centroid_scaled, centroid_raw | text (array) | |
| mean_vst_demand_minutes, mean_backlog_vst_minutes, need_minutes | unsignedInteger | |
| mechanics_per_day_needed, mechanics_per_shift_needed | unsignedInteger | |
| contract_mechanics_per_shift | unsignedInteger | |
| gap_vs_contract | integer | Boleh negatif |
| censored_share_bp, default_vst_share_bp | unsignedInteger | |
| max_member_distance | double | |

Unique (clustering_run_id, label_rank).

**`clustering_results`**: clustering_run_id (FK cascade), clustering_centroid_id (FK cascade), period_key string(10) (`2026-11-05` atau `2026-W45`), period_start, period_end (date), feature_values text (array, satuan asli), silhouette_sample double, distance_to_centroid double, is_censored boolean, is_outlier boolean. Unique (clustering_run_id, period_key). Tanpa timestamps.

**`activity_log`**: tabel bawaan `spatie/laravel-activitylog`. Model yang dicatat: `Setting` (`logOnlyDirty`, semua kolom kecuali `metrics_version`), `JobBlock` (hanya `vst_manual_minutes`), `ClusteringRun` (event completed/failed).

**Tabel tambahan yang dijelaskan**: tidak ada tabel bisnis di luar daftar brief. `jobs`, `failed_jobs`, `job_batches`, `sessions`, `cache`, `cache_locks`, dan `password_reset_tokens` adalah tabel bawaan Laravel. Nama `jobs` tetap milik queue, karena itu tabel MO bernama `work_orders`.

---

## 7. Algoritma Parser

### 7.1 Urutan `ProcessImportJob`

```text
imports.status = processing ; t0 = now
wb = WorkbookReader.open(path, sheetFilter = /^\s*\d{1,2}\s*$/ ∪ /^\s*mekanik\s*$/i, readDataOnly)
dict = MechanicDictionary.from(wb.sheet('Mekanik'))       # upsert mechanics, is_registered = true
rows = []
for sheet in wb.dateSheets() ordered by day:
    day = int(sheet.name)
    if day > daysInMonth(period): imports.warnings += "Sheet {name} di luar bulan; diabaikan"; continue
    header = HeaderLocator.locate(sheet)                    # §7.2
    if header null: anomaly HEADER_NOT_FOUND(sheet); continue
    rows += RowResolver.resolve(sheet, header, sheetDate)   # §7.3
for r in rows: ValueParser (§7.4) → DurationCalculator (§7.5) → MechanicResolver (§7.6)
               → KeywordClassifier (§7.7)
DB::transaction:                                            # target < 5 detik untuk 3.000 baris
    manual = { job_block_code → vst_manual } dari blok import aktif lama periode ini
    delete anomalies, job_blocks, work_logs milik import aktif lama (FK cascade dari imports tidak dipakai; delete eksplisit)
    insert work_logs (chunk 500)
    JobBlockBuilder (§7.8) → insert job_blocks; pulihkan vst_manual; update work_logs.job_block_id
    WorkOrderAggregator (§7.7) → upsert work_orders untuk mo_number lama ∪ baru
    AnomalyDetector (§8) → insert anomalies
    import lama is_active = false ; import ini is_active = true
DailyWorkloadBuilder.rebuildAll()                           # §7.9, transaksi terpisah
settings.metrics_version++ ; status = completed atau completed_with_warnings (anomaly_count > 0 atau warnings ≠ ∅)
on exception: rollback ; status = failed ; error_message = pesan ramah ; detail ke log
```

### 7.2 Header fleksibel (baris 4–8)

Normalisasi teks header: lowercase, trim, spasi dikompres, karakter `.` `(` `)` dihapus. Header dua baris (misalnya `Mech. Avl.` lalu `(hrs)`) dicocokkan juga dengan teks gabungan baris r dan r+1.

| Kanonik | Alias | Inti |
|---|---|---|
| date | date, tanggal, tgl | |
| shift | shift | ✔ |
| mechanic | mechanic, mekanik | ✔ |
| unit_number | unit number, unit no, unit | |
| mo_number | mo number, mo no, mo | ✔ |
| function_group | function group | |
| description | description, job description, deskripsi | ✔ |
| job_category | job category, activity type, category | |
| vst | vst, vst hrs | |
| start | start, start time, mulai | ✔ |
| finish | finish, finish time, end, selesai | ✔ |
| mech_avl | mech avl hrs, mech avl | |
| remarks | remarks, remark, keterangan | |

```text
for r in 4..8:
    map = { alias(norm(cell(r,c))) ?? alias(norm(cell(r,c)+' '+cell(r+1,c))) → c }  (kemunculan pertama)
    if CORE ⊆ keys(map): return Header(row=r, map, dataStart=r+1)
return null   # anomali HEADER_NOT_FOUND, context.missing = CORE − keys(map terbaik)
```

### 7.3 Carry-forward 2 level

`isBlank(r)` bernilai benar jika kolom date, shift, mechanic, unit_number, mo_number, function_group, description, job_category, vst, start, finish, dan remarks kosong semua. Kolom A, `No.`, dan `mech_avl` diabaikan. Baris kosong dilewati tanpa anomali dan tidak dihitung di `rows_read`. **VST tidak ikut carry-forward.**

```text
shift_ctx = {date:null, shift:null}                 # reset HANYA di awal sheet
block_ctx = {mechanic:null, unit:null, mo:null}
blank_run = 0
for r from header.dataStart to sheet.highestDataRow:
    if isBlank(r): blank_run++; if blank_run ≥ 50: break; block_ctx = reset(); continue
    blank_run = 0; rows_read++
    if filled(r.date):  shift_ctx.date  = r.date
    if filled(r.shift): shift_ctx.shift = r.shift
    mo_explicit  = filled(r.mo_number)               # termasuk "-" / "--"
    mo_value     = normalizeMo(r.mo_number)          # "-" / "--" → null
    mech_changed = filled(r.mechanic) and norm(r.mechanic) ≠ norm(block_ctx.mechanic)
    mo_changed   = mo_explicit and mo_value ≠ block_ctx.mo
    if mech_changed or mo_changed:
        block_ctx = { mechanic: r.mechanic ?? block_ctx.mechanic,
                      unit: r.unit_number,           # unit tidak diwarisi lintas blok
                      mo:   mo_explicit ? mo_value : null }
    elif filled(r.unit_number): block_ctx.unit = r.unit_number
    if empty(r.description) and empty(r.start) and empty(r.finish): continue   # baris konteks
    out = r ⊕ shift_ctx ⊕ block_ctx  (isi kolom kosong dari konteks)
    out.carried_fields = kolom ∈ {date, shift, mechanic, unit_number, mo_number} yang diisi konteks
    if out.date null: out.date = sheetDate; carried_fields += "date"
    emit out
```

Contoh sheet `05`:

| Baris | Date | Shift | Mech | MO | Description | Start | Finish | Hasil |
|---|---|---|---|---|---|---|---|---|
| 9 | 05/11 | S1 | MP | 2019… | Check brake | 07:00 | 09:00 | log1 |
| 10 | | | | | Replace pad | 09:00 | 11:30 | log2, carried = date, shift, mechanic, unit_number, mo_number |
| 11 | (kosong) | | | | | | | block_ctx reset |
| 12 | | | AR | 2020… | Service A | 12:30 | 15:00 | log3, shift tetap S1 (carried) |

### 7.4 Parsing nilai

| Field | Aturan |
|---|---|
| Waktu (Start/Finish) | (1) Angka: `f = v − floor(v)` jika v ≥ 1, lalu `menit = round(f × 1440)`. (2) DateTime: `H×60+i`. (3) Teks dengan regex `^(\d{1,2})[:.](\d{2})\s*(AM\|PM)?$` atau `^(\d{2})(\d{2})$`. AM/PM: `h = h mod 12 + (PM ? 12 : 0)`. (4) `24:00` = 1440. Selain itu dianggap tidak terparse, `null`, dan dicatat di context anomali `MISSING_START_OR_FINISH` bila pasangannya terisi |
| Formula | Dibaca nilai hasil hitungnya (`getCalculatedValue()`, fallback `getOldCalculatedValue()`). Perilakunya dengan `setReadDataOnly(true)` **perlu diverifikasi di dokumentasi PhpSpreadsheet** |
| Angka (VST) | Format Indonesia: jika ada `,` dan `.`, pemisah yang muncul terakhir adalah desimal dan yang lain dihapus. Jika hanya ada `,`, koma adalah desimal. Kosong, `-`, atau `0` → null. Negatif atau non-angka → null. Simpan `round(jam × 60)` |
| Date | Serial Excel, DateTime, atau teks `dd/mm/yyyy`, `dd-mm-yyyy`, `yyyy-mm-dd`. Jika gagal, dipakai tanggal sheet |
| Shift | Case-insensitive. {s1, 1, shift 1, morning, pagi, m} → morning. {s2, 2, shift 2, evening, sore, afternoon, e} → evening. {s3, 3, shift 3, overnight, night, malam, n} → overnight. Selain itu `shift = null` + anomali `UNKNOWN_SHIFT` |
| MO / Unit | Angka diubah ke string tanpa `.0` dan tanpa notasi ilmiah (`201961661878`). Trim, uppercase, spasi dikompres. `-`/`--` → null |

### 7.5 Durasi dan overnight

```text
if start null and finish null: dur = 0, valid = false                       (tanpa anomali)
elif start null xor finish null: dur = 0, valid = false, MISSING_START_OR_FINISH
else:
    s = work_date + start ; f = work_date + finish        # finish 1440 → work_date+1 00:00
    if shift = overnight: if start < 720: s += 1 hari ; if finish < 720: f += 1 hari
    elif finish = 0: f = work_date + 1 hari                # Finish 00:00 pada S1/S2 = tengah malam
    if f < s: dur = 0, valid = false, NEGATIVE_DURATION
    else: dur = (f − s) menit, valid = true                # s = f → 0, tanpa anomali
```

| Kasus | Hasil |
|---|---|
| S1 07:00–15:30 | 510 menit |
| S2 22:00–00:00 | 120 menit |
| S2 23:00–24:00 | 60 menit |
| S3 23:00–07:00 | 480 menit (start 23:00 hari D, finish 07:00 hari D+1) |
| S3 01:00–04:30 | 210 menit, tetap diatribusikan ke `work_date` sheet |
| S1 15:00–07:00 | 0, `NEGATIVE_DURATION` |
| S2 22:00–01:00 | 0, `NEGATIVE_DURATION` (lembur lintas malam = Fase 2) |
| Sheet `31` Oktober, S3 23:00–07:00 | 480 menit, masuk **Oktober** (bulan `work_date`); `finish_at` = 1 Nov 07:00 |

### 7.6 Resolusi mekanik

Urutan pencocokan: (1) `upper(trim(v))` terhadap `mechanics.code`; (2) `normName(v)` terhadap `mechanics.name_normalized`. Jika keduanya gagal, sistem membuat mekanik dengan `code = upper(v)` (dipotong 20 karakter), `name = v`, `is_registered = false`, dan mencatat anomali `UNKNOWN_MECHANIC`. Jam mekanik tersebut **tetap masuk Recorded**.

Sel berisi lebih dari satu mekanik (`MP/AR`) di MVP diperlakukan sebagai satu nilai tak dikenal sehingga memicu `UNKNOWN_MECHANIC`. Pemecahannya dikerjakan di Fase 2.

### 7.7 Klasifikasi keyword dan status MO

```text
teks = norm(description + " | " + remarks)     # NBSP/tab → spasi, kompres, trim; tanda baca dipertahankan
DONE     = /\b(ok|completed|ready)\b/i
PENDING  = /\b(hand over job|hand over|handover|over handle|overhandle|waiting part|move to|moved to|move job)\b/i
TRAVEL   = /\b(travel|travelling|traveling|waiting)\b/i       # dievaluasi pada description dan job_category
NEGASI   : keyword DONE diabaikan bila 1–2 kata sebelumnya mengandung \b(not|no|belum|blm|tidak|tdk)\b
status_hit         = jenis keyword valid dengan offset terbesar, atau null
pending_reason_hit = prioritas tertinggi di baris: waiting_part(1) > move_job(2) > hand_over(3)
is_waiting_travel  = TRAVEL cocok
```

Status MO dihitung dengan `WorkOrderStatusResolver::resolve($logs)`:
1. Urutkan log: `work_date`, urutan shift dari `Shift::order()` (morning=1, evening=2, overnight=3, null=4; dihitung di PHP, bukan kolom), `start_at` (null di akhir), `sheet_name`, `excel_row`.
2. Ambil log terakhir yang `status_hit` ≠ null.
3. Jika `done` → Done, tanpa alasan.
4. Jika `pending` → Pending, dengan alasan prioritas tertinggi dari log setelah Done terakhir (atau dari semua log jika tidak pernah Done).
5. Jika tidak ada keyword → Pending `no_keyword`, ditampilkan "Belum Ada Status".

Ada dua varian:
- **Terkini**: semua log. Disimpan di `work_orders.current_status`, dipakai Job Summary.
- **As-of tanggal X**: hanya log dengan `work_date ≤ X`. Dihitung on-the-fly oleh `WorkOrderStatusResolver::asOf()`, dipakai Dashboard dan `daily_workloads`.

**Tabel uji keyword wajib (21 kasus):**

| # | Teks | status_hit | pending_reason_hit |
|---|---|---|---|
| 1 | Replace broken bolt | null | null |
| 2 | Change socket relay | null | null |
| 3 | Remove top cover | null | null |
| 4 | Test run OK | done | null |
| 5 | Job completed | done | null |
| 6 | Unit READY for operation | done | null |
| 7 | Waiting part; move job to RTP0174 | pending | waiting_part |
| 8 | Hand over job to night shift | pending | hand_over |
| 9 | Moved to workshop bay 2 | pending | move_job |
| 10 | Hand over, waiting part from WH | pending | waiting_part |
| 11 | Hand over to next shift, unit ready | done | hand_over |
| 12 | ok. / (OK) / OK, | done | null |
| 13 | Bookcase / Okay | null | null |
| 14 | Overhandle to S2 | pending | hand_over |
| 15 | Over handle job to night shift | pending | hand_over |
| 16 | Handover unit to evening shift | pending | hand_over |
| 17 | Remove top cover, handover | pending | hand_over |
| 18 | Unit not ready | null | null |
| 19 | Test not ok, waiting part | pending | waiting_part |
| 20 | Belum ready | null | null |
| 21 | Not ok, re-test ok | done | null |

### 7.8 Pembentukan blok

```text
groups = work_logs where mo_number ≠ null and mechanic_id ≠ null
         grouped by (work_date, shift ?? 'X', mechanic_id, mo_number), urut kemunculan pertama
for g: seq = urutan g dalam (work_date, shift, mechanic_id), mulai 1
       shift_code = morning→S1, evening→S2, overnight→S3, null→SX
       job_block_code = "{Y-m-d}|{shift_code}|{mechanic.code}|{mo_number}|{seq}"
       display_job_id = "{d}|{shift_code}|{mechanic.code}|{seq}"     # d = 2 digit
       total_minutes = Σ duration_minutes ; vst_excel_minutes = Σ vst_raw_minutes (null jika tak ada)
       block_status = status_hit terakhir dalam g
pulihkan vst_manual: (1) job_block_code identik ; (2) fallback (work_date, shift, mechanic.code, mo_number) bila tepat 1 kandidat
VST manual yang tidak menemukan pasangan → activity log "vst_manual_dropped" {job_block_code, minutes} (tidak hilang diam-diam)
```

MO yang sama muncul lagi pada mekanik + tanggal + shift yang sama (setelah baris kosong atau setelah MO lain) **digabung ke satu blok**. Akibatnya kombinasi (tanggal, shift, mekanik, MO) unik, VST tidak terhitung ganda, dan `seq` hanya berubah jika urutan kemunculan antar-MO berubah.

### 7.9 `DailyWorkloadBuilder.rebuildAll()`

`daily_workloads` dihapus lalu dibangun ulang untuk seluruh tanggal Covered dari semua import aktif (≤ 366 baris per tahun data). Untuk setiap tanggal d:

```text
blocks_d   = job_blocks dengan work_date = d ; logs_d = work_logs valid dengan work_date = d
active_mo_count       = distinct mo_number(blocks_d)
vst_demand_minutes    = Σ VST_eff(b), b ∈ blocks_d (dengan total_minutes > 0)
vst_default_minutes   = Σ V0 untuk blok yang bersumber dari Default
recorded_minutes      = Σ duration_minutes(logs_d)
waiting_travel_minutes= Σ duration_minutes(logs_d where is_waiting_travel)
waiting_travel_ratio_bp = recorded_minutes > 0 ? round(10000 × waiting_travel_minutes ÷ recorded_minutes) : 0
P = MO dengan status as-of akhir (d−1) = pending dan last activity ∈ [d−14, d−1]
backlog_pending_mo    = |P|
backlog_vst_minutes   = Σ_{m ∈ P, m tidak dikerjakan pada d, alasan ≠ waiting_part}
                         VST_eff(blok terakhir m) × (sumber Default ? 0,5 : 1)   (dibulatkan ke menit)
active_mechanic_count = distinct mechanic_id(logs_d where duration_minutes > 0)
billed_minutes        = M × minutes_per_shift × S
utilization_bp        = round(10000 × recorded_minutes ÷ billed_minutes)
is_censored           = utilization_bp ≥ 9500 or recorded_minutes > billed_minutes
has_data              = |logs_d| > 0
```

---

## 8. Katalog Anomali MVP (7 kode)

| Kode | Severity | Kondisi | Penanganan | Granularitas |
|---|---|---|---|---|
| `HEADER_NOT_FOUND` | error | Header inti tidak lengkap di baris 4–8 | Sheet dilewati | 1 per sheet |
| `UNKNOWN_SHIFT` | error | Nilai Shift tidak dikenali (§7.4) | `shift = null`; jam masuk Recorded, tidak masuk tabel per shift | 1 per baris |
| `UNKNOWN_MECHANIC` | warning | Mekanik tidak cocok dengan kode maupun nama | Mekanik `is_registered=false`; jam masuk Recorded | 1 per (import, nilai), `context.occurrences` |
| `MISSING_START_OR_FINISH` | warning | Hanya satu dari Start/Finish ter-parse | Durasi 0 | 1 per baris |
| `NEGATIVE_DURATION` | error | Finish < Start setelah aturan §7.5 | Durasi 0 | 1 per baris |
| `HOURS_WITHOUT_MO` | warning | Durasi > 0 dan `mo_number` null | Masuk Recorded, tidak membentuk blok, tidak masuk Efficiency | 1 per baris |
| `EXCEEDS_MAX_SHIFT_HOURS` | warning | Σ `duration_minutes` per (work_date, shift, mechanic_id) > `minutes_per_shift` (480 tepat = OK) | Tidak dipotong; blok terkait `exceeds_shift_limit = true` | 1 per kombinasi |

Contoh pesan `EXCEEDS_MAX_SHIFT_HOURS`: "MP · 01 Nov 2026 · S1: 9,50 jam (batas 8,00 jam, lebih 1,50 jam)". Perubahan `minutes_per_shift` di Asumsi Kontrak memicu `ReevaluateShiftLimitJob`, yang menghapus anomali kode ini lalu menghitungnya ulang untuk semua import aktif.

---

## 9. Kamus Rumus

### 9.1 Konvensi dan contoh baku

Simbol: `F` = weekly_fee_rupiah, `M` = mechanics_per_shift, `Hm` = minutes_per_shift (H = Hm/60 jam), `S` = shifts_per_day, `W` = days_per_week, `V0` = default_vst_minutes, `U*` = target_utilization_bp/10000, `D` = jumlah hari periode.

**Contoh baku** yang dipakai di semua dokumen: November 2026, D = 30, setting default (F = 66.000.000, M = 2, H = 8, S = 3, W = 7, V0 = 180, U* = 0,80). Recorded = 60.480 menit. Blok valid: total_minutes 43.200 (720 jam), VST efektif 37.800 menit (630 jam), di antaranya 10.800 menit (180 jam) dari Default.

Pembagian dengan nol menghasilkan `null` dan ditampilkan `—`. Format tampilan: jam 2 desimal (`1.008,00`), persen 1 desimal (`70,0%`), rupiah tanpa desimal (`Rp198.000.000`).

### 9.2 Periode dan basis hari

| Basis | `D` |
|---|---|
| `covered` (default) | Untuk tiap bulan yang punya import aktif: tanggal 1 sampai tanggal sheet terakhir yang punya ≥ 1 work_log. Bulan tanpa import tidak dihitung |
| `calendar` | Jumlah hari kalender penuh periode (bulan: 28–31; Full Year: 365/366) |

Jika ada hari dalam rentang Covered dengan `has_data = false`, Dashboard menampilkan banner "Data tidak lengkap: N hari tanpa catatan (tgl …)". Hari-hari itu tetap dihitung di Billed karena kontrak tetap berjalan.

Minggu-dalam-bulan: W1 = tgl 1–7, W2 = 8–14, W3 = 15–21, W4 = 22–28, W5 = 29–akhir. Mode AI mingguan memakai minggu ISO (Senin–Minggu) yang lengkap 7 hari.

### 9.3 Tabel rumus

| ID | Nama | Rumus | Penyebut | Edge case | Contoh |
|---|---|---|---|---|---|
| R-01 | Billed Minutes | `D × M × Hm × S` | — | — | 30 × 2 × 480 × 3 = 86.400 menit = **1.440 jam** |
| R-02 | Recorded Minutes | Σ `work_logs.duration_minutes` (valid) di periode, termasuk tanpa MO dan mekanik tak dikenal | — | Tidak dipotong | 60.480 menit = **1.008 jam** |
| R-03 | Utilization | R-02 ÷ R-01 | R-01 | Boleh > 100% | 60.480 ÷ 86.400 = **70,0%** |
| R-04 | Idle Hours | R-01 − R-02; jika negatif ditampilkan sebagai "Over Contract" | — | — | 86.400 − 60.480 = 25.920 menit = **432 jam** |
| R-05 | Contract hours/week | `M × H × S × W` | — | — | 2 × 8 × 3 × 7 = **336 jam** |
| R-06 | Rate per mekanik-jam | `F ÷ R-05` | R-05 | — | 66.000.000 ÷ 336 = **Rp196.429** (196.428,57) |
| R-07 | Fee periode | `round(F × D ÷ 7)` | 7 | Prorata hari kalender, bukan W | 66.000.000 × 30 ÷ 7 = **Rp282.857.143** |
| R-08 | Nilai Recorded Hours | `round(R-02 × F ÷ (M × Hm × S × W))` | — | Integer tanpa pembulatan antara | 60.480 × 66.000.000 ÷ 20.160 = **Rp198.000.000** |
| R-09 | VST efektif blok | `vst_manual_minutes ?? vst_excel_minutes ?? V0` | — | V0 dari settings saat ini (retroaktif) | Blok tanpa VST → 180 menit |
| R-10 | Efficiency | Σ R-09 ÷ Σ `total_minutes`, untuk blok dengan total_minutes > 0 | Σ jam aktual blok | Tidak dibatasi 100% | 37.800 ÷ 43.200 = **87,5%** |
| R-11 | % VST dari Default | Σ R-09 (sumber Default) ÷ Σ R-09 | Σ VST efektif | Jika > 30%, badge kuning | 10.800 ÷ 37.800 = **28,6%** |
| R-12 | MO aktif | distinct `mo_number` dari blok di periode | — | — | 210 |
| R-13 | MO Done / Pending | Status as-of akhir periode atas R-12 | — | Σ alasan = Pending | Done 150; Pending 60 = WP 25 + MJ 10 + HO 15 + Belum Ada Status 10 |
| R-14 | Job Done % | Done ÷ R-12 | R-12 | 0 MO → `—` | 150 ÷ 210 = **71,4%** |
| R-15 | Rata-rata jam per MO | Σ total_minutes blok periode ÷ R-12 | R-12 | — | 43.200 ÷ 210 = 205,7 menit = **3,43 jam** |
| R-16 | Utilization per shift | Recorded shift ÷ (`D × M × Hm`) | D × M × Hm | Shift > S → penyebut 0 → `—` | Morning: 21.600 ÷ 28.800 = **75,0%** |
| R-17 | Utilization per mekanik | Recorded mekanik ÷ (shift tercatat × Hm) | shift tercatat mekanik | Penyebut berbeda dari R-16 (catatan UI) | MP: 9.600 ÷ (21 × 480 = 10.080) = **95,2%** |
| R-18 | Efficiency per mekanik | Σ R-09 ÷ Σ total_minutes, untuk blok mekanik | — | — | MP: 9.000 ÷ 9.600 = **93,8%** |
| R-19 | Pelanggaran batas shift | jumlah `EXCEEDS_MAX_SHIFT_HOURS` dengan work_date di periode | — | — | 3 |
| R-20 | Std Hours Earned | Σ R-09 ÷ 60 | — | — | 37.800 ÷ 60 = **630 jam** |

`shift tercatat` (R-17) adalah jumlah kombinasi distinct (work_date, shift) di mana mekanik punya menit > 0. **Catatan UI R-16 vs R-17:** R-16 memakai kapasitas kontrak sebagai penyebut, sedangkan R-17 memakai kehadiran mekanik. Karena penyebutnya berbeda, Σ per mekanik ≠ total per shift. Tooltip menjelaskan perbedaan ini.

`days_per_week` (W) hanya dipakai di R-05, R-06, dan R-08. Billed (RSK-01) memakai semua hari periode (keputusan tetap).

### 9.4 Rumus modul AI (rincian di §9.5–9.9)

| ID | Nama | Rumus | Contoh |
|---|---|---|---|
| R-21 | kebutuhan_jam_cluster | `(mean vst_demand_minutes + mean backlog_vst_minutes) ÷ 60` atas anggota cluster | (2.880 + 720) ÷ 60 = **60,0 jam** |
| R-22 | kapasitas_efektif_per_mekanik_per_hari | `H × S × U*` | 8 × 3 × 0,80 = **19,2 jam** |
| R-23 | mekanik_per_hari | `ceil(R-21 ÷ R-22)` | ceil(3,125) = **4** |
| R-24 | mekanik_per_shift | `ceil(R-23 ÷ S)` | ceil(4 ÷ 3) = **2** |
| R-25 | selisih_dengan_kontrak | `R-24 − M` | 2 − 2 = **0** |

> ⚠ **Risiko RSK-08 (§11.3).** R-22 mengasumsikan satu mekanik mengisi ketiga shift (24 jam/hari), lalu R-24 membagi dengan S sekali lagi. Pada contoh di atas, kebutuhan 60 jam/hari dinyatakan cukup dengan 2 mekanik/shift, padahal kapasitas efektif kontrak hanya 2 × 3 × 8 × 0,8 = 38,4 jam/hari. Rumus berbasis slot (`ceil(60 ÷ (8 × 0,8)) = 10` slot → `ceil(10 ÷ 3) = 4` mekanik/shift, selisih +2) dicatat sebagai **OQ-01** untuk dosen. Rumus diisolasi di `CapacityCalculator::calculate()` sehingga penggantiannya cukup di satu method + test.

### 9.5 Modul AI

**Unit analisis.** Satu titik data adalah satu **hari** (default) dari `daily_workloads`. Opsi lainnya satu **minggu ISO** lengkap; nilai fitur minggu = rata-rata harian, sehingga satuannya tetap per hari dan rumus kapasitas tidak berubah.

Alasan memilih unit hari: jumlah sampel ±30 titik per bulan dan ±90 per triwulan, dan pertanyaan bisnisnya memang "hari seperti apa butuh berapa mekanik".

Keterbatasan:
- Hari yang berurutan saling berkorelasi.
- Mode mingguan butuh ≥ 2 bulan data.
- Pola musiman tidak tertangkap dengan data < 3 bulan.
- Data awal adalah data sintetis.

**Fitur final (5 fitur clustering):**

| # | Fitur | Rumus (§7.9) | Contoh hari | Relevansi |
|---|---|---|---|---|
| F1 | `active_mo_count` | distinct MO dengan blok hari itu | 9 | Jumlah pekerjaan paralel |
| F2 | `vst_demand_minutes` | Σ VST efektif blok | 2.160 (36 jam) | Beban standar, independen dari kapasitas |
| F3 | `backlog_pending_mo` | MO Pending terbawa (≤ 14 hari) | 5 | Keterlambatan |
| F4 | `waiting_travel_ratio_bp` | menit waiting/travel ÷ recorded | 1.200 (12,0%) | Waktu tidak produktif |
| F5 | `active_mechanic_count` | mekanik dengan menit > 0 | 6 | Kapasitas yang hadir |

Fitur yang **ditolak**:
- `recorded_minutes`: tersensor kapasitas (§9.8) dan sangat berkorelasi dengan F2 dan F5.
- `utilization_bp`: sama dengan `recorded_minutes ÷ konstanta`, jadi kolinear sempurna.

Keduanya tetap disimpan dan dipakai untuk penanda tersensor. Skrip mengeluarkan korelasi Pearson; jika |r| > 0,95, run menampilkan peringatan (fitur tidak dibuang otomatis).

**Preprocessing:**

| Masalah | Penanganan |
|---|---|
| Kosong | Hari `has_data = false` dibuang jika `exclude_incomplete` (default ya); jika tidak, semua fiturnya 0. F4 bernilai 0 bila recorded 0 |
| Outlier | Tidak dibuang. Titik dengan \|z\| > 3 pada fitur mana pun ditandai `is_outlier` |
| Std = 0 | Fitur dibuang dan dicatat di `dropped_features`. Jika fitur tersisa < 2 → galat `ZERO_VARIANCE` |
| Normalisasi | **Z-score** (`StandardScaler`, ddof = 0). Min-max ditolak karena terlalu dipengaruhi satu nilai ekstrem pada n kecil |

**Pemilihan k:**

```text
K_max = min(5, n − 1)
for k in 2..K_max: KMeans(k, n_init, random_state=42, max_iter=300) → silhouette & inertia   # compare()
pengguna memilih k manual → run final dengan params.k_fixed = k pilihan
selected_k = k_fixed                                                        # selection_reason = manual
quality_flag = s[selected_k] < 0,25 ? "weak" : "ok"
# fallback tanpa k_fixed: pilih silhouette tertinggi; skor mirip (≤ 0,02) → k terkecil
```

Halaman `KMeansManual` menampilkan tabel perbandingan k (silhouette + inersia); pengguna memilih k sendiri. Contoh: s = {2: 0,48, 3: 0,57, 4: 0,56, 5: 0,41}; jika pengguna memilih k = 4 maka run final memakai k = 4.

### 9.6 Syarat minimum dan galat

| error_code | Kondisi | Pesan untuk SOH |
|---|---|---|
| `INSUFFICIENT_DATA` | harian n < 20, mingguan n < 8 | "Data tidak cukup: {n} {hari/minggu} valid pada {dari}–{sampai}; minimal {20/8}. Perluas rentang atau impor bulan lain." |
| `ZERO_VARIANCE` | Fitur tersisa < 2 | "Fitur {daftar} bernilai konstan sehingga tidak dapat dikelompokkan." |
| `ENVIRONMENT` | Mesin K-Means tidak siap | "Mesin K-Means tidak siap. Periksa instalasi paket php-kmeans." |
| `TIMEOUT` | Melebihi batas waktu proses | "Analisis melebihi batas waktu 120 detik." |
| `BAD_OUTPUT` | Keluaran tidak valid atau `schema_version` ≠ 1.0 | "Hasil analisis tidak dapat dibaca." |
| `INVALID_INPUT` | Input tidak valid | "Input analisis tidak valid." |
| `UNEXPECTED` | Galat lain | "Terjadi galat tak terduga. Detail tersimpan di riwayat run." |

Pemeriksaan n dilakukan di PHP sebelum dispatch dan diulang di mesin K-Means. Silhouette secara matematis butuh 2 ≤ k ≤ n − 1; ambang 20 dipilih agar setiap cluster punya cukup anggota untuk ditafsirkan.

### 9.7 Pelabelan, saran periode baru, dan kontrak I/O

**Label deterministik.** Centroid diurutkan menurut (mean `vst_demand_minutes` naik, mean `active_mo_count` naik, cluster_index naik), lalu diberi label berdasarkan k:

| k | Label |
|---|---|
| 2 | Ringan, Puncak |
| 3 | Ringan, Normal, Puncak |
| 4 | Ringan, Normal, Tinggi, Puncak |
| 5 | Sangat Ringan, Ringan, Normal, Tinggi, Puncak |

Nomor cluster internal mesin tidak ditampilkan dan tidak di-assert di test. Pengurutan memakai `vst_demand_minutes` raw dari `daily_workloads`, meskipun F2 dinonaktifkan dari clustering.

**Saran periode baru** (`NearestCentroidMatcher`, PHP):

```text
Mode A — pilih rentang tanggal: x = rata-rata fitur daily_workloads rentang tsb.
Mode B — input: active_mo_count, vst_demand (jam), backlog_pending_mo (wajib); fitur lain = median anggota run
z = (x[used] − scaler_mean) ÷ scaler_scale ;  c* = argmin ‖z − centroid_scaled‖₂
tampil: label c*, mechanics_per_shift_needed c*, gap_vs_contract c*,
        risiko keterlambatan: Tinggi jika label ∈ {Tinggi, Puncak} atau backlog ≥ P75 run; Sedang jika Normal; selain itu Rendah
        peringatan "di luar jangkauan historis" jika jarak > max_member_distance c*
```

**Kontrak I/O** (`schema_version = "1.0"`). Mesin K-Means berjalan di dalam proses PHP (`PhpKMeansRunner`), menerima array input yang sama dan mengembalikan array keluaran berskema sama; tidak ada proses eksternal.

- Galat dilempar sebagai `KMeansRunnerException` dengan `AiErrorCode` (`INVALID_INPUT`, `INSUFFICIENT_DATA`, `ZERO_VARIANCE`, dst.).

Input:

```json
{"schema_version":"1.0","run_uuid":"9b1f0c3e-6a2d-4c55-9f1e-2f6b8d7a1c00",
 "params":{"k_min":2,"k_max":5,"random_state":42,"n_init":10,"max_iter":300,
           "tie_tolerance":0.02,"weak_threshold":0.25,"min_points":20,"outlier_z":3.0},
 "feature_names":["active_mo_count","vst_demand_minutes","backlog_pending_mo",
                  "waiting_travel_ratio_bp","active_mechanic_count"],
 "points":[{"id":"2026-11-01","values":[5,1110,2,900,4]},
           {"id":"2026-11-02","values":[9,2160,5,1200,6]}]}
```

Output sukses (`labels` dipersingkat; berlaku `raw = scaled × scale + mean`, contoh 1,24 × 708 + 2.004 = 2.881,9 ≈ 2.880):

```json
{"schema_version":"1.0","status":"ok","script_version":"2.0.0","sklearn_version":"php-kmeans 2.2",
 "n_points":30,"used_features":["active_mo_count","vst_demand_minutes","backlog_pending_mo",
 "waiting_travel_ratio_bp","active_mechanic_count"],"dropped_features":[],
 "scaler":{"mean":[9.1,2004,4.6,1150,5.6],"scale":[3.2,708,2.9,420,0.9]},
 "k_scores":[{"k":2,"silhouette":0.4812,"inertia":88.1},{"k":3,"silhouette":0.5731,"inertia":51.3},
             {"k":4,"silhouette":0.5598,"inertia":41.0},{"k":5,"silhouette":0.4105,"inertia":35.2}],
 "selected_k":3,"selection_reason":"max_silhouette","silhouette":0.5731,"quality_flag":"ok",
 "centroids":[{"cluster_index":0,"member_count":12,"scaled":[-0.03,-0.01,-0.21,0.0,0.11],"raw":[9.0,1997,4.0,1150,5.7]},
              {"cluster_index":1,"member_count":10,"scaled":[-1.03,-1.14,-0.90,-0.36,-1.0],"raw":[5.8,1197,2.0,1000,4.7]},
              {"cluster_index":2,"member_count":8,"scaled":[1.53,1.24,1.86,0.48,0.89],"raw":[14.0,2882,10.0,1350,6.4]}],
 "labels":[{"id":"2026-11-01","cluster_index":1,"silhouette_sample":0.612,"distance_to_centroid":0.74,"is_outlier":false}],
 "correlation":[[1.0,0.91,0.66,0.05,0.71]],"warnings":[]}
```

Output galat (exit 4):

```json
{"schema_version":"1.0","status":"error","error_code":"INSUFFICIENT_DATA",
 "message":"n_points=12 < min_points=20","details":{"n_points":12,"min_points":20}}
```

**Implementasi saat ini:**

- `PhpKMeansRunner`: mesin PHP memakai `bdelespierre/php-kmeans`; `compare()` mengembalikan perbandingan kandidat k, `run()` menjalankan k final (`params.k_fixed` untuk pilihan manual). Standarisasi z-score, fitur konstan dibuang, inisialisasi k-means++ diulang (`n_init`) dengan seed tetap, Silhouette dihitung di PHP.
- `RunClusteringJob`: memanggil `PhpKMeansRunner`, memvalidasi skema keluaran, lalu `ClusteringRunPersister` menyimpan hasil dalam satu transaksi.
- `ClusteringRun.engine`: `php` untuk mesin aktif; nilai `python` dipertahankan hanya sebagai penanda arsip run lama.
- Tidak ada runtime Python, `requirements.txt`, atau `ai:check` yang dibutuhkan aplikasi.

### 9.8 Bias data tersensor (keterbatasan resmi)

Pada hari sibuk, Recorded mentok di sekitar Billed (48 jam/hari), jadi Recorded mencerminkan kapasitas, bukan kebutuhan. Mitigasinya:
1. Kebutuhan (R-21) memakai VST + backlog, bukan Recorded.
2. F3 (backlog) ikut sebagai fitur clustering.
3. Penanda `is_censored` (utilization ≥ 95% atau Recorded > Billed).
4. Cluster dengan > 30% anggota tersensor menampilkan: "Sebagian besar hari pada kelompok ini memakai ≥ 95% kapasitas kontrak; kebutuhan sebenarnya kemungkinan lebih besar."
5. Cluster dengan `default_vst_share_bp` > 3000 menampilkan: "Kebutuhan banyak memakai VST default 3 jam."

Keterbatasan resmi yang ditampilkan: **rekomendasi adalah estimasi deskriptif dan batas bawah kebutuhan pada hari tersensor.**

### 9.9 Klaim

Banner tetap di halaman K-Means Clustering, Hasil Analisis, dan kartu Dashboard: *"Estimasi deskriptif dari pola historis (data awal sintetis). K-Means hanya mengelompokkan hari; angka kebutuhan mekanik dihitung rumus kapasitas dari centroid. Bukan prediksi pasti dan bukan penilaian kinerja resmi."*

---

## 10. Non-Fungsional

| ID | Kebutuhan | Target terukur |
|---|---|---|
| NFR-01 | Waktu import | 3.000 baris (1 bulan sintetis) dari upload sampai `completed` ≤ 60 detik di laptop dev (PHP 8.3, SSD) |
| NFR-02 | Memori | Job import ≤ 256 MB (`memory_limit`); read filter hanya memuat kolom A–Z dan sheet terfilter |
| NFR-03 | Dashboard | Render pertama ≤ 3 detik untuk 1 tahun data (±36.000 work_logs); render berikutnya dari cache ≤ 1 detik |
| NFR-04 | K-Means | n ≤ 366 titik selesai ≤ 30 detik; timeout keras 120 detik |
| NFR-05 | SQLite locking | `PRAGMA journal_mode=WAL`, `busy_timeout=5000`, `synchronous=NORMAL` (via `config/database.php` key sqlite `busy_timeout`/`journal_mode`; **perlu diverifikasi di dokumentasi Laravel 13**, fallback `DB::statement` di `AppServiceProvider`). 1 queue worker. Transaksi tulis import ≤ 5 detik (parse di luar transaksi). `ProcessImportJob` `tries=2`, `backoff=10` |
| NFR-06 | Keamanan file | Hanya `.xlsx` (ekstensi + MIME), ≤ 20 MB, disimpan di disk `local` (tidak publik), nama file = hash, PhpSpreadsheet `setReadDataOnly(true)`, tidak mengeksekusi makro (format `.xlsm` ditolak) |
| NFR-07 | Keamanan aplikasi | Semua halaman di balik auth, CSRF bawaan, password bcrypt, `.env` tidak di-commit |
| NFR-08 | Backup | `php artisan app:backup` menyalin `database/database.sqlite` ke `storage/app/backups/{Ymd-His}.sqlite` dengan `VACUUM INTO`; dijalankan manual sebelum re-import |
| NFR-09 | Audit | Perubahan settings, VST manual, VST manual yang hilang saat re-import, dan run AI tercatat di `activity_log` |
| NFR-10 | Kualitas kode | `vendor/bin/pint --format agent` bersih; `php artisan test` hijau |

---

## 11. Test, Data Uji, Risiko

### 11.1 Strategi test

| Lapisan | Alat | Isi |
|---|---|---|
| Unit | PHPUnit | ValueParser (waktu TP-01..12, angka), DurationCalculator (§7.5), HeaderLocator, RowResolver (carry-forward), KeywordClassifier (21 kasus), WorkOrderStatusResolver, JobBlockBuilder, MetricsService (R-01..R-20 dengan contoh baku), CapacityCalculator (R-21..R-25), ClusterLabeler, NearestCentroidMatcher, PhpKMeansRunner |
| Feature | PHPUnit + SQLite in-memory | Import golden `.xlsx` end-to-end, re-import atomik (exception → data lama utuh), preservasi VST manual, anomali 7 kode, Filament page render (`livewire()` test), auth (register 404, throttle), RunClusteringJob dengan mesin PHP, dashboard widget, akun karyawan, API v1/v2 |
| Manual | Browser | Checklist per FEAT (engineering.md) |

**Aturan test AI:** dilarang meng-assert nomor `cluster_index`. Yang di-assert adalah sifat hasil:
- titik dari blob yang sama berada di cluster yang sama, dan blob berbeda berada di cluster berbeda;
- `selected_k == 3` untuk fixture 3 blob;
- `silhouette > 0,7`;
- label urutan beban benar (blob VST terkecil diberi label "Ringan").

**Fixture blob (deterministik).** `numpy.random.default_rng(7)`, 3 blob × 10 titik, 5 fitur. Pusat blob: [4, 900, 1, 500, 4], [9, 2100, 5, 1200, 6], [15, 3300, 11, 1800, 8]. Standar deviasi per fitur: [0,5, 60, 0,5, 50, 0,3].

### 11.2 Data uji sintetis (FEAT-02)

`php artisan app:generate-daily-report {year} {month} --seed=42 --dirty` menghasilkan `.xlsx` dengan sheet `01`..`akhir` dan sheet `Mekanik` (6 mekanik).

- **Pola harian (seed tetap):** 30% Ringan (4–6 MO, VST 15–20 jam), 45% Normal (8–10 MO, 32–38 jam), 25% Puncak (13–16 MO, 46–54 jam, backlog tinggi, mekanik sering > 8 jam).
- **Kasus kotor (`--dirty`):**
  - header di baris 5 pada sebagian sheet dan baris 7 pada sheet lain;
  - baris kosong pemisah dan sel kosong carry-forward;
  - MO `-`, Finish 00:00, overnight 23:00–07:00, Finish < Start;
  - nilai shift `Pagi`/`3`, satu sheet tanpa kolom Finish (HEADER_NOT_FOUND);
  - nama lengkap mekanik vs kode, mekanik `MP/AR` (UNKNOWN_MECHANIC), mekanik tak terdaftar `XYZ`;
  - waktu dalam bentuk teks `07.30` dan `7:30 PM`, VST `2,5`;
  - satu sheet kosong (memicu banner data tidak lengkap).
- **Golden fixture:** `tests/Fixtures/golden-2026-11.xlsx` dibuat oleh generator dengan seed 1, ditambah `tests/Fixtures/golden-2026-11.expected.json` yang dihitung tangan untuk 3 hari pertama.

### 11.3 Risiko

| ID | Risiko | Dampak | Mitigasi |
|---|---|---|---|
| RSK-01 | Filament 5 / Livewire 4 belum kompatibel dengan Laravel 13 atau API berbeda dari asumsi | Blok total | Hari 1 jam pertama: `composer require filament/filament:"^5.0"` dan buat panel. Nama API yang ditandai "perlu diverifikasi" dicek di dokumentasi |
| RSK-02 | Struktur Daily Report riil berbeda dari AS-01 | Parser salah | Header berbasis alias; uji ke file riil begitu tersedia (OQ-02) |
| RSK-03 | SQLite `database is locked` | Import gagal | NFR-05 |
| RSK-04 | Mesin K-Means PHP bermasalah pada data tertentu (cluster kosong, konvergensi lambat) | Hasil gagal atau tidak stabil | `PhpKMeansRunner` menangani cluster kosong, membatasi iterasi, multi-init deterministik; test regresi unit/feature |
| RSK-05 | Tenggat 1 minggu terlampaui | Fitur hilang | Urutan potong di todo.md |
| RSK-06 | VST default menggelembungkan Efficiency | Angka menyesatkan | R-11 + badge |
| RSK-07 | Data sintetis membuat cluster terlalu "rapi" | Klaim AI berlebihan | Banner §9.9; sebut di laporan |
| RSK-08 | Rumus kapasitas R-22..R-24 membagi shift dua kali sehingga kebutuhan under-estimate faktor ≈ S | Rekomendasi salah | OQ-01; rumus diisolasi; kartu menampilkan langkah hitung |
| RSK-09 | `seq` bergeser saat urutan MO di Excel berubah | VST manual tidak pulih | Fallback kunci (tanggal, shift, mekanik, MO) + activity log `vst_manual_dropped` |
| RSK-10 | Baris setelah baris kosong kehilangan mekanik (reset konteks blok) | Jam tidak masuk tabel mekanik | Tetap masuk Recorded; pola dicek di file riil (OQ-02) |

---

## 12. Keputusan Celah, Open Questions, Glosarium

### 12.1 Keputusan celah

| # | Keputusan | Alasan | Alternatif ditolak |
|---|---|---|---|
| a | Dashboard memakai status MO **as-of akhir periode** dan menampilkan label "Status per {tgl akhir periode}". Job Summary memakai **status terkini** dengan label "Status terkini". MO dihitung di periode tempat MO itu punya blok, bukan di `last_work_date` | Angka bulan lama tidak berubah saat bulan baru diimpor | Hanya status terkini (angka historis bergeser) |
| b | KPI "% VST dari Default" (R-11) + badge kuning jika > 30% + tautan ke Job Summary dengan filter Sumber VST = Default | Membuat penggelembungan efisiensi terlihat | Mengecualikan blok Default dari efisiensi (melanggar prioritas VST) |
| c | R-16 dan R-17 ditampilkan dengan tooltip penyebut masing-masing; tabel mekanik tidak memiliki baris "Total utilization" | Mencegah SOH menjumlahkan angka yang tidak sebanding | Satu penyebut untuk keduanya (salah secara makna) |
| d | Overnight diatribusikan ke bulan `work_date` sheet tempat shift dimulai | Billed dan Recorded memakai basis hari yang sama | Membagi menit di tengah malam (rumit, tidak ada di Excel) |
| e | Waktu: pecahan hari, DateTime, teks `HH:MM`/`HH.MM`/`HHMM`/AM-PM, formula (nilai terhitung). Angka: koma = desimal | Mencakup format yang terlihat di file riil dan kebiasaan Indonesia | Hanya pecahan Excel |
| f | Settings global dan **retroaktif**. Keterbatasan ditampilkan di form: "Perubahan menghitung ulang seluruh periode". W hanya untuk R-05/R-06/R-08 | Sederhana untuk 1 minggu | Tanggal efektif (Fase 2) |
| g | `day_basis` default `covered`, opsi `calendar`; banner data tidak lengkap | Tahun berjalan tidak terlihat rendah karena bulan yang belum terjadi | Hanya calendar |
| h | Mekanik tak dikenal **masuk** Recorded + `UNKNOWN_MECHANIC` | Jam tidak pernah dibuang | Dikecualikan (melanggar "tidak memotong jam") |
| i | SQLite: WAL + busy_timeout + 1 worker + transaksi singkat + retry. **Status aktual (2026-12-05):** WAL belum diaktifkan (`journal_mode=delete`); `busy_timeout=60000` berasal dari default koneksi, bukan 5000. Lihat README bagian Keterbatasan | Cukup untuk 1 pengguna | Pindah MySQL (Fase 2) |

### 12.2 Open Questions

| ID | Untuk | Pertanyaan | Default sementara |
|---|---|---|---|
| OQ-01 | Dosen | Rumus kapasitas brief (R-22..R-24) atau rumus slot (`ceil(kebutuhan ÷ (H × U*))` lalu `÷ S`)? | Rumus brief, dengan risiko RSK-08 |
| OQ-02 | SOH | Mohon 1 file Daily Report riil. Apakah header, sheet `Mekanik`, dan kebiasaan tidak menulis ulang Mechanic setelah baris kosong sesuai AS-01? | AS-01 |
| OQ-03 | SOH | Jam mulai dan selesai pasti tiap shift? | AS-03 |
| OQ-04 | SOH | Laporan riil memakai Job ID `01\|S1\|Mulani P Manullang\|1` (nama lengkap). Sistem memakai kode (`01\|S1\|MP\|1`). Boleh? | Kode |
| OQ-05 | SOH | Batas 14 hari untuk backlog MO tanpa status dapat diterima? | 14 hari |
| OQ-06 | SOH | Apakah remember me boleh mengabaikan idle 120 menit? | Ya (perilaku bawaan) |
| OQ-07 | SOH | Status "Travelling" dan "Belum jelas" di laporan riil: apakah Travelling = pending? | Travelling hanya flag waiting/travel; Belum jelas = "Belum Ada Status" |

### 12.3 Glosarium

| Istilah | Arti |
|---|---|
| SOH | Service Operation Head, pengguna tunggal sistem |
| MO | Maintenance/Work Order Volvo; kunci `work_orders.mo_number` |
| VST | Volvo Standard Time, waktu standar sebuah pekerjaan (menit) |
| VST efektif | manual → SUM Excel → default (R-09) |
| Work log | 1 baris data Excel valid (`work_logs`) |
| Job Block | 1 mekanik × 1 tanggal × 1 shift × 1 MO (`job_blocks`) |
| Billed Hours | Kapasitas kontrak periode (RSK-01) |
| Recorded Hours | Jam tercatat (R-02) |
| Utilization | Recorded ÷ Billed (R-03) |
| Efficiency | Σ VST efektif ÷ Σ jam aktual blok (R-10) |
| Backlog | MO Pending yang terbawa ke hari berikutnya (F3) |
| Covered days | Hari yang tercakup data import (§9.2) |
| Data tersensor | Recorded mentok di kapasitas sehingga kebutuhan asli tidak terlihat |
| K-Means | Algoritma pengelompokan berbasis jarak ke centroid |
| Centroid | Rata-rata anggota cluster |
| Silhouette | Skor −1..1 kualitas pemisahan cluster |
| Scaler | Parameter z-score (mean, scale) yang disimpan per run |
| Anomali | Temuan kualitas data (§8); bukan koreksi otomatis |
