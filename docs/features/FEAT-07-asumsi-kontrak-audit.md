# FEAT-07 — Asumsi Kontrak + Audit

**Asumsi:** pengaturan berlaku global dan retroaktif (PRD §12.1 f). Kontrak bertanggal efektif masuk Fase 2.

## a. Tujuan & dependensi
- **Tujuan:** SOH mengubah parameter kontrak dan target utilisasi. Semua perubahan tercatat (siapa, kapan, nilai lama, nilai baru).
- **Dependensi:** FEAT-01. FEAT-04 diperlukan untuk `ReevaluateShiftLimitJob`.

## b. Komponen Filament
| Komponen | Class | Nav |
|---|---|---|
| Page | `App\Filament\Pages\ContractSettings` (form untuk `settings` id 1) | Grup "Data Management", sort 4, label "Asumsi Kontrak", ikon `heroicon-o-document-text` |
| Widget/tabel di bawah form | `SettingsAuditTable` (TableWidget atas `activity_log` dengan subject Setting) | — |

## c. Isi layar
**Section "Parameter Kontrak"**

| Field (label) | Kolom | Input → simpan | Validasi | Default |
|---|---|---|---|---|
| Fee kontrak per minggu (Rp) | weekly_fee_rupiah | Integer rupiah (mask ribuan) | wajib, > 0 | 66.000.000 |
| Mekanik per shift | mechanics_per_shift | Integer | 1–20 | 2 |
| Jam per shift (juga batas maks. jam mekanik/shift) | minutes_per_shift | Jam (step 0,5) × 60 | 1–12 jam | 8 |
| Shift per hari | shifts_per_day | Integer | 1–3 | 3 |
| Hari kerja per minggu | days_per_week | Integer | 1–7 | 7 |

Helper text untuk "Hari kerja per minggu": "Hanya dipakai untuk jam kontrak per minggu dan tarif per jam. Billed Hours tetap menghitung semua hari periode."

**Section "Parameter Analisis"**

| Field | Kolom | Input → simpan | Validasi | Default |
|---|---|---|---|---|
| Default VST per blok (jam) | default_vst_minutes | Jam (desimal koma) × 60, dibulatkan | 0,1–24 | 3 |
| Target utilisasi (%) | target_utilization_bp | % × 100 | 50–100 | 80 |
| Basis hari periode | day_basis | Radio: "Covered — hanya hari yang tercakup data (disarankan)" / "Calendar — semua hari kalender" | wajib | covered |

**Section "Turunan (pratinjau langsung, `live()`)"**, dihitung ulang setiap kali input berubah:

| Label | Rumus | Contoh default |
|---|---|---|
| Jam kontrak per minggu | R-05 | 336 jam |
| Tarif per mekanik-jam | R-06 | Rp196.429 |
| Kapasitas efektif per mekanik per hari | R-22 | 19,2 jam |

**Banner keterbatasan (kuning):** "Perubahan berlaku untuk seluruh periode (retroaktif) dan akan menghitung ulang dashboard."

**Tombol "Simpan"** membuka modal konfirmasi dengan teks yang sama. Setelah disimpan:
1. Activity log tercatat.
2. `MetricsCache::bump()`.
3. Jika `minutes_per_shift` berubah, dispatch `ReevaluateShiftLimitJob` dan tampilkan notifikasi "Evaluasi ulang batas jam shift dijalankan di latar belakang".
4. Jika `mechanics_per_shift`, `minutes_per_shift`, atau `shifts_per_day` berubah, dispatch `RebuildDailyWorkloadsJob` agar `billed_minutes` dan `utilization_bp` di `daily_workloads` diperbarui.

**Tabel "Riwayat Perubahan"** (10 per halaman, terbaru di atas):

| Kolom | Sumber |
|---|---|
| Waktu | activity_log.created_at |
| Oleh | causer.name |
| Parameter | key dari `properties.attributes` (label Indonesia) |
| Nilai Lama | properties.old[key], diformat |
| Nilai Baru | properties.attributes[key], diformat |

Satu baris per atribut yang berubah. Menurunkan baris dari JSON dilakukan di PHP, bukan lewat query JSON SQL.

## d. Relasi data
- **Ditulis:** `settings`, `activity_log`.
- **Dibaca:** activity_log (`subject_type = Setting`).
- **Cache:** `settings:current` (dihapus), `metrics_version++`.

## e. Aturan bisnis & edge case
- Activity log di model Setting memakai `logOnly([...semua kolom kecuali metrics_version])`, `logOnlyDirty()`, dan `dontSubmitEmptyLogs()`. Nama method spatie **perlu diverifikasi di dokumentasi spatie/laravel-activitylog** versi yang terpasang.
- Simpan tanpa perubahan → tidak membuat log.
- Run K-Means lama tidak berubah karena masing-masing menyimpan `settings_snapshot`.

## f. File yang dibuat
- `app/Filament/Pages/ContractSettings.php` + view Blade
- `app/Filament/Widgets/SettingsAuditTable.php`
- `app/Services/Settings/SettingsUpdater.php` (validasi + simpan + dispatch)
- `app/Jobs/RebuildDailyWorkloadsJob.php`
- `tests/Feature/Settings/ContractSettingsPageTest.php`, `tests/Unit/Settings/SettingsUpdaterTest.php`

## g. Acceptance criteria
| ID | Given | When | Then |
|---|---|---|---|
| AC-07-1 | default | buka halaman | turunan 336 jam, Rp196.429, 19,2 jam |
| AC-07-2 | M 2 → 3 | Simpan | 1 entri riwayat "Mekanik per shift: 2 → 3"; metrics_version naik |
| AC-07-3 | jam/shift 8 → 10 | Simpan | ReevaluateShiftLimitJob ter-dispatch (`Queue::fake`) |
| AC-07-4 | target 120% | Simpan | galat validasi |
| AC-07-5 | tanpa perubahan | Simpan | tidak ada entri riwayat baru |

## h. Estimasi & prioritas potong
- **Estimasi:** 3,5 jam.
- **Prioritas potong:** pratinjau `live()` boleh dipotong. Riwayat audit tidak boleh dipotong (keputusan tetap).
