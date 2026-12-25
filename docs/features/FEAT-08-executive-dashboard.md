# FEAT-08 — Executive Dashboard

**Asumsi:** semua angka berasal dari `MetricsService` (PHP murni). Contoh angka memakai contoh baku PRD §9.1 (November 2026, D = 30).

## a. Tujuan & dependensi
- **Tujuan:** dalam satu halaman, SOH melihat ringkasan KPI dan cakupan data, lalu detail kontrak, penyelesaian MO, efisiensi dan troubleshooting, per mekanik, tren periode, kualitas data, serta rekomendasi kapasitas terakhir.
- **Dependensi:** FEAT-04 (data), FEAT-07 (settings). Kartu kapasitas butuh FEAT-10, dan bila belum ada run tampil empty state.
- **Prinsip tampilan:** dashboard dirapikan menjadi ringkasan singkat di atas lalu beberapa bagian berkelompok. Angka yang sudah tampil di kartu KPI tidak diulang di tabel bagian lain.

## b. Komponen Filament
Dashboard memakai override `Dashboard::content(Schema $schema)` untuk membungkus widget dalam `Section` + `Grid` per bagian.

| Bagian | Isi | Komponen |
|---|---|---|
| Ringkasan atas | Banner + KPI | `DataCoverageBanner`, `KpiOverview` |
| Kontrak & Utilisasi | Fee, jam kontrak, dan pembagian per shift | `BillingSummaryTable`, `ShiftAnalysisTable` |
| Penyelesaian MO | Status MO aktif per akhir periode | `WorkOrderSummary` |
| Efisiensi & Troubleshooting | Perbandingan waktu aktual terhadap standar | `JobEfficiencySummary`, `TroubleshootingSummary` |
| Analisis Mekanik & Tren Periode | Detail per mekanik dan rincian mingguan/bulanan | `MechanicPerformanceTable`, `PeriodBreakdownTable`, `PeriodBreakdownChart` |
| Kualitas Data & Kapasitas | Anomali impor dan rekomendasi kapasitas terakhir | `LatestCapacityCard`, `DataQualityPanel` |
| Empty state | Pengganti seluruh widget | `EmptyDashboardCard` |

- Nav: tanpa grup, sort 1, label "Executive Dashboard", ikon `heroicon-o-chart-bar`.
- Filter dashboard memakai `HasFiltersForm`; widget membaca `$this->pageFilters` lewat `InteractsWithPageFilters`.
- Widget tabel memakai Blade custom, bukan `TableWidget`, karena barisnya hasil agregasi PHP (array), bukan query Eloquent.
- Widget chart memakai `ChartWidget`: `PeriodBreakdownChart`, `SilhouetteByKChart`, `ClusterScatterChart`.
- Widget berikut **tidak** ditampilkan di Dashboard: `RecordedIdleChart`, `WorkOrderStatusChart`, `MonthlyTrendChart` (dihapus karena duplikat KPI/tabel), `ShiftAnalysisChart` (tidak ada), dan `EmployeeOverview` (masih dipakai di halaman daftar Karyawan).

## c. Isi layar per komponen

### 0. Filter header
| Filter | Komponen | Opsi | Default |
|---|---|---|---|
| Tahun | Select | Tahun distinct `imports` aktif + tahun berjalan | Tahun dari bulan terakhir yang punya import aktif |
| Bulan | Select | "Full Year", Januari..Desember | Bulan terakhir yang punya import aktif |

- Perubahan filter me-refresh semua widget.
- Periode = (year, month|null). `PeriodResolver` menghasilkan rentang tanggal dan `D` (PRD §9.2, sesuai `settings.day_basis`).
- **Empty state global** (tidak ada `daily_workloads` dengan `has_data = true` di periode): semua widget disembunyikan, diganti `EmptyDashboardCard`: "Belum ada data untuk {periode}." + tombol "Import Excel".

### 1. DataCoverageBanner
- Teks: "{Periode} · Basis {Covered/Calendar} · {D} hari · data {tgl awal}–{tgl akhir}".
- Jika ada hari `has_data = false` dalam rentang: banner kuning "Data tidak lengkap: {n} hari tanpa catatan ({daftar tgl, maksimal 5 lalu '…'})".
- Contoh: "November 2026 · Basis Covered · 30 hari · data 1–30 Nov. Data tidak lengkap: 1 hari tanpa catatan (20 Nov)".

