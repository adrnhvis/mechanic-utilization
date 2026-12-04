<x-filament-panels::page>
    <x-filament::section>
        <p class="text-sm">
            Estimasi deskriptif dari pola historis (data awal sintetis). K-Means hanya mengelompokkan hari; angka kebutuhan mekanik dihitung rumus kapasitas dari centroid. Bukan prediksi pasti dan bukan penilaian kinerja resmi.
        </p>
    </x-filament::section>

    @if ($this->gagal())
        <x-filament::section heading="Run gagal" color="danger">
            <p class="text-sm">{{ $this->record->error_code?->message() }}</p>
            @if ($this->record->error_message)
                <details class="mt-2 text-xs">
                    <summary class="cursor-pointer">Detail teknis</summary>
                    <pre class="mt-2 whitespace-pre-wrap">{{ $this->record->error_message }}</pre>
                </details>
            @endif
        </x-filament::section>
    @endif

    @if ($this->sudahSelesai())
        @if ($this->record->quality_flag === 'weak')
            <x-filament::section color="warning">
                <p class="text-sm">Struktur cluster lemah (silhouette {{ number_format($this->record->silhouette, 3, ',', '') }} &lt; 0,25) — hasil hanya indikatif.</p>
            </x-filament::section>
        @endif

        <x-filament::section heading="Ringkasan">
            <dl style="display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:1rem;font-size:0.875rem">
                <div><dt style="color:#6b7280">Rentang</dt><dd>{{ $this->record->date_from->translatedFormat('j M') }} – {{ $this->record->date_to->translatedFormat('j M Y') }}</dd></div>
                <div><dt style="color:#6b7280">Unit</dt><dd>{{ $this->record->unit->label() }}</dd></div>
                <div><dt style="color:#6b7280">n titik</dt><dd>{{ $this->record->n_points }}</dd></div>
                <div><dt style="color:#6b7280">k terpilih</dt><dd>{{ $this->record->selected_k }} ({{ $this->record->selection_reason === 'max_silhouette' ? 'silhouette tertinggi' : 'skor mirip, dipilih k terkecil' }})</dd></div>
                <div><dt style="color:#6b7280">Silhouette</dt><dd>{{ number_format($this->record->silhouette, 3, ',', '') }}</dd></div>
                <div><dt style="color:#6b7280">Fitur dipakai</dt><dd>{{ count($this->record->used_features ?? []) }}</dd></div>
                <div><dt style="color:#6b7280">Fitur dibuang</dt><dd>{{ implode(', ', $this->record->dropped_features ?? []) ?: '-' }}</dd></div>
                <div><dt style="color:#6b7280">Versi</dt><dd>skrip {{ $this->record->script_version }} · sklearn {{ $this->record->sklearn_version }}</dd></div>
            </dl>
        </x-filament::section>

        <x-filament::section heading="Profil Cluster">
            <div style="display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:1rem">
                @foreach ($this->profilCluster() as $profil)
                    <div style="border:1px solid #374151;border-radius:0.5rem;padding:1rem;font-size:0.875rem">
                        <div style="font-weight:600">{{ $profil['label']->label() }}</div>
                        <div style="color:#6b7280">{{ $profil['anggota'] }} hari ({{ $profil['persen'] }}%)</div>
                        <ul style="margin-top:0.5rem">
                            @foreach ($profil['rataan'] as $r)
                                <li>{{ $r['nama'] }}: {{ $r['nilai'] }}</li>
                            @endforeach
                        </ul>
                        <div style="margin-top:0.5rem">Tersensor: {{ $profil['tersensor_persen'] }}%</div>
                        <div>VST dari default: {{ $profil['vst_default_persen'] }}%</div>
                        @if ($profil['peringatan_default'])
                            <div style="margin-top:0.25rem;color:#d97706">⚠ VST dari default di atas 30%</div>
                        @endif
                    </div>
                @endforeach
            </div>
        </x-filament::section>
        <x-filament::section heading="Rekomendasi Kapasitas">
            <div style="display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:1rem">
                @foreach ($this->kartuRekomendasi() as $k)
                    <div style="border:1px solid #374151;border-radius:0.5rem;padding:1rem;font-size:0.875rem">
                        <div style="font-weight:600">{{ $k['label']->label() }}</div>
                        <div style="margin-top:0.5rem;font-family:ui-monospace,monospace;font-size:0.75rem;line-height:1.5">
                            Kebutuhan jam   = VST rata-rata {{ number_format($k['vst_rata'], 2, ',', '.') }} + backlog {{ number_format($k['backlog_rata'], 2, ',', '.') }} = {{ number_format($k['kebutuhan_jam'], 2, ',', '.') }} jam/hari<br>
                            Kapasitas/mekanik/hari = {{ number_format($k['kapasitas_jam'], 2, ',', '.') }} jam<br>
                            Mekanik per hari = ceil({{ number_format($k['kebutuhan_jam'], 2, ',', '.') }} ÷ {{ number_format($k['kapasitas_jam'], 2, ',', '.') }}) = {{ $k['mekanik_per_hari'] }}<br>
                            Mekanik per shift = ceil({{ $k['mekanik_per_hari'] }} ÷ {{ $k['shift'] }}) = {{ $k['mekanik_per_shift'] }}<br>
                            Kontrak = {{ $k['kontrak'] }}
                        </div>
                        <div style="margin-top:0.5rem;font-weight:600;color:{{ $k['warna_selisih'] === 'danger' ? '#dc2626' : ($k['warna_selisih'] === 'success' ? '#16a34a' : '#9ca3af') }}">
                            {{ $k['teks_selisih'] }}
                        </div>
                    </div>
                @endforeach
            </div>
            <p style="margin-top:0.75rem;font-size:0.75rem;color:#9ca3af">Angka dihitung rumus kapasitas dari centroid; K-Means hanya mengelompokkan hari.</p>
        </x-filament::section>
    @endif
</x-filament-panels::page>

