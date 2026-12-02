# FEAT-05 — Job Summary

**Asumsi:** `job_blocks` dan `work_orders` sudah terisi oleh FEAT-04.

## a. Tujuan & dependensi
- **Tujuan:** SOH melihat tiap blok pekerjaan (1 mekanik × tanggal × shift × MO), memfilternya, dan mengoreksi VST per blok.
- **Dependensi:** FEAT-04.

## b. Komponen Filament
| Komponen | Class | Nav |
|---|---|---|
| Resource | `App\Filament\Resources\JobBlockResource` (model `JobBlock`) | Grup "Data Management", sort 2, label "Job Summary", ikon `heroicon-o-table-cells` |
| Pages | `ListJobBlocks`, `ViewJobBlock` | Tanpa create, edit, delete |
| Relation manager | `WorkLogsRelationManager` (read-only, di View) | — |

## c. Isi layar
**List.** Query: `JobBlock::with(['mechanic','workOrder'])`. Default sort: `work_date desc`, lalu `mechanic.code asc`, `shift` (urutan S1..S3), `seq asc`. Paginasi 50.

| Kolom (label) | Sumber | Format / rumus |
|---|---|---|
| Job ID | job_blocks.display_job_id | Monospace; tooltip `job_block_code` |
| Tanggal | work_date | `d M Y` |
| Shift | shift | Badge S1/S2/S3/SX |
| Mekanik | mechanic.code + mechanic.name | `MP — Mulani P Manullang`; badge "Tidak terdaftar" jika `is_registered=false` |
| MO | mo_number | Dapat dicari, dapat disalin |
| Unit | unit_number | — |
| Mulai–Selesai | first_start_at – last_finish_at | `07:00–11:30`; tanda `+1` jika melewati hari |
| Entri | entry_count | — |
| Jam Aktual | total_minutes | `÷60`, 2 desimal |
| VST | effective_vst_minutes (R-09) | 2 desimal jam |
| Sumber VST | vst_source | Badge Manual (hijau) / Excel (biru) / Default (abu); tooltip Excel: "{vst_excel_count} nilai dijumlahkan" |
| Selisih | total − VST | Jam; merah jika > 0 |
| Efisiensi | VST ÷ total (R-10 per blok) | `%` 1 desimal; `—` jika total 0 |
| Status Blok | block_status | Done / Pending / — |
| Status Terkini MO | workOrder.current_status + current_pending_reason | Badge: Done, Pending · Waiting Part / Move Job / Hand Over / Belum Ada Status. Tooltip: "Status terkini dari seluruh data, bisa berbeda dari Dashboard (status per akhir periode)" |
| ⚠ | exceeds_shift_limit | Ikon + tooltip "> {H} jam/shift" |

**Filter:**
- Tahun (period_year), Bulan (period_month).
- Tanggal spesifik (`DatePicker`). Jika diisi, filter Tahun/Bulan diabaikan dan indikator "Filter tanggal aktif" ditampilkan.
- Mekanik (`Select`, semua mechanics), Shift, Status Terkini MO, Alasan Pending, Sumber VST, "Melebihi batas shift".
- Filter dipertahankan di URL (`persistFiltersInSession`). Nama method **perlu diverifikasi di dokumentasi Filament 5**.

**Pencarian:** display_job_id, mo_number, unit_number.

**Row actions:**
- **"Edit VST"** (modal):
  - `TextInput` "VST (jam)": numeric, koma atau titik, 0,1–99,9.
  - Disimpan sebagai `round(jam × 60)` ke `vst_manual_minutes`, bersama `vst_manual_by` dan `vst_manual_at`.
  - Activity log mencatat nilai lama → baru. Notifikasi "VST disimpan". Lalu `MetricsCache::bump()`.
  - Input `2,5` → 150 menit.
- **"Reset VST"**:
  - Hanya tampil jika manual ≠ null. Ada konfirmasi.
  - Mengubah nilai menjadi null, ditambah activity log dan `bump()`.

**Empty state:** "Belum ada blok pekerjaan. Import Daily Report terlebih dahulu.", dengan link ke Import.

**View blok:**
- Infolist ringkasan blok (semua kolom list) dan section "MO Induk": status terkini, alasan, total jam MO, jumlah blok, jumlah mekanik, Σ VST efektif semua blok MO.
- Link "Lihat semua blok MO ini" (list dengan filter `mo_number`).
- Relation manager Work Log (urut excel_row): Sheet, Baris Excel, Mulai, Selesai, Menit→Jam, VST Excel, Deskripsi, Remarks, Status hit, Carry-forward.
  - Kolom yang di-carry ditampilkan miring + ikon ↳.
  - Implementasinya bisa memakai kolom `TextColumn` dengan `description()`.

## d. Relasi data
- **Dibaca:** job_blocks, mechanics, work_orders, work_logs, settings (V0).
- **Ditulis:** `job_blocks.vst_manual_*`, `activity_log`.
- **Cache:** `MetricsCache::bump()` setelah edit/reset.

## e. Aturan bisnis & edge case
- Filter "Sumber VST" dihitung dengan SQL: Manual = `vst_manual_minutes IS NOT NULL`; Excel = `vst_manual_minutes IS NULL AND vst_excel_minutes IS NOT NULL`; Default = keduanya null.
- Sort kolom VST dan Efisiensi dimatikan (kolom turunan).
- V0 dibaca dari `SettingsRepository::current()`, sekali per request.

## f. File yang dibuat
- `app/Filament/Resources/JobBlockResource.php` + `Pages/ListJobBlocks.php`, `Pages/ViewJobBlock.php`, `RelationManagers/WorkLogsRelationManager.php`
- `app/Services/Blocks/VstEditor.php` (`set(JobBlock, float $hours, User)`, `reset(...)`)
- `app/Support/Format.php` (helper `hours()`, `percent()`, `rupiah()`; dipakai semua FEAT UI)
- `tests/Unit/Blocks/VstEditorTest.php`, `tests/Feature/JobSummary/JobBlockResourceTest.php`

## g. Acceptance criteria
| ID | Given | When | Then |
|---|---|---|---|
| AC-05-1 | golden import | buka list | jumlah baris = jumlah job_blocks |
| AC-05-2 | filter tanggal 2026-11-05 + mekanik MP | apply | hanya blok MP tanggal itu |
| AC-05-3 | blok sumber Default | Edit VST "2,5" | vst_manual_minutes 150, badge Manual, 1 activity log |
| AC-05-4 | blok manual | Reset | sumber kembali Excel/Default |
| AC-05-5 | blok total 0 | tampil | Efisiensi `—` |
| AC-05-6 | input "100" | Edit VST | galat validasi |

## h. Estimasi & prioritas potong
- **Estimasi:** 5 jam.
- **Prioritas potong (urutan potong #2):** aksi "Edit VST" inline (list tetap ada), lalu relation manager di View.
