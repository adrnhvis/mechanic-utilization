# Volvo Workshop Dashboard — Mechanic Utilization

Dashboard operasional bengkel truk Volvo (PT Indo Truck Utama, cabang SOH) untuk mengubah Daily Report Excel harian menjadi metrik utilisasi, efisiensi, dan rekomendasi jumlah mekanik. Proyek PJBL dua mata kuliah:

- **Pengembangan Sistem Enterprise** — aplikasi web Laravel 13 + Filament 5: impor Excel, parser, dashboard, audit, autentikasi, queue.
- **Kecerdasan Artifisial** — pengelompokan hari kerja dengan K-Means (scikit-learn) + Silhouette, lalu rumus kapasitas menghitung kebutuhan mekanik dari profil tiap kelompok.

Dokumen ini adalah titik masuk: cara menjalankan, alur sistem, dan **daftar pertanyaan yang kemungkinan muncul saat sidang beserta cara menjawabnya**. Spesifikasi lengkap ada di `PRD.md`; dokumen pendukung dipetakan di bagian akhir.

> Angka pada dokumen ini diambil dari kode dan diberi rujukan `file:baris` supaya bisa ditunjukkan langsung saat demo.

---

## 1. Masalah dan solusi

SOH menerima Daily Report Excel tiap hari: satu sheet per tanggal (`01`–`31`), berisi baris pekerjaan per mekanik per shift. Formatnya tidak rapi — header bisa di baris 4–8, mekanik tidak ditulis ulang setelah baris kosong, waktu ditulis macam-macam (pecahan hari Excel, `HH:MM`, `HH.MM`, `HHMM`). Rekap manual lambat dan rawan salah.

Sistem ini mengimpor Excel itu, mem-parsing-nya menjadi `work_logs`, menghitung metrik periodik, dan — sebagai bagian AI — mengelompokkan hari historis menjadi kelompok beban lalu menyarankan jumlah mekanik per shift.

### Pemetaan ke mata kuliah (PRD §2.4)

| Mata kuliah | Bukti di sistem |
|---|---|
| Pengembangan Sistem Enterprise | Panel Filament 5: 4 Resource, 3 Page custom, 17 Widget. Queue database, audit log (`spatie/laravel-activitylog`), autentikasi, 279 tes PHPUnit. |
| Kecerdasan Artifisial | `ai/kmeans_cluster.py` (K-Means + Silhouette), dipanggil dari `RunClusteringJob`. Pemilihan k, scaler, dan centroid disimpan per run; pelabelan deterministik; 9 tes pytest. |

---

## 2. Pembagian peran AI — WAJIB dipahami (PRD §1.2)

Ini pertanyaan paling mungkin dari penguji KA. Jawaban intinya: **K-Means tidak menghasilkan angka rekomendasi. Angka mekanik dihitung rumus deterministik, bukan machine learning.**

| Komponen | Perannya | Yang **bukan** perannya |
|---|---|---|
| K-Means (scikit-learn) | Mengelompokkan hari historis menjadi k kelompok beban yang mirip | **Tidak** menghasilkan angka rekomendasi |
| Silhouette Score | Mengukur kualitas pemisahan cluster dan memilih k | Tidak mengukur akurasi prediksi |
| `CapacityCalculator` (PHP, rumus deterministik) | Mengubah centroid (satuan asli) menjadi "butuh N mekanik per shift" | Bukan machine learning |

**Kalimat baku yang tampil di UI:**

> "K-Means mengelompokkan pola beban historis; angka kebutuhan mekanik dihitung dengan rumus kapasitas dari profil rata-rata tiap kelompok. Ini estimasi deskriptif, bukan prediksi pasti dan bukan penilaian kinerja resmi."

---

## 3. Stack dan versi

| Lapisan | Teknologi |
|---|---|
| Bahasa | PHP 8.3.18, Python 3.14.0 |
| Framework | Laravel 13.44.1, Filament 5.12.4 (Livewire 4) |
| Database | SQLite (session, queue, cache juga di database) |
| Excel | PhpSpreadsheet 5.12.0 |
| Audit | spatie/laravel-activitylog 4.12.3 |
| AI | scikit-learn 1.9.1, numpy 2.5.4 |
| Uji | PHPUnit 12.5.45 (279 tes), pytest 9.2.0 (9 tes) |

---

## 4. Cara menjalankan

