# FEAT-08 — Executive Dashboard

**Asumsi:** semua angka berasal dari `MetricsService` (PHP murni). Contoh angka memakai contoh baku PRD §9.1 (November 2026, D = 30).

## a. Tujuan & dependensi
- **Tujuan:** dalam satu halaman, SOH melihat utilisasi, efisiensi, status MO, beban per minggu, per shift, dan per mekanik, kualitas data, serta rekomendasi kapasitas terakhir.
- **Dependensi:** FEAT-04 (data), FEAT-07 (settings). Kartu AI butuh FEAT-10, dan bila belum ada run tampil empty state.

## b. Komponen Filament
| Urutan | Komponen | Class | Tipe Filament | Lebar |
|---|---|---|---|---|
| 0 | Page | `App\Filament\Pages\Dashboard` (extends `Filament\Pages\Dashboard`, filter form) | Page | — |
| 1 | Banner cakupan | `DataCoverageBanner` | Widget custom (Blade) | full |
| 2 | KPI | `KpiOverview` | StatsOverviewWidget | full |
| 3 | Billing & Hours | `BillingSummaryTable` | Widget custom (Blade tabel 2 kolom) | ½ |
| 4 | Recorded vs Idle | `RecordedIdleChart` | ChartWidget `doughnut` | ½ |
| 5 | Job Efficiency + MO | `JobEfficiencySummary` | Widget custom (Blade) | ½ |
| 6 | Status MO | `WorkOrderStatusChart` | ChartWidget `doughnut` | ½ |
| 7 | Weekly View / Monthly Trend tabel | `PeriodBreakdownTable` | Widget custom (Blade) | full |
| 8 | Weekly/Monthly chart | `PeriodBreakdownChart` | ChartWidget `bar` (+ dataset line) | full |
| 9 | By Shift | `ShiftAnalysisTable` | Widget custom (Blade) | ½ |
| 10 | By Shift chart | `ShiftAnalysisChart` | ChartWidget `bar` | ½ |
| 11 | Per Mekanik | `MechanicPerformanceTable` | Widget custom (Blade) | full |
| 12 | Data Quality | `DataQualityPanel` | Widget custom (Blade) | ½ |
| 13 | Rekomendasi Kapasitas Terakhir | `LatestCapacityCard` | Widget custom (Blade) | ½ |

- Nav: tanpa grup, sort 1, label "Executive Dashboard", ikon `heroicon-o-chart-bar`.
- Filter dashboard memakai trait/kontrak filter Dashboard Filament 5 (`HasFiltersForm` + `InteractsWithPageFilters` di widget). Nama trait dan cara widget membaca `$this->pageFilters` **perlu diverifikasi di dokumentasi Filament 5**.
- Widget tabel memakai Blade custom, bukan `TableWidget`, karena barisnya hasil agregasi PHP (array), bukan query Eloquent.
- Mixed chart bar+line di ChartWidget memakai opsi Chart.js `type` per dataset. Dukungannya **perlu diverifikasi di dokumentasi Filament 5**; fallback berupa dua chart terpisah.

## c. Isi layar per komponen

### 0. Filter header
| Filter | Komponen | Opsi | Default |
|---|---|---|---|
| Tahun | Select | Tahun distinct `daily_workloads.period_year` + tahun berjalan | Tahun dari bulan terakhir yang punya import aktif |
| Bulan | Select | "Full Year", Januari..Desember | Bulan terakhir yang punya import aktif |

- Perubahan filter me-refresh semua widget.
- Periode = (year, month|null). `PeriodResolver` menghasilkan rentang tanggal dan `D` (PRD §9.2, sesuai `settings.day_basis`).
- **Empty state global** (tidak ada `daily_workloads` di periode): semua widget disembunyikan, diganti kartu "Belum ada data untuk {periode}." + tombol "Import Excel".

### 1. DataCoverageBanner
- Teks: "{Periode} · Basis {Covered/Calendar} · {D} hari · data {tgl awal}–{tgl akhir}".
- Jika ada hari `has_data = false` dalam rentang: banner kuning "Data tidak lengkap: {n} hari tanpa catatan ({daftar tgl, maksimal 5 lalu '…'})".
- Contoh: "November 2026 · Basis Covered · 30 hari · data 1–30 Nov. Data tidak lengkap: 1 hari tanpa catatan (20 Nov)".

