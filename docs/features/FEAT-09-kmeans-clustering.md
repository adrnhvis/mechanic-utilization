# FEAT-09 — K-Means Clustering (Page + jembatan Python)

**Asumsi:** `daily_workloads` sudah terisi (FEAT-04). Python 3.11+ terpasang. Rumus kapasitas mengikuti brief (R-21..R-25), dengan risiko RSK-08 / OQ-01.

## a. Tujuan & dependensi
- **Tujuan:** SOH mengisi parameter dan menjalankan K-Means di queue. Sistem memilih k dengan Silhouette, memberi label cluster, lalu `CapacityCalculator` menghitung kebutuhan mekanik dari centroid.
- **Dependensi:** FEAT-04, FEAT-07 (target utilisasi), FEAT-02 (data ≥ 20 hari).

## b. Komponen Filament
| Komponen | Class | Nav |
|---|---|---|
| Page | `App\Filament\Pages\KMeansClustering` (`InteractsWithForms`) | Grup "Artificial Intelligence", sort 1, label "K-Means Clustering", ikon `heroicon-o-cpu-chip` |

## c. Isi layar
**Banner klaim** (info, selalu tampil): teks PRD §9.9.

**Form "Parameter Analisis"**

| Field | Komponen | Default | Validasi |
|---|---|---|---|
| Dari tanggal | DatePicker | `min(daily_workloads.work_date)` | wajib, ≤ Sampai |
| Sampai tanggal | DatePicker | `max(daily_workloads.work_date)` | wajib |
| Unit analisis | Radio: "Harian (disarankan)" / "Mingguan" | Harian | wajib |
| Fitur | CheckboxList (5 fitur, label: "Jumlah MO aktif", "Total VST (jam)", "Backlog MO Pending", "Rasio waiting/travel", "Jumlah mekanik aktif") | semua | min 2 |
| Kecualikan hari tanpa catatan | Toggle | ya | — |
| Target utilisasi (%) | TextInput numeric | settings (80) | 50–100 |

- **Helper `live()`** di bawah form: "Titik data valid: {n} {hari/minggu} (minimal {20/8})". Teks hijau jika cukup, merah jika kurang. Dihitung `DatasetBuilder::count()`.
- **Tombol "Jalankan K-Means"** (primary) nonaktif jika:
  - n < minimum,
  - ada run `queued`/`running` (tooltip "Run lain sedang berjalan"), atau
  - `AI_RUNNER=python` dan `ai:check` terakhir gagal (cache `ai:check:ok` 10 menit). Dengan runner `fake`, pemeriksaan ini dilewati.
  Konfirmasi: "Jalankan K-Means atas {n} titik ({dari}–{sampai})?"

**Section "Status Run Terakhir"** (`wire:poll.3s` selama queued/running):
- **Isi:** badge status (Antri / Berjalan / Selesai / Gagal), waktu mulai, durasi.
- **Selesai:** "k = 3 · silhouette 0,573 · kualitas OK" + tombol "Lihat Hasil Analisis" → View run (FEAT-10).
- **Gagal:** pesan ramah per `error_code` (PRD §9.6) + tombol "Lihat detail".

**Empty state** (`daily_workloads` kosong): "Belum ada data beban harian. Import Daily Report terlebih dahulu."

## d. Relasi data
- **Dibaca:** daily_workloads, settings.
- **Ditulis:** clustering_runs, clustering_k_scores, clustering_centroids, clustering_results, activity_log.
- **Eloquent:**
  - `ClusteringRun belongsTo User`, `hasMany KScore` / `Centroid` / `Result`.
  - `ClusteringCentroid hasMany ClusteringResult`.
  - `ClusteringResult belongsTo Centroid`.
- **DatasetBuilder:**
  - **Harian:** satu titik = satu baris `daily_workloads` dalam rentang (`has_data` = true bila toggle aktif), urut work_date.
  - **Mingguan:** grup per (iso_year, iso_week). Hanya minggu dengan 7 hari dalam rentang (dan 7 `has_data` bila toggle aktif). Nilai = rata-rata harian (double), `period_key` = `2026-W45`.
  - Atribut pendukung per titik: `backlog_vst_minutes`, `vst_default_minutes`, `is_censored`. Untuk minggu: rata-rata, dan `is_censored` = mayoritas hari tersensor.