Prasyarat: PHP 8.3, Composer, Python 3.11+. Ringkasan di bawah; tabel troubleshooting lengkap ada di `engineering.md` bagian c.

```bash
# 1. Dependensi PHP
composer install

# 2. Konfigurasi
cp .env.example .env
php artisan key:generate

# 3. Database + akun + settings default
php artisan migrate --seed          # SohUserSeeder pakai SOH_EMAIL/SOH_PASSWORD di .env

# 4. Lingkungan Python (modul AI)
python -m venv ai/.venv
ai/.venv/Scripts/pip install -r ai/requirements.txt   # Windows
php artisan ai:check                 # 5 pemeriksaan; harus semua OK

# 5. Jalankan (dua terminal)
php artisan serve                    # http://127.0.0.1:8000/admin
php artisan queue:work               # impor Excel & K-Means jalan di queue

# 6. Data demo (opsional)
php artisan app:generate-daily-report 2026 11 --seed=42
# lalu impor file hasilnya lewat menu Import Excel
```

Login di `/admin`. Tidak ada registrasi; akun dibuat lewat seeder atau `php artisan soh:create-user {email} {name}`.

---

## 5. Alur sistem

### 5a. Impor Excel → metrik

```
Upload .xlsx
  → ProcessImportJob (tries 2, WithoutOverlapping('import'))
      → WorkbookReader (filter sheet 01–31 + Mekanik, kolom A–N)
      → HeaderLocator (cari header baris 4–8)
      → RowResolver (carry-forward 2 level)
      → ValueParser + DurationCalculator (waktu → menit; overnight)
      → KeywordClassifier (status MO: Done / Pending / Waiting-Travel)
      → ImportPersister (SATU transaksi atomik)
          → JobBlockBuilder (blok = 1 mekanik × tgl × shift × MO)
          → WorkOrderStatusResolver (status MO terkini)
          → AnomalyDetector (7 kode)
          → DailyWorkloadBuilder.rebuildAll() (1 baris/hari untuk AI)
      → MetricsCache::bump()  (cache dashboard kedaluwarsa)
Dashboard: MetricsService::forPeriod() — cache berversi 1 jam
```

### 5b. K-Means → rekomendasi kapasitas

```
Halaman K-Means Clustering (pilih rentang, fitur, target utilisasi)
  → RunClusteringJob (queue, tries 1, timeout 180 dtk)
      → DatasetBuilder (ambil daily_workloads → titik 5 fitur)
      → KMeansRunner.run()  [kontrak JSON 1.0]
          → PythonKMeansRunner → ai/kmeans_cluster.py (StandardScaler, loop k, Silhouette)
          (atau FakeKMeansRunner saat AI_RUNNER=fake, dipakai di test)
      → ClusteringRunPersister (simpan k_scores, centroid, hasil per hari)
          → ClusterLabeler (urut centroid → label Ringan..Puncak)
          → CapacityCalculator (centroid → mekanik/shift)   ← RUMUS, bukan AI
Halaman Hasil Analisis: silhouette per k, scatter, profil cluster, rekomendasi, saran periode baru
```

**Pemisahan tegas (prinsip AP-3):** Python tidak menyentuh database. Laravel menyiapkan matriks, mengirim JSON, menerima JSON, lalu memberi label dan menghitung kapasitas sendiri.

---

## 6. Peta fitur (FEAT-01..11)

| FEAT | Tujuan singkat | AC | Halaman |
|---|---|---|---|
| 01 | Setup, panel `/admin`, login SOH, idle 120 mnt, settings default | 1–7 | - |
| 02 | Generator Excel sintetis (pola Ringan/Normal/Puncak + kasus kotor) | 1–4 | `app:generate-daily-report` |
| 03 | Impor + parser Excel lewat queue → `work_logs` | 1–9 | Import Excel |
| 04 | Blok, status MO, 7 anomali, `daily_workloads` (transaksi) | 1–10 | - |
| 05 | Job Summary: lihat/filter blok, koreksi VST | 1–6 | Job Block |
| 06 | Anomali Data: lihat, filter, telusur ke sheet/baris | 1–4 | Anomali Data |
| 07 | Asumsi Kontrak: ubah parameter + audit perubahan | 1–5 | Asumsi Kontrak |
| 08 | Executive Dashboard: KPI, shift, mekanik, kualitas data | 1–9 | Executive Dashboard |
| 09 | K-Means: jalankan di queue, pilih k, label, kapasitas | 1–9 | K-Means Clustering |
| 10 | Hasil Analisis: chart, profil, riwayat, saran periode baru | 1–7 | Hasil Analisis |
| 11 | Mobile API read-only `/api/v1` (Sanctum token) untuk aplikasi Android | 1–13 | — (route API) |

