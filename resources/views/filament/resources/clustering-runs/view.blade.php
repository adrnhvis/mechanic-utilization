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
            <dl class="grid grid-cols-2 gap-4 text-sm md:grid-cols-4">
                <div><dt class="text-gray-500">Rentang</dt><dd>{{ $this->record->date_from->translatedFormat('j M') }} – {{ $this->record->date_to->translatedFormat('j M Y') }}</dd></div>
                <div><dt class="text-gray-500">Unit</dt><dd>{{ $this->record->unit->label() }}</dd></div>
                <div><dt class="text-gray-500">n titik</dt><dd>{{ $this->record->n_points }}</dd></div>
                <div><dt class="text-gray-500">k terpilih</dt><dd>{{ $this->record->selected_k }} ({{ $this->record->selection_reason === 'max_silhouette' ? 'silhouette tertinggi' : 'skor mirip, dipilih k terkecil' }})</dd></div>
                <div><dt class="text-gray-500">Silhouette</dt><dd>{{ number_format($this->record->silhouette, 3, ',', '') }}</dd></div>
                <div><dt class="text-gray-500">Fitur dipakai</dt><dd>{{ count($this->record->used_features ?? []) }}</dd></div>
                <div><dt class="text-gray-500">Fitur dibuang</dt><dd>{{ implode(', ', $this->record->dropped_features ?? []) ?: '—' }}</dd></div>
                <div><dt class="text-gray-500">Versi</dt><dd>skrip {{ $this->record->script_version }} · sklearn {{ $this->record->sklearn_version }}</dd></div>
            </dl>
        </x-filament::section>

        <x-filament::section heading="Profil Cluster">
            <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                @foreach ($this->profilCluster() as $profil)
                    <div class="rounded-lg border p-4 text-sm">
                        <div class="font-semibold">{{ $profil['label']->label() }}</div>
                        <div class="text-gray-500">{{ $profil['anggota'] }} hari ({{ $profil['persen'] }}%)</div>
                        <ul class="mt-2 space-y-1">
                            @foreach ($profil['rataan'] as $r)
                                <li>{{ $r['nama'] }}: {{ $r['nilai'] }}</li>
                            @endforeach
                        </ul>
                        <div class="mt-2">Tersensor: {{ $profil['tersensor_persen'] }}%</div>
                        <div>VST dari default: {{ $profil['vst_default_persen'] }}%</div>
                        @if ($profil['peringatan_default'])
                            <div class="mt-1 text-warning-600">⚠ VST dari default di atas 30%</div>
                        @endif
                    </div>
                @endforeach
            </div>
        </x-filament::section>
    @endif
</x-filament-panels::page>