- **Cache:** tidak ada invalidasi metrik. Hanya `MetricsCache` key kartu Dashboard yang tidak di-cache.

## e. Aturan bisnis & edge case
**Alur `RunClusteringJob`** (timeout job 180 detik, `tries=1`):
1. Status `running`.
2. Tulis input JSON (PRD §9.7) ke `storage/app/ai/tmp/{uuid}-in.json`, dengan `params.min_points` 20 (harian) atau 8 (mingguan).
3. `KMeansRunner::run()`.
4. Validasi `schema_version`.
5. `ClusterLabeler::rank(centroids, meanVstPerCluster)` (PRD §9.7).
6. Per cluster:
   - `mean_vst_demand_minutes` dan `mean_backlog_vst_minutes` = rata-rata anggota (dari dataset PHP, bukan output Python, agar tetap tersedia bila F2 dinonaktifkan).
   - `CapacityCalculator::calculate(needMinutes, settingsSnapshot)` → `mechanics_per_day_needed`, `mechanics_per_shift_needed`, `gap_vs_contract`.
   - `censored_share_bp`, `default_vst_share_bp` = Σ vst_default ÷ Σ vst_demand anggota.
   - `max_member_distance`.
7. Simpan semua tabel dalam satu transaksi.
8. Hapus file tmp, kecuali `AI_KEEP_TMP`.
9. Catat activity log.

**`CapacityCalculator`** (R-21..R-25, contoh PRD §9.4). `need = 3.600` menit (60 jam), H = 8, S = 3, U* = 0,80:
- kapasitas = 8 × 3 × 0,80 = 19,2 jam;
- ceil(60 ÷ 19,2) = ceil(3,125) = 4 mekanik/hari;
- ceil(4 ÷ 3) = 2 mekanik/shift;
- gap = 2 − 2 = 0.

Hitungan dilakukan dengan integer: `capacityMinutes = minutes_per_shift × shifts_per_day × target_bp ÷ 10000` = 480 × 3 × 8000 ÷ 10000 = 1.152 menit, lalu `ceil(3600 ÷ 1152)` = 4.

**`PythonKMeansRunner`:**
- Symfony `Process([python_bin, base_path('ai/kmeans_cluster.py'), '--input', $path])`, `setTimeout(config('ai.timeout'))`.
- Timeout → `TIMEOUT`. Binary tidak ada → `ENVIRONMENT`.
- Exit ≠ 0 → baca JSON galat stdout, atau `UNEXPECTED`.
- stderr dipotong 10.000 karakter → `error_message`.

**`ai/kmeans_cluster.py`:**
- argparse `--input`. Baca JSON, validasi (`INVALID_INPUT` exit 3).
- n < min_points → `INSUFFICIENT_DATA` exit 4.
- Hitung std, buang fitur dengan std 0, `ZERO_VARIANCE` jika fitur tersisa < 2.
- `StandardScaler`, loop k, tie-break, quality flag, outlier |z| > 3, korelasi.
- Print JSON (`json.dumps`, `allow_nan=False`) ke stdout, exit 0. Log ke stderr.
- Konstanta `SCRIPT_VERSION = "1.0.0"`, `SCHEMA_VERSION = "1.0"`.

**`php artisan ai:check`:** tabel OK/FAIL untuk:
1. `PYTHON_BIN` ada dan bisa dieksekusi.
2. Python ≥ 3.11.
3. `import sklearn, numpy` dengan versi sama dengan `requirements.txt`.
4. Skrip dengan input fixture blob 3×10 → `selected_k = 3`.
5. `storage/app/ai/tmp` dapat ditulis.

Exit 0 jika semua OK. Hasilnya disimpan ke cache `ai:check:ok` (10 menit).