---

## 7. Q&A — Pengembangan Sistem Enterprise

Format tiap butir: **Jawaban** · *Bukti* · *(cara tunjukkan saat demo)*.

**Q1. Kenapa Laravel + Filament, bukan bikin dari nol?**
Filament memberi panel admin (CRUD, tabel, form, widget, auth) di atas Laravel sehingga usaha difokuskan ke logika bisnis, bukan boilerplate. Logika murni dipisah di `app/Services/**` (prinsip AP-1) agar bisa diuji tanpa Filament. *Bukti: `app/Services/` berisi Import, Metrics, Blocks, Anomalies, Status, Ai, Settings — semua PHP murni.*

**Q2. Kenapa SQLite? Apakah tidak bermasalah untuk produksi?**
Scope MVP adalah satu pengguna (SOH) dengan satu worker queue. SQLite cukup, tanpa server DB terpisah, mudah dibawa saat demo. Untuk banyak pengguna, rencananya pindah ke MySQL (Fase 2). *Bukti: PRD §12.1 keputusan (i).* Catatan jujur: PRD menyebut WAL, tetapi WAL belum diaktifkan — lihat bagian Keterbatasan.

**Q3. Bagaimana kalau dua impor berjalan bersamaan / data rusak di tengah jalan?**
`ProcessImportJob` memakai middleware `WithoutOverlapping('import')` sehingga impor tidak tumpang tindih, dan `ImportPersister` menulis dalam satu transaksi: kalau gagal, rollback dan impor lama tetap aktif. *Bukti: `app/Jobs/ProcessImportJob.php:36`, docblock `ImportPersister`. (Demo: impor dua kali cepat, tunjukkan antrean.)*

**Q4. File Excel-nya berantakan. Bagaimana parser menanganinya?**
Header dicari di baris 4–8 (`HeaderLocator.php:40`), bukan diasumsikan baris tertentu. Mekanik dan MO yang tidak ditulis ulang setelah baris kosong dibawa dengan *carry-forward 2 level* (`RowResolver`): level shift bertahan melewati baris kosong, level blok reset saat mekanik/MO berubah. Waktu didukung banyak format: pecahan hari Excel, `H:MM`, `H.MM`, `HHMM`, AM/PM (`ValueParser`). *(Demo: buka file sintetis `--dirty`, tunjukkan hasilnya tetap benar.)*

**Q5. Bagaimana durasi lintas tengah malam (overnight) dihitung?**
Pada shift overnight, jam finish di bawah 12:00 ditambah 1440 menit (hari berikutnya); `24:00`/`00:00` pada shift biasa = 1440. Kalau finish < start → anomali `NEGATIVE_DURATION`, durasi 0. *Bukti: `app/Services/Import/DurationCalculator.php:37-50`.*

**Q6. Bagaimana status MO (Done/Pending) ditentukan dari teks bebas?**
`KeywordClassifier` memakai regex dengan word-boundary (mencegah "broken" terbaca "ok"). Negasi 2 kata sebelum "done" membatalkannya ("belum ok" ≠ Done). Jika ada beberapa keyword, yang **posisinya paling akhir** di teks yang menang. *Bukti: `app/Services/Status/KeywordClassifier.php:15-22, 52-53`.*

**Q7. Ada berapa jenis anomali, dan apa artinya "jam tidak dipotong"?**
7 kode: `HEADER_NOT_FOUND`, `UNKNOWN_SHIFT`, `NEGATIVE_DURATION` (severity Error); `UNKNOWN_MECHANIC`, `MISSING_START_OR_FINISH`, `HOURS_WITHOUT_MO`, `EXCEEDS_MAX_SHIFT_HOURS` (Warning). Prinsipnya: jam berlebih ditandai, bukan dibuang, supaya Recorded tetap jujur. *Bukti: `app/Enums/AnomalyCode.php`, `app/Services/Anomalies/AnomalyDetector.php:9-10`.*