### 2. KpiOverview (6 kartu, urut kiri → kanan)
| Kartu | Nilai | Rumus | Sub-teks | Tooltip (`->extraAttributes(['title'=>…])`) | Kosong |
|---|---|---|---|---|---|
| Overall Utilization | 70,0% | R-03 | "dari 1.440,00 jam ditagihkan" | "Recorded ÷ Billed" | `—` |
| Overall Efficiency | 87,5% | R-10 | "VST dari Default: 28,6%" (kuning jika > 30%, R-11) | "Σ VST efektif ÷ Σ jam aktual blok" | `—` |
| Recorded Hours | 1.008,00 jam | R-02 | "termasuk jam tanpa MO" | "Σ durasi work log valid" | 0,00 |
| Nilai Recorded Hours | Rp198.000.000 | R-08 | "Rp196.429/jam" | "Recorded × Fee ÷ jam kontrak per minggu" | Rp0 |
| Job Done % | 71,4% | R-14 | "150 dari 210 MO · status per {tgl akhir}" | "MO Done (as-of akhir periode) ÷ MO aktif" | `—` |
| Idle Hours | 432,00 jam | R-04 | Jika negatif: label "Over Contract {x} jam" (merah) | "Billed − Recorded" | — |

Warna utilisasi: < 60% merah, 60–85% kuning, > 85% hijau. Ambang ini tetap untuk MVP dan disimpan sebagai konstanta `MetricsThreshold`.

### 3. BillingSummaryTable (Metrik | Nilai)
| Baris | Rumus | Contoh |
|---|---|---|
| Hari dalam periode (D) | §9.2 | 30 |
| Minggu dalam periode | D ÷ 7 | 4,29 |
| Jam kontrak per minggu | R-05 | 336,00 |
| Fee kontrak periode | R-07 | Rp282.857.143 |
| Billed Hours | R-01 | 1.440,00 |
| Tarif per mekanik-jam | R-06 | Rp196.429 |
| Recorded Hours | R-02 | 1.008,00 |
| Nilai Recorded Hours | R-08 | Rp198.000.000 |
| Idle / Over Contract | R-04 | 432,00 |
| Utilization | R-03 | 70,0% |
| Cek jam per shift (maks {H} jam) | R-19 | Badge hijau "OK — semua ≤ 8 jam", atau kuning "⚠ 3 shift mekanik > 8 jam" + link `AnomalyResource::urlFor('EXCEEDS_MAX_SHIFT_HOURS', y, m)` |

### 4. RecordedIdleChart
- Doughnut 2 segmen: Recorded (1.008) dan Idle (432).
- Jika Over Contract: segmen "Billed" (1.440) dan "Over Contract" (selisih).
- Label jam 2 desimal. Kosong: widget disembunyikan.

### 5. JobEfficiencySummary
| Baris | Rumus | Contoh |
|---|---|---|
| Jumlah blok valid | count blok total_minutes > 0 | 210 MO / 288 blok |
| Std Hours Earned | R-20 | 630,00 jam |
| Jam aktual blok | Σ total_minutes ÷ 60 | 720,00 jam |
| Overall Efficiency | R-10 | 87,5% |
| VST dari Default | R-11 | 28,6% + link Job Summary filter Sumber VST = Default |
| MO aktif | R-12 | 210 |

> Keputusan: MO aktif = distinct `mo_number` dari blok (job_blocks) pada periode, sesuai R-12. `work_orders` yang tidak punya blok periode tidak dihitung. Implementasi sudah mengikuti ini.
| MO Done / Pending (per {tgl akhir}) | R-13 | 150 / 60 |
| Rata-rata MO selesai per hari | Done ÷ D | 150 ÷ 30 = 5,00 |
| Rata-rata jam per MO | R-15 | 3,43 jam |

Catatan kecil di bawah: "Panel T/S vs Standar tersedia di Fase 2."

### 6. WorkOrderStatusChart
- Doughnut 5 segmen: Done 150, Waiting Part 25, Move Job 10, Hand Over 15, Belum Ada Status 10.
- Judul: "Status MO per {tgl akhir periode}". Σ Pending = 60 (dijamin test).
- Kosong (0 MO): "Belum ada MO".

### 7–8. PeriodBreakdownTable + Chart
- **Bulan dipilih (Weekly View):** baris W1..W5 sesuai PRD §9.2. W5 tidak ditampilkan jika 0 hari Covered.
- **Full Year (Monthly Trend):** baris Jan..Des, hanya bulan dengan data.

