# FEAT-09 — K-Means Clustering (PHP, pilih k manual)

**Asumsi:** `daily_workloads` sudah terisi (FEAT-04). Mesin clustering berjalan di PHP memakai `bdelespierre/php-kmeans`; tidak ada runtime Python. Rumus kapasitas mengikuti brief (R-21..R-25).

## a. Tujuan & dependensi

- **Tujuan:** SOH mengisi parameter, melihat perbandingan beberapa kandidat `k` (silhouette + inersia), memilih sendiri nilai `k`, lalu menjalankan K-Means di queue. Laravel memberi label cluster dan `CapacityCalculator` menghitung kebutuhan mekanik dari centroid.
- **Dependensi:** FEAT-04, FEAT-07 (target utilisasi), FEAT-02 (data ≥ 20 hari).
- **Prinsip:** aplikasi tidak memilih pemenang `k` otomatis. Pengguna memutuskan `k` berdasarkan tabel perbandingan (lihat `docs/revisi/panduan-pemilihan-k.md`).

## b. Komponen Filament

| Komponen | Class | Nav |
|---|---|---|
| Page | `App\Filament\Pages\KMeansManual` (`InteractsWithForms`, `HasForms`) | Grup "Artificial Intelligence", sort 1, label "K-Means Clustering", ikon `heroicon-o-cpu-chip`, judul "K-Means Clustering · Pilih k Sendiri" |

## c. Isi layar

Tidak ada banner klaim terpisah di atas form; teks informasi menyebut mesin PHP dan bahwa pengguna memilih `k` sendiri.

**Bagian 1 — Parameter Analisis**

| Field | Komponen | Default | Validasi |
|---|---|---|---|
| Dari tanggal | DatePicker | `min(daily_workloads.work_date)` | wajib |
| Sampai tanggal | DatePicker | `max(daily_workloads.work_date)` | wajib |
| Unit analisis | Radio | Harian | wajib (hanya Harian yang tersedia) |
| Fitur | CheckboxList (5 fitur) | semua | min 2 |
| Kecualikan hari tanpa catatan | Toggle | ya | — |
| Target utilisasi (%) | TextInput numeric | settings (80) | 50–100 |
| Titik data valid | Placeholder | dihitung `DatasetBuilder::count()` | teks "N hari (minimal 20)" atau peringatan kurang |

Tombol **Hitung Perbandingan k** menghitung `k = 2..min(5, n-1)` (minimal 2 fitur terpilih). Perbandingan disimpan di state halaman bersama sidik jari parameter; jika parameter berubah, tabel ditandai basi dan harus dihitung ulang.

**Bagian 2 — Pilih k**

- Tabel kandidat `k`, silhouette, dan inersia (`PhpKMeansRunner::compare()`).
- Radio **Nilai k yang dipakai untuk run final** muncul setelah perbandingan tersedia.
- Tombol **Jalankan K-Means dengan k Terpilih** nonaktif bila belum ada perbandingan, perbandingan basi, atau ada run lain `queued`/`running`. Konfirmasi: "Jalankan K-Means PHP dengan k = {k}. Hasil disimpan sebagai run baru."

**Status Run PHP Terakhir** (polling 3 detik selama `queued`/`running`): badge status, waktu mulai, durasi; jika selesai menampilkan `k`, alasan (`manual`), silhouette, kualitas (`ok`/`lemah`), dan tautan ke View run; jika gagal menampilkan pesan ramah `error_code`.

**Empty state** (`daily_workloads` kosong): "Belum ada data beban harian. Import Daily Report terlebih dahulu."

## d. Relasi data

- **Dibaca:** `daily_workloads`, `settings`, `clustering_runs`.
- **Ditulis:** `clustering_runs`, `clustering_k_scores`, `clustering_centroids`, `clustering_results`, `activity_log`.
- **Eloquent:** `ClusteringRun` `hasMany` KScore/Centroid/Result; `ClusteringCentroid` `hasMany` Result; `ClusteringResult` `belongsTo` Centroid.
- **DatasetBuilder:** titik harian = satu baris `daily_workloads` dalam rentang (opsional hanya `has_data = true`), urut `work_date`. Atribut pendukung: `backlog_vst_minutes`, `vst_default_minutes`, `is_censored`.

## e. Aturan bisnis & edge case

**Alur `RunClusteringJob`:**

1. Status `running`.
2. `DatasetBuilder` menyiapkan titik; validasi n minimal 20 (harian).
3. `PhpKMeansRunner::run()` dipanggil dengan `params.k_fixed` = pilihan pengguna:
   - validasi input (`schema_version` 1.0), `n < min_points` → `INSUFFICIENT_DATA`;
   - z-score per fitur (populasi, ddof 0); fitur bersimpangan baku nol dibuang; jika fitur tersisa < 2 → `ZERO_VARIANCE`;
   - latih `bdelespierre/php-kmeans` untuk setiap kandidat `k` dengan `n_init` dan seed tetap (`random_state + k*1000 + init`), ambil inersia terkecil; cluster kosong diperbaiki agar tetap `k` cluster; iterasi konvergensi maksimum 300;
   - hitung Silhouette di PHP; `k_fixed` dipakai bila dikirim, jika tidak fallback memilih silhouette tertinggi dengan tie-break `k` terkecil (toleransi 0,02).