**Q8. Tunjukkan rumus metriknya. Dari mana angka utilisasi?**
Semua rumus deterministik di `MetricsCalculator.php` dengan contoh baku (Nov 2026, D=30):
- Billed = D×M×Hm×S = 30×2×480×3 = **86.400 menit (1.440 jam)** (R-01)
- Utilization = Recorded ÷ Billed = 60.480 ÷ 86.400 = **70,0%** (R-03)
- Idle = Billed − Recorded = **432 jam** (R-04)
- Efficiency = Σ VST efektif ÷ jam aktual = 630 ÷ 720 = **87,5%** (R-10)

*Bukti: `app/Services/Metrics/MetricsCalculator.php:13,25,31,43`; contoh di PRD §9.1/§9.3.*

**Q9. Apa beda basis "Covered" dan "Calendar"?**
Covered = hari dari tanggal 1 sampai tanggal terakhir yang punya data (default, agar bulan berjalan tidak dihukum karena hari yang belum terjadi). Calendar = seluruh hari kalender. *Bukti: `app/Services/Metrics/PeriodResolver.php`; PRD §12.1 (g).*

**Q10. Kenapa semua angka disimpan sebagai integer?**
Durasi dalam menit, uang dalam rupiah, rasio dalam basis point (1% = 100 bp) — semua INTEGER, konversi hanya saat ditampilkan. Ini menghindari galat pembulatan float dan membuat perhitungan bisa diuji persis (prinsip AP-2). *Bukti: `app/Support/Format.php`, `MetricsCalculator` mengembalikan bp.*

**Q11. Dashboard lambat tidak? Bagaimana caching-nya?**
`MetricsService::forPeriod()` di-cache 1 jam dengan key berversi `metrics:v{n}:dashboard:{tahun}:{bulan}`. Setiap impor, edit VST, atau ubah settings memanggil `MetricsCache::bump()` yang menaikkan versi, sehingga cache lama otomatis tidak terpakai (prinsip AP-6, tanpa `Cache::tags`). *Bukti: `MetricsService.php:30-57`, `MetricsCache.php:27-36`. Render dari cache terukur 2 ms (`docs/verifikasi-demo.md`).*

**Q12. Kalau SOH mengubah asumsi kontrak, apakah tercatat?**
Ya. Model `Setting` memakai trait `LogsActivity` (spatie/activitylog), mencatat siapa, kapan, nilai lama, dan nilai baru. Perubahan juga memicu rebuild metrik. *Bukti: `app/Models/Setting.php:13,42-46`, `SettingsUpdater.php:57`; diuji di `tests/Feature/Settings/ContractSettingsTest.php`.*

**Q13. Keamanan akses?**
Tidak ada registrasi publik (`/register` → 404). Login dibatasi 5 percobaan per menit (bawaan Filament). Sesi idle 120 menit memaksa login ulang lewat middleware `EnforceIdleTimeout`. *Bukti: `app/Http/Middleware/EnforceIdleTimeout.php`, `vendor/filament/.../Login.php:85` (`rateLimit(5)`); diuji di `tests/Feature/Auth/SessionTimeoutTest.php` (3/3).*

**Q14. Bagaimana pengujiannya, dan kenapa bukan Pest?**
279 tes PHPUnit + 9 pytest, semua hijau. Pest direncanakan di awal tetapi tidak kompatibel: Pest v5 butuh PHP 8.4 dan plugin Laravel-nya belum mendukung Laravel 13 di PHP 8.3. Keputusan: tetap PHP 8.3, pakai PHPUnit. Semua AC tetap diuji. *Bukti: `composer.json`, `todo.md` Catatan 2026-12-02.*

**Q15. Kenapa queue, bukan proses langsung saat upload?**
Parsing ribuan baris Excel dan menjalankan Python butuh waktu; menaruhnya di queue membuat UI tidak menggantung dan impor bisa dicoba ulang (`tries 2`). Halaman menampilkan status via polling. *Bukti: `ProcessImportJob`, `RunClusteringJob`.*

---

## 8. Q&A — Kecerdasan Artifisial

**Q1. Kenapa K-Means, dan kenapa unsupervised?**
Tidak ada label "benar" tentang kelompok beban hari — tujuannya menemukan pola alami, jadi unsupervised cocok. K-Means sederhana, cepat, dan hasilnya mudah dijelaskan (centroid = profil rata-rata tiap kelompok). *Bukti: `ai/kmeans_cluster.py`.*