| Kolom | Rumus |
|---|---|
| Periode | "W1 (1–7 Nov)" / "Januari" |
| Hari | Hari Covered dalam baris |
| Billed (jam) | R-01 pada baris |
| Recorded (jam) | R-02 |
| Utilization | R-03 |
| Fee prorata (Rp) | R-07 dengan D baris |
| Std Hrs Earned | R-20 |
| Efficiency | R-10 |

- Baris **Total** = nilai periode (bukan rata-rata baris).
- Contoh W1: 7 hari, Billed 336,00, Recorded 235,20, Utilization 70,0%, Fee Rp66.000.000.
- **Chart:** bar "Billed" dan "Recorded" (jam) per baris, ditambah garis "Utilization %" dan "Efficiency %" pada sumbu kanan.

### 9–10. ShiftAnalysisTable + Chart
| Kolom | Rumus | Contoh Morning |
|---|---|---|
| Shift | S1 Morning / S2 Evening / S3 Overnight / Total | — |
| Billed (jam) | D × M × H | 480,00 |
| Recorded (jam) | Σ menit shift | 360,00 |
| Utilization | R-16 | 75,0% |
| Std Hrs Earned | Σ VST blok shift | — |
| Efficiency | R-10 per shift | — |
| Waiting/Travel (jam) | Σ menit is_waiting_travel | — |

- Contoh Recorded: S1 360 jam (75,0%), S2 336 jam (70,0%), S3 312 jam (65,0%). Total 1.008 jam (70,0%). Σ = Total.
- Shift dengan urutan > `shifts_per_day`: Billed 0, Utilization `—`.
- Baris "Tanpa shift" (shift null) tampil hanya jika > 0, dengan Billed `—`.
- Tooltip judul: "Utilisasi per shift memakai kapasitas kontrak (D × M × H) sebagai penyebut."
- **Chart:** grouped bar Billed vs Recorded per shift.

### 11. MechanicPerformanceTable
Sort default: Utilization desc. Kolom bisa diurutkan di PHP (Livewire property `sortBy`).

| Kolom | Rumus | Contoh MP |
|---|---|---|
| Mekanik | code — name (+ badge "Tidak terdaftar") | MP — Mulani P Manullang |
| Shift tercatat | distinct (work_date, shift) dengan menit > 0 | 21 |
| Kapasitas hadir (jam) | shift tercatat × H | 168,00 |
| Recorded (jam) | Σ menit | 160,00 |
| Idle (jam) | kapasitas − recorded | 8,00 |
| Utilization | R-17 | 95,2% |
| Blok | count job_blocks | 48 |
| Std Hrs Earned | Σ VST efektif | 150,00 |
| Efficiency | R-18 | 93,8% |
| > Batas Shift | count EXCEEDS_MAX_SHIFT_HOURS mekanik | 2 |

- Tooltip judul: "Utilisasi per mekanik memakai shift yang benar-benar dikerjakan sebagai penyebut, sehingga tidak sebanding dengan tabel per shift."
- Tidak ada baris "Total utilization"; baris Total hanya untuk Recorded, Std Hrs, dan Blok.
- Jam dengan `mechanic_id` null ditampilkan sebagai baris "(Tanpa mekanik)" untuk Recorded saja.

### 12. DataQualityPanel
- Ringkasan: 7 kode dengan jumlah anomali periode (`anomalies.work_date` dalam rentang, atau import aktif periode untuk `HEADER_NOT_FOUND` yang work_date-nya null).
- 10 anomali terbaru (urut work_date desc, excel_row asc), kolom: Tanggal, Sheet, Baris, Kode, Pesan.
- Link "Lihat semua" → `AnomalyResource::urlFor(null, y, m)`.
- Kosong: "Tidak ada anomali — data bersih" (hijau).

### 13. LatestCapacityCard
- **Sumber:** `ClusteringRun` terbaru dengan status `completed` (tanpa filter periode) + `clustering_centroids`.
- **Isi:**
  - Judul "Rekomendasi Kapasitas Terakhir".
  - Sub "Run {d M Y H:i} · {date_from}–{date_to} · k={k} · silhouette {0,57}".
  - Satu baris per cluster (urut label_rank): Label (badge warna), "{member_count} hari", "Butuh {mechanics_per_shift_needed} mekanik/shift", "Selisih {gap:+d}" (merah jika > 0).
  - Banner kuning "Struktur cluster lemah" jika `quality_flag = weak`.
  - Disclaimer singkat PRD §9.9.
  - Tombol "Lihat analisis" → View run.
