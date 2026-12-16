# Volvo Workshop Dashboard — Mechanic Utilization

Dashboard operasional bengkel truk Volvo (PT Indo Truck Utama, cabang SOH) untuk mengubah Daily Report Excel harian menjadi metrik utilisasi, efisiensi, dan rekomendasi jumlah mekanik. Proyek PJBL dua mata kuliah:

- **Pengembangan Sistem Enterprise** — aplikasi web Laravel 13 + Filament 5: impor Excel, parser, dashboard, audit, autentikasi, queue.
- **Kecerdasan Artifisial** — pengelompokan hari kerja dengan K-Means (scikit-learn) + Silhouette, lalu rumus kapasitas menghitung kebutuhan mekanik dari profil tiap kelompok.

Dokumen ini adalah titik masuk: cara menjalankan, alur sistem, dan **daftar pertanyaan yang kemungkinan muncul saat sidang beserta cara menjawabnya**. Spesifikasi lengkap ada di `PRD.md`; dokumen pendukung dipetakan di bagian akhir.

> Angka pada dokumen ini diambil dari kode dan diberi rujukan `file:baris` supaya bisa ditunjukkan langsung saat demo.

---

## 1. Masalah dan solusi

SOH menerima Daily Report Excel tiap hari: satu sheet per tanggal (`01`–`31`), berisi baris pekerjaan per mekanik per shift. Formatnya tidak rapi — header bisa di baris 4–8, mekanik tidak ditulis ulang setelah baris kosong, waktu ditulis macam-macam (pecahan hari Excel, `HH:MM`, `HH.MM`, `HHMM`). Rekap manual lambat dan rawan salah.

Sistem ini mengimpor Excel itu, mem-parsing-nya menjadi `work_logs`, menghitung metrik periodik, dan — sebagai bagian AI — mengelompokkan hari historis menjadi kelompok beban lalu menyarankan jumlah mekanik per shift.

### Pemetaan ke mata kuliah (PRD §2.4)

| Mata kuliah | Bukti di sistem |
|---|---|
| Pengembangan Sistem Enterprise | Panel Filament 5: 4 Resource, 3 Page custom, 17 Widget. Queue database, audit log (`spatie/laravel-activitylog`), autentikasi, 279 tes PHPUnit. |
| Kecerdasan Artifisial | `ai/kmeans_cluster.py` (K-Means + Silhouette), dipanggil dari `RunClusteringJob`. Pemilihan k, scaler, dan centroid disimpan per run; pelabelan deterministik; 9 tes pytest. |

---

## 2. Pembagian peran AI — WAJIB dipahami (PRD §1.2)

Ini pertanyaan paling mungkin dari penguji KA. Jawaban intinya: **K-Means tidak menghasilkan angka rekomendasi. Angka mekanik dihitung rumus deterministik, bukan machine learning.**

| Komponen | Perannya | Yang **bukan** perannya |
|---|---|---|
| K-Means (scikit-learn) | Mengelompokkan hari historis menjadi k kelompok beban yang mirip | **Tidak** menghasilkan angka rekomendasi |
| Silhouette Score | Mengukur kualitas pemisahan cluster dan memilih k | Tidak mengukur akurasi prediksi |
| `CapacityCalculator` (PHP, rumus deterministik) | Mengubah centroid (satuan asli) menjadi "butuh N mekanik per shift" | Bukan machine learning |

**Kalimat baku yang tampil di UI:**

> "K-Means mengelompokkan pola beban historis; angka kebutuhan mekanik dihitung dengan rumus kapasitas dari profil rata-rata tiap kelompok. Ini estimasi deskriptif, bukan prediksi pasti dan bukan penilaian kinerja resmi."

---

## 3. Stack dan versi

| Lapisan | Teknologi |
|---|---|
| Bahasa | PHP 8.3.18, Python 3.14.0 |
| Framework | Laravel 13.44.1, Filament 5.12.4 (Livewire 4) |
| Database | SQLite (session, queue, cache juga di database) |
| Excel | PhpSpreadsheet 5.12.0 |
| Audit | spatie/laravel-activitylog 4.12.3 |
| AI | scikit-learn 1.9.1, numpy 2.5.4 |
| Uji | PHPUnit 12.5.45 (279 tes), pytest 9.2.0 (9 tes) |