**Q2. Fitur apa yang di-cluster, dan kenapa Recorded tidak ikut?**
5 fitur dari `daily_workloads`: `active_mo_count`, `vst_demand_minutes`, `backlog_pending_mo`, `waiting_travel_ratio_bp`, `active_mechanic_count`. Recorded dan utilisasi sengaja **tidak** di-cluster karena pada hari sibuk nilainya mentok di kapasitas (bias tersensor) — mencerminkan kapasitas, bukan kebutuhan. *Bukti: `app/Enums/WorkloadFeature.php`; PRD §9.8.*

**Q3. Kenapa fitur distandarkan dulu?**
Skala fitur beda jauh (menit VST ribuan vs jumlah MO belasan). Tanpa standardisasi, fitur berskala besar mendominasi jarak Euclidean. Dipakai `StandardScaler` (mean 0, std 1, ddof 0). *Bukti: `ai/kmeans_cluster.py:72,84`.*

**Q4. Berapa k, dan bagaimana memilihnya?**
k dicoba dari 2 sampai `min(5, n−1)`. Untuk tiap k dihitung Silhouette. Dipilih k dengan Silhouette tertinggi; tetapi jika ada k lebih kecil yang selisihnya ≤ 0,02 (dianggap setara), dipilih yang lebih kecil demi kesederhanaan. *Bukti: `ai/kmeans_cluster.py:35-40`, `RunClusteringJob.php:48-53`.*

**Q5. Apa itu Silhouette, dan kapan hasil disebut lemah?**
Silhouette (−1..1) mengukur seberapa rapat sebuah titik ke clusternya dibanding cluster tetangga. Makin tinggi makin baik pemisahannya. Jika Silhouette < 0,25, hasil ditandai `weak` dan muncul banner "indikatif". *Bukti: `ai/kmeans_cluster.py:106`.*

**Q6. Apakah hasilnya bisa diulang (reproducible)?**
Ya. `random_state = 42` dan `n_init = 10` membuat KMeans memilih inisialisasi terbaik dari 10 percobaan secara deterministik. Dua run dengan input sama memberi label identik. *Bukti: `RunClusteringJob.php:50-51`; diuji `test_reproducible` (pytest) dan AC-09-6.*

**Q7. Bagaimana outlier dan fitur konstan ditangani?**
Titik dengan |z| > 3 di salah satu fitur ditandai outlier (dilaporkan, tidak dibuang). Fitur dengan std 0 (konstan) dibuang sebelum clustering; kalau fitur tersisa < 2, galat `ZERO_VARIANCE`. *Bukti: `ai/kmeans_cluster.py:73,125`.*

**Q8. Bagaimana cluster diberi nama Ringan/Puncak?**
Deterministik, bukan dari K-Means. Centroid diurutkan menurut mean VST naik (tie-break: mean MO, lalu index), lalu diberi label berurutan. Untuk k=3: Ringan, Normal, Puncak. *Bukti: `app/Services/Ai/ClusterLabeler.php:19-20`, `app/Enums/ClusterLabel.php:42-47`.*

**Q9. Dari mana angka "butuh N mekanik"? Tunjukkan rumusnya.**
Dari `CapacityCalculator`, deterministik:
```
kapasitas/mekanik/hari = (menit_shift × shift × target_bp) ÷ 10000
                       = (480 × 3 × 8000) ÷ 10000 = 1.152 menit
mekanik/hari  = ceil(kebutuhan ÷ kapasitas)
mekanik/shift = ceil(mekanik/hari ÷ shift)
gap           = mekanik/shift − kontrak
```
Contoh: kebutuhan 3.600 menit → 4 mekanik/hari → 2 mekanik/shift, gap 0. *Bukti: `app/Services/Ai/CapacityCalculator.php:24-28`.*

**Q10. Saran untuk periode baru — bagaimana cara kerjanya?**
`NearestCentroidMatcher` menstandarkan input beban baru dengan scaler yang sama, lalu mencari centroid terdekat (Euclidean). Risiko: Tinggi jika label Tinggi/Puncak atau backlog ≥ P75; Sedang jika Normal; selain itu Rendah. *Bukti: `app/Services/Ai/NearestCentroidMatcher.php:28,35,59-75`.*

