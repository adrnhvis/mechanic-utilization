# Engineering Guide — mechanic-utilization

Dokumen ini mengatur cara kerja. Spesifikasi apa yang dibangun ada di `PRD.md` dan `docs/features/`.

---

## a. Konvensi Proyek

### Struktur folder

```
app/
  Console/Commands/      soh:create-user, soh:reset-password, ai:check,
                         app:generate-daily-report, app:backup
  Enums/                 PHP backed enum (string), 1 file 1 enum
  Filament/
    Pages/               Dashboard, KMeansClustering, ContractSettings
    Resources/           ImportResource, JobBlockResource, AnomalyResource,
                         ClusteringRunResource
    Widgets/             widget dashboard & AI
    Actions/             SuggestCapacityAction
  Jobs/                  ProcessImportJob, RunClusteringJob,
                         ReevaluateShiftLimitJob, RebuildDailyWorkloadsJob
  Models/
  Services/              PHP MURNI — lihat aturan di bawah
    Ai/ Anomalies/ Blocks/ Import/ Metrics/ Settings/ Status/ Synthetic/ Workload/
  Support/               Format.php (helper tampilan)
ai/                      kmeans_cluster.py, requirements.txt, tests/
docs/features/           spesifikasi fitur
tests/Unit/ Feature/ Fixtures/
```

### Aturan `app/Services`

