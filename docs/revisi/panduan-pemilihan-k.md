# Panduan Memilih k untuk K-Means

Panduan singkat untuk SOH saat memakai halaman **Artificial Intelligence → K-Means Clustering**.
Tujuan halaman ini: sistem menunjukkan beberapa pilihan jumlah kelompok (k), lalu **Anda** yang memutuskan.

## Singkatnya

- `k` = jumlah kelompok hari yang dicari. `k = 3` berarti hari dikelompokkan menjadi 3 pola.
- Hitung dulu perbandingan `k = 2` sampai `k = 5`.
- Lihat **Silhouette** (seberapa rapi kelompok terpisah) dan **Inersia** (seberapa rapat anggota ke pusat kelompok).
- Pilih satu `k`, lalu jalankan. Hasilnya disimpan sebagai run baru.

## Membaca dua angka

**Silhouette** (−1 sampai 1)

| Nilai | Arti praktis |
| --- | --- |
| ≥ 0,50 | Kelompok terpisah jelas. Pilihan kuat. |
| 0,25 – 0,49 | Masih wajar, tapi kelompok mulai berdekatan. |
| < 0,25 | Struktur lemah. Anggap hasil hanya indikatif. |

**Inersia**

- Menunjukkan total jarak anggota ke pusat kelompoknya. Semakin kecil semakin rapat.
- Inersia **selalu turun** saat `k` bertambah. Karena itu inersia tidak boleh dipakai sendirian untuk memilih `k`.
- Gunakan inersia untuk melihat titik di mana penurunan mulai melambat (sering disebut "siku"). Setelah titik itu, tambahan kelompok biasanya tidak sepadan.

## Langkah di aplikasi

1. Isi rentang tanggal, centang fitur (minimal dua), dan target utilisasi.
2. Tekan **Hitung Perbandingan k**. Tabel `k`, silhouette, dan inersia muncul.
3. Bandingkan barisnya. Mulai dari `k` dengan silhouette tertinggi, lalu periksa baris di bawahnya.
4. Pilih satu nilai `k` pada pilihan **Nilai k yang dipakai untuk run final**.
5. Tekan **Jalankan K-Means dengan k Terpilih** dan tunggu status run selesai.
6. Buka hasil run untuk melihat profil kelompok dan rekomendasi kapasitas.

Jika parameter diubah setelah perbandingan dihitung, tabel ditandai **basi**. Hitung ulang sebelum menjalankan.

## Contoh membaca tabel

| k | Silhouette | Inersia | Cara membaca |
| --- | --- | --- | --- |
| 2 | 0,55 | 120,4 | Kelompok sangat rapi, tetapi mungkin terlalu kasar. |
| 3 | 0,62 | 78,1 | Silhouette tertinggi, inersia turun cukup banyak. **Kandidat kuat.** |
| 4 | 0,48 | 55,9 | Silhouette turun, penurunan inersia mulai melambat. |
| 5 | 0,41 | 44,2 | Paling detail, tetapi kelompok kecil rawan berisi sedikit hari. |

Pada contoh ini `k = 3` paling masuk akal. `k = 2` boleh dipakai jika ingin gambaran paling sederhana.

## Yang sebaiknya dihindari

- Memilih `k` hanya karena inersianya paling kecil. Itu selalu terjadi pada `k` terbesar.
- Memilih `k` yang membuat salah satu kelompok hanya berisi 1–2 hari, kecuali memang sedang menyelidiki hari ekstrem.
- Memakai hasil run dengan silhouette di bawah 0,25 sebagai dasar keputusan kapasitas resmi.
- Mengganti fitur atau rentang tanggal lalu memakai hasil lama tanpa menghitung ulang.

## Hubungan dengan kebutuhan mekanik

K-Means hanya mengelompokkan pola hari. Angka kebutuhan mekanik tetap dihitung rumus kapasitas dari rata-rata VST dan backlog tiap kelompok. Jadi memilih `k` mengubah **cara hari dikelompokkan**, bukan rumus kapasitasnya.

## Catatan teknis singkat

- Mesin v2 memakai `bdelespierre/php-kmeans`, data distandarkan (z-score) lebih dulu, dan fitur yang nilainya konstan otomatis dibuang.
- Nilai `random_state` tetap 42 agar hasil dengan parameter sama dapat diulang.
- Halaman K-Means lama (Python, k otomatis) sudah tidak dipakai; halaman aktif `K-Means Clustering` memakai mesin PHP dan pemilihan k manual. Kontrak API lama tetap tidak berubah.
