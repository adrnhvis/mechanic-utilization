# FEAT-04 — Job Block + Status MO + Anomali + daily_workloads

**Asumsi:** FEAT-03 menghasilkan koleksi `ParsedRow` dan `work_logs` di dalam transaksi import.

## a. Tujuan & dependensi
- **Tujuan:** di dalam transaksi import, membentuk `job_blocks`, memulihkan VST manual, menghitung `work_orders` (status terkini), mendeteksi 7 anomali MVP, lalu membangun ulang `daily_workloads` untuk modul AI.
- **Dependensi:** FEAT-03.

## b. Komponen Filament
Tidak ada (service murni). UI-nya ada di FEAT-05, FEAT-06, dan FEAT-08.

## c. Isi layar
Tidak ada. Satu-satunya output yang terlihat adalah statistik import (`blocks_created`, `anomaly_count`) di FEAT-03.

## d. Relasi data
- **Ditulis:** `job_blocks`, `work_orders`, `anomalies`, `daily_workloads`, `work_logs.job_block_id`, `activity_log` (`vst_manual_dropped`).
- **Eloquent:**
  - `JobBlock belongsTo Import, Mechanic`, `hasMany WorkLog`, `belongsTo WorkOrder` (via `mo_number`, `ownerKey mo_number`).
  - `WorkOrder hasMany JobBlock` (`foreignKey mo_number`, `localKey mo_number`).
  - `Anomaly belongsTo Import, WorkLog, JobBlock, Mechanic`.
  - `DailyWorkload`: tanpa relasi.
- **Query kunci:**
  - **Shift limit:** `SELECT work_date, shift, mechanic_id, SUM(duration_minutes) m FROM work_logs WHERE import_id=? AND shift IS NOT NULL AND mechanic_id IS NOT NULL GROUP BY 1,2,3 HAVING m > ?`.
  - **Status as-of:** `WorkOrderStatusResolver::asOf(Carbon $date, ?array $moNumbers)` memuat work_logs dengan `status_hit IS NOT NULL AND work_date <= ?`, diurutkan sesuai PRD §7.7, lalu memilih log terakhir per MO di PHP.
- **Cache:** `MetricsCache::bump()` setelah rebuild.

## e. Aturan bisnis & edge case
- **Blok:** PRD §7.8. Contoh: MP, 05-11, S1, MO 201961600001 dengan 3 log (120 + 150 + 30 menit, VST Excel 3,0 hanya di log 1):
  - `total_minutes` = 300, `vst_excel_minutes` = 180, `vst_excel_count` = 1.
  - `job_block_code` = `2026-11-05|S1|MP|201961600001|1`, `display_job_id` = `05|S1|MP|1`.
- **Pemulihan VST manual:** (1) kode identik; (2) fallback (work_date, shift, mechanic code, mo_number) bila tepat 1 kandidat; (3) jika tidak ada pasangan, catat activity log `vst_manual_dropped`.
- **work_orders:**
  - Dihitung untuk MO terdampak dari **semua** import aktif.
  - `current_status` berasal dari `WorkOrderStatusResolver::resolve()`.
  - `unit_number` = unit blok pertama; `first/last_work_date`, `status_date`; `total_minutes` = Σ blok.
  - `mechanic_count` = distinct mechanic_id.
  - MO yang sudah tidak punya blok aktif dihapus.
- **Anomali:** PRD §8. `UNKNOWN_MECHANIC` diagregasi per (import, mechanic_raw ternormalisasi), dengan `context = {raw, occurrences, rows:[{sheet,row}] maksimal 20}`. `HEADER_NOT_FOUND` memakai `context = {sheet, missing:[...]}`.
- **daily_workloads:**
  - PRD §7.9, dibangun ulang penuh (`DELETE` + insert) di transaksi terpisah setelah commit import.
  - Covered days dihitung per bulan aktif: tanggal 1 sampai tanggal maksimum `work_date` yang punya log.
  - Hari tanpa log dibuat dengan `has_data = false` dan fitur 0.
  - Contoh hari Normal: 9 MO, VST 2.160, recorded 2.490, waiting/travel 300 → ratio 1.205 bp; billed 2.880 → utilization 8.646 bp; tidak tersensor.