### 2. KpiOverview (6 kartu, urut kiri → kanan)
| Kartu | Nilai | Rumus | Sub-teks | Tooltip | Kosong |
|---|---|---|---|---|---|
| Overall Utilization | 70,0% | R-03 | "dari 1.440,00 jam ditagihkan" | "Recorded ÷ Billed" | `—` |
| Overall Efficiency | 87,5% | R-10 | "VST dari Default: 28,6%" (kuning jika > 30%, R-11) | "Σ VST efektif ÷ Σ jam aktual blok" | `—` |
| Recorded Hours | 1.008,00 jam | R-02 | "termasuk jam tanpa MO" | "Σ durasi work log valid" | 0,00 |
| Nilai Recorded Hours | Rp198.000.000 | R-08 | "tarif per mekanik-jam dari kontrak" | "Recorded × Fee ÷ jam kontrak per minggu" | Rp0 |
| Job Done % | 71,4% | R-14 | "{active_mo_count} MO aktif · {mo_done} selesai" | "MO Done (as-of akhir periode) ÷ MO aktif" | `—` |
| Idle Hours / Over Contract | 432,00 jam | R-04 | idle: "dari kontrak yang ditagihkan"; negatif: "melebihi kontrak" (merah) | "Billed − Recorded" | — |

Warna utilisasi: < 60% merah, 60–85% kuning, > 85% hijau (ambang tetap `MetricsThreshold`).

### 3. BillingSummaryTable — Bagian "Kontrak & Utilisasi"
| Baris | Rumus | Contoh |
|---|---|---|
| Hari dalam periode (D) | §9.2 | 30 |
| Minggu dalam periode | D ÷ 7 | 4,29 |
| Jam kontrak per minggu | R-05 | 336,00 |
| Fee kontrak periode | R-07 | Rp282.857.143 |
| Billed Hours | R-01 | 1.440,00 |
| Tarif per mekanik-jam | R-06 | Rp196.429 |
| Cek jam per shift (maks. {H} jam) | R-19 | Badge hijau "OK — semua ≤ 8 jam", atau kuning "⚠ {n} shift mekanik > 8 jam" + link `AnomalyResource::urlFor(code: 'EXCEEDS_MAX_SHIFT_HOURS', year, month)` |

Recorded, Utilization, Nilai Recorded, dan Idle tidak diulang di tabel ini karena sudah tampil di kartu KPI.

### 4. WorkOrderSummary — Bagian "Penyelesaian MO"
| Baris | Sumber |
|---|---|
| Total MO dikerjakan | `active_mo_count` (R-12) |
| MO selesai | `mo_done` (R-13) |
| MO belum selesai | `mo_pending` |
| Rata-rata MO selesai per hari | `done_per_day` (Done ÷ D) |
| Rata-rata durasi penyelesaian per MO | `avg_minutes_per_mo` (R-15) |

- Catatan bawah: "Per {tgl akhir} — Pending: Waiting Part {n} · Move Job {n} · Hand Over {n} · Belum Ada Status {n}".
- Status MO dihitung as-of tanggal akhir periode lewat `WorkOrderStatusResolver::asOf(endDate)`.

### 5. JobEfficiencySummary — Bagian "Efisiensi & Troubleshooting"
| Baris | Rumus | Contoh |
|---|---|---|
| Jumlah blok valid | count blok dengan `total_minutes > 0` | 288 blok |
| Std Hours Earned | R-20 | 630,00 jam |
| Jam aktual blok | Σ `total_minutes` ÷ 60 | 720,00 jam |
| Overall Efficiency | R-10 | 87,5% |
| VST dari Default | R-11 | 28,6% |

### 6. TroubleshootingSummary — Bagian "Efisiensi & Troubleshooting"
| Baris | Sumber |
|---|---|
| Total pekerjaan T/S | `ts_count` (baris `work_logs` dengan `job_category` mengandung "troubleshoot") |
| Standar T/S | `ts_standard_minutes` dari Asumsi Kontrak (default 180 menit / 3 jam) |
| Total jam T/S | `ts_minutes` |
| Rata-rata durasi aktual T/S | `ts_avg_minutes` |
| T/S durasi ≤ standar | `ts_within_count` |
| T/S > standar (perlu validasi) | `ts_over_count` |

- Catatan bawah: "Validasi supervisor untuk T/S melebihi standar belum tersedia dari data impor."
- Kolom validasi supervisor tidak dibuat karena format impor mentah belum menyediakannya. Status "sudah divalidasi" tidak dikarang.

### 7–8. PeriodBreakdownTable + PeriodBreakdownChart — Bagian "Analisis Mekanik & Tren Periode"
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

- Baris **Total** = nilai periode (bukan rata-rata baris).
- Contoh W1: 7 hari, Billed 336,00, Recorded 235,20, Utilization 70,0%, Fee Rp66.000.000.
- **Chart:** bar "Utilisasi (%)" per baris (judul "Utilisasi per Minggu" / "Utilisasi per Bulan") ditambah garis putus-putus "Target (%)" dari `settings.target_utilization_bp` pada sumbu yang sama.

