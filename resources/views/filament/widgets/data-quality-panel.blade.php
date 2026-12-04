<x-filament-widgets::widget>
    <x-filament::section heading="Data Quality & Anomaly Log">
        @if ($bersih)
            <div class="rounded-lg border border-green-300 bg-green-50 p-3 text-sm text-green-900">Tidak ada anomali — data bersih.</div>
        @else
            <table class="mb-3 w-full text-sm">
                <tbody class="divide-y">
                    @foreach ($ringkasan as $r)
                        <tr>
                            <td class="py-1"><a href="{{ $r['url'] }}" class="underline">{{ $r['kode'] }}</a></td>
                            <td class="py-1 text-right tabular-nums">{{ $r['jumlah'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-gray-500">
                        <th class="py-1">Tanggal</th><th class="py-1">Sheet</th><th class="py-1">Baris</th><th class="py-1">Kode</th><th class="py-1">Pesan</th>
                    </tr>
                </thead>
                <tbody class="divide-y">
                    @foreach ($terbaru as $t)
                        <tr>
                            <td class="py-1">{{ $t['tanggal'] }}</td>
                            <td class="py-1">{{ $t['sheet'] }}</td>
                            <td class="py-1">{{ $t['baris'] }}</td>
                            <td class="py-1">{{ $t['kode'] }}</td>
                            <td class="py-1">{{ $t['pesan'] }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            <a href="{{ $urlSemua }}" class="mt-2 inline-block text-sm underline">Lihat semua anomali</a>
        @endif
    </x-filament::section>
</x-filament-widgets::widget>
