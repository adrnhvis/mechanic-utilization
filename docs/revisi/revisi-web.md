# Rencana Revisi Web — Mechanic Utilization

Status: **dokumen historis** (usulan awal sebelum pengerjaan). Sebagian besar usulan di bawah sudah diimplementasikan: input kerja manual, pengelolaan karyawan + akun mobile, API v2 karyawan, halaman K-Means PHP dengan pemilihan k manual, perapian dashboard, dan penghapusan demo per fitur (lihat `README.md`). Bagian di bawah dipertahankan sebagai catatan keputusan awal; rujukan kondisi terkini ada di `README.md` dan `docs/features/`.

## Ringkasan

Web tetap menjadi panel pengelola: input data kerja, impor Excel lama, pengelolaan karyawan dan akun mobile, dashboard, serta proses analisis. Aplikasi Android karyawan memakai API baru yang terpisah dari API mobile lama.

## Kondisi web saat revisi disusun (historis)

- Laravel 13 + Filament 5; dokumentasi aplikasi ada di `README.md`, `PRD.md`, dan `docs/features/`.
- Import Excel tetap dipertahankan untuk memasukkan laporan lama; jangan dihapus saat input manual ditambahkan.
- Saat itu mekanik belum terhubung ke akun `User`; sekarang akun karyawan terikat ke satu mekanik dan hanya boleh memakai API `/api/v2`.
- Saat itu semua akun bisa mengakses Filament; sekarang panel `/admin` hanya untuk akun manajer aktif.
- API `/api/v1` adalah API baca untuk aplikasi mobile lama: dashboard, riwayat K-Means, anomali, settings. Kontraknya dipertahankan.
- Halaman K-Means dulu memakai Python/scikit-learn dan pemilihan k otomatis. Sekarang memakai mesin PHP (`PhpKMeansRunner`) dan pengguna memilih k manual (lihat `docs/revisi/panduan-pemilihan-k.md`).
- Di Job Summary (`JobBlockResource`), tombol Create/field kosong saat itu sempat dicurigai; resource sekarang hanya mengandalkan data hasil impor/manual dan aksi Edit VST.
- Dashboard sudah menampilkan metrik operasional dan sudah dirapikan menjadi bagian-bagian berkelompok.

## Revisi yang diusulkan

### 1. Input data kerja lewat web, Excel tetap untuk data lama

Buat alur input manual yang divalidasi dan jelas sumber datanya. Jangan membuat `JobBlock` secara langsung tanpa memperbarui data turunan: `JobBlock` adalah agregat dari pekerjaan, sementara alur yang ada membangun blok, status MO, anomali, dan `daily_workloads` dari data kerja.

Usulan teknis untuk dibahas:

- Tentukan apakah satu form membuat satu baris pekerjaan (`WorkLog`) atau satu blok pekerjaan (`JobBlock`). Rekomendasi: pengguna mengisi satu entri pekerjaan; proses yang sama kemudian membentuk ulang agregat dan metrik terkait.
- Rekam penanda sumber `manual` versus `excel`, pembuat, dan waktu perubahan untuk audit/penelusuran.
- Periksa batasan `work_logs.import_id` yang saat ini wajib diisi. Desain input manual harus menangani sumber data tanpa file Excel secara eksplisit, bukan mengarang file impor.
- Validasi mekanik, tanggal, shift, MO, unit, deskripsi, durasi/jam, serta nilai VST. Setelah simpan, pastikan status, blok, anomali, dashboard, dan workload tetap konsisten.
- Impor Excel lama tetap tersedia sebagai jalur migrasi data historis.

### 2. Pengelolaan karyawan dan akun

Tambahkan halaman web untuk melihat jumlah karyawan dan mengelola data yang menjadi dasar akun aplikasi karyawan.

Usulan awal:

- Kelola profil mekanik (kode, nama, aktif/nonaktif) dan tautkan setiap akun karyawan ke tepat satu mekanik.
- Akun dikelola oleh pengelola web; tidak ada registrasi publik.
- Pisahkan akses pengelola web dan akun karyawan. Karyawan tidak boleh masuk ke panel `/admin` hanya karena memiliki akun Laravel.
- Cegah akun karyawan tanpa mekanik terhubung atau dengan hubungan ambigu.
- Sediakan status akun dan alur penggantian/reset kredensial yang aman; jangan menaruh kata sandi nyata/default di dokumentasi atau seeder produksi.

### 3. API v2 untuk karyawan

Tambahkan versi baru untuk kebutuhan personal karyawan, tanpa mengubah API v1 yang dipakai aplikasi lama.

Kebutuhan minimum yang diusulkan:

- Login token khusus akun karyawan dan endpoint identitas diri yang menyertakan identitas mekanik terikat.
- Endpoint daftar/detail pekerjaan yang hanya mengembalikan data milik mekanik dari token aktif.
- Filter tanggal dan status seperlunya; pagination untuk daftar panjang.
- Otorisasi dilakukan di query server-side, bukan hanya menyembunyikan data di aplikasi. Percobaan membaca pekerjaan mekanik lain wajib ditolak/tidak ditemukan.
- Gunakan JSON konsisten, validasi parameter, rate limit, dan respons JSON untuk 401/403/404/422.