4. Validasi skema keluaran; `ClusterLabeler::rank()` mengurutkan centroid menurut mean `vst_demand_minutes` naik (lalu `active_mo_count`, `cluster_index`) dan memberi label Ringan..Puncak sesuai `k`.
5. Per cluster: `CapacityCalculator::calculate(needMinutes, snapshot)` → `mechanics_per_day_needed`, `mechanics_per_shift_needed`, `gap_vs_contract`; hitung `censored_share_bp`, `default_vst_share_bp`, `max_member_distance`; `mean_vst_demand_minutes` dan `mean_backlog_vst_minutes` adalah rata-rata anggota.
6. Simpan semua tabel dalam satu transaksi; status `completed` atau `failed` + `error_message`; catat activity log.

**`CapacityCalculator`** (R-21..R-25). Contoh PRD §9.4: `need = 3.600` menit, H = 8, S = 3, U* = 0,80:
- kapasitas = 8 × 3 × 0,80 = 19,2 jam (integer: 480 × 3 × 8000 ÷ 10000 = 1.152 menit);
- `ceil(3600 ÷ 1152) = 4` mekanik/hari;
- `ceil(4 ÷ 3) = 2` mekanik/shift;
- gap = 2 − 2 = 0.

**Engine:** run baru menyimpan `engine = 'php'`. Nilai `'python'` hanya dipertahankan untuk membaca arsip run lama dan ditampilkan sebagai "Python (arsip lama)".

**Pemilihan k manual:** `compare()` mengembalikan `k_scores` tanpa menetapkan pemenang. `run()` menerima `k_fixed`; `selection_reason = 'manual'`. Nilai `k_fixed` di luar rentang → `INVALID_INPUT`.

## f. File utama

- **Migrations:** create `clustering_runs`, `clustering_k_scores`, `clustering_centroids`, `clustering_results`; `add_engine_and_requested_k_to_clustering_runs_table`.
- **Model:** `ClusteringRun`, `ClusteringKScore`, `ClusteringCentroid`, `ClusteringResult`.
- **Enum:** `RunStatus`, `AnalysisUnit`, `ClusteringEngine`, `ClusterLabel`, `AiErrorCode`, `WorkloadFeature`.
- **Services `app/Services/Ai/`:** `DatasetBuilder`, `PhpKMeansRunner`, `KMeansRunnerException`, `ClusterLabeler`, `CapacityCalculator`, `ClusteringRunPersister`, `RunProfilePresenter`, `NearestCentroidMatcher`, `CapacitySuggestion`, `CapacitySuggestionInput`.
- **Job:** `RunClusteringJob`.
- **Page:** `KMeansManual` + `resources/views/filament/pages/k-means-manual.blade.php` + partial tabel k.
- **Tests:** `tests/Unit/Ai/{PhpKMeansRunnerTest, CapacityCalculatorTest, ClusterLabelerTest}.php`, `tests/Feature/Ai/{RunClusteringJobTest, KMeansManualPageTest, DatasetBuilderTest}.php`.

## g. Acceptance criteria (perilaku saat ini)

| ID | Given | When | Then |
|---|---|---|---|
| AC-09-1 | 12 hari data | buka page / dispatch | n merah, tombol nonaktif; run gagal `INSUFFICIENT_DATA` |
| AC-09-2 | data cukup | bandingkan lalu pilih k | run completed, centroid berlabel Ringan..Puncak urut mean VST naik |
| AC-09-3 | need 3.600 menit default | CapacityCalculator | per_day 4, per_shift 2, gap 0 |
| AC-09-4 | need 2.000 menit | CapacityCalculator | per_day 2, per_shift 1, gap −1 |
| AC-09-5 | data blob terpisah jelas | run dengan k=3 | silhouette > 0,7, blob sejenis satu cluster, blob VST terkecil = Ringan |
| AC-09-6 | input & parameter identik ×2 | run | partisi dan silhouette identik (seed tetap) |
| AC-09-7 | fitur konstan | run | fitur masuk `dropped_features`, run tetap sukses |
| AC-09-8 | input tidak valid / k di luar rentang | run | gagal `INVALID_INPUT` |
| AC-09-9 | ada run queued/running | buka page | tombol jalankan nonaktif |

## h. Batasan

- Unit mingguan belum disediakan di form (hanya harian).
- Kualitas cluster tetap indikatif; silhouette < 0,25 ditandai `weak` dan bukan dasar keputusan kapasitas resmi.
- Rumus kapasitas mengikuti brief (R-22..R-24) dengan risiko RSK-08/OQ-01 yang sudah dicatat di PRD.
