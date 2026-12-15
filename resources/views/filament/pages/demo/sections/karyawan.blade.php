<x-filament::section heading="Ringkasan Karyawan (contoh)">
    <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(180px,1fr));gap:1rem">
        @foreach ($demo['ringkasan'] as $item)
            <div style="border:1px solid #374151;border-radius:0.5rem;padding:1rem">
                <div style="font-size:0.75rem;color:#6b7280">{{ $item['label'] }}</div>
                <div style="font-size:1.5rem;font-weight:600">{{ $item['nilai'] }}</div>
            </div>
        @endforeach
    </div>
</x-filament::section>

<x-filament::section heading="Daftar Karyawan">
    <div style="overflow-x:auto">
        <table style="width:100%;font-size:0.875rem;border-collapse:collapse">
            <thead>
                <tr style="text-align:left;color:#6b7280;border-bottom:1px solid #374151">
                    <th style="padding:0.5rem">Kode</th>
                    <th style="padding:0.5rem">Nama</th>
                    <th style="padding:0.5rem">Status</th>
                    <th style="padding:0.5rem">Akun Mobile</th>
                    <th style="padding:0.5rem">Login</th>
                    <th style="padding:0.5rem">Pekerjaan Bulan Ini</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($demo['daftar'] as $baris)
                    <tr style="border-bottom:1px solid rgba(107,114,128,0.25)">
                        <td style="padding:0.5rem;font-family:ui-monospace,monospace">{{ $baris['kode'] }}</td>
                        <td style="padding:0.5rem">{{ $baris['nama'] }}</td>
                        <td style="padding:0.5rem">{{ $baris['status'] }}</td>
                        <td style="padding:0.5rem;color:{{ match ($baris['akun']) {
                            'Aktif' => '#16a34a',
                            'Nonaktif' => '#d97706',
                            default => '#6b7280',
                        } }}">{{ $baris['akun'] }}</td>
                        <td style="padding:0.5rem;color:#6b7280">{{ $baris['login'] }}</td>
                        <td style="padding:0.5rem">{{ $baris['pekerjaan'] }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <p style="margin-top:0.75rem;font-size:0.75rem;color:#9ca3af">{{ $demo['catatan'] }}</p>
</x-filament::section>