---

## 4. Cara menjalankan

Prasyarat: PHP 8.3, Composer, Python 3.11+. Ringkasan di bawah; tabel troubleshooting lengkap ada di `engineering.md` bagian c.

```bash
# 1. Dependensi PHP
composer install

# 2. Konfigurasi
cp .env.example .env
php artisan key:generate

# 3. Database + akun + settings default
php artisan migrate --seed          # SohUserSeeder pakai SOH_EMAIL/SOH_PASSWORD di .env

# 4. Lingkungan Python (modul AI)
python -m venv ai/.venv
ai/.venv/Scripts/pip install -r ai/requirements.txt   # Windows
php artisan ai:check                 # 5 pemeriksaan; harus semua OK

# 5. Jalankan (dua terminal)
php artisan serve                    # http://127.0.0.1:8000/admin
php artisan queue:work               # impor Excel & K-Means jalan di queue

# 6. Data demo (opsional)
php artisan app:generate-daily-report 2026 11 --seed=42
# lalu impor file hasilnya lewat menu Import Excel
```

Login di `/admin`. Tidak ada registrasi; akun dibuat lewat seeder atau `php artisan soh:create-user {email} {name}`.

---

## 5. Alur sistem

### 5a. Impor Excel → metrik

```
Upload .xlsx
  → ProcessImportJob (tries 2, WithoutOverlapping('import'))
      → WorkbookReader (filter sheet 01–31 + Mekanik, kolom A–N)
      → HeaderLocator (cari header baris 4–8)
      → RowResolver (carry-forward 2 level)
      → ValueParser + DurationCalculator (waktu → menit; overnight)
      → KeywordClassifier (status MO: Done / Pending / Waiting-Travel)
      → ImportPersister (SATU transaksi atomik)
          → JobBlockBuilder (blok = 1 mekanik × tgl × shift × MO)
          → WorkOrderStatusResolver (status MO terkini)
          → AnomalyDetector (7 kode)
          → DailyWorkloadBuilder.rebuildAll() (1 baris/hari untuk AI)
      → MetricsCache::bump()  (cache dashboard kedaluwarsa)
Dashboard: MetricsService::forPeriod() — cache berversi 1 jam
```

### 5b. K-Means → rekomendasi kapasitas

```
Halaman K-Means Clustering (pilih rentang, fitur, target utilisasi)
  → RunClusteringJob (queue, tries 1, timeout 180 dtk)
      → DatasetBuilder (ambil daily_workloads → titik 5 fitur)
      → KMeansRunner.run()  [kontrak JSON 1.0]
          → PythonKMeansRunner → ai/kmeans_cluster.py (StandardScaler, loop k, Silhouette)
          (atau FakeKMeansRunner saat AI_RUNNER=fake, dipakai di test)
      → ClusteringRunPersister (simpan k_scores, centroid, hasil per hari)
          → ClusterLabeler (urut centroid → label Ringan..Puncak)
          → CapacityCalculator (centroid → mekanik/shift)   ← RUMUS, bukan AI
Halaman Hasil Analisis: silhouette per k, scatter, profil cluster, rekomendasi, saran periode baru
```

**Pemisahan tegas (prinsip AP-3):** Python tidak menyentuh database. Laravel menyiapkan matriks, mengirim JSON, menerima JSON, lalu memberi label dan menghitung kapasitas sendiri.

---

## 6. Peta fitur (FEAT-01..11)

