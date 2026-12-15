<x-filament::section heading="Perbandingan k (contoh)">
    <p style="font-size:0.875rem;color:#6b7280">
        Rentang {{ $demo['rentang'] }}. Sistem hanya menampilkan perbandingan; nilai k final dipilih manusia.
        Pada contoh ini dipilih <strong>k = {{ $demo['k_terpilih'] }}</strong>.
    </p>

    <div style="overflow-x:auto;margin-top:0.75rem">
        <table style="width:100%;font-size:0.875rem;border-collapse:collapse">
            <thead>
                <tr style="text-align:left;color:#6b7280;border-bottom:1px solid #374151">
                    <th style="padding:0.5rem">k</th>
                    <th style="padding:0.5rem">Silhouette</th>
                    <th style="padding:0.5rem">Inersia</th>
                    <th style="padding:0.5rem">Keputusan</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($demo['k_scores'] as $baris)
                    <tr style="border-bottom:1px solid rgba(107,114,128,0.25);{{ ! empty($baris['dipilih']) ? 'background:rgba(22,163,74,0.08)' : '' }}">
                        <td style="padding:0.5rem;font-family:ui-monospace,monospace">{{ $baris['k'] }}</td>
                        <td style="padding:0.5rem">{{ number_format($baris['silhouette'], 3, ',', '') }}</td>
                        <td style="padding:0.5rem">{{ number_format($baris['inertia'], 1, ',', '.') }}</td>
                        <td style="padding:0.5rem;color:{{ ! empty($baris['dipilih']) ? '#16a34a' : '#6b7280' }}">
                            {{ ! empty($baris['dipilih']) ? 'Dipilih manual' : 'Kandidat' }}
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <p style="margin-top:0.75rem;font-size:0.75rem;color:#9ca3af">
        Inersia selalu turun saat k bertambah, jadi silhouette yang dipakai untuk menilai kerapian kelompok.
    </p>
</x-filament::section>

<x-filament::section heading="Profil Kelompok dengan k = {{ $demo['k_terpilih'] }}">
    <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:1rem">
        @foreach ($demo['clusters'] as $cluster)
            <div style="border:1px solid #374151;border-radius:0.5rem;padding:1rem;font-size:0.875rem">
                <div style="font-weight:600">{{ $cluster['label'] }}</div>
                <div style="color:#6b7280">{{ $cluster['anggota'] }} hari</div>
                <ul style="margin-top:0.5rem;line-height:1.6">
                    <li>VST rata-rata: {{ number_format($cluster['vst_jam'], 1, ',', '.') }} jam</li>
                    <li>Backlog: {{ number_format($cluster['backlog_jam'], 1, ',', '.') }} jam</li>
                    <li>Kebutuhan: {{ $cluster['mekanik_shift'] }} mekanik/shift</li>
                    <li>Kontrak: {{ $cluster['kontrak'] }} mekanik/shift</li>
                </ul>
                <div style="margin-top:0.5rem;font-weight:600;color:{{ $cluster['mekanik_shift'] > $cluster['kontrak'] ? '#dc2626' : '#16a34a' }}">
                    {{ $cluster['mekanik_shift'] > $cluster['kontrak'] ? 'Kurang '.($cluster['mekanik_shift'] - $cluster['kontrak']).' mekanik/shift' : 'Sesuai kontrak' }}
                </div>
            </div>
        @endforeach
    </div>
    <p style="margin-top:0.75rem;font-size:0.75rem;color:#9ca3af">
        K-Means mengelompokkan pola hari; angka kebutuhan memakai rumus kapasitas dari centroid.
    </p>
</x-filament::section>
