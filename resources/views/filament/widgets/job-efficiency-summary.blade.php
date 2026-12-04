<x-filament-widgets::widget>
    <x-filament::section heading="Job Efficiency vs Volvo Standard Retail">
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
        <div class="mt-3 text-xs text-gray-500">
            Pending: @foreach ($pending as $nama => $n){{ $nama }} {{ $n }}@if (! $loop->last) · @endif @endforeach
        </div>
        <p class="mt-2 text-xs text-gray-400">{{ $catatan }}</p>
    </x-filament::section>
</x-filament-widgets::widget>
