<?php

namespace App\Support\Demo;

use App\Filament\Pages\Demo\DemoAnomaly;
use App\Filament\Pages\Demo\DemoDashboard;
use App\Filament\Pages\Demo\DemoEmployee;
use App\Filament\Pages\Demo\DemoInput;
use App\Filament\Pages\Demo\DemoKMeans;

/**
 * Data contoh tetap untuk halaman demo. Tidak membaca atau menulis tabel operasional,
 * sehingga demo aman dijalankan kapan saja tanpa mengubah data asli.
 */
final class DemoFixtures
{
    /**
     * @return list<array{judul: string, ringkas: string, url: string}>
     */
    public static function menu(): array
    {
        return [
            ['judul' => 'Dashboard', 'ringkas' => 'KPI, tren bulanan, dan ringkasan karyawan dari data contoh.', 'url' => DemoDashboard::getUrl()],
            ['judul' => 'Input Kerja', 'ringkas' => 'Alur input manual satu entri, agregat Job Block, dan penanda sumber data.', 'url' => DemoInput::getUrl()],
            ['judul' => 'Anomali', 'ringkas' => 'Contoh temuan kualitas data beserta tingkat keparahannya.', 'url' => DemoAnomaly::getUrl()],
            ['judul' => 'K-Means (pilih k)', 'ringkas' => 'Perbandingan inersia/silhouette dan hasil dengan k yang dipilih manusia.', 'url' => DemoKMeans::getUrl()],
            ['judul' => 'Karyawan & Akun', 'ringkas' => 'Daftar karyawan, status akun mobile, dan pekerjaan bulan berjalan.', 'url' => DemoEmployee::getUrl()],
        ];
    }

    /** @return array<string, mixed> */
    public static function dashboard(): array
    {
        return [
            'periode' => 'Desember 2026',
            'kpi' => [
                ['label' => 'Utilisasi', 'nilai' => '78,4%', 'catatan' => 'target 80%'],
                ['label' => 'Efisiensi', 'nilai' => '91,7%', 'catatan' => 'VST / durasi'],
                ['label' => 'VST default', 'nilai' => '6,2%', 'catatan' => 'batas waspada 30%'],
                ['label' => 'Idle tercatat', 'nilai' => '124 menit', 'catatan' => 'sebulan'],
            ],
            'tren' => [
                ['bulan' => 'Jul 2026', 'utilisasi' => 71.2],
                ['bulan' => 'Agu 2026', 'utilisasi' => 74.8],
                ['bulan' => 'Sep 2026', 'utilisasi' => 76.1],
                ['bulan' => 'Okt 2026', 'utilisasi' => 79.5],
                ['bulan' => 'Nov 2026', 'utilisasi' => 77.9],
                ['bulan' => 'Des 2026', 'utilisasi' => 78.4],
            ],
            'mekanik' => [
                ['nama' => 'Muhammad Prasetyo', 'blok' => 42, 'utilisasi' => '84,1%'],
                ['nama' => 'Arif Rahman', 'blok' => 38, 'utilisasi' => '80,3%'],
                ['nama' => 'Budi Santoso', 'blok' => 35, 'utilisasi' => '76,8%'],
                ['nama' => 'Dian Nugroho', 'blok' => 31, 'utilisasi' => '72,4%'],
            ],
            'cakupan' => 'Data contoh mencakup 1–31 Desember 2026 dari 4 mekanik. Ini bukan data operasional.',
        ];
    }

    /** @return array<string, mixed> */
    public static function input(): array
    {
        return [
            'langkah' => [
                'Isi satu entri pekerjaan: tanggal, shift, mekanik, nomor MO, unit, kategori, dan jam mulai–selesai.',
                'Sistem menyimpan entri sebagai baris kerja manual, bukan langsung sebagai Job Block.',
                'Agregat Job Block, status MO, anomali, dan beban harian dibangun ulang otomatis dari entri.',
                'Untuk laporan lama, gunakan impor Excel. Satu periode hanya punya satu sumber aktif.',
            ],
            'contoh' => [
                ['tanggal' => '02 Des 2026', 'shift' => 'Pagi', 'mekanik' => 'MP', 'mo' => 'MO-2412-001', 'unit' => 'RTP0168', 'deskripsi' => 'Ganti filter oli dan tune up', 'mulai' => '07:15', 'selesai' => '09:05', 'vst' => 120, 'sumber' => 'Manual'],
                ['tanggal' => '02 Des 2026', 'shift' => 'Pagi', 'mekanik' => 'AR', 'mo' => 'MO-2412-002', 'unit' => 'RTP0174', 'deskripsi' => 'Perbaikan sistem rem', 'mulai' => '08:00', 'selesai' => '11:30', 'vst' => 180, 'sumber' => 'Manual'],
                ['tanggal' => '01 Nov 2026', 'shift' => 'Sore', 'mekanik' => 'BS', 'mo' => 'MO-2411-018', 'unit' => 'DT-0091', 'deskripsi' => 'Overhaul pompa hidraulis', 'mulai' => '14:10', 'selesai' => '17:40', 'vst' => 240, 'sumber' => 'Excel'],
            ],
            'agregat' => [
                ['label' => 'Baris kerja', 'nilai' => '3'],
                ['label' => 'Job Block terbentuk', 'nilai' => '3'],
                ['label' => 'Blok dengan durasi > 8 jam', 'nilai' => '0'],
                ['label' => 'Entri butuh VST', 'nilai' => '1'],
            ],
        ];
    }