Nama dan bentuk endpoint v2 masih perlu disepakati setelah isi "daftar kerja" dipastikan. Jangan memindahkan API dashboard manajer v1 ke aplikasi karyawan secara otomatis.

### 4. Dashboard web

Kembangkan bertahap, bukan mengganti dashboard yang sudah ada. Tambahan pertama yang diusulkan:

- Total karyawan terdaftar dan jumlah yang aktif/nonaktif.
- Ringkasan pekerjaan/data terbaru setelah fitur input manual selesai.
- Empty state yang menerangkan data apa yang belum tersedia.

Definisi hitungan harus membedakan mekanik (`mechanics`) dari akun pengguna (`users`); keduanya tidak selalu sama. KPI lain bisa ditambahkan setelah melihat hasil demo dan kebutuhan pengguna.

### 5. K-Means PHP dan pemilihan k secara manual

Catatan penelusuran package: README Packagist untuk `bdelespierre/php-kmeans` mencontohkan `KMeans\Space`, `addPoint()` dan pemanggilan eksplisit `solve(3)`. Artinya pemanggil memberikan nilai k. README yang diperiksa tidak menjelaskan pemilihan k otomatis, Silhouette, atau Elbow sebagai fitur package. Package bisa menjadi mesin clustering, tetapi alur pencarian/evaluasi kandidat k perlu dirancang dan diverifikasi terpisah.

Alur yang direkomendasikan untuk dibahas:

1. Pengguna memilih rentang tanggal dan fitur data.
2. Sistem membantu membandingkan beberapa kandidat k (misalnya k=2 sampai batas yang masuk akal), tanpa menetapkan pemenang otomatis.
3. Tampilkan metrik/visual pembanding, misalnya Silhouette dan Elbow/inertia, serta penjelasan singkat. Pengguna meninjau hasil dan memilih k.
4. Sistem menjalankan hasil akhir dengan k pilihan pengguna, menyimpan nilai k, parameter, dan hasilnya agar bisa diaudit/direproduksi.
5. Rumus kebutuhan mekanik tetap dipisahkan dari K-Means; K-Means mengelompokkan pola, bukan memprediksi jumlah mekanik.

Usulan saat itu: telusuri normalisasi fitur, dukungan package untuk membaca anggota/centroid, metrik evaluasi, inisialisasi/seed agar hasil bisa diulang, performa data proyek, serta lisensi dan versi. **Status sekarang:** semuanya sudah diimplementasikan di `PhpKMeansRunner` (`compare()` untuk kandidat k, `run()` dengan `k_fixed`, Silhouette di PHP, seed tetap).

Referensi yang diperiksa:

- Packagist: https://packagist.org/packages/bdelespierre/php-kmeans
- README sumber: https://github.com/bdelespierre/php-kmeans

### 6. Demo per fitur dan data dummy

Buat contoh/demo terpisah per kebutuhan (misalnya dashboard, input/import, anomali, dan K-Means), bukan satu contoh yang mencampur semua skenario.

Prinsip yang diusulkan:

- Beri penanda yang jelas bahwa data adalah demo.
- Gunakan dataset sintetis/fixture yang dapat dibuat ulang; jangan mencampur data demo dengan data operasional.
- Setiap demo punya skenario dan hasil yang memang menjelaskan fitur tersebut.
- Untuk karyawan, tambahkan data dummy mekanik dan akun terkait setelah alur create/pengelolaan karyawan selesai. Seeder dummy dibatasi untuk development/demo/test, bukan otomatis mengisi produksi.
- Jangan menaruh password yang dapat dipakai di produksi. Cara memperoleh kredensial demo dibahas saat menyiapkan lingkungan demo.

## Urutan pengerjaan yang disarankan

1. Konfirmasi definisi input manual dan isi daftar kerja karyawan.
2. Perbaiki Create Job Summary sebagai bug terpisah, sertakan uji create, validasi, simpan, dan regresi Edit VST.
3. Bangun pengelolaan mekanik/akun, pemisahan akses pengelola-karyawan, dan data dummy non-produksi.
4. Tentukan kontrak API v2, lalu implementasikan pengujian akses lintas karyawan.
5. Bangun dashboard karyawan di aplikasi Android baru; pertahankan aplikasi lama.
6. ~~Bahas dan uji proof-of-concept PHP K-Means serta alur pemilihan k~~ (sudah diimplementasikan dengan mesin PHP dan pemilihan k manual).
7. ~~Tambahkan demo per fitur dan perluas dashboard~~ (demo per fitur sudah dihapus; dashboard sudah dirapikan dan dikelompokkan).

## Kriteria siap mulai implementasi (historis)

- Bentuk entri manual dan relasinya ke data lama sudah diterapkan (`WorkLogResource`, penanda sumber manual).
- Satu akun karyawan terhubung ke satu mekanik; akses panel web hanya untuk manajer aktif.
- Isi "daftar kerja saya" sudah tersedia di `/api/v2/work`.
- Perpindahan ke PHP K-Means sudah dilakukan; tidak ada lagi runtime Python.
