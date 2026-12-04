# Verifikasi Demo dan NFR

Hasil pengukuran demo sintetis 3 bulan (Sep–Nov 2026) dan pengukuran NFR. Setiap angka ditandai: **terukur** (dibaca dari catatan sistem) atau **estimasi** (ekstrapolasi, bukan diukur langsung).

## Demo end-to-end

| Langkah | Hasil |
|---|---|
| Generate | `app:generate-daily-report` untuk 2026-09, 2026-10, 2026-11 (seed 42), tanpa kasus kotor |
| Import | Import 5, 6, 7 → status `completed_with_warnings` untuk ketiganya |
| Peringatan | Sheet 13 header `finish` tidak ditemukan; sheet 31 di luar bulan periode (Sep dan Nov) |
| Hari valid (`has_data`) | Sep 28, Okt 29, Nov 28 |
| Dashboard November | 30 hari; Billed 86.400 menit; Recorded 62.894 menit; utilisasi 72,8% |
| Efficiency | 255,8% (rumus R-10 benar; angka mencerminkan data sintetis, bukan performa nyata) |
| K-Means Sep–Nov | Run #6: n=85, k=2, silhouette 0,3833, quality `ok` |

Catatan: `DatasetBuilder` menghasilkan 85 titik untuk rentang 1 Sep – 30 Nov, karena 30 Nov ikut. Hitungan `whereBetween` yang sempat menghasilkan 84 adalah kesalahan query uji, bukan kode.

## NFR

| NFR | Target | Hasil | Status |
|---|---|---|---|
| NFR-01 Waktu import | ≤ 60 dtk untuk ~3.000 baris | 553–566 baris dalam 3,3–4,0 dtk (**terukur**). Untuk 3.000 baris: ~21 dtk (**estimasi linear**) | Lulus (estimasi). Belum diukur pada 3.000 baris |
| NFR-03 Dashboard | Render pertama ≤ 3 dtk untuk 1 tahun; render dari cache ≤ 1 dtk | Render pertama 654 ms untuk November saja (**terukur**, data 3 bulan). Render dari cache 2 ms (**terukur**). Skala ke 1 tahun belum diukur | Cache **lulus**. Render 1 tahun **belum terbukti** |
| NFR-04 K-Means | n ≤ 366 selesai ≤ 30 dtk | n=85: 8,2 dtk (**terukur**). n=451: 9,4 dtk (**terukur**) | **Lulus** |

## Yang belum terbukti

- **NFR-01 pada 3.000 baris:** generator tidak punya opsi volume. Pengukuran langsung perlu file dengan volume itu.
- **NFR-03 (dashboard 1 tahun):** perlu data 1 tahun (~36.000 work log) untuk mengukur render pertama.
- **Cache dashboard:** sebelumnya `MetricsService::forPeriod()` tidak memakai cache, padahal FEAT-08 mewajibkannya. Sudah diperbaiki di branch `perf/feat-08-metrics-cache`.
- **Efficiency 255,8%:** perlu diperiksa dengan data nyata sebelum angka ini dipakai untuk kesimpulan.
