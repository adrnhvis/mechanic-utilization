<x-filament::section heading="Daftar Anomali (contoh)">
    <p style="font-size:0.875rem;color:#6b7280">{{ $demo['ringkas'] }}</p>

    <div style="overflow-x:auto;margin-top:0.75rem">
        <table style="width:100%;font-size:0.875rem;border-collapse:collapse">
            <thead>
                <tr style="text-align:left;color:#6b7280;border-bottom:1px solid #374151">
                    <th style="padding:0.5rem">Tanggal</th>
                    <th style="padding:0.5rem">Mekanik</th>
                    <th style="padding:0.5rem">Jenis</th>
                    <th style="padding:0.5rem">Keparahan</th>
                    <th style="padding:0.5rem">Keterangan</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($demo['daftar'] as $baris)
                    @php($warna = match ($baris['keparahan']) {
                        'tinggi' => '#dc2626',
                        'sedang' => '#d97706',
                        default => '#6b7280',
                    })
                    <tr style="border-bottom:1px solid rgba(107,114,128,0.25)">
                        <td style="padding:0.5rem">{{ $baris['tanggal'] }}</td>
                        <td style="padding:0.5rem">{{ $baris['mekanik'] }}</td>
                        <td style="padding:0.5rem">{{ $baris['jenis'] }}</td>
                        <td style="padding:0.5rem">
                            <span style="display:inline-block;padding:0.125rem 0.5rem;border-radius:9999px;font-size:0.6875rem;border:1px solid {{ $warna }};color:{{ $warna }}">
                                {{ ucfirst($baris['keparahan']) }}
                            </span>
                        </td>
                        <td style="padding:0.5rem;color:#6b7280">{{ $baris['keterangan'] }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</x-filament::section>

<x-filament::section heading="Tindak Lanjut">
    <ul style="font-size:0.875rem;list-style:disc;padding-left:1.25rem;line-height:1.7">
        @foreach ($demo['tindak_lanjut'] as $poin)
            <li>{{ $poin }}</li>
        @endforeach
    </ul>
</x-filament::section>