    /** @return array<string, mixed> */
    public static function anomali(): array
    {
        return [
            'ringkas' => 'Anomali dihitung dari aturan tetap saat data dibangun ulang. Contoh di bawah memakai data sintetis.',
            'daftar' => [
                ['tanggal' => '03 Des 2026', 'mekanik' => 'Budi Santoso', 'jenis' => 'Durasi melebihi shift', 'keparahan' => 'tinggi', 'keterangan' => 'Total 11 jam 20 menit pada shift pagi.'],
                ['tanggal' => '07 Des 2026', 'mekanik' => 'Dian Nugroho', 'jenis' => 'MO tanpa VST', 'keparahan' => 'sedang', 'keterangan' => 'Nomor MO tidak punya nilai VST di sumber.'],
                ['tanggal' => '12 Des 2026', 'mekanik' => 'Eko Wibowo', 'jenis' => 'Waktu tumpang tindih', 'keterangan' => 'Dua entri beririsan pada jam 10:00–10:20.', 'keparahan' => 'sedang'],
                ['tanggal' => '19 Des 2026', 'mekanik' => 'Fajar Ramadhan', 'jenis' => 'VST default dipakai', 'keparahan' => 'rendah', 'keterangan' => 'VST kosong sehingga memakai nilai default pengaturan.'],
            ],
            'tindak_lanjut' => [
                'Perbaiki entri di menu Input Kerja atau impor ulang data yang salah.',
                'Agregat dan anomali akan dihitung ulang setelah perubahan.',
                'Anomali tidak mengubah data mentah; ia hanya penanda untuk ditinjau.',
            ],
        ];
    }

    /** @return array<string, mixed> */
    public static function kmeans(): array
    {
        return [
            'rentang' => '1 Okt 2026 – 30 Nov 2026 · 61 hari',
            'k_scores' => [
                ['k' => 2, 'silhouette' => 0.538, 'inertia' => 132.4],
                ['k' => 3, 'silhouette' => 0.612, 'inertia' => 81.7, 'dipilih' => true],
                ['k' => 4, 'silhouette' => 0.487, 'inertia' => 56.2],
                ['k' => 5, 'silhouette' => 0.401, 'inertia' => 44.9],
            ],
            'k_terpilih' => 3,
            'clusters' => [
                ['label' => 'Ringan', 'anggota' => 24, 'vst_jam' => 18.5, 'backlog_jam' => 2.0, 'mekanik_shift' => 2, 'kontrak' => 2],
                ['label' => 'Normal', 'anggota' => 25, 'vst_jam' => 26.8, 'backlog_jam' => 4.5, 'mekanik_shift' => 3, 'kontrak' => 2],
                ['label' => 'Puncak', 'anggota' => 12, 'vst_jam' => 38.4, 'backlog_jam' => 8.2, 'mekanik_shift' => 4, 'kontrak' => 2],
            ],
        ];
    }

    /** @return array<string, mixed> */
    public static function employee(): array
    {
        return [
            'ringkasan' => [
                ['label' => 'Total karyawan', 'nilai' => '12'],
                ['label' => 'Aktif', 'nilai' => '10'],
                ['label' => 'Punya akun mobile', 'nilai' => '8'],
                ['label' => 'Belum punya akun', 'nilai' => '4'],
            ],
            'daftar' => [
                ['kode' => 'MP', 'nama' => 'Muhammad Prasetyo', 'status' => 'Aktif', 'akun' => 'Aktif', 'pekerjaan' => 42, 'login' => 'mp@karyawan.local'],
                ['kode' => 'AR', 'nama' => 'Arif Rahman', 'status' => 'Aktif', 'akun' => 'Aktif', 'pekerjaan' => 38, 'login' => 'ar@karyawan.local'],
                ['kode' => 'BS', 'nama' => 'Budi Santoso', 'status' => 'Aktif', 'akun' => 'Nonaktif', 'pekerjaan' => 35, 'login' => 'bs@karyawan.local'],
                ['kode' => 'DN', 'nama' => 'Dian Nugroho', 'status' => 'Aktif', 'akun' => 'Belum ada', 'pekerjaan' => 31, 'login' => '-'],
                ['kode' => 'EW', 'nama' => 'Eko Wibowo', 'status' => 'Nonaktif', 'akun' => 'Belum ada', 'pekerjaan' => 0, 'login' => '-'],
            ],
            'catatan' => 'Akun karyawan hanya berlaku di aplikasi Android karyawan. Akun ini tidak bisa masuk panel web.',
        ];
    }
}
