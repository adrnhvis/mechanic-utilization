# FEAT-01 — Setup Proyek + Auth + Settings

**Asumsi:** proyek `mechanic-utilization` sudah berisi skeleton Laravel 13 (`laravel/framework ^13.17`, PHP 8.3) dan belum memiliki Filament, Pest, PhpSpreadsheet, maupun activitylog.

## a. Tujuan & dependensi
- **Tujuan:** proyek bisa dijalankan dengan panel Filament `/admin`, login SOH, profil/ganti password, idle 120 menit, rate limit 5/menit, SQLite WAL, queue database, dan baris `settings` default.
- **Dependensi:** tidak ada. Fitur ini adalah fondasi semua FEAT lain.

## b. Komponen Filament
| Komponen | Class | Catatan |
|---|---|---|
| Panel | `App\Providers\Filament\AdminPanelProvider` | id `admin`, path `admin`, `->login()`, `->profile()`, tanpa `->registration()` dan tanpa `->passwordReset()`, navigation groups: Data Management (1), Artificial Intelligence (2) |
| Halaman login | bawaan Filament | Jika rate limit perlu diubah: `App\Filament\Pages\Auth\Login` (override). Nama class dasar **perlu diverifikasi di dokumentasi Filament 5** |
| Profil | bawaan Filament (`->profile()`) | Diakses lewat menu user |

## c. Isi layar
| Layar | Elemen | Label UI | Perilaku |
|---|---|---|---|
| Login | Email, Password, Remember me, tombol | "Email", "Kata sandi", "Ingat saya", "Masuk" | Salah: "Email atau kata sandi salah." Percobaan ke-6 dalam 60 detik: "Terlalu banyak percobaan. Coba lagi dalam {n} detik." |
| Profil | Nama, Email, Kata sandi baru, Konfirmasi, Kata sandi saat ini | label bawaan Filament (bahasa Indonesia via `APP_LOCALE=id`) | Sukses: notifikasi "Tersimpan" |
| Root `/` | — | — | Redirect 302 ke `/admin` |
| Brand panel | `->brandName('Volvo Workshop Dashboard')` | — | — |

Halaman "Asumsi Kontrak" (form `settings`) dibangun di FEAT-07. FEAT-01 hanya menyiapkan tabel, model, dan seeder.

## d. Relasi data
- **Ditulis:** `users` (seeder/command), `settings` (seeder 1 baris), `sessions`, `jobs` (migration bawaan).
- **Model:** `User implements FilamentUser`, `Setting` (singleton via `SettingsRepository::current()`, cache key `settings:current`, invalidate saat `saved`).
- **Cache:** `settings:current`. `metrics_version` dibaca oleh `MetricsCache::version()`.

## e. Aturan bisnis & edge case
- `.env`:
  - `DB_CONNECTION=sqlite`, `DB_FOREIGN_KEYS=true`
  - `SESSION_DRIVER=database`, `SESSION_LIFETIME=120`
  - `QUEUE_CONNECTION=database`, `CACHE_STORE=database`
  - `APP_LOCALE=id`, `APP_TIMEZONE=Asia/Jakarta`
  - `SOH_NAME`, `SOH_EMAIL`, `SOH_PASSWORD`
  - `PYTHON_BIN`, `AI_RUNNER=python`, `AI_TIMEOUT=120`, `AI_KEEP_TMP=false`
- SQLite PRAGMA dijalankan di `AppServiceProvider::boot()` bila driver sqlite: `journal_mode=WAL`, `busy_timeout=5000`, `synchronous=NORMAL`. Opsi `busy_timeout`/`journal_mode` di `config/database.php` **perlu diverifikasi di dokumentasi Laravel 13**.
- `phpunit.xml`: `DB_DATABASE=:memory:`, `AI_RUNNER=fake`, `QUEUE_CONNECTION=sync`.
- `soh:create-user {email} {name}`: password diminta 2× (secret), minimal 8 karakter. Email duplikat → pesan galat, exit 1.
- `soh:reset-password {email}`: email tidak ditemukan → exit 1.
- `app:backup` (NFR-08): `VACUUM INTO 'storage/app/backups/{Ymd-His}.sqlite'`.
- Seeder `settings` bersifat idempoten (`firstOrCreate` id 1).

## f. File yang dibuat
- **composer:** `filament/filament:^5.0`, `phpoffice/phpspreadsheet`, `spatie/laravel-activitylog`, dev `pestphp/pest`, `pestphp/pest-plugin-laravel`, `pestphp/pest-plugin-livewire`.
- **Migrations:** `create_settings_table`, publish activitylog, bawaan (`users`, `cache`, `jobs`, `sessions`).
- **Model:** `app/Models/Setting.php`. `User.php` diubah.
- **Enum:** `app/Enums/DayBasis.php` (covered, calendar).
- **Service:** `app/Services/Settings/SettingsRepository.php`, `app/Services/Metrics/MetricsCache.php` (`version()`, `bump()`, `key(string $scope)`).
- **Commands:** `CreateSohUser`, `ResetSohPassword`, `BackupDatabase`.
- **Seeders:** `SohUserSeeder`, `SettingsSeeder`, `DatabaseSeeder`.
- **Panel:** `AdminPanelProvider`. **Route:** `routes/web.php` (redirect).
- **Tests:** `tests/Feature/Auth/LoginTest.php`, `RegistrationDisabledTest.php`, `SessionTimeoutTest.php`, `tests/Feature/Console/CreateSohUserTest.php`, `tests/Unit/Settings/SettingsRepositoryTest.php`.

## g. Acceptance criteria
| ID | Given | When | Then |
|---|---|---|---|
| AC-01-1 | user seeder ada | login dengan kredensial benar | redirect ke `/admin` (Dashboard) |
| AC-01-2 | — | GET `/admin/register` | 404 |
| AC-01-3 | — | 6 kali login salah dalam 60 detik | percobaan ke-6 ditolak dengan pesan throttle |
| AC-01-4 | user login tanpa remember | waktu maju 121 menit (`$this->travel(121)->minutes()`) | request `/admin` redirect ke login |
| AC-01-5 | DB kosong | `php artisan db:seed` | 1 baris settings dengan nilai default PRD §6.2; menjalankan ulang tetap 1 baris |
| AC-01-6 | email sudah ada | `soh:create-user` email sama | exit 1, jumlah user tetap |
| AC-01-7 | — | `vendor/bin/pest` | semua test hijau |

## h. Estimasi & prioritas potong
- **Estimasi:** 5 jam (instalasi 1,5; panel + auth 1,5; settings + seeder + command 1; test 1).
- **Prioritas potong:** `app:backup` dan `soh:reset-password` boleh ditunda ke Hari 7. Auth dan settings tidak boleh dipotong.
