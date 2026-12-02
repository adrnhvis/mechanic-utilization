# FEAT-06 — Anomali Data

**Asumsi:** tabel `anomalies` terisi oleh FEAT-04 dan hanya berisi 7 kode MVP.

## a. Tujuan & dependensi
- **Tujuan:** SOH melihat dan memfilter semua anomali, lalu menelusurinya ke sheet/baris Excel dan blok terkait.
- **Dependensi:** FEAT-04.

## b. Komponen Filament
| Komponen | Class | Nav |
|---|---|---|
| Resource | `App\Filament\Resources\AnomalyResource` (model `Anomaly`) | Grup "Data Management", sort 3, label "Anomali Data", ikon `heroicon-o-exclamation-triangle`, badge navigasi = jumlah severity error dari import aktif |
| Pages | `ListAnomalies` | Read-only |
| Widget header | `AnomalyCountsByCode` (StatsOverviewWidget) | 7 kartu jumlah per kode |

## c. Isi layar
**Widget header:** 7 kartu, satu per `AnomalyCode`.
- Isi kartu: label (misalnya "Melebihi Jam Shift"), jumlah (dari import aktif), dan warna severity.
- Klik kartu → filter kode tersebut.
- Jika jumlahnya 0, kartu bertuliskan "0 — OK" dengan warna hijau.

**Tabel.** Default: hanya import aktif, sort `work_date desc, excel_row asc`, 50/halaman.

| Kolom | Sumber | Format |
|---|---|---|
| Kode | anomalies.code | Badge label Indonesia (lihat e) |
| Severity | severity | Badge Error (merah) / Peringatan (kuning) |
| Tanggal | work_date | `d M Y`; `—` jika null |
| Sheet | sheet_name | — |
| Baris Excel | excel_row | — |
| Mekanik | mechanic.code | — |
| Pesan | message | Wrap |
| Blok | job_block.display_job_id | Link ke View blok (FEAT-05) |
| Import | import.original_filename | Link ke View import |

**Filter:** Kode (multi), Severity, Tahun, Bulan, Import (Select), Toggle "Termasuk import non-aktif" (default off).
- Filter `code` dapat diisi dari URL. Format query string filter tabel Filament 5 (misalnya `?tableFilters[code][values][0]=...`) **perlu diverifikasi di dokumentasi Filament 5**.
- Tautan dari Dashboard dan Import wajib memakai helper `AnomalyResource::urlFor(code?, year?, month?, importId?)` agar formatnya hanya ditentukan di satu tempat.

**Empty state:** "Tidak ada anomali untuk filter ini." + ikon centang.

## d. Relasi data
- **Dibaca:** anomalies (+ import, mechanic, job_block).
- Query default: `whereHas('import', fn ($q) => $q->where('is_active', true))`.
- Tidak ada tulis, tidak ada cache.

## e. Aturan bisnis & edge case
| Kode | Label UI |
|---|---|
| HEADER_NOT_FOUND | Header Tidak Ditemukan |
| UNKNOWN_SHIFT | Shift Tidak Dikenal |
| UNKNOWN_MECHANIC | Mekanik Tidak Dikenal |
| MISSING_START_OR_FINISH | Start/Finish Tidak Lengkap |
| NEGATIVE_DURATION | Durasi Negatif |
| HOURS_WITHOUT_MO | Jam Tanpa MO |
| EXCEEDS_MAX_SHIFT_HOURS | Melebihi Jam Shift |

- Label disimpan di `AnomalyCode::label()`.
- Untuk `UNKNOWN_MECHANIC`, pesan berbentuk "Mekanik 'XYZ' tidak ada di sheet Mekanik (15 baris)". Kolom Sheet/Baris berisi kemunculan pertama.

## f. File yang dibuat
- `app/Filament/Resources/AnomalyResource.php` + `Pages/ListAnomalies.php`
- `app/Filament/Widgets/AnomalyCountsByCode.php`
- `tests/Feature/Anomalies/AnomalyResourceTest.php`

## g. Acceptance criteria
| ID | Given | When | Then |
|---|---|---|---|
| AC-06-1 | golden import (dirty) | buka halaman | ke-7 kode muncul dengan jumlah sesuai expected.json |
| AC-06-2 | URL dari `urlFor('EXCEEDS_MAX_SHIFT_HOURS', 2026, 11)` | buka | hanya kode itu, November 2026 |
| AC-06-3 | import lama non-aktif | default | anomali import lama tidak tampil |
| AC-06-4 | klik link blok | — | membuka View blok yang benar |

## h. Estimasi & prioritas potong
- **Estimasi:** 2,5 jam.
- **Prioritas potong:** widget header boleh dipotong (filter tetap ada).