### 9. ShiftAnalysisTable — Bagian "Kontrak & Utilisasi"
| Kolom | Rumus | Contoh Morning |
|---|---|---|
| Shift | S1 Morning / S2 Evening / S3 Overnight / Total | — |
| Billed (jam) | D × M × H | 480,00 |
| Recorded (jam) | Σ menit shift | 360,00 |
| Utilization | R-16 | 75,0% |
| Waiting/Travel (jam) | Σ menit `is_waiting_travel` | — |

- Contoh Recorded: S1 360 jam (75,0%), S2 336 jam (70,0%), S3 312 jam (65,0%). Total 1.008 jam (70,0%). Σ = Total.
- Shift dengan urutan > `shifts_per_day`: Billed 0 ditampilkan `-`, Utilization `—`.
- Tooltip tabel: "Utilisasi per shift memakai kapasitas kontrak (D × M × H) sebagai penyebut."

### 10. MechanicPerformanceTable — Bagian "Analisis Mekanik & Tren Periode"
Urut default: Utilization desc (diurutkan di `MetricsService`).

| Kolom | Rumus | Contoh MP |
|---|---|---|
| Mekanik | code — name (+ "(Tidak terdaftar)") | MP — Mulani P Manullang |
| Shift | distinct (work_date, shift) dengan menit > 0 | 21 |
| Kapasitas hadir (jam) | shift tercatat × H | 168,00 |
| Recorded (jam) | Σ menit | 160,00 |
| Idle (jam) | kapasitas − recorded | 8,00 |
| Utilization | R-17 | 95,2% |
| Blok | count job_blocks | 48 |
| Std Hrs | Σ VST efektif | 150,00 |
| Efficiency | R-18 | 93,8% |

- Catatan atas: "Utilisasi per mekanik memakai shift yang benar-benar dikerjakan sebagai penyebut, sehingga tidak sebanding dengan tabel per shift."
- Hanya work log dengan `mechanic_id` terisi yang muncul sebagai baris; tabel tidak punya baris Total (angka total ada di KPI/tabel lain).

### 11. DataQualityPanel — Bagian "Kualitas Data & Kapasitas"
- Ringkasan: 7 kode dengan jumlah anomali periode (`anomalies.work_date` dalam rentang, atau import aktif periode untuk `HEADER_NOT_FOUND` yang work_date-nya null).
- 10 anomali terbaru (urut work_date desc, excel_row asc), kolom: Tanggal, Sheet, Baris, Kode, Pesan.
- Link "Lihat semua" → `AnomalyResource::urlFor(year: y, month: m)`.
- Kosong: "Tidak ada anomali — data bersih" (hijau).

### 12. LatestCapacityCard — Bagian "Kualitas Data & Kapasitas"
- **Sumber:** `ClusteringRun` terbaru dengan status `completed`, urut `finished_at` desc lalu `id` desc (tanpa filter periode). Query dibungkus `Schema::hasTable('clustering_runs')` agar aman saat tabel belum dimigrasi.
- **Isi bila ada run:**
  - Judul "Rekomendasi Kapasitas Terakhir".
  - Sub: "Run #{id} · periode {date_from} s.d. {date_to} · k = {selected_k} · silhouette {0,573}" + tautan "Lihat detail" ke View run.
  - Tabel per cluster (urut label): Profil Beban (Ringan..Puncak), Mekanik/Hari, Mekanik/Shift, Keterangan selisih kontrak. Data dari `RunProfilePresenter::kartuRekomendasi()`.
  - Disclaimer: "Estimasi deskriptif dari pola historis. K-Means hanya mengelompokkan hari; angka kebutuhan mekanik dihitung rumus kapasitas dari profil rata-rata tiap kelompok. Bukan prediksi pasti dan bukan penilaian kinerja resmi."
- **Kosong:** "Belum ada analisis K-Means yang selesai." + tautan "Buka K-Means Clustering" ke `KMeansManual::getUrl()` + disclaimer yang sama.

### 13. EmptyDashboardCard
- Satu-satunya widget saat periode tidak punya data. Teks "Belum ada data untuk {periode}." + tombol "Import Excel" ke `ImportResource`.

