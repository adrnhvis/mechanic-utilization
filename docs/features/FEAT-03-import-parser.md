# FEAT-03 — Import Excel + Parser

**Asumsi:** struktur Daily Report mengikuti PRD AS-01. Pengujian memakai file dari FEAT-02.

## a. Tujuan & dependensi
- **Tujuan:** SOH mengunggah `.xlsx`. Sistem memprosesnya lewat queue menjadi `work_logs` dengan carry-forward, durasi dalam menit, dan keyword, lalu menampilkan riwayat import.
- **Dependensi:** FEAT-01, FEAT-02 (fixture).
- **Persistensi:** blok, work order, anomali, dan daily_workloads dikerjakan oleh FEAT-04. Langkah 7–8 `ProcessImportJob` memanggil service FEAT-04, jadi FEAT-03 dan FEAT-04 diintegrasikan pada Hari 3.

## b. Komponen Filament
| Komponen | Class | Nav |
|---|---|---|
| Resource | `App\Filament\Resources\ImportResource` (model `Import`) | Grup "Data Management", sort 1, label "Import Excel", ikon `heroicon-o-arrow-up-tray` |
| Pages | `ListImports`, `CreateImport`, `ViewImport` | Tanpa edit dan delete |

Struktur folder Resource Filament 5 (`Resources/Imports/...` vs `Resources/ImportResource/Pages`) **perlu diverifikasi di dokumentasi Filament 5**. Ikuti apa pun yang dihasilkan `php artisan make:filament-resource`.

## c. Isi layar
**List "Import Excel"** (sort default `created_at desc`, 25/halaman):

| Kolom | Sumber | Format |
|---|---|---|
| Diunggah | imports.created_at | `d M Y H:i` |
| Nama File | imports.original_filename | Teks, dapat dicari |
| Periode | period_month + period_year | `November 2026` |
| Status | imports.status | Badge: Antri (abu), Diproses (biru), Selesai (hijau), Selesai dengan peringatan (kuning), Gagal (merah) |
| Aktif | imports.is_active | Ikon ✓ |
| Sheet | sheets_read | Angka |
| Baris | rows_read | Angka ribuan |
| Work Log | work_logs_created | Angka |
| Blok | blocks_created | Angka |
| Anomali | anomaly_count | Angka; klik → Anomali Data `?import_id=` |
| Durasi | duration_ms | `12,4 dtk` |

- **Filter:** Periode (tahun, bulan), Status, Hanya aktif.
- **Header action:** "Unggah Daily Report".
- **Empty state:** "Belum ada import. Unggah Daily Report pertama Anda.", dengan tombol.

**Create "Unggah Daily Report":**

| Field | Komponen | Validasi |
|---|---|---|
| Berkas Daily Report (.xlsx) | `FileUpload` disk `local`, dir `imports/tmp`, `acceptedFileTypes([xlsx mime])`, `maxSize(20480)` | Wajib, `.xlsx` saja |
| Bulan | `Select` 1–12 | Wajib |
| Tahun | `Select` 2024..tahun ini+1 | Wajib |

- Pra-isi Bulan/Tahun berasal dari nama file (regex nama bulan Indonesia/Inggris + 4 digit tahun). Jika gagal, dipakai bulan lalu.
- **Submit:**
  1. Hitung SHA-256.
  2. Jika sama dengan import aktif periode itu, tampilkan modal konfirmasi "File identik sudah pernah diimport untuk {periode}. Lanjutkan?".
  3. Pindahkan file ke `imports/{yyyy}/{mm}/{hash}.xlsx`.
  4. Buat `imports` dengan status queued, dispatch `ProcessImportJob`.
  5. Redirect ke View.

**View import:**
- **Infolist:** status, periode, file, waktu mulai/selesai, statistik (sama dengan kolom list), `warnings` (daftar), `error_message` (merah bila gagal).
- Selama status queued atau processing: `wire:poll.3s` dan teks "Memproses… halaman diperbarui otomatis". Implementasi polling di infolist Filament **perlu diverifikasi di dokumentasi Filament 5**; fallback berupa tombol "Muat ulang".
- **Tabel ringkas** "Anomali per kode": kode, jumlah, link ke Anomali Data.

## d. Relasi data
- **Ditulis:** `imports`, `work_logs`, `mechanics`. Lewat FEAT-04 juga: `job_blocks`, `work_orders`, `anomalies`, `daily_workloads`.
- **Eloquent:** `Import hasMany WorkLog, JobBlock, Anomaly`; `Import belongsTo User`; `WorkLog belongsTo Import, Mechanic, JobBlock`.
- **Cache:** `MetricsCache::bump()` setelah sukses.

