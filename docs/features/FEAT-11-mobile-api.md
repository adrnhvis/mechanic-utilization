# FEAT-11 — Mobile API (read-only)

## a. Tujuan & dependensi

Menyediakan API JSON agar aplikasi Android native (Java 17, Retrofit + Gson) dapat **menampilkan** angka dashboard, hasil K-Means, profil cluster, rekomendasi kapasitas, anomali, dan riwayat run. Tujuannya pimpinan bengkel bisa melihat kondisi utilisasi dari ponsel tanpa membuka panel web.

Dependensi: FEAT-01 (auth, settings), FEAT-06 (anomali), FEAT-08 (`MetricsService`), FEAT-09 dan FEAT-10 (run dan centroid).

**Cakupan sengaja dibatasi hanya baca.** Impor Excel, menjalankan K-Means, edit VST manual, dan ubah asumsi kontrak **tetap di panel web**, karena ketiganya memerlukan unggah berkas besar, antrean worker, dan jejak audit activitylog. Membuka aksi itu ke mobile akan menduplikasi logika dan memperbesar permukaan serang tanpa manfaat jelas bagi satu pengguna.

Revisi ruang lingkup: PRD §2.3 sebelumnya menyebut "aplikasi mobile" sebagai tidak dikerjakan. FEAT-11 mengubahnya menjadi *mobile read-only lewat API*; aplikasi Android-nya sendiri belum dikerjakan di tahap ini, yang dibangun baru sisi Laravel.

## b. Autentikasi

- `laravel/sanctum` 4.x dengan **personal access token** (bukan SPA cookie), karena klien adalah aplikasi native tanpa session browser.
- Tidak ada registrasi. Akun sama dengan panel web (`soh:create-user`).
- Token diminta lewat `POST /api/v1/auth/token` dengan `email`, `password`, dan `device_name`. Ability token `read`.
- Masa berlaku token 7 hari (`SANCTUM_EXPIRATION=10080` di `config/sanctum.php`). Klien harus menangani 401 dengan meminta login ulang.
- `EnforceIdleTimeout` **tidak dipasang** di grup `api`, karena middleware itu bergantung pada session dan membalas dengan redirect HTML ke halaman login Filament; pembatas sesi mobile adalah masa berlaku token.
- Rate limit: `throttle:api-login` 5 per menit per (email + IP) untuk login, dan `throttle:api` 60 per menit per user untuk sisanya. Keduanya di `AppServiceProvider::boot()`.
- CORS tidak dikonfigurasi dan tidak diperlukan: aplikasi Android native tidak terkena kebijakan origin peramban. Jika nanti ada klien web, baru `config/cors.php` dipublikasikan.

## c. Daftar endpoint

Semua di bawah prefix `/api/v1`. Semua memerlukan header `Authorization: Bearer <token>` kecuali login.

| Method | Path | Isi | Sumber data |
|---|---|---|---|
| POST | `/auth/token` | token + data pengguna | `User::createToken` |
| POST | `/auth/logout` | cabut token yang dipakai | `currentAccessToken()->delete()` |
| GET | `/me` | id, nama, email | `User` |
| GET | `/dashboard?year=&month=` | 34 kunci metrik satu periode | `MetricsService::forPeriod` |
| GET | `/clustering-runs?status=` | riwayat run, paginasi 20 | `ClusteringRun` |
| GET | `/clustering-runs/{run}` | run + `k_scores` + profil cluster + rekomendasi kapasitas | `RunProfilePresenter` |
| GET | `/clustering-runs/{run}/results` | titik hari beserta label, paginasi 50 | `ClusteringResult` |
| GET | `/anomalies?code=&severity=&import_id=` | anomali, paginasi 50 | `Anomaly` |
| GET | `/settings` | asumsi kontrak aktif | `SettingsRepository::current` |

Tidak ada route POST/PUT/PATCH/DELETE selain dua endpoint auth. Metode lain pada path baca membalas 405.

## d. Aturan kontrak JSON

1. **Angka integer mentah** sesuai AP-2: menit, rupiah, dan basis point (10000 = 100%). Pemformatan (jam, persen, Rp) dilakukan di sisi Android. Hanya statistik K-Means yang berupa pecahan: `silhouette`, `inertia`, `distance_to_centroid`, `silhouette_sample`, dan rataan jam pada kartu rekomendasi.
2. **Enum** dikirim sebagai objek `{value, label}` lewat helper `App\Http\Resources\V1\EnumValue`. `value` dipakai untuk logika, `label` untuk tampilan, sehingga terjemahan Indonesia tidak perlu disalin ke Android.
3. **Tanggal** `yyyy-MM-dd`; **waktu** ISO-8601.
4. Koleksi berpaginasi memakai bentuk bawaan Laravel: `data`, `links`, `meta`.
5. Error memakai format bawaan Laravel: 401 belum terautentikasi, 404 tidak ditemukan, 405 metode salah, 422 validasi (`message` + `errors`), 429 terlalu sering. `bootstrap/app.php` sudah memaksa respons JSON untuk `api/*`.
6. Angka dashboard identik dengan panel web, karena endpoint memanggil `MetricsService` yang sama beserta cache berversinya (AP-6).