- **Kosong:** "Belum ada analisis K-Means." + tombol "Jalankan K-Means" (FEAT-09).

## d. Relasi data
- **Dibaca:** daily_workloads (Billed, Recorded harian, cakupan), job_blocks, work_logs (per shift/mekanik, waiting/travel), work_orders + `WorkOrderStatusResolver::asOf(endDate)`, anomalies, mechanics, settings, clustering_runs, clustering_centroids.
- **Service:** `MetricsService::forPeriod(Period $p): DashboardMetrics` (DTO berisi semua angka komponen 2–12).
- **Agregasi kunci:**
  - Recorded per shift/mekanik: `SELECT shift, SUM(duration_minutes) FROM work_logs WHERE work_date BETWEEN ? AND ? AND import_id IN (aktif) GROUP BY shift`.
  - VST efektif: diambil di PHP dari job_blocks rentang tersebut (≤ ±4.000 baris per tahun), yaitu `COALESCE(vst_manual_minutes, vst_excel_minutes)` dengan fallback V0 di PHP.
- **Cache:** `MetricsCache::key("dashboard:{year}:{month|all}")` → `Cache::remember(..., 3600)`. Key berversi `metrics:v{n}:…` otomatis kedaluwarsa saat `bump()` (import, edit VST, settings). Kartu 13 tidak di-cache.

## e. Aturan bisnis & edge case
- Billed dihitung dari settings saat ini × D (retroaktif), bukan dari `daily_workloads.billed_minutes`. Keduanya sama karena `RebuildDailyWorkloadsJob` (FEAT-07).
- MO dihitung di periode jika punya blok dengan `work_date` dalam rentang. Status MO memakai as-of tanggal akhir rentang.
- Full Year: D = Σ Covered semua bulan aktif. Bulan tanpa import tidak dihitung (covered).
- Pembagian nol → `—` (`Format::percent(null)`).

## f. File yang dibuat
- `app/Filament/Pages/Dashboard.php`
- `app/Filament/Widgets/{DataCoverageBanner, KpiOverview, BillingSummaryTable, RecordedIdleChart, JobEfficiencySummary, WorkOrderStatusChart, PeriodBreakdownTable, PeriodBreakdownChart, ShiftAnalysisTable, ShiftAnalysisChart, MechanicPerformanceTable, DataQualityPanel, LatestCapacityCard}.php` + view Blade untuk widget custom di `resources/views/filament/widgets/`
- `app/Services/Metrics/{Period, PeriodResolver, MetricsService, DashboardMetrics, MetricsThreshold}.php`
- `tests/Unit/Metrics/MetricsServiceTest.php` (contoh baku R-01..R-20 dengan data seed terkontrol), `tests/Unit/Metrics/PeriodResolverTest.php`, `tests/Feature/Dashboard/DashboardPageTest.php`

## g. Acceptance criteria
| ID | Given | When | Then |
|---|---|---|---|
| AC-08-1 | data seed contoh baku (Nov, 30 hari, recorded 60.480) | MetricsService | Billed 86.400, Util 7000 bp, Rp198.000.000, Eff 8750 bp, Default 28,6% |
| AC-08-2 | MO Pending 30 Nov, Done 3 Des | dashboard November | MO terhitung Pending |
| AC-08-3 | 3 pelanggaran shift | buka | badge "⚠ 3 shift mekanik > 8 jam" dengan link benar |
| AC-08-4 | Full Year 2026 data Jan–Nov | buka | D = 334 (covered) |
| AC-08-5 | sheet 20 kosong | buka Nov | banner "1 hari tanpa catatan (20 Nov)" |
| AC-08-6 | tidak ada run | buka | kartu 13 empty state |
| AC-08-7 | periode tanpa data | buka | empty state global |
| AC-08-8 | edit VST di Job Summary | buka ulang | Efficiency berubah (cache invalid) |
| AC-08-9 | per shift | hitung | Σ Recorded shift = Recorded total |

## h. Estimasi & prioritas potong
- **Estimasi:** 9 jam (MetricsService + test 3,5; KPI + billing + efficiency 2; weekly + chart 1,5; shift/mekanik 1; quality + kartu AI 1).
- **Prioritas potong (urutan #4):** tabel per shift/mekanik detail dipersempit (kolom Std Hrs, Waiting/Travel, dan chart shift dipotong lebih dulu), lalu RecordedIdleChart. **Tidak boleh dipotong:** filter, KPI, Billing, Job Efficiency + status MO, Weekly View, Data Quality.