## f. File yang dibuat
- **Migrations:** `create_clustering_runs_table`, `create_clustering_k_scores_table`, `create_clustering_centroids_table`, `create_clustering_results_table`.
- **Model:** `ClusteringRun`, `ClusteringKScore`, `ClusteringCentroid`, `ClusteringResult`.
- **Enum:** `RunStatus`, `AnalysisUnit`, `ClusterLabel` (+ `color()`), `AiErrorCode` (+ `message()`), `WorkloadFeature` (5 kasus + `label()`, `column()`).
- **Services `app/Services/Ai/`:** `DatasetBuilder`, `ClusteringInput`, `ClusteringOutput` (DTO + `fromArray` dengan validasi skema), `KMeansRunner` (interface), `PythonKMeansRunner`, `FakeKMeansRunner`, `KMeansRunnerException`, `ClusterLabeler`, `CapacityCalculator`, `ClusteringRunPersister`.
- **Config:** `config/ai.php` (`python_bin`, `runner`, `timeout`, `keep_tmp`). Binding di `AppServiceProvider`.
- **Job:** `RunClusteringJob`. **Command:** `AiCheck` (`ai:check`).
- **Page:** `KMeansClustering` + Blade.
- **Python:** `ai/kmeans_cluster.py`, `ai/requirements.txt`, `ai/tests/test_kmeans_cluster.py`, `ai/tests/fixtures/blobs.json` (dibangkitkan sekali dengan seed 7, di-commit; dipakai pytest dan Pest).
- **Tests Pest:**
  - `tests/Unit/Ai/{CapacityCalculatorTest, ClusterLabelerTest, DatasetBuilderTest, ClusteringOutputTest}.php`
  - `tests/Feature/Ai/{RunClusteringJobTest (Fake), KMeansPageTest, InsufficientDataTest}.php`
  - `tests/Feature/Ai/PythonIntegrationTest.php` (`->group('python')`, skip jika `ai:check` gagal)

## g. Acceptance criteria
| ID | Given | When | Then |
|---|---|---|---|
| AC-09-1 | 12 hari data | buka page | n = 12 merah, tombol nonaktif; paksa dispatch → run failed `INSUFFICIENT_DATA` dengan pesan §9.6 |
| AC-09-2 | Fake runner, 30 hari | Jalankan | run completed, 3 centroid berlabel Ringan/Normal/Puncak urut mean VST naik |
| AC-09-3 | need 3.600 menit default | CapacityCalculator | per_day 4, per_shift 2, gap 0 |
| AC-09-4 | need 2.000 menit | CapacityCalculator | ceil(2000 ÷ 1152) = 2, per_shift ceil(2 ÷ 3) = 1, gap −1 |
| AC-09-5 | fixture blob (Python asli) | run | selected_k = 3, silhouette > 0,7, anggota blob sama berada di cluster sama, blob VST terkecil = Ringan |
| AC-09-6 | input & parameter identik ×2 (Python) | run | partisi identik |
| AC-09-7 | fitur konstan (active_mechanic_count selalu 6) | run | `dropped_features` berisi fitur itu, run tetap sukses |
| AC-09-8 | Python dimatikan (`PYTHON_BIN` salah) | run | failed `ENVIRONMENT`; `ai:check` exit 1 |
| AC-09-9 | run queued ada | buka page | tombol nonaktif |

**pytest** (`ai/tests/test_kmeans_cluster.py`):
- `test_blobs_selects_k3`
- `test_same_blob_same_cluster`
- `test_tie_prefers_smaller_k` (skor disuntik lewat fungsi `select_k(scores)`)
- `test_weak_flag_below_025` (data uniform)
- `test_zero_variance_feature_dropped`
- `test_insufficient_exit_4`
- `test_invalid_json_exit_3`
- `test_output_schema_keys`
- `test_reproducible`

## h. Estimasi & prioritas potong
- **Estimasi:** 9 jam (skrip Python + pytest 3; runner + job + persister 2,5; labeler + capacity 1; page 1,5; ai:check 1).
- **Prioritas potong:** unit Mingguan dan helper `live()` boleh dipotong. K-Means + Silhouette + kapasitas **tidak boleh dipotong**.
