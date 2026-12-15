<x-filament::section heading="Alur Input Kerja Manual">
    <ol style="font-size:0.875rem;list-style:decimal;padding-left:1.25rem;line-height:1.7">
        @foreach ($demo['langkah'] as $langkah)
            <li>{{ $langkah }}</li>
        @endforeach
    </ol>
</x-filament::section>

<x-filament::section heading="Contoh Entri">
    <div style="overflow-x:auto">
        <table style="width:100%;font-size:0.8125rem;border-collapse:collapse;white-space:nowrap">
            <thead>
                <tr style="text-align:left;color:#6b7280;border-bottom:1px solid #374151">
                    <th style="padding:0.5rem">Tanggal</th>
                    <th style="padding:0.5rem">Shift</th>
                    <th style="padding:0.5rem">Mekanik</th>
                    <th style="padding:0.5rem">MO</th>
                    <th style="padding:0.5rem">Unit</th>
                    <th style="padding:0.5rem">Deskripsi</th>
                    <th style="padding:0.5rem">Mulai</th>
                    <th style="padding:0.5rem">Selesai</th>
                    <th style="padding:0.5rem">VST (mnt)</th>
                    <th style="padding:0.5rem">Sumber</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($demo['contoh'] as $baris)
                    <tr style="border-bottom:1px solid rgba(107,114,128,0.25)">
                        <td style="padding:0.5rem">{{ $baris['tanggal'] }}</td>
                        <td style="padding:0.5rem">{{ $baris['shift'] }}</td>
                        <td style="padding:0.5rem">{{ $baris['mekanik'] }}</td>
                        <td style="padding:0.5rem;font-family:ui-monospace,monospace">{{ $baris['mo'] }}</td>
                        <td style="padding:0.5rem;font-family:ui-monospace,monospace">{{ $baris['unit'] }}</td>
                        <td style="padding:0.5rem">{{ $baris['deskripsi'] }}</td>
                        <td style="padding:0.5rem">{{ $baris['mulai'] }}</td>
                        <td style="padding:0.5rem">{{ $baris['selesai'] }}</td>
                        <td style="padding:0.5rem">{{ $baris['vst'] }}</td>
                        <td style="padding:0.5rem">
                            <span style="display:inline-block;padding:0.125rem 0.5rem;border-radius:9999px;font-size:0.6875rem;background:{{ $baris['sumber'] === 'Manual' ? 'rgba(22,163,74,0.15)' : 'rgba(107,114,128,0.2)' }};color:{{ $baris['sumber'] === 'Manual' ? '#16a34a' : '#9ca3af' }}">
                                {{ $baris['sumber'] }}
                            </span>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <p style="margin-top:0.75rem;font-size:0.75rem;color:#9ca3af">
        Satu periode hanya punya satu sumber aktif. Menyimpan entri manual menonaktifkan impor Excel periode itu,
        dan sebaliknya impor Excel baru menonaktifkan entri manual.
    </p>
</x-filament::section>

<x-filament::section heading="Agregat yang Dibangun Ulang">
    <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(180px,1fr));gap:1rem">
        @foreach ($demo['agregat'] as $item)
            <div style="border:1px solid #374151;border-radius:0.5rem;padding:1rem">
                <div style="font-size:0.75rem;color:#6b7280">{{ $item['label'] }}</div>
                <div style="font-size:1.5rem;font-weight:600">{{ $item['nilai'] }}</div>
            </div>
        @endforeach
    </div>
</x-filament::section>
