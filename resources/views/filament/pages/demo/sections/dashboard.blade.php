<x-filament::section heading="KPI Utama (contoh)">
    <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(180px,1fr));gap:1rem">
        @foreach ($demo['kpi'] as $kpi)
            <div style="border:1px solid #374151;border-radius:0.5rem;padding:1rem">
                <div style="font-size:0.75rem;color:#6b7280">{{ $kpi['label'] }}</div>
                <div style="font-size:1.5rem;font-weight:600">{{ $kpi['nilai'] }}</div>
                <div style="font-size:0.75rem;color:#9ca3af">{{ $kpi['catatan'] }}</div>
            </div>
        @endforeach
    </div>
    <p style="margin-top:0.75rem;font-size:0.75rem;color:#9ca3af">{{ $demo['cakupan'] }}</p>
</x-filament::section>

<x-filament::section heading="Tren Utilisasi Bulanan">
    <table style="width:100%;font-size:0.875rem;border-collapse:collapse">
        <thead>
            <tr style="text-align:left;color:#6b7280;border-bottom:1px solid #374151">
                <th style="padding:0.5rem;width:9rem">Bulan</th>
                <th style="padding:0.5rem">Utilisasi</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($demo['tren'] as $baris)
                <tr style="border-bottom:1px solid rgba(107,114,128,0.25)">
                    <td style="padding:0.5rem">{{ $baris['bulan'] }}</td>
                    <td style="padding:0.5rem">
                        <div style="display:flex;align-items:center;gap:0.75rem">
                            <div style="flex:1;height:0.5rem;border-radius:9999px;background:rgba(107,114,128,0.25)">
                                <div style="height:0.5rem;border-radius:9999px;background:#16a34a;width:{{ $baris['utilisasi'] }}%"></div>
                            </div>
                            <span style="font-variant-numeric:tabular-nums">{{ number_format($baris['utilisasi'], 1, ',', '') }}%</span>
                        </div>
                    </td>
                </tr>
            @endforeach
        </tbody>
    </table>
</x-filament::section>

<x-filament::section heading="Performa Mekanik (contoh)">
    <table style="width:100%;font-size:0.875rem;border-collapse:collapse">
        <thead>
            <tr style="text-align:left;color:#6b7280;border-bottom:1px solid #374151">
                <th style="padding:0.5rem">Mekanik</th>
                <th style="padding:0.5rem">Job Block</th>
                <th style="padding:0.5rem">Utilisasi</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($demo['mekanik'] as $mekanik)
                <tr style="border-bottom:1px solid rgba(107,114,128,0.25)">
                    <td style="padding:0.5rem">{{ $mekanik['nama'] }}</td>
                    <td style="padding:0.5rem">{{ $mekanik['blok'] }}</td>
                    <td style="padding:0.5rem">{{ $mekanik['utilisasi'] }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
    <p style="margin-top:0.75rem;font-size:0.75rem;color:#9ca3af">
        Dashboard asli menghitung angka ini dari impor dan input kerja, bukan dari fixture demo.
    </p>
</x-filament::section>
