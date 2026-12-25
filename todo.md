# todo.md — 7 Hari, 1 Developer

Legenda status: `[ ]` belum · `[~]` sedang · `[x]` selesai · `[-]` dipotong (alasan dicatat di bagian Catatan).
Total estimasi 64 jam ≈ 7 hari × 9 jam. Hari 7 menyisakan ±4 jam penyangga.

## Jadwal

| Hari | Fokus | FEAT | Jam | Deliverable akhir hari |
|---|---|---|---|---|
| 1 | Setup + auth + settings + generator | FEAT-01, FEAT-02 | 9 | Login jalan di `/admin`; `app:generate-daily-report` menghasilkan golden fixture |
| 2 | Parser | FEAT-03 (service + test) | 9 | Semua unit test parser hijau (waktu, header, carry-forward, 21 keyword) |
| 3 | Blok, status, anomali, daily_workloads + UI import | FEAT-03 (job + UI), FEAT-04 | 10 | Upload golden → `completed_with_warnings`; `daily_workloads` 30 baris |
| 4 | Job Summary + Asumsi Kontrak + Anomali | FEAT-05, FEAT-07, FEAT-06 | 11 | Tiga halaman jalan; edit VST tercatat di audit |
| 5 | Dashboard | FEAT-08 | 9 | Semua komponen inti; angka sesuai contoh baku PRD §9.1 |
| 6 | K-Means + Hasil Analisis | FEAT-09, FEAT-10 | 16 → 10 setelah potong | Run end-to-end dengan mesin PHP; halaman hasil lengkap |
| 7 | Test, perbaikan, laporan | semua | 6 + penyangga | Test suite hijau, demo 3 bulan sintetis, laporan PJBL |

> Hari 6 padat (FEAT-09 9 jam + FEAT-10 7 jam = 16 jam). Mesin K-Means akhirnya diimplementasikan di PHP (`PhpKMeansRunner`, paket `bdelespierre/php-kmeans`) dengan pemilihan k manual; tidak ada skrip Python maupun pytest.

## Urutan POTONG bila terlambat

1. **Saran Kapasitas Periode Baru** (FEAT-10 §c.8)
2. **Edit VST inline** (FEAT-05, aksi Edit/Reset)
3. **Riwayat run lengkap** (FEAT-10: jalankan ulang dan filter; cukup list sederhana)
4. **Tabel shift/mekanik detail** (FEAT-08 komponen 9–11: kolom Std Hrs, Waiting/Travel, chart shift)

**Tidak boleh dipotong:** parser (FEAT-03), dashboard inti (filter, KPI, Billing, Job Efficiency + status MO, Weekly View, Data Quality), K-Means + Silhouette + rekomendasi kapasitas (FEAT-09, profil dan kartu di FEAT-10).

---

## FEAT-01 Setup + Auth + Settings — Hari 1 · 5 jam · dependensi: —

- [x] `composer require filament/filament:"^5.0"`; buat panel `admin`; verifikasi kompatibilitas Laravel 13 (RSK-01)
- [-] Pasang Pest + plugin Laravel/Livewire (dipotong: tidak kompatibel, lihat Catatan 2026-12-02; memakai PHPUnit). `phpunit.xml` (`:memory:`, `QUEUE_CONNECTION=sync`) tetap dipakai
- [x] Pasang PhpSpreadsheet, spatie/laravel-activitylog (publish + migrate)
- [-] `.env` SQLite + session/queue/cache database sudah. PRAGMA WAL/busy_timeout di `AppServiceProvider` **belum** (lihat Catatan 2026-12-05)
- [x] Migration + model `settings`; `SettingsRepository`, `MetricsCache`; enum `DayBasis`
- [x] `User implements FilamentUser`; panel tanpa registrasi; `->profile()`; redirect `/`
- [x] Rate limit 5/menit (verifikasi API Filament 5)
- [x] Command `soh:create-user`, `soh:reset-password`, `app:backup`
- [x] Seeder `SohUserSeeder`, `SettingsSeeder`
- [x] Test AC-01-1..7