**Q11. Apa arti "di luar jangkauan data historis"?**
Jika jarak input ke centroid terdekat lebih besar dari anggota terjauh cluster itu (`max_member_distance`), input dianggap di luar pola yang pernah dilihat, dan diberi peringatan. *Bukti: `NearestCentroidMatcher.php:50`.*

**Q12. Kenapa ini bukan prediksi?**
Sistem tidak memprediksi masa depan; ia mendeskripsikan pola historis. Angka mekanik berasal dari rumus kapasitas atas rata-rata cluster, bukan model prediktif. Ini ditegaskan di banner tiap halaman AI. *Bukti: PRD §9.9; banner di halaman K-Means/Hasil Analisis/Dashboard.*

**Q13. Kenapa Python dipisah dari Laravel?**
scikit-learn adalah pustaka Python matang untuk K-Means. Laravel memanggilnya sebagai proses terpisah lewat kontrak JSON 1.0 (prinsip AP-3): Python hanya menerima matriks dan mengembalikan hasil, tanpa akses DB. Exit code jelas: 0 sukses, 1 tak terduga, 3 input salah, 4 domain (data kurang / varians nol). *Bukti: `ai/kmeans_cluster.py`, `app/Services/Ai/PythonKMeansRunner.php`.*

**Q14. Kalau Python/venv tidak ada di laptop demo?**
`php artisan ai:check` memeriksa 5 hal (binary, versi ≥ 3.11, sklearn+numpy, k=3 pada fixture, folder tmp bisa ditulis). Jika Python gagal, run ditandai galat `ENVIRONMENT` dengan pesan jelas, bukan crash. Untuk test, `FakeKMeansRunner` menggantikan Python sepenuhnya. *Bukti: `app/Console/Commands/AiCheck.php`, `app/Enums/AiErrorCode.php`, `app/Services/Ai/FakeKMeansRunner.php`.*

**Q15. Berapa minimal data untuk analisis?**
Minimal 20 hari (harian). Kurang dari itu → galat `INSUFFICIENT_DATA`. *Bukti: `app/Enums/AnalysisUnit.php:21-24`.*

---

## 9. Keterbatasan yang diketahui (dan cara menjawabnya)

Ditulis terbuka — lebih baik Anda yang menjelaskan lebih dulu daripada ditemukan penguji.

**L1. Rumus kapasitas membagi shift dua kali (RSK-08 / OQ-01).**
Rumus brief membagi dengan jumlah shift sekali di kapasitas dan sekali lagi di `mekanik/shift`, sehingga kebutuhan 60 jam/hari dinyatakan cukup 2 mekanik/shift — padahal rumus berbasis slot memberi 4 mekanik/shift. Rumus diisolasi di satu method `CapacityCalculator::calculate()` sehingga mudah diganti. **Jawab:** "Kami tahu celah ini, sudah tercatat sebagai OQ-01 untuk dosen, dan rumusnya terisolasi agar penggantiannya cukup satu tempat." *Bukti: PRD §9.5 (RSK-08), §12.2 (OQ-01).*

**L2. Efficiency 255,8% pada data demo.**
Rumus R-10 benar; angka tinggi karena data demo **sintetis** — VST sintetis tidak selaras dengan durasi kerja. Bukan performa nyata. **Jawab:** "Itu artefak data sintetis; pada data riil VST dan durasi akan lebih selaras." *Bukti: `docs/verifikasi-demo.md`.*

**L3. Dua NFR belum terukur penuh.**
NFR-01 (impor ≤ 60 dtk untuk 3.000 baris): terukur 3,3–4,0 dtk untuk ~560 baris; untuk 3.000 baris masih estimasi (~21 dtk) karena generator belum bisa membuat volume itu. NFR-03 (render dashboard 1 tahun ≤ 3 dtk): terukur 654 ms untuk 1 bulan, 1 tahun belum diukur. NFR-04 (K-Means ≤ 30 dtk): **lulus** (n=451 dalam 9,4 dtk). *Bukti: `docs/verifikasi-demo.md`.*

**L4. Bias data tersensor (keterbatasan resmi).**
Pada hari sibuk Recorded mentok di kapasitas. Mitigasi: kebutuhan memakai VST + backlog (bukan Recorded), backlog jadi fitur, penanda `is_censored`, dan peringatan pada cluster dengan >30% hari tersensor. Rekomendasi adalah **batas bawah** kebutuhan pada hari tersensor. *Bukti: PRD §9.8.*