| FEAT | Tujuan singkat | AC | Halaman |
|---|---|---|---|
| 01 | Setup, panel `/admin`, login SOH, idle 120 mnt, settings default | 1–7 | - |
| 02 | Generator Excel sintetis (pola Ringan/Normal/Puncak + kasus kotor) | 1–4 | `app:generate-daily-report` |
| 03 | Impor + parser Excel lewat queue → `work_logs` | 1–9 | Import Excel |
| 04 | Blok, status MO, 7 anomali, `daily_workloads` (transaksi) | 1–10 | - |
| 05 | Job Summary: lihat/filter blok, koreksi VST | 1–6 | Job Block |
| 06 | Anomali Data: lihat, filter, telusur ke sheet/baris | 1–4 | Anomali Data |
| 07 | Asumsi Kontrak: ubah parameter + audit perubahan | 1–5 | Asumsi Kontrak |
| 08 | Executive Dashboard: KPI, shift, mekanik, kualitas data | 1–9 | Executive Dashboard |
| 09 | K-Means: jalankan di queue, pilih k, label, kapasitas | 1–9 | K-Means Clustering |
| 10 | Hasil Analisis: chart, profil, riwayat, saran periode baru | 1–7 | Hasil Analisis |
| 11 | Mobile API read-only `/api/v1` (Sanctum token) untuk aplikasi Android | 1–13 | — (route API) |


## 7. Open Questions untuk dosen/SOH (PRD §12.2)

| ID | Ke | Pertanyaan | Asumsi sementara |
|---|---|---|---|
| OQ-01 | Dosen | Rumus kapasitas brief (R-22..R-24) atau rumus slot (`ceil(kebutuhan ÷ (H × U*))` lalu `÷ S`)? | Rumus brief, dengan risiko RSK-08 |
| OQ-02 | SOH | Mohon 1 file Daily Report riil. Apakah header, sheet `Mekanik`, dan kebiasaan tidak menulis ulang mekanik setelah baris kosong sesuai asumsi? | Sesuai AS-01 |
| OQ-03 | SOH | Jam mulai dan selesai pasti tiap shift? | AS-03 |
| OQ-04 | SOH | Laporan riil memakai Job ID dengan nama lengkap; sistem memakai kode. Boleh? | Pakai kode |
| OQ-05 | SOH | Batas 14 hari untuk backlog MO tanpa status dapat diterima? | 14 hari |
| OQ-06 | SOH | Apakah remember me boleh mengabaikan idle 120 menit? | Ya (bawaan) |
| OQ-07 | SOH | Status "Travelling" dan "Belum jelas": apakah Travelling = pending? | Travelling = flag waiting/travel; Belum jelas = belum ada status |

---

## 8. Hasil verifikasi demo

Demo end-to-end sintetis 3 bulan (Sep–Nov 2026), rincian di `docs/verifikasi-demo.md`:

- Impor 3 bulan → `completed_with_warnings` (peringatan sheet di luar bulan, wajar).
- Dashboard November: 30 hari, Billed 86.400 menit, Recorded 62.894 menit, utilisasi 72,8%.
- K-Means Sep–Nov: n=85, k=2, Silhouette 0,3833, quality `ok`.
- NFR-04 lulus (n=451 dalam 9,4 dtk). NFR-01 dan NFR-03 lihat Keterbatasan L3.

---

## 9. Peta dokumen

| Dokumen | Isi |
|---|---|
| `PRD.md` | Spesifikasi lengkap: tujuan, scope, arsitektur, model data, algoritma parser, kamus rumus (R-01..R-25), modul AI, NFR, risiko, Open Questions. |
| `engineering.md` | Konvensi kode, prompt untuk AI coding agent, cara menjalankan lokal + troubleshooting. |
| `todo.md` | Checklist per FEAT, jadwal 7 hari, catatan penyimpangan. |
| `docs/features/FEAT-01..11` | Spesifikasi per fitur dengan kriteria penerimaan (AC). |
| `docs/verifikasi-demo.md` | Hasil pengukuran demo dan NFR (terukur vs estimasi). |
| `docs/audit-konsistensi.md` | Audit silang antar dokumen. |

---

Dikembangkan untuk PJBL Semester 5 — PT Indo Truck Utama (Volvo), cabang SOH.

[![Architecture diagram of adrnhvis/mechanic-utilization](https://gitdiagram.com/adrnhvis/mechanic-utilization/diagram.png)](https://gitdiagram.com/adrnhvis/mechanic-utilization?utm_source=readme&utm_medium=picture)
[![Architecture diagram](https://gitdiagram.com/diagram-badge.svg)](https://gitdiagram.com/adrnhvis/mechanic-utilization?utm_source=readme&utm_medium=badge)