## FEAT-02 Generator Data Sintetis — Hari 1 · 4 jam · dependensi: FEAT-01

- [x] `DailyReportGenerator` + enum `DayPattern`, pola Ringan/Normal/Puncak
- [x] Sheet `Mekanik` (6 mekanik), header baris 5/7
- [x] Kasus kotor 1–11 (wajib), 12–17 (boleh dipotong)
- [x] Command `app:generate-daily-report`
- [x] Golden fixture `tests/Fixtures/golden-2026-11.xlsx` + `expected.json` (hitung tangan sheet 01–03)
- [x] Test AC-02-1..3

## FEAT-03 Import + Parser — Hari 2–3 · 10 jam · dependensi: FEAT-01, FEAT-02

- [x] Migration + model `mechanics`, `imports`, `work_logs`; enum `ImportStatus`, `Shift`, `StatusHit`, `PendingReason`
- [x] `WorkbookReader` + `SheetReadFilter` (sheet 01–31 + Mekanik)
- [x] `MechanicDictionary`, `MechanicResolver` (kode/nama)
- [x] `HeaderLocator` (baris 4–8, alias, header dua baris)
- [x] `RowResolver` (carry-forward 2 level, `carried_fields`, baris kosong, 50 baris stop)
- [x] `ValueParser` (TP-01..12, angka Indonesia, shift, MO numerik)
- [x] `DurationCalculator` (overnight, 00:00/24:00)
- [x] `KeywordClassifier` (21 kasus + negasi + waiting/travel)
- [x] `ImportPipeline`, `ImportPersister` (transaksi, bulk 500), `ProcessImportJob` (`WithoutOverlapping`, tries 2)
- [x] `ImportResource` list/create/view + polling
- [x] Test AC-03-1..8; ukur NFR-01 (AC-03-9)

## FEAT-04 Block + Status + Anomali + daily_workloads — Hari 3 · 9 jam · dependensi: FEAT-03

- [x] Migration `job_blocks`, `work_orders`, `anomalies`, `daily_workloads`, `add_job_block_id_to_work_logs`
- [x] Model + enum `WorkOrderStatus`, `AnomalyCode`, `Severity`, `VstSource`
- [x] `JobBlockBuilder` (code, display, SUM VST, seq) + pemulihan VST manual + log `vst_manual_dropped`
- [x] `WorkOrderStatusResolver` (`resolve`, `asOf`) + `WorkOrderAggregator`
- [x] `AnomalyDetector` (7 kode)
- [x] `CoveredDays`, `DailyWorkloadBuilder` (`rebuildAll`)
- [x] `ReevaluateShiftLimitJob`
- [x] Test AC-04-1..10

## FEAT-05 Job Summary — Hari 4 · 5 jam · dependensi: FEAT-04