1. **Dilarang** mengimpor apa pun dari `Filament\`, `Livewire\`, atau `Illuminate\Http\Request`.
2. Service menerima dan mengembalikan tipe eksplisit: DTO (`final readonly class`), Eloquent model, Collection, atau array bertipe.
3. Dependensi disuntik lewat constructor, bukan facade, kecuali `DB`, `Cache`, dan `Log`.
4. Setiap service punya unit test. Widget Filament hanya memanggil service lalu memformat.
5. Parser (`Services/Import/*` kecuali `ImportPersister`) tidak boleh menyentuh DB. Input berupa nilai sel, output berupa DTO.

### Angka dan satuan

| Jenis | Simpan | Contoh | Tampil |
|---|---|---|---|
| Durasi, VST | INTEGER menit | 510 | `Format::hours(510)` → `8,50` |
| Uang | INTEGER rupiah | 198000000 | `Format::rupiah(...)` → `Rp198.000.000` |
| Rasio, persen | INTEGER basis point (10000 = 100%) | 8750 | `Format::percent(8750)` → `87,5%` |

- Dilarang memakai float di kolom DB kecuali `silhouette`, `inertia`, `distance_to_centroid`, `max_member_distance`, dan `clustering_*` yang berisi array fitur.
- Pembagian memakai integer: `intdiv`, `(int) ceil($a / $b)`. Rasio: `(int) round(10000 * $a / $b)`, dan `null` jika penyebut 0.
- `Format::percent(null)` dan `Format::hours(null)` mengembalikan `—`.
- Pembulatan hanya di lapisan tampilan, kecuali konversi jam → menit saat input.

### Enum

- Semua enum berupa `enum X: string`, nilainya `snake_case` atau `SCREAMING_SNAKE` untuk kode anomali.
- Enum menyediakan `label(): string` (bahasa Indonesia) dan, bila perlu, `color(): string`.
- Kolom DB bertipe `string`, dengan cast `$casts = ['status' => ImportStatus::class]`.
- Dilarang memakai `$table->enum()`.

### Penamaan

| Hal | Pola | Contoh |
|---|---|---|
| Tabel | plural snake_case | `job_blocks`, `daily_workloads` |
| Kolom menit | `*_minutes` | `duration_minutes` |
| Kolom basis point | `*_bp` | `utilization_bp` |
| Kolom rupiah | `*_rupiah` | `weekly_fee_rupiah` |
| Boolean | `is_*` / `has_*` / `exceeds_*` | `is_censored` |
| Service | kata kerja + benda | `JobBlockBuilder`, `DailyWorkloadBuilder` |
| DTO | kata benda, `final readonly` | `ParsedRow`, `DashboardMetrics` |
| Test | `{Subject}Test.php` | `CapacityCalculatorTest.php` |

### Database

- SQLite dev dan test. Dilarang memakai fungsi SQL khusus MySQL (`DATE_FORMAT`, `JSON_EXTRACT`, `FULLTEXT`) dan `strftime` dalam query.
- Pengelompokan berdasarkan periode memakai kolom bantu `period_year`, `period_month`, `iso_year`, `iso_week` yang diisi PHP.
- JSON disimpan di kolom `text` dengan cast `array`, dan **tidak pernah** dipakai sebagai filter di SQL. Penyaringan dilakukan di PHP.
- Transaksi tulis harus singkat: parse di luar transaksi, lalu `insert` bulk dengan chunk 500.
- Cache memakai `MetricsCache::key('dashboard:2026:11')` yang menghasilkan `metrics:v{n}:dashboard:2026:11`. Dilarang memakai `Cache::tags`.

### Gaya kode dan test

- `declare(strict_types=1);` di setiap file PHP buatan sendiri.
- `vendor/bin/pint` (preset Laravel) wajib bersih.
- Test runner: PHPUnit bawaan Laravel (Pest tidak dipasang; lihat catatan di todo.md, 2026-12-02). Nama method test memakai deskripsi bahasa Indonesia (`test_login_dengan_kredensial_benar_redirect_ke_admin`). Unit test di `tests/Unit` (tanpa DB bila mungkin), feature test di `tests/Feature` (SQLite in-memory, `RefreshDatabase`).
- Factory hanya dibuat untuk model yang dipakai feature test.
- Dilarang meng-assert `cluster_index` (PRD §11.1).
- Test Python asli diberi `->group('python')` dan melakukan skip bila `ai:check` gagal.

---

## b. Prompt Universal untuk AI Coding Agent

Ganti `{FEAT_ID}` dengan satu ID fitur, misalnya `FEAT-03`. Satu prompt = satu fitur.

```
Baca PRD.md dan docs/features/{FEAT_ID}-*.md serta engineering.md bagian (a).

Implementasikan HANYA fitur {FEAT_ID}, dengan urutan:
1. migration
2. model
3. enum
4. service (PHP murni di app/Services, tanpa Filament/Livewire)
5. test PHPUnit bawaan Laravel (unit lalu feature) — tulis test sebelum komponen UI
6. komponen Filament (Resource/Page/Widget)
7. verifikasi

Aturan:
- Jangan menambah fitur, kolom, tabel, atau halaman di luar spesifikasi {FEAT_ID}.
- Jangan menyentuh file milik FEAT lain, kecuali spesifikasi menyuruhnya; jika perlu, sebut di laporan.
- Pakai nama tabel, kolom, ID rumus (R-xx), dan ID acceptance criteria (AC-xx-x) persis seperti di dokumen.
- Satuan: menit, rupiah, dan basis point sebagai INTEGER.
- Jika dokumen menulis "perlu diverifikasi di dokumentasi ...", cek dokumentasi resminya lebih dulu. Jangan menebak nama class atau method.
- Jika spesifikasi bertentangan, ambigu, atau tidak mungkin: BERHENTI dan tanyakan. Jangan menebak dan jangan memilih sendiri.

Setelah selesai:
- Jalankan `php artisan test` dan `vendor/bin/pint`.
- Laporkan: file yang dibuat/diubah, hasil test, penyimpangan dari spesifikasi beserta alasannya, asumsi yang diambil, dan pertanyaan yang tersisa.
- Centang sub-tugas {FEAT_ID} yang selesai di todo.md.
```

### Definition of Done per fitur

Fitur disebut selesai bila **semua** terpenuhi:

1. Semua acceptance criteria (AC) di file FEAT lolos, dibuktikan test atau checklist manual.
2. `php artisan test` hijau, tanpa test yang di-skip selain group `python` saat Python tidak ada.
3. `vendor/bin/pint --test` bersih.
4. Tidak ada `dd()`, `dump()`, `ray()`, `var_dump()`, atau `TODO` tanpa nomor isu.
5. Semua service punya unit test; cabang edge case di file FEAT bagian (e) terwakili.
6. Verifikasi manual di browser selesai (checklist di bawah).
7. Sub-tugas di `todo.md` sudah dicentang, dan penyimpangan dicatat di bagian Catatan todo.md.
8. Tidak ada kolom atau tabel baru di luar PRD §6.2. Jika ada, PRD diperbarui lebih dulu.

### Verifikasi manual di browser

Untuk setiap fitur yang punya UI:

```bash
php artisan serve                 # terminal 1
php artisan queue:work --tries=2  # terminal 2
```

Checklist:
1. Login, lalu buka halaman fitur dari sidebar. Pastikan grup dan urutannya sesuai PRD §5.
2. Halaman dalam keadaan kosong menampilkan empty state yang tertulis di spesifikasi (uji dengan DB segar).
3. Halaman dengan data menampilkan angka. Bandingkan 1 angka dengan hasil hitung tangan dari contoh baku PRD §9.1.
4. Setiap filter diubah satu per satu, dan angkanya ikut berubah.
5. Setiap tombol dan aksi dicoba, termasuk jalur gagal (validasi, konfirmasi batal).
6. Console browser tanpa error JavaScript.
7. Untuk import dan K-Means: amati transisi status (queued → processing → completed) tanpa reload manual.
8. Untuk yang menulis data: cek nilainya dengan `php artisan tinker`.

### Cara menangani konflik spesifikasi

Jika menemukan kontradiksi, informasi yang kurang, atau sesuatu yang tidak mungkin dilakukan:

1. **Berhenti**. Jangan menebak dan jangan memilih sendiri secara diam-diam.
2. Tulis laporan berisi: lokasi konflik (file + bagian), dua atau lebih tafsiran yang mungkin, dampaknya ke fitur lain, dan usulan beserta alasannya.
3. Tanyakan ke pemilik produk.
4. Setelah ada jawaban, perbarui PRD atau FEAT **lebih dulu**, baru tulis kode.

Pengecualian: hal kosmetik (teks tombol, lebar kolom) boleh diputuskan sendiri, tetapi tetap dicatat di laporan.

---

## c. Menjalankan Lokal

### Prasyarat

PHP ≥ 8.3 dengan ekstensi `zip`, `gd`, `sqlite3`, `mbstring`; Composer; Node + npm; Python ≥ 3.11; Git.

### Setup pertama

```bash
cd mechanic-utilization
composer install
cp .env.example .env
php artisan key:generate

# SQLite
touch database/database.sqlite          # Windows: type nul > database\database.sqlite
php artisan migrate --seed              # membuat user SOH + settings default

npm install                              # dependensi Vite + Tailwind (wajib, sekali per clone)
npm run build                            # build app.css Tailwind ke public/build
php artisan filament:assets              # salin CSS/font Filament ke public/css & public/fonts

# Python
python -m venv ai/.venv
ai/.venv/Scripts/pip install -r ai/requirements.txt    # Linux/macOS: ai/.venv/bin/pip
php artisan ai:check                                   # semua baris harus OK
```

`.env` yang wajib diisi:

```
APP_TIMEZONE=Asia/Jakarta
APP_LOCALE=id
DB_CONNECTION=sqlite
DB_FOREIGN_KEYS=true
SESSION_DRIVER=database
SESSION_LIFETIME=120
QUEUE_CONNECTION=database
CACHE_STORE=database
SOH_NAME="Service Operation Head"
SOH_EMAIL=soh@itu.local
SOH_PASSWORD=rahasia123
PYTHON_BIN=ai/.venv/Scripts/python.exe
AI_RUNNER=python
AI_TIMEOUT=120
AI_KEEP_TMP=false
```

### Menjalankan harian

```bash
php artisan serve                  # http://127.0.0.1:8000/admin
php artisan queue:work --tries=2   # WAJIB; import dan K-Means tidak jalan tanpa ini
php artisan pail                   # opsional, melihat log
```

**Hanya satu queue worker.** Lebih dari satu worker berisiko memicu `database is locked` pada SQLite (PRD NFR-05).

### Data demo

```bash
php artisan app:generate-daily-report 2026 9  --seed=42 --dirty
php artisan app:generate-daily-report 2026 10 --seed=43 --dirty
php artisan app:generate-daily-report 2026 11 --seed=44 --dirty
# file ada di storage/app/synthetic/ — unggah lewat UI Import Excel
```

Tiga bulan data menghasilkan ±90 titik, cukup untuk mode harian maupun mingguan.

### Test

```bash
php artisan test                        # semua
php artisan test --filter=KeywordClassifier
php artisan test --exclude-group=python # tanpa Python
ai/.venv/Scripts/pytest ai/tests -q
vendor/bin/pint
```

### Troubleshooting

| Gejala | Penyebab | Tindakan |
|---|---|---|
| `database is locked` | worker dan web menulis bersamaan | Pastikan WAL aktif (`PRAGMA journal_mode`), hanya 1 worker, lalu ulangi job |
| Import stuck `queued` | worker tidak jalan | Jalankan `queue:work` |
| Run AI `ENVIRONMENT` | `PYTHON_BIN` salah | `php artisan ai:check` |
| Run AI `INSUFFICIENT_DATA` | < 20 hari | Import bulan lain atau perluas rentang |
| Halaman Filament kosong/tanpa gaya | aset belum dibangun | `npm run build`, lalu `php artisan filament:assets` |
| Angka dashboard tidak berubah | cache metrik | Pastikan pemanggil memakai `MetricsCache::bump()` |
| `ai:check` OK tetapi test python skip | cache `ai:check:ok` kedaluwarsa | Jalankan ulang `ai:check` |

### Sebelum commit

```bash
vendor/bin/pint
php artisan test
ai/.venv/Scripts/pytest ai/tests -q
```

Dilarang meng-commit `.env`, `database/database.sqlite`, `storage/app/imports/*`, `storage/app/synthetic/*`, `ai/.venv/`, dan file Daily Report riil milik pelanggan.
