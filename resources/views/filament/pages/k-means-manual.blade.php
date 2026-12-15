<x-filament-panels::page>
    <x-filament::section>
        <p class="text-sm">
            Versi ini memakai mesin PHP (<code>bdelespierre/php-kmeans</code>). Sistem hanya membandingkan
            kandidat k; nilai k final tetap Anda pilih sendiri. Halaman K-Means lama (Python, k otomatis)
            tetap tersedia untuk pembanding. Hasil tetap estimasi deskriptif, bukan prediksi pasti.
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
                <x-filament::section heading="Status Run PHP Terakhir">
                    <p class="text-sm">
                        <span class="font-semibold">{{ $run['status'] }}</span>
                        @if ($run['mulai']) · mulai {{ $run['mulai'] }} @endif
                        @if ($run['durasi']) · {{ $run['durasi'] }} @endif
                    </p>

                    @if ($run['selesai'])
                        <p class="mt-2 text-sm">
                            k = {{ $run['k'] }} ({{ $run['alasan'] }}) · silhouette {{ $run['silhouette'] }}
                            · kualitas {{ $run['kualitas'] === 'ok' ? 'OK' : 'lemah' }}
                        </p>
                        @if ($run['url'])
                            <p class="mt-1 text-sm">
                                <x-filament::link :href="$run['url']">Lihat hasil run #{{ $run['id'] }}</x-filament::link>
                            </p>
                        @endif
                    @endif

                    @if ($run['gagal'])
                        <p class="mt-2 text-sm text-danger-600">{{ $run['pesan'] }}</p>
                    @endif
                </x-filament::section>
            </div>
        @endif
    @endif
</x-filament-panels::page>