- **`ReevaluateShiftLimitJob`:** dipicu FEAT-07 saat `minutes_per_shift` berubah. Job ini menghapus semua `EXCEEDS_MAX_SHIFT_HOURS`, mereset `exceeds_shift_limit`, menghitung ulang untuk semua import aktif, lalu `bump()`.

## f. File yang dibuat
- **Migrations:** `create_job_blocks_table`, `create_work_orders_table`, `create_anomalies_table`, `create_daily_workloads_table`.
  - Urutan: `job_blocks` dibuat sebelum FK `work_logs.job_block_id`. Kolom itu ditambahkan di migration terpisah `add_job_block_id_to_work_logs`.
- **Model:** `JobBlock` (accessor `effective_vst_minutes`, `vst_source` → `VstSource` enum Manual/Excel/Default), `WorkOrder`, `Anomaly`, `DailyWorkload`.
- **Enum:** `WorkOrderStatus`, `AnomalyCode` (7 kasus + `severity()` + `label()`), `Severity`, `VstSource`.
- **Services:** `app/Services/Blocks/JobBlockBuilder.php`, `app/Services/Status/WorkOrderStatusResolver.php`, `app/Services/Status/WorkOrderAggregator.php`, `app/Services/Anomalies/AnomalyDetector.php`, `app/Services/Workload/DailyWorkloadBuilder.php`, `app/Services/Metrics/CoveredDays.php`.
- **Job:** `ReevaluateShiftLimitJob`.
- **Tests:** `tests/Unit/Blocks/JobBlockBuilderTest.php`, `tests/Unit/Status/WorkOrderStatusResolverTest.php`, `tests/Feature/Anomalies/AnomalyDetectorTest.php` (1 test per kode), `tests/Feature/Workload/DailyWorkloadBuilderTest.php`, `tests/Feature/Blocks/VstManualPreservationTest.php`.

## g. Acceptance criteria
| ID | Given | When | Then |
|---|---|---|---|
| AC-04-1 | blok contoh di atas | build | nilai kolom sesuai contoh |
| AC-04-2 | MO sama, mekanik + shift sama, dipisah baris kosong | build | 1 blok, `entry_count` = jumlah log |
| AC-04-3 | blok punya vst_manual 150 | re-import file sama | vst_manual tetap 150 |
| AC-04-4 | MO log: waiting part (1 Nov) → completed (3 Nov) | resolve terkini / asOf(2 Nov) | Done / Pending waiting_part |
| AC-04-5 | MO tanpa keyword | resolve | Pending no_keyword |
| AC-04-6 | MP S1 total 570 menit | detect | 1 `EXCEEDS_MAX_SHIFT_HOURS`, context excess 90; semua blok kombinasi itu flagged; recorded tetap 570 |
| AC-04-7 | tepat 480 menit | detect | tidak ada anomali |
| AC-04-8 | 15 baris mekanik `XYZ` | detect | 1 `UNKNOWN_MECHANIC`, occurrences 15 |
| AC-04-9 | golden fixture | rebuild | `daily_workloads` 30 baris November; tgl 20 `has_data` false; fitur hari 01–03 sesuai expected.json |
| AC-04-10 | minutes_per_shift diubah 480 → 600 | ReevaluateShiftLimitJob | anomali untuk 570 menit hilang |

## h. Estimasi & prioritas potong
- **Estimasi:** 9 jam (blok + VST 2; status 2; anomali 2; daily_workloads 2; test 1).
- **Prioritas potong:** fallback pemulihan VST (2) boleh dipotong. Status, anomali, dan daily_workloads tidak boleh dipotong.