## d. Relasi data
- **Dibaca:** daily_workloads (Billed, Recorded harian, cakupan), job_blocks, work_logs (per shift/mekanik, waiting/travel, T/S), work_orders + `WorkOrderStatusResolver::asOf(endDate)`, anomalies, mechanics, settings, clustering_runs, clustering_centroids.
- **Service:** `MetricsService::forPeriod(int $year, ?int $month): array` berisi semua angka widget 2–11, termasuk `ts_count`, `ts_standard_minutes`, `ts_minutes`, `ts_avg_minutes`, `ts_within_count`, `ts_over_count`, `mo_pending_breakdown`, `active_mo_count`, `done_per_day`, `avg_minutes_per_mo`.
- **Agregasi kunci:**
  - Recorded per shift/mekanik: `SELECT shift, SUM(duration_minutes) FROM work_logs WHERE work_date BETWEEN ? AND ? AND import_id IN (aktif) GROUP BY shift`.
  - VST efektif: diambil di PHP dari job_blocks rentang tersebut, yaitu `COALESCE(vst_manual_minutes, vst_excel_minutes)` dengan fallback V0.
- **Cache:** `MetricsCache::key("dashboard:{year}:{month|all}")` → `Cache::remember(..., 3600)`. Key berversi `metrics:v{n}:…` otomatis kedaluwarsa saat `bump()` (import, edit VST, settings). Kartu kapasitas tidak di-cache karena membaca tabel run langsung.

## e. Aturan bisnis & edge case
- Billed dihitung dari settings saat ini × D (retroaktif), bukan dari `daily_workloads.billed_minutes`. Keduanya sama karena `RebuildDailyWorkloadsJob` (FEAT-07).
- MO dihitung di periode jika punya blok dengan `work_date` dalam rentang. Status MO memakai as-of tanggal akhir rentang.
- Full Year: D = Σ Covered semua bulan aktif. Bulan tanpa import tidak dihitung (covered).
- Pembagian nol → `—` (`Format::percent(null)`).
- T/S hanya menghitung baris `work_logs` dengan `job_category` yang mengandung kata "troubleshoot" (hasil pemetaan kolom `Activity Type` saat impor). Ambang standar diatur di menu Asumsi Kontrak (`ts_standard_minutes`, field UI jam).

## f. File yang dibuat
- `app/Filament/Pages/Dashboard.php` (grouping, filter, empty state)
- `app/Filament/Widgets/{DataCoverageBanner, KpiOverview, BillingSummaryTable, ShiftAnalysisTable, WorkOrderSummary, JobEfficiencySummary, TroubleshootingSummary, MechanicPerformanceTable, PeriodBreakdownTable, PeriodBreakdownChart, LatestCapacityCard, DataQualityPanel, EmptyDashboardCard}.php` + view Blade untuk widget custom di `resources/views/filament/widgets/`
- `app/Filament/Widgets/{AnomalyCountsByCode, EmployeeOverview}.php` untuk halaman lain
- `app/Services/Metrics/{Period, PeriodResolver, MetricsService, MetricsThreshold}.php`
- `tests/Unit/Metrics/MetricsServiceTest.php`, `tests/Unit/Metrics/PeriodResolverTest.php`, `tests/Feature/Dashboard/*`

## g. Acceptance criteria
| ID | Given | When | Then |
|---|---|---|---|
| AC-08-1 | data seed contoh baku (Nov, 30 hari, recorded 60.480) | MetricsService | Billed 86.400, Util 7000 bp, Rp198.000.000, Eff 8750 bp, Default 28,6% |
| AC-08-2 | MO Pending 30 Nov, Done 3 Des | dashboard November | MO terhitung Pending |
| AC-08-3 | 3 pelanggaran shift | buka | badge "⚠ 3 shift mekanik > 8 jam" dengan link benar |
| AC-08-4 | Full Year 2026 data Jan–Nov | buka | D = 334 (covered) |
| AC-08-5 | sheet 20 kosong | buka Nov | banner "1 hari tanpa catatan (20 Nov)" |
| AC-08-6 | tidak ada run | buka | `LatestCapacityCard` empty state |
| AC-08-7 | periode tanpa data | buka | empty state global (`EmptyDashboardCard` saja) |
| AC-08-8 | edit VST di Job Summary | buka ulang | Efficiency berubah (cache invalid) |
| AC-08-9 | per shift | hitung | Σ Recorded shift = Recorded total |
| AC-08-10 | data ada | buka | widget dikelompokkan per bagian; widget duplikat tidak tampil |
| AC-08-11 | baris T/S melebihi standar | buka | ringkasan T/S menghitung T/S ≤ standar dan > standar sesuai `ts_standard_minutes` |

## h. Estimasi & prioritas potong
- **Estimasi:** 9 jam (MetricsService + test 3,5; KPI + billing + efficiency 2; weekly + chart 1,5; shift/mekanik 1; quality + kartu AI 1).
- **Keputusan perapian:** tiga chart duplikat (`RecordedIdleChart`, `WorkOrderStatusChart`, `MonthlyTrendChart`) dihapus dari Dashboard karena isinya sudah tercakup KPI/tabel/chart tren; `EmployeeOverview` dipindah keluar Dashboard.
