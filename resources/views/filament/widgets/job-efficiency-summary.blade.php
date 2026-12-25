<x-filament-widgets::widget>
    <x-filament::section heading="Efisiensi Kerja vs Volvo Standard Retail">
        <table class="w-full text-sm">
            <tbody class="divide-y">
                @foreach ($baris as [$label, $nilai])
                    <tr>
                        <td class="py-2">{{ $label }}</td>
                        <td class="py-2 text-right tabular-nums">{{ $nilai }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </x-filament::section>
</x-filament-widgets::widget>
