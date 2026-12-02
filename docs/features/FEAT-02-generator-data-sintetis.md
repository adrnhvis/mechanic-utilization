# FEAT-02 — Generator Daily Report Sintetis

**Asumsi:** format Daily Report mengikuti PRD AS-01, yaitu header di baris 4–8 dengan kolom berlabel Inggris. Generator ini hanya alat bantu pengembangan dan demo, bukan fitur untuk SOH.

## a. Tujuan & dependensi
- **Tujuan:** menghasilkan file `.xlsx` bulanan yang realistis dan kotor, dengan pola beban Ringan/Normal/Puncak, sehingga parser bisa diuji dan cluster K-Means terbentuk.
- **Dependensi:** FEAT-01 (composer: PhpSpreadsheet).

## b. Komponen Filament
Tidak ada. Generator berupa Artisan command `app:generate-daily-report`.

## c. Isi "layar" (output file)
`php artisan app:generate-daily-report {year} {month} {--seed=42} {--dirty} {--out=storage/app/synthetic}`

Output: `{out}/daily-report-{yyyy}-{mm}.xlsx`, ditambah ringkasan di konsol: jumlah baris per pola dan daftar kasus kotor beserta lokasi sheet/barisnya.

**Sheet `Mekanik`:** baris 1 berisi header `Kode | Nama`, diikuti 6 baris:

| Kode | Nama |
|---|---|
| MP | Mulani P Manullang |
| AR | Andi Rahman |
| BS | Budi Santoso |
| DW | Dedi Wijaya |
| FH | Fajar Hidayat |
| RS | Rizki Saputra |

**Sheet `01`..`{akhir bulan}`:**
- Baris 3: judul `DAILY REPORT {DD MMMM YYYY}`.
- Header di baris 5. Jika `--dirty`, sheet dengan tanggal kelipatan 4 memakai baris 7.
- Kolom (A..O): `No.`, `Date`, `Shift`, `Mechanic`, `Unit Number`, `MO Number`, `Function Group`, `Description`, `Job Category`, `VST`, `Start`, `Finish`, `Mech. Avl. (hrs)`, `Remarks`.

**Isi per shift S1/S2/S3:**
- 2 mekanik per shift (rotasi dari 6 mekanik).
- Tiap mekanik mengerjakan 1–3 blok MO. Tiap blok berisi 1–4 baris aktivitas, dipisah 1 baris kosong.
- Baris pertama blok menulis Date (hanya di blok pertama shift), Shift, Mechanic, Unit, MO, dan VST. Baris lanjutan hanya berisi Description, Job Category, Start, Finish.
- Waktu ditulis sebagai pecahan hari (format sel `hh:mm`).
- MO berupa angka 12 digit, `2019616` + 5 digit urut. Sekitar 30% MO dilanjutkan pada hari berikutnya untuk membentuk backlog.

**Pola harian (RNG seed tetap, ditentukan per tanggal):**

| Pola | Proporsi | MO/hari | VST total | Status akhir blok |
|---|---|---|---|---|
| Ringan | 30% | 4–6 | 15–20 jam | 85% `completed/ok` |
| Normal | 45% | 8–10 | 32–38 jam | 65% done, sisanya hand over/move job |
| Puncak | 25% | 13–16 | 46–54 jam | 40% done, 30% `waiting part`; 1–2 mekanik > 8 jam/shift |

**Kasus kotor (`--dirty`), masing-masing minimal 1 kali, lokasi dicetak di konsol:**
1. Header di baris 7.
2. MO `-` dengan jam (HOURS_WITHOUT_MO).
3. Finish `00:00` di S2.
4. Overnight 23:00–07:00 di S3.
5. Finish < Start di S1 (NEGATIVE_DURATION).
6. Hanya Start yang terisi (MISSING_START_OR_FINISH).
7. Shift `Pagi` dan `3`.
8. Shift `Siang` (UNKNOWN_SHIFT).
9. Sheet `13` tanpa kolom Finish (HEADER_NOT_FOUND).
10. Mekanik ditulis dengan nama lengkap `Andi Rahman`.
11. Mekanik `XYZ` dan `MP/AR` (UNKNOWN_MECHANIC).
12. Waktu teks `07.30` dan `7:30 PM`.
13. VST `2,5`.
14. Sheet `20` kosong (data tidak lengkap).
15. Keyword negasi `not ready`.
16. False-positive `Replace broken bolt`.
17. Sheet `31` berisi data di bulan 30 hari (warning).

## d. Relasi data
Tidak membaca maupun menulis DB.

Golden fixture `tests/Fixtures/golden-2026-11.xlsx` dibuat dengan `--seed=1 --dirty` dan di-commit. Pasangannya `tests/Fixtures/golden-2026-11.expected.json` berisi angka harapan yang dihitung tangan untuk sheet `01`–`03`: recorded_minutes per hari, jumlah blok, jumlah anomali per kode, dan status 3 MO terpilih.

## e. Aturan bisnis & edge case
- Seed sama → file identik secara byte, kecuali metadata waktu pembuatan. Metadata creator/created di-set tetap agar hash stabil.
- Generator tidak boleh menulis VST pada baris lanjutan, sesuai aturan "VST tidak ikut carry-forward".

## f. File yang dibuat
- `app/Console/Commands/GenerateDailyReport.php`
- `app/Services/Synthetic/DailyReportGenerator.php` (PHP murni, menerima `Randomizer` seeded)
- `app/Services/Synthetic/DayPattern.php` (enum Light, Normal, Peak)
- `tests/Fixtures/golden-2026-11.xlsx` + `.expected.json`
- `tests/Unit/Synthetic/DailyReportGeneratorTest.php`

## g. Acceptance criteria
| ID | Given | When | Then |
|---|---|---|---|
| AC-02-1 | — | generate 2026 11 --seed=42 | file berisi sheet `01`..`30` + `Mekanik` |
| AC-02-2 | seed 42 dua kali | bandingkan nilai sel | identik |
| AC-02-3 | --dirty | baca file | ke-17 kasus kotor ada di lokasi yang dicetak |
| AC-02-4 | 3 bulan dibangkitkan | import (FEAT-03) + K-Means | n ≥ 60 hari, k terpilih 2–4, silhouette ≥ 0,25 (sanity) |

## h. Estimasi & prioritas potong
- **Estimasi:** 4 jam.
- **Prioritas potong:** kasus kotor 12–17 boleh dipotong. Pola beban dan kasus 1–11 wajib ada.
