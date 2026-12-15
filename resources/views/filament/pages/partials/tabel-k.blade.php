@if ($perbandingan === [])
    <p style="font-size:0.875rem;color:#6b7280">
        Belum ada perbandingan. Isi parameter di atas, lalu tekan <strong>Hitung Perbandingan k</strong>.
    </p>
@else
    @if ($basi)
        <p style="font-size:0.875rem;color:#d97706;margin-bottom:0.75rem">
            Parameter berubah setelah perbandingan dihitung. Hitung ulang sebelum menjalankan.
        </p>
    @endif

    <div style="overflow-x:auto">
        <table style="width:100%;font-size:0.875rem;border-collapse:collapse">
            <thead>
                <tr style="text-align:left;color:#6b7280;border-bottom:1px solid #374151">
                    <th style="padding:0.5rem">k</th>
                    <th style="padding:0.5rem">Silhouette</th>
                    <th style="padding:0.5rem">Inersia</th>
                    <th style="padding:0.5rem">Catatan</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($perbandingan as $baris)
                    <tr style="border-bottom:1px solid rgba(107,114,128,0.25)">
                        <td style="padding:0.5rem;font-family:ui-monospace,monospace">{{ $baris['k'] }}</td>
                        <td style="padding:0.5rem">{{ number_format($baris['silhouette'], 3, ',', '') }}</td>
                        <td style="padding:0.5rem">{{ number_format($baris['inertia'], 1, ',', '.') }}</td>
                        <td style="padding:0.5rem;color:#6b7280">
                            @if ($baris['k'] === 2)
                                Paling mudah dibaca, sering terlalu kasar.
                            @elseif ($loop->last)
                                Paling detail, rawan kelompok berisi sedikit hari.
                            @else
                                Titik tengah.
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div style="margin-top:0.75rem;font-size:0.75rem;color:#9ca3af">
        <p><strong>Silhouette</strong> mendekati 1 berarti kelompok terpisah rapi; di bawah 0,25 berarti struktur lemah dan hasil hanya indikatif.</p>
        <p style="margin-top:0.25rem"><strong>Inersia</strong> selalu turun saat k bertambah, jadi jangan dipakai sendirian sebagai penentu.</p>
        <p style="margin-top:0.25rem">Panduan lengkap: <code>docs/revisi/panduan-pemilihan-k.md</code>.</p>
    </div>
@endif