## e. Aturan bisnis & edge case
- Algoritma lengkap ada di PRD §7.1–§7.7. Tabel uji waktu:

| ID | Input | Menit |
|---|---|---|
| TP-01 | 0.29166666 | 420 |
| TP-02 | 46296.3333 (serial + waktu) | 480 |
| TP-03 | "07:30" | 450 |
| TP-04 | "07.30" | 450 |
| TP-05 | "0730" | 450 |
| TP-06 | "7:30 PM" | 1170 |
| TP-07 | "12:00 AM" | 0 |
| TP-08 | "24:00" | 1440 |
| TP-09 | DateTime 15:45 | 945 |
| TP-10 | "25:00" | null |
| TP-11 | "abc" | null |
| TP-12 | 0.999999 | 1440 |

- Tabel uji angka: `"2,5"` → 150 menit, `"2.5"` → 150, `"1.234,5"` → 74070, `"-"` → null, `"-1"` → null, `"0"` → null.
- Hanya 1 `ProcessImportJob` boleh berjalan sekaligus. Gunakan `WithoutOverlapping('import')` middleware dan tolak upload jika ada import queued/processing ("Import lain sedang diproses").
- Pesan galat ramah:
  - File korup: "File tidak dapat dibaca sebagai .xlsx".
  - 0 sheet tanggal: "Tidak ada sheet 01–31 di file".
  - Semua sheet tanpa header: "Header tidak ditemukan di semua sheet".
- Re-import bersifat atomik (PRD §7.1). Jika gagal, import lama tetap aktif.
- Kolom `No.` dan kolom A diabaikan. Sel merge dibaca nilai kiri-atas; baris lain merge dianggap kosong dan diisi lewat carry-forward.

## f. File yang dibuat
- **Migrations:** `create_mechanics_table`, `create_imports_table`, `create_work_logs_table`.
- **Model:** `Mechanic`, `Import`, `WorkLog`.
- **Enum:** `ImportStatus`, `Shift` (+ `code()` → S1/S2/S3, `order()`), `StatusHit`, `PendingReason`.
- **Services `app/Services/Import/`:** `WorkbookReader`, `SheetReadFilter` (IReadFilter), `MechanicDictionary`, `HeaderLocator`, `RowResolver`, `ValueParser`, `DurationCalculator`, `MechanicResolver`, `ParsedRow` (DTO), `ImportPipeline` (orkestrasi), `ImportPersister`.
- **Service `app/Services/Status/KeywordClassifier.php`.**
- **Job:** `app/Jobs/ProcessImportJob.php`.
- **Filament:** `ImportResource` + pages.
- **Tests:** `tests/Unit/Import/{ValueParserTest, DurationCalculatorTest, HeaderLocatorTest, RowResolverTest, MechanicResolverTest}.php`, `tests/Unit/Status/KeywordClassifierTest.php`, `tests/Feature/Import/{ImportGoldenTest, ReimportAtomicTest, UploadValidationTest, ImportResourceTest}.php`.

## g. Acceptance criteria
| ID | Given | When | Then |
|---|---|---|---|
| AC-03-1 | golden fixture | import diproses (queue sync) | `work_logs` per hari 01–03 sesuai `expected.json`; status `completed_with_warnings` |
| AC-03-2 | sheet header baris 5 dan sheet header baris 7 | import | keduanya terbaca |
| AC-03-3 | baris lanjutan blok | import | `carried_fields` = ["date","shift","mechanic","unit_number","mo_number"] |
| AC-03-4 | baris kosong lalu MO baru tanpa Mechanic | import | `mechanic_id` null dan shift tetap ter-carry |
| AC-03-5 | 21 kasus keyword | classify | 100% sesuai PRD §7.7 |
| AC-03-6 | TP-01..TP-12 | parse | sesuai tabel |
| AC-03-7 | import aktif November ada | import ulang November dan exception dipaksa di tengah insert | data lama utuh, import baru `failed`, import lama tetap `is_active` |
| AC-03-8 | file `.xls` / 25 MB | upload | ditolak dengan pesan validasi |
| AC-03-9 | file 3.000 baris | import | `duration_ms` ≤ 60.000 (manual, NFR-01) |

## h. Estimasi & prioritas potong
- **Estimasi:** 10 jam (reader + header 2; carry-forward 2; parser nilai + durasi 2; keyword 1; job + resource 1,5; test 1,5).
- **Prioritas potong:** deteksi periode dari nama file dan modal hash identik boleh dipotong. Parser **tidak boleh** dipotong.
