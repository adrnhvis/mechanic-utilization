<x-filament-widgets::widget>
    <x-filament::section heading="By Shift Analysis">
        <div class="overflow-x-auto">
        <table class="w-full min-w-[640px] text-sm" title="Utilisasi per shift memakai kapasitas kontrak (D × M × H) sebagai penyebut.">
            <thead>
                <tr class="text-left text-gray-500">
                    <th style="padding:0.5rem 1rem;white-space:nowrap" class="whitespace-nowrap px-4 py-2">Shift</th>
                    <th style="padding:0.5rem 1rem;white-space:nowrap" class="whitespace-nowrap px-4 py-2 text-right">Billed</th>
                    <th style="padding:0.5rem 1rem;white-space:nowrap" class="whitespace-nowrap px-4 py-2 text-right">Recorded</th>
                    <th style="padding:0.5rem 1rem;white-space:nowrap" class="whitespace-nowrap px-4 py-2 text-right">Utilization</th>
                    <th style="padding:0.5rem 1rem;white-space:nowrap" class="whitespace-nowrap px-4 py-2 text-right">Waiting/Travel</th>
                </tr>
            </thead>
            <tbody class="divide-y">
                @foreach ($baris as $r)
                    <tr class="{{ $loop->last ? 'font-semibold' : '' }}">
                        @foreach ($r as $sel)
                            <td style="padding:0.5rem 1rem;white-space:nowrap" class="whitespace-nowrap px-4 py-2 {{ $loop->first ? '' : 'text-right tabular-nums' }}">{{ $sel }}</td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>
        </div>
    </x-filament::section>
</x-filament-widgets::widget>
