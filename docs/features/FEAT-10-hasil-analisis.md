# FEAT-10 — Hasil Analisis + Riwayat Run + Saran Kapasitas Periode Baru

**Asumsi:** run disimpan lengkap oleh FEAT-09 (scaler, centroid, hasil per titik).

## a. Tujuan & dependensi
- **Tujuan:** menampilkan hasil satu run (silhouette per k, scatter, profil cluster, rekomendasi kapasitas, periode per cluster), riwayat semua run, dan saran kapasitas untuk periode atau beban baru.
- **Dependensi:** FEAT-09.

## b. Komponen Filament
| Komponen | Class | Nav |
|---|---|---|
| Resource | `App\Filament\Resources\ClusteringRunResource` (model `ClusteringRun`) | Grup "Artificial Intelligence", sort 2, label "Hasil Analisis", ikon `heroicon-o-sparkles` |
| Pages | `ListClusteringRuns` (riwayat), `ViewClusteringRun` (hasil) | Read-only |
| Widgets (di View) | `SilhouetteByKChart` (ChartWidget `line`), `ClusterScatterChart` (ChartWidget `scatter`) | Dukungan tipe `scatter` dan cara mengirim `record` ke widget halaman View **perlu diverifikasi di dokumentasi Filament 5** |
| Relation manager | `ResultsRelationManager` (read-only) | — |
| Header action | `SuggestCapacityAction` (modal) | — |

## c. Isi layar
**List "Hasil Analisis" (riwayat)**, sort `created_at desc`:

| Kolom | Sumber | Format |
|---|---|---|
| Waktu | created_at | `d M Y H:i` |
| Oleh | user.name | — |
| Rentang | date_from – date_to | `1 Sep – 30 Nov 2026` |
| Unit | unit | Harian / Mingguan |
| n | n_points | — |
| k | selected_k | — |
| Silhouette | silhouette | 3 desimal koma; badge kuning "lemah" jika weak |
| Status | status | Badge |
| Durasi | duration_ms | detik |

- **Row action:** "Lihat".
- **Header action:** "Jalankan ulang dengan parameter sama". Membuat run baru dengan parameter run terpilih + dispatch. Nonaktif jika ada run aktif.
- **Empty state:** "Belum ada run." + link ke K-Means Clustering.

**View run** (urutan tampil):

1. **Banner klaim** PRD §9.9. Banner kuning jika `quality_flag = weak`: "Struktur cluster lemah (silhouette {s} < 0,25) — hasil hanya indikatif." Banner merah jika failed: pesan `error_code` + `error_message` di section yang bisa dibuka-tutup.

2. **Ringkasan** (infolist grid 4 kolom):
   - Rentang, Unit, n titik, Fitur dipakai, Fitur dibuang (std = 0), k terpilih + alasan ("dipilih manual oleh SOH" / "silhouette tertinggi" / "skor mirip, dipilih k terkecil").
   - Silhouette, Target utilisasi, Snapshot kontrak (M, H, S), versi mesin (script_version · paket php-kmeans), durasi.
   - Peringatan korelasi (`warnings`).

3. **SilhouetteByKChart**: sumbu X k = 2..K_max, Y silhouette. Garis putus-putus horizontal di 0,25 (dataset kedua). Titik k terpilih diperbesar (`pointRadius` array). Tooltip "k=3: 0,573".

4. **ClusterScatterChart**:
   - Dua Select di filter widget: "Sumbu X" dan "Sumbu Y", berisi `used_features` (default X = Total VST (jam), Y = Backlog MO Pending).
   - Satu dataset per label (warna `ClusterLabel::color()`), titik = `clustering_results.feature_values` satuan asli. VST ditampilkan dalam jam, rasio dalam %.
   - Outlier ditampilkan dengan `pointStyle` segitiga. Centroid ditampilkan sebagai dataset "Centroid" dengan `pointStyle` cross.

5. **Profil Cluster** (`RepeatableEntry` per centroid, urut `label_rank`):
   - Label (badge), anggota "{member_count} hari ({%})".
   - Rata-rata tiap fitur (satuan asli).
   - "% hari tersensor" (`censored_share_bp`), "% VST dari default" (`default_vst_share_bp`).
   - Peringatan PRD §9.8 jika > 30%.

6. **Kartu Rekomendasi Kapasitas** (satu per cluster, grid 3 kolom). Langkah hitung ditampilkan dengan angka aktual:
   ```
   Kebutuhan jam   = VST rata-rata 48,00 + backlog 12,00 = 60,00 jam/hari
   Kapasitas/mekanik/hari = 8 × 3 × 80% = 19,20 jam
   Mekanik per hari = ceil(60,00 ÷ 19,20) = 4
   Mekanik per shift = ceil(4 ÷ 3) = 2
   Kontrak = 2 → Selisih 0 (sesuai kontrak)
   ```
   - Teks selisih: > 0 "Kurang {n} mekanik/shift" (merah), 0 "Sesuai kontrak" (hijau), < 0 "Lebih {n} mekanik/shift" (abu).
   - Footer: "Angka dihitung rumus kapasitas dari centroid; K-Means hanya mengelompokkan hari."

