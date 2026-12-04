<x-filament-panels::page>
    <x-filament::section>
        <p class="text-sm">
            Estimasi deskriptif dari pola historis (data awal sintetis). K-Means hanya mengelompokkan hari; angka kebutuhan mekanik dihitung rumus kapasitas dari centroid. Bukan prediksi pasti dan bukan penilaian kinerja resmi.
        </p>
    </x-filament::section>

    @if (! $this->adaDataBeban())
        <x-filament::section>
            <p class="text-center text-sm">Belum ada data beban harian. Import Daily Report terlebih dahulu.</p>
        </x-filament::section>
    @else
        {{ $this->form }}

        @php($run = $this->runTerakhir())
        @if ($run)
            <div @if (in_array($run['status_nilai'], ['queued', 'running'])) wire:poll.3s @endif>
                <x-filament::section heading="Status Run Terakhir">
                    <p class="text-sm">
                        <span class="font-semibold">{{ $run['status'] }}</span>
                        @if ($run['mulai']) · mulai {{ $run['mulai'] }} @endif
                        @if ($run['durasi']) · {{ $run['durasi'] }} @endif
                    </p>

                    @if ($run['selesai'])
                        <p class="mt-2 text-sm">
                            k = {{ $run['k'] }} · silhouette {{ $run['silhouette'] }} · kualitas {{ $run['kualitas'] === 'ok' ? 'OK' : 'lemah' }}
                        </p>
                    @endif

                    @if ($run['gagal'])
                        <p class="mt-2 text-sm text-danger-600">{{ $run['pesan'] }}</p>
                    @endif
                </x-filament::section>
            </div>
        @endif
    @endif
</x-filament-panels::page>
