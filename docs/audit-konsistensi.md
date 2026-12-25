# Audit Konsistensi Dokumen

Tanggal: 2 Desember 2026 (audit historis; pembaruan status 25 Desember 2026). Cakupan: `PRD.md`, `engineering.md`, `todo.md`, `docs/features/FEAT-01..10`.

> **Pembaruan:** temuan di bawah dicatat saat proyek masih memakai Pest dan skrip Python. Kondisi sekarang: test memakai PHPUnit, mesin K-Means berjalan di PHP (`PhpKMeansRunner`, paket `bdelespierre/php-kmeans`), tidak ada runtime Python, dan Dashboard sudah dirapikan menjadi bagian-bagian berkelompok. Rujukan historis di bawah dipertahankan sebagai jejak audit.

## Metode
Pemeriksaan silang otomatis (grep + verifikasi aritmetika) atas: nama tabel/kolom, ID rumus, ID risiko, ID anomali, ID AC/NFR/OQ, istilah terlarang, dan setiap contoh angka rumus.

## Temuan yang diperbaiki

| # | Masalah | Perbaikan |
|---|---|---|
| 1 | **Tabrakan ID.** Risiko memakai `R-01..R-10`, bentrok dengan rumus `R-01..R-25`. | Risiko diganti menjadi `RSK-01..RSK-10` di PRD §11.3, dan rujukannya di `todo.md`, FEAT-09, serta OQ-01. |
| 2 | `metrics_version` disebut sebagai "nilai cache" di AP-6 tetapi berupa kolom `settings`. | AP-6 diperjelas: `n` = kolom `settings.metrics_version`, dibaca lewat `SettingsRepository`, dinaikkan oleh `MetricsCache::bump()`. |
| 3 | `shift_order` ditulis seolah kolom di urutan status MO (§7.7), padahal `work_logs` hanya punya `shift`. | Diubah menjadi "urutan shift dari `Shift::order()`, dihitung di PHP". |
| 4 | Penonaktifan tombol K-Means karena `ai:check` gagal tidak membedakan runner. | FEAT-09 diperjelas saat itu; sekarang `ai:check` dan runner Python sudah tidak ada, mesin aktif `PhpKMeansRunner`. |

## Hal yang diperiksa dan konsisten

- **Tabel:** 14 tabel bisnis dipakai dengan nama identik di semua dokumen. Tidak ada `mo_jobs` maupun `jobs` sebagai tabel bisnis (MO = `work_orders`, `jobs` tetap milik queue).
- **Fitur AI:** 5 fitur (`active_mo_count`, `vst_demand_minutes`, `backlog_pending_mo`, `waiting_travel_ratio_bp`, `active_mechanic_count`) konsisten antara PRD §9.5, FEAT-04, FEAT-09, dan kolom `daily_workloads`.
- **Anomali:** tepat 7 kode MVP di PRD §8, FEAT-04, dan FEAT-06. `MULTI_MECHANIC_ROW` dari draf lama sudah dihapus (mekanik ganda = Fase 2).
- **Rumus:** R-01 s.d. R-25 dipakai dengan ID sama di PRD §9.3–9.4 dan dirujuk FEAT-05/07/08/09/10.
- **Aritmetika:** seluruh 30+ contoh angka dihitung ulang dan cocok, termasuk contoh baku (Billed 1.440 jam, Recorded 1.008 jam, Util 70,0%, Eff 87,5%, Default 28,6%, Nilai Rp198.000.000) dan rumus kapasitas (need 60 jam → 4 mekanik/hari → 2 mekanik/shift; jalur integer 480×3×8000÷10000 = 1.152 menit, ceil(3.600÷1.152) = 4).
- **Navigasi:** grup dan sort di PRD §5 cocok dengan header `b.` tiap FEAT (Data Management 1–4, AI 1–2).
- **ID silang:** NFR-01..10, OQ-01..07, AC-xx semuanya terdefinisi dan dirujuk tanpa yatim.
- **Istilah terlarang:** tidak ada `[BARU]`, `Inertia`, `VILT`, `mo_jobs`, `orphan`, `changelog`, `claude`, maupun `copilot`.

## Catatan sisa (bukan inkonsistensi, sudah ditandai di dokumen)

- Nama class/method Filament 5 dan PhpSpreadsheet yang belum pasti ditandai "perlu diverifikasi di dokumentasi" dan **tidak** ditebak. (Sejak itu implementasi sudah berjalan dan diverifikasi lewat test sehingga penanda tersebut tidak lagi diperlukan.)
- Rumus kapasitas (R-22..R-24) membagi shift dua kali; disengaja mengikuti brief, didokumentasikan sebagai RSK-08 dan OQ-01 beserta rumus slot alternatif.
- Job ID riil memakai nama lengkap mekanik; sistem memakai kode. Tercatat di OQ-04.