7. **Tabel periode per cluster** (relation manager `results`):
   - Kolom: Periode (`period_key`), Label (badge via centroid), 5 fitur (satuan asli), Silhouette sampel (3 desimal), Jarak ke centroid, Tersensor (ikon), Outlier (ikon).
   - Filter: Label, Tersensor, Outlier. Sort periode asc.

8. **Header action "Saran Kapasitas Periode Baru"** (modal, hanya untuk run completed):
   - `Radio` Mode: "Pilih periode terimport" / "Masukkan perkiraan beban".
   - **Mode A:** DatePicker Dari–Sampai (wajib, data harus ada di `daily_workloads`).
   - **Mode B:** "Jumlah MO aktif per hari" (integer ≥ 0), "Total VST per hari (jam)" (desimal ≥ 0), "Backlog MO Pending" (integer ≥ 0). Fitur lain otomatis = median anggota run, diberi catatan.
   - **Hasil** (ditampilkan di modal setelah "Hitung"; tidak disimpan ke DB):
     - Cluster terdekat (label).
     - Jarak.
     - Mekanik per shift (dari centroid itu) dan selisih kontrak.
     - **Risiko keterlambatan:** Tinggi / Sedang / Rendah (PRD §9.7).
     - Peringatan "di luar jangkauan data historis" jika jarak > `max_member_distance`.
     - Disclaimer.
   - Contoh mode B: 15 MO, VST 50 jam (3.000 menit), backlog 11, dengan scaler contoh PRD §9.7 → z ≈ [1,84, 1,41, 2,21, …] → cluster Puncak → risiko Tinggi.

## d. Relasi data
- **Dibaca:** clustering_runs, clustering_k_scores, clustering_centroids, clustering_results, daily_workloads (mode A), users.
- **Ditulis:** clustering_runs (hanya saat jalankan ulang).
- **Service:** `NearestCentroidMatcher::match(ClusteringRun, array $rawFeatures): CapacitySuggestion` (PHP murni; z = (x − mean) ÷ scale; Euclidean).
- Tidak ada cache.

## e. Aturan bisnis & edge case
- Run `failed` atau `running`: section 3–8 disembunyikan.
- `used_features` < 5: scatter hanya menawarkan fitur yang dipakai. Mode B mengisi fitur lain dengan median, hanya jika fitur itu dipakai.
- Fitur dengan `scaler_scale = 0` tidak mungkin ada, karena sudah dibuang saat normalisasi di `PhpKMeansRunner`.
- Label tidak dibandingkan antar run; tiap run punya pelabelan sendiri.

## f. File yang dibuat
- `app/Filament/Resources/ClusteringRunResource.php` + `Pages/{ListClusteringRuns, ViewClusteringRun}.php`, `RelationManagers/ResultsRelationManager.php`
- `app/Filament/Widgets/{SilhouetteByKChart, ClusterScatterChart}.php`
- `app/Filament/Actions/SuggestCapacityAction.php`
- `app/Services/Ai/{NearestCentroidMatcher, CapacitySuggestion}.php`
- `tests/Unit/Ai/NearestCentroidMatcherTest.php`, `tests/Feature/Ai/{ClusteringRunResourceTest, SuggestCapacityActionTest}.php`

## g. Acceptance criteria
| ID | Given | When | Then |
|---|---|---|---|
| AC-10-1 | run completed (mesin PHP, 30 hari) | buka View | ringkasan, chart silhouette, scatter, 3 profil, 3 kartu, tabel 30 baris tampil |
| AC-10-2 | kartu Puncak, need 3.600 menit | tampil | baris langkah hitung persis seperti contoh c.6 |
| AC-10-3 | run weak | buka | banner kuning |
| AC-10-4 | input mode B = centroid_raw cluster Puncak | Hitung | cluster Puncak, jarak ≈ 0 |
| AC-10-5 | input sangat jauh (VST 500 jam) | Hitung | peringatan di luar jangkauan |
| AC-10-6 | run lama | jalankan ulang | run baru dengan parameter sama ter-dispatch |
| AC-10-7 | run failed | buka | pesan galat tampil, section hasil tersembunyi |

## h. Estimasi & prioritas potong
- **Estimasi:** 7 jam (view + infolist 2,5; dua chart 2; relation manager 0,5; saran kapasitas 1,5; test 0,5).
- **Prioritas potong (urutan #1 dan #3):** pertama potong "Saran Kapasitas Periode Baru", lalu "Riwayat" dipersempit (list sederhana tanpa jalankan ulang). Silhouette chart, profil, dan kartu rekomendasi **tidak boleh dipotong**.