**L5. Data awal sintetis; pola musiman belum tertangkap.**
Clustering jalan di atas data sintetis sampai Daily Report riil tersedia. Hari berurutan saling berkorelasi, dan pola musiman butuh ≥ 3 bulan data. *Bukti: PRD §9.5.*

**L6. SQLite WAL belum aktif.**
PRD §12.1 (i) menyebut WAL + busy_timeout 5000, tetapi runtime menunjukkan `journal_mode=delete` dan `busy_timeout=60000` (default koneksi); `AppServiceProvider::boot()` kosong. Tidak jadi masalah untuk 1 pengguna + 1 worker. **Jawab:** "Tercatat sebagai penyimpangan; cukup untuk scope MVP satu pengguna." *Bukti: `config/database.php:41-42`, tabel Catatan `todo.md` 2026-12-05.*

**L7. Mode mingguan belum dibuat; sebagian parameter AI hardcoded.**
`DatasetBuilder` baru mendukung unit harian. Parameter `max_iter`, `tie_tolerance`, `weak_threshold`, `outlier_z` ditetapkan di `RunClusteringJob.php:52-56` dan tidak disimpan per run (hanya `random_state` dan `n_init` yang tersimpan). *Bukti: `DatasetBuilder.php:10`, `RunClusteringJob.php:52-56`.*

---

## 10. Open Questions untuk dosen/SOH (PRD §12.2)

| ID | Ke | Pertanyaan | Asumsi sementara |
|---|---|---|---|
| OQ-01 | Dosen | Rumus kapasitas brief (R-22..R-24) atau rumus slot (`ceil(kebutuhan ÷ (H × U*))` lalu `÷ S`)? | Rumus brief, dengan risiko RSK-08 |
| OQ-02 | SOH | Mohon 1 file Daily Report riil. Apakah header, sheet `Mekanik`, dan kebiasaan tidak menulis ulang mekanik setelah baris kosong sesuai asumsi? | Sesuai AS-01 |
| OQ-03 | SOH | Jam mulai dan selesai pasti tiap shift? | AS-03 |
| OQ-04 | SOH | Laporan riil memakai Job ID dengan nama lengkap; sistem memakai kode. Boleh? | Pakai kode |
| OQ-05 | SOH | Batas 14 hari untuk backlog MO tanpa status dapat diterima? | 14 hari |
| OQ-06 | SOH | Apakah remember me boleh mengabaikan idle 120 menit? | Ya (bawaan) |
| OQ-07 | SOH | Status "Travelling" dan "Belum jelas": apakah Travelling = pending? | Travelling = flag waiting/travel; Belum jelas = belum ada status |

---

## 11. Hasil verifikasi demo

Demo end-to-end sintetis 3 bulan (Sep–Nov 2026), rincian di `docs/verifikasi-demo.md`:

- Impor 3 bulan → `completed_with_warnings` (peringatan sheet di luar bulan, wajar).
- Dashboard November: 30 hari, Billed 86.400 menit, Recorded 62.894 menit, utilisasi 72,8%.
- K-Means Sep–Nov: n=85, k=2, Silhouette 0,3833, quality `ok`.
- NFR-04 lulus (n=451 dalam 9,4 dtk). NFR-01 dan NFR-03 lihat Keterbatasan L3.

---

## 12. Peta dokumen

| Dokumen | Isi |
|---|---|
| `PRD.md` | Spesifikasi lengkap: tujuan, scope, arsitektur, model data, algoritma parser, kamus rumus (R-01..R-25), modul AI, NFR, risiko, Open Questions. |
| `engineering.md` | Konvensi kode, prompt untuk AI coding agent, cara menjalankan lokal + troubleshooting. |
| `todo.md` | Checklist per FEAT, jadwal 7 hari, catatan penyimpangan. |
| `docs/features/FEAT-01..11` | Spesifikasi per fitur dengan kriteria penerimaan (AC). |
| `docs/verifikasi-demo.md` | Hasil pengukuran demo dan NFR (terukur vs estimasi). |
| `docs/audit-konsistensi.md` | Audit silang antar dokumen. |

---

Dikembangkan untuk PJBL Semester 5 — PT Indo Truck Utama (Volvo), cabang SOH.
