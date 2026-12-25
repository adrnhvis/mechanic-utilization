<x-filament-widgets::widget>
    <x-filament::section heading="Rekomendasi Kapasitas Terakhir">
        @if ($adaRun)
            <p class="text-sm text-gray-600">
                Run #{{ $run->id }} — periode {{ $run->date_from->format('j M Y') }} s.d. {{ $run->date_to->format('j M Y') }}
                · k = {{ $run->selected_k ?? '-' }}
                · silhouette {{ $run->silhouette === null ? '-' : number_format($run->silhouette, 3, ',', '.') }}
                <a href="{{ $urlLihat }}" class="ml-2 underline">Lihat detail</a>
            </p>
            <div class="mt-3 overflow-x-auto">
                <table class="w-full text-sm">
                    <thead>
                        <tr class="text-left text-gray-500">
                            <th class="py-2">Profil Beban</th>
                            <th class="py-2 text-right">Mekanik/Hari</th>
                            <th class="py-2 text-right">Mekanik/Shift</th>
                            <th class="py-2 text-right">Keterangan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        @foreach ($saran as $s)
                            <tr>
                                <td class="py-2">{{ $s['label'] }}</td>
                                <td class="py-2 text-right tabular-nums">{{ $s['mekanik_per_hari'] }}</td>
                                <td class="py-2 text-right tabular-nums">{{ $s['mekanik_per_shift'] }}</td>
                                <td class="py-2 text-right">{{ $s['keterangan'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <p class="mt-2 text-xs text-gray-400">
                Estimasi deskriptif dari pola historis. K-Means hanya mengelompokkan hari; angka kebutuhan mekanik dihitung rumus kapasitas dari profil rata-rata tiap kelompok. Bukan prediksi pasti dan bukan penilaian kinerja resmi.
            </p>
        @else
            <p class="text-sm text-gray-600">Belum ada analisis K-Means yang selesai.</p>
            <a href="{{ $urlKMeans }}" class="mt-2 inline-block text-sm underline">Buka K-Means Clustering</a>
            <p class="mt-2 text-xs text-gray-400">
                Estimasi deskriptif dari pola historis. K-Means hanya mengelompokkan hari; angka kebutuhan mekanik dihitung rumus kapasitas dari profil rata-rata tiap kelompok. Bukan prediksi pasti dan bukan penilaian kinerja resmi.
            </p>
        @endif
    </x-filament::section>
</x-filament-widgets::widget>
