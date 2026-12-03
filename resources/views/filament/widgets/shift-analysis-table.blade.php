<x-filament-widgets::widget>
    <x-filament::section heading="By Shift Analysis">
        <table class="w-full text-sm" title="Utilisasi per shift memakai kapasitas kontrak (D × M × H) sebagai penyebut.">
            <thead>
                <tr class="text-left text-gray-500">
                    <th class="py-2">Shift</th>
                    <th class="py-2 text-right">Billed</th>
                    <th class="py-2 text-right">Recorded</th>
                    <th class="py-2 text-right">Utilization</th>
                    <th class="py-2 text-right">Waiting/Travel</th>
                </tr>
            </thead>
            <tbody class="divide-y">
                @foreach ($baris as $r)
                    <tr class="{{ $loop->last ? 'font-semibold' : '' }}">
                        @foreach ($r as $sel)
                            <td class="py-2 {{ $loop->first ? '' : 'text-right tabular-nums' }}">{{ $sel }}</td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>
    </x-filament::section>
</x-filament-widgets::widget>
