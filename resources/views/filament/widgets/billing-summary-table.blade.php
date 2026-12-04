<x-filament-widgets::widget>
    <x-filament::section heading="Billing & Hours Summary">
        <table class="w-full text-sm">
            <thead>
                <tr class="text-left text-gray-500">
                    <th class="py-2">Metrik</th>
                    <th class="py-2 text-right">Nilai</th>
                </tr>
            </thead>
            <tbody class="divide-y">
                @foreach ($baris as [$label, $nilai])
                    <tr>
                        <td class="py-2">{{ $label }}</td>
                        <td class="py-2 text-right tabular-nums">{{ $nilai }}</td>
                    </tr>
                @endforeach
                <tr>
                    <td class="py-2">Cek jam per shift (maks. {{ $batasJam }} jam)</td>
                    <td class="py-2 text-right">
                        @if ($pelanggaran === 0)
                            <span class="rounded bg-green-100 px-2 py-0.5 text-green-800">OK — semua ≤ {{ $batasJam }} jam</span>
                        @else
                            <a href="{{ $urlPelanggaran }}" class="rounded bg-amber-100 px-2 py-0.5 text-amber-900 underline">⚠ {{ $pelanggaran }} shift mekanik > {{ $batasJam }} jam</a>
                        @endif
                    </td>
                </tr>
            </tbody>
        </table>
    </x-filament::section>
</x-filament-widgets::widget>