### Contoh `GET /api/v1/dashboard?year=2026&month=11`

```json
{
  "data": {
    "period": { "start": "2026-11-01", "end": "2026-11-30", "label": "November 2026" },
    "billed_minutes": 120960,
    "recorded_minutes": 84672,
    "utilization_bp": 7000,
    "idle_minutes": 36288,
    "efficiency_bp": 8750,
    "value_recorded_rupiah": 198000000,
    "mo_done": 42,
    "mo_pending": 7,
    "per_shift": { "morning": { "billed": 40320, "recorded": 30240, "utilization_bp": 7500 } },
    "per_mechanic": [
      { "mechanic_id": 1, "code": "MP", "name": "Mekanik P", "utilization_bp": 7200, "efficiency_bp": 8600 }
    ]
  }
}
```

### Contoh `GET /api/v1/clustering-runs/6`

```json
{
  "data": {
    "run": {
      "id": 6, "status": { "value": "completed", "label": "Selesai" },
      "unit": { "value": "daily", "label": "Harian" },
      "date_from": "2026-09-01", "date_to": "2026-11-30",
      "n_points": 85, "selected_k": 2, "silhouette": 0.3833, "quality_flag": "ok"
    },
    "k_scores": [{ "k": 2, "silhouette": 0.3833, "inertia": 221.4, "is_selected": true }],
    "profiles": [
      { "label": { "value": "normal", "label": "Normal" }, "member_count": 51, "member_percent": 60,
        "feature_means": [{ "feature": "vst_demand_minutes", "value": 1820 }],
        "censored_percent": 12.5, "vst_default_percent": 8.3, "vst_default_warning": false }
    ],
    "recommendations": [
      { "label": { "value": "puncak", "label": "Puncak" }, "need_hours": 60.0,
        "capacity_hours_per_mechanic": 19.2, "mechanics_per_day": 4, "mechanics_per_shift": 2,
        "contract_mechanics_per_shift": 2, "gap_vs_contract": 0, "gap_text": "Sesuai kontrak" }
    ],
    "disclaimer": "Estimasi deskriptif dari pola historis. K-Means hanya mengelompokkan hari ..."
  }
}
```

Kalimat `disclaimer` **wajib ditampilkan** di layar hasil analisis pada Android, sama seperti di web (PRD §1.2).

## e. Pemetaan ke Android

Gson 2.10.1 sudah mendukung Java Record, jadi model respons ditulis sebagai record immutable.

```java
public record EnumValue(String value, String label) {}

public record RunSummary(
    int id, EnumValue status, EnumValue unit,
    @SerializedName("date_from") String dateFrom,
    @SerializedName("date_to") String dateTo,
    @SerializedName("n_points") int nPoints,
    @SerializedName("selected_k") int selectedK,
    Double silhouette,
    @SerializedName("quality_flag") String qualityFlag) {}

public record Paged<T>(List<T> data, Meta meta) {
    public record Meta(@SerializedName("current_page") int currentPage, int total) {}
}
```

```java
public interface DashboardApi {
    @POST("api/v1/auth/token")
    Call<TokenResponse> login(@Body LoginRequest body);

    @GET("api/v1/dashboard")
    Call<Wrapped<DashboardMetrics>> dashboard(@Query("year") int year, @Query("month") Integer month);

    @GET("api/v1/clustering-runs")
    Call<Paged<RunSummary>> runs(@Query("page") int page);

    @GET("api/v1/clustering-runs/{id}")
    Call<Wrapped<RunDetail>> run(@Path("id") int id);

    @GET("api/v1/anomalies")
    Call<Paged<AnomalyItem>> anomalies(@Query("code") String code);
}
```

Token dilampirkan lewat OkHttp `Interceptor`, bukan per pemanggilan. Respons dialirkan ke `LiveData` di `ViewModel` sesuai dependensi lifecycle 2.6.2.

### Dependensi Android yang kurang, dan alasannya

Daftar dependensi yang diberikan sudah cukup untuk memanggil API dan menampilkan satu layar, tetapi lima hal berikut masih kurang:

| Dependensi | Alasan dibutuhkan |
|---|---|
| `com.squareup.okhttp3:logging-interceptor:4.12.0` | Retrofit 2.9 memakai OkHttp, tetapi interceptor untuk menyisipkan header `Authorization` dan membaca log request tidak ada di paket Retrofit. Tanpa ini, token harus ditulis manual di setiap method dan kegagalan jaringan sulit didiagnosis. |
| `androidx.security:security-crypto:1.1.0-alpha06` (atau `androidx.datastore:datastore-preferences`) | Token berlaku 7 hari dan harus disimpan antar sesi. `SharedPreferences` biasa menyimpannya sebagai teks biasa yang terbaca pada perangkat yang di-root. |
| `androidx.recyclerview:recyclerview:1.3.2` | Riwayat run, daftar anomali, dan tabel per mekanik semuanya berupa daftar panjang berpaginasi. RecyclerView ikut transitif dari `material`, tetapi sebaiknya dideklarasikan eksplisit agar versinya tidak berubah diam-diam. |
| `androidx.swiperefreshlayout:swiperefreshlayout:1.1.0` | Angka dashboard berubah setiap kali ada impor baru di web. Tarik-untuk-segarkan adalah cara paling murah memuat ulang tanpa menambah polling. |
| `com.github.PhilJay:MPAndroidChart:v3.1.0` (opsional) | Hanya jika grafik silhouette per k dan scatter cluster ingin ditampilkan di mobile. Jika cukup angka dan tabel, ini tidak perlu. |