- [x] `JobBlockResource` list: kolom, filter (termasuk tanggal spesifik), pencarian, sort default
- [x] View + `WorkLogsRelationManager` (carry-forward miring, read-only)
- [x] `Support/Format` (jam, persen, rupiah, `—`)
- [x] `VstEditor` + aksi Edit/Reset VST + activity log + `bump()` *(potong #2)*
- [x] Test AC-05-1..6

## FEAT-07 Asumsi Kontrak + Audit — Hari 4 · 3,5 jam · dependensi: FEAT-01, FEAT-04

- [x] Page `ContractSettings` (2 section + pratinjau turunan + riwayat)
- [x] `SettingsUpdater` + dispatch `ReevaluateShiftLimitJob` / `RebuildDailyWorkloadsJob`
- [x] Activity log Setting (`logOnlyDirty`) + riwayat perubahan di halaman (SettingsAuditTable digabung di view)
- [x] Test AC-07-1..5

## FEAT-06 Anomali Data — Hari 4 · 2,5 jam · dependensi: FEAT-04

- [x] `AnomalyResource` list + filter + `urlFor()`
- [x] Widget `AnomalyCountsByCode`
- [x] Test AC-06-1..4

## FEAT-08 Executive Dashboard — Hari 5 · 9 jam · dependensi: FEAT-04, FEAT-07

- [x] `Period`, `PeriodResolver` (covered/calendar, Full Year; W1–W5)
- [x] `MetricsService` + kalkulator + unit test contoh baku (R-01..R-20 inti)
- [x] Page `Dashboard` + filter Tahun/Bulan + empty state global + pengelompokan bagian
- [x] `DataCoverageBanner`, `KpiOverview`, `BillingSummaryTable`, `ShiftAnalysisTable`, `WorkOrderSummary`, `JobEfficiencySummary`, `TroubleshootingSummary`
- [x] `PeriodBreakdownTable` + `PeriodBreakdownChart`
- [x] `MechanicPerformanceTable`
- [x] `LatestCapacityCard` (empty state + isi run PHP terakhir)
- [x] `DataQualityPanel`
- [x] Chart duplikat (`RecordedIdleChart`, `WorkOrderStatusChart`, `MonthlyTrendChart`) dihapus; `EmployeeOverview` dipindah keluar Dashboard
- [x] Test AC-08-1..9 (+ test pengelompokan dan widget baru)

## FEAT-09 K-Means Clustering — Hari 6 · 9 jam · dependensi: FEAT-04, FEAT-07

- [x] `PhpKMeansRunner` (validasi, z-score, loop k, `compare()`, `run()` dengan `k_fixed`, silhouette PHP, seed tetap, kontrak JSON 1.0) memakai `bdelespierre/php-kmeans`
- [x] Hapus sisa Python (`ai/kmeans_cluster.py`, `requirements.txt`, `ai:check`, runner Python/fake)
- [x] Migration + model `clustering_runs`, `clustering_k_scores`, `clustering_centroids`, `clustering_results`; enum `RunStatus`, `AnalysisUnit`, `ClusteringEngine`, `ClusterLabel`, `AiErrorCode`, `WorkloadFeature`
- [x] `DatasetBuilder` (harian; mingguan belum disediakan di form)
- [x] `ClusterLabeler`, `CapacityCalculator` (R-21..R-25)
- [x] `RunClusteringJob` + `ClusteringRunPersister`
- [x] Page `KMeansManual` (form, perbandingan k, pilih k manual, status poll)
- [x] Test AC-09-1..9 (PHPUnit, mesin PHP)

## FEAT-10 Hasil Analisis — Hari 6 · 7 jam · dependensi: FEAT-09

- [x] `ClusteringRunResource` list (riwayat) *(potong #3: tanpa jalankan ulang)*
- [x] View: banner, ringkasan, `SilhouetteByKChart`
- [x] `ClusterScatterChart` (pilih X/Y)
- [x] Profil cluster + kartu rekomendasi langkah hitung
- [x] `ResultsRelationManager`
- [x] `NearestCentroidMatcher` + `SuggestCapacityAction` *(potong #1)*
- [x] Test AC-10-1..7

## FEAT-11 Mobile API (read-only) — tambahan 2026-12-05 · dependensi: FEAT-01, FEAT-06, FEAT-08, FEAT-10

- [x] Pasang `laravel/sanctum`, migrasi `personal_access_tokens`, `HasApiTokens`, `routes/api.php`, masa berlaku token 7 hari
- [x] Rate limiter `api` (60/menit) dan `api-login` (5/menit); tanpa `EnforceIdleTimeout`
- [x] Endpoint `/api/v1`: auth/token, auth/logout, me, dashboard, clustering-runs (list/detail/results), anomalies, settings
- [x] JSON Resource V1 (enum `{value,label}`, angka integer mentah) + `RunProfilePresenter` dipakai bersama web
- [x] Test AC-11-1..13
- [ ] Aplikasi Android (di luar tahap ini)

## Hari 7 — Penutupan

- [ ] Hapus `[-]` yang masih bisa diselamatkan dengan sisa penyangga
- [x] `php artisan test`, `pint` hijau (Pest/pytest tidak dipakai)
- [x] Demo end-to-end: generate 3 bulan → import → dashboard → K-Means → hasil (`docs/verifikasi-demo.md`)
- [x] Ukur NFR-01, NFR-03, NFR-04; catat hasil (`docs/verifikasi-demo.md`; NFR-01 pada 3.000 baris dan NFR-03 untuk 1 tahun belum terukur penuh)
- [ ] Tangkapan layar setiap halaman untuk laporan
- [ ] Laporan PJBL: pembagian peran AI (PRD §1.2), keterbatasan (§9.8, §9.9), Open Questions
- [ ] Perbarui PRD bila ada penyimpangan

## Catatan (penyimpangan / potongan / asumsi baru)

| Tanggal | FEAT | Catatan |
|---|---|---|
| 2026-12-25 | Semua | **Perapian dashboard, K-Means PHP, akun mobile opsional, dan pembersihan dokumen.** Dashboard dikelompokkan per bagian; widget/chart duplikat dihapus; ditambah `WorkOrderSummary`, `TroubleshootingSummary`, dan pengaturan `ts_standard_minutes`. Form Karyawan bisa membuat akun mobile opsional (sandi wajib hanya saat toggle aktif). Sisa kode/berkas Python dihapus dari aplikasi (nilai `engine = python` hanya dipertahankan untuk membaca arsip run lama). Workbook rujukan `Utilization Report` tidak diubah; `/admin/imports` tetap membaca Daily Report mentah. |
| 2026-12-05 | FEAT-11 | **Ruang lingkup bertambah.** PRD §2.3 semula menyebut "aplikasi mobile" tidak dikerjakan. Atas permintaan pemilik proyek, API read-only `/api/v1` dibangun (Sanctum token, 9 route, 13 AC) sebagai FEAT-11. Aksi tulis tetap di web. Logika profil/rekomendasi dipindah dari `ViewClusteringRun` ke `App\Services\Ai\RunProfilePresenter` agar web dan API memakai sumber yang sama. Aplikasi Android belum dikerjakan. |
| 2026-12-05 | FEAT-01 | **WAL tidak aktif.** PRD §12.1 (i) menyebut SQLite WAL + busy_timeout 5000, tetapi `AppServiceProvider::boot()` kosong dan `config/database.php` bernilai `null`. Runtime: `journal_mode=delete`, `busy_timeout=60000` (default koneksi). Belum diubah karena menyentuh perilaku DB; cukup untuk 1 pengguna dan 1 worker. Tercatat di README bagian Keterbatasan. |
| 2026-12-05 | Semua | **Koreksi status dokumen.** activitylog ternyata sudah terpasang (4.12.3, 3 migrasi, `LogsActivity` di `Setting`, diuji di `ContractSettingsTest` dan `VstEditorTest`); Pest tidak ada di `composer.json`; `PeriodBreakdownChart` sudah ada. Checklist disesuaikan. Di PRD §9.3, ID rumus `RSK-01..10` bentrok dengan ID risiko §11.3 dan dikembalikan ke `R-01..10` sesuai kode. |
| 2026-12-04 | FEAT-01 | AC-01-4 sebelumnya belum terbukti (sesi idle 121 menit masih 200). Ditambahkan `EnforceIdleTimeout` di panel auth; `SessionTimeoutTest` 3/3. Branch `fix/feat-01-idle-timeout`. |
| | | |
| 2026-12-02 | FEAT-01 | **Penyimpangan test runner:** Pest tidak bisa dipasang. Pest v5 butuh PHP ^8.4; pest-plugin-laravel v4 hanya mendukung Laravel 11/12 dan tidak ada versi yang mendukung Laravel 13 di PHP 8.3. Keputusan: tetap PHP 8.3, test memakai PHPUnit bawaan Laravel (`Tests\TestCase`, `RefreshDatabase`). Gaya `it()`/`expect()` Pest tidak dipakai. Semua AC tetap diuji dengan nama test yang sama. |