Catatan konfigurasi yang juga kurang, di luar daftar dependensi:

1. Izin `<uses-permission android:name="android.permission.INTERNET"/>` di `AndroidManifest.xml`. Tanpa ini semua panggilan gagal.
2. Java Record memerlukan AGP 8.x dengan D8 desugaring; `sourceCompatibility` 17 saja tidak cukup jika `minSdk` di bawah 24.
3. `android:networkSecurityConfig` yang mengizinkan cleartext ke `10.0.2.2` (alias host dari emulator) selama pengembangan, karena `php artisan serve` melayani HTTP. Produksi harus HTTPS.
4. `junit:4.13.2` + `androidx.test.ext:junit:1.3.0` sudah ada, tetapi untuk menguji lapisan jaringan tanpa server hidup sebaiknya ditambah `com.squareup.okhttp3:mockwebserver:4.12.0`.

## f. File yang dibuat

- `routes/api.php`
- `config/sanctum.php` (masa berlaku token 7 hari)
- `app/Http/Controllers/Api/V1/{AuthController, DashboardController, ClusteringRunController, AnomalyController, SettingController}.php`
- `app/Http/Resources/V1/{EnumValue, ClusteringRunResource, ClusteringResultResource, AnomalyResource}.php`
- `app/Services/Ai/RunProfilePresenter.php` (logika profil dan rekomendasi dipindah dari `ViewClusteringRun` agar web dan API memakai sumber yang sama)
- `database/migrations/*_create_personal_access_tokens_table.php`
- Perubahan: `app/Models/User.php` (`HasApiTokens`), `app/Providers/AppServiceProvider.php` (dua rate limiter), `bootstrap/app.php` (`api:`)
- Tes: `tests/Feature/Api/{ApiAuthTest, ApiReadEndpointsTest}.php`

## g. Acceptance criteria

| ID | Kriteria |
|---|---|
| AC-11-1 | Login dengan kredensial benar membalas 201 beserta `token`, `token_type` "Bearer", dan data pengguna. |
| AC-11-2 | Kata sandi salah membalas 422 dan tidak membuat baris di `personal_access_tokens`. |
| AC-11-3 | Semua endpoint baca tanpa token membalas 401. |
| AC-11-4 | Logout menghapus token yang dipakai; token yang sama tidak bisa dipakai lagi. |
| AC-11-5 | `GET /me` mengembalikan pengguna pemilik token. |
| AC-11-6 | Login gagal 5 kali menyebabkan percobaan keenam membalas 429. |
| AC-11-7 | POST dan DELETE ke endpoint baca membalas 405. |
| AC-11-8 | `GET /dashboard` mengembalikan angka yang identik dengan `MetricsService::forPeriod`, dan `period.start` berupa string tanggal. |
| AC-11-9 | `year` wajib; `month` di luar 1–12 membalas 422. |
| AC-11-10 | Detail run mengembalikan `k_scores`, `profiles`, dan `recommendations` sebanyak `selected_k`, dengan `mechanics_per_shift` berupa integer. |
| AC-11-11 | `results` berpaginasi dengan `meta.total` sama dengan `n_points`; run yang tidak ada membalas 404. |
| AC-11-12 | Anomali dapat difilter per kode, enum tampil sebagai `{value,label}`, dan kode tidak dikenal membalas 422. |
| AC-11-13 | `GET /settings` mengembalikan asumsi kontrak sebagai integer mentah. |

Semua 13 kriteria diuji di `tests/Feature/Api/`.

## h. Risiko dan batasan

1. **Belum ada aplikasi Android.** Yang terverifikasi baru sisi server; kontrak record di atas belum dikompilasi terhadap API sungguhan.
2. **Tanpa HTTPS di pengembangan.** Token dikirim lewat HTTP ke `10.0.2.2`. Untuk demo di jaringan nyata, perlu reverse proxy TLS.
3. **Token tidak dapat dicabut dari panel web.** Belum ada layar daftar perangkat; pencabutan hanya lewat `/auth/logout` atau menghapus baris `personal_access_tokens`.
4. **`/dashboard` mengirim seluruh 34 kunci**, termasuk `per_mechanic` dan `weeks`. Untuk periode satu tahun responsnya cukup besar. Jika terasa berat di jaringan lambat, langkah berikutnya adalah parameter `fields` atau endpoint ringkasan terpisah.
5. **Tanpa versi berikutnya yang kompatibel.** Prefix `v1` sudah disiapkan, tetapi belum ada kebijakan deprecation.
6. Satu worker dan SQLite tidak berubah: API hanya membaca, jadi tidak menambah kontensi tulis.
