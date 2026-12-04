<x-filament-widgets::widget>
    <x-filament::section heading="Mechanic Utilization & Efficiency">
        <p class="mb-2 text-xs text-gray-500">Utilisasi per mekanik memakai shift yang benar-benar dikerjakan sebagai penyebut, sehingga tidak sebanding dengan tabel per shift.</p>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-gray-500">
                        <th style="padding:0.5rem 1rem;white-space:nowrap" class="py-2">Mekanik</th>
                        <th style="padding:0.5rem 1rem;white-space:nowrap" class="py-2 text-right">Shift</th>
                        <th style="padding:0.5rem 1rem;white-space:nowrap" class="py-2 text-right">Kapasitas hadir</th>
                        <th style="padding:0.5rem 1rem;white-space:nowrap" class="py-2 text-right">Recorded</th>
                        <th style="padding:0.5rem 1rem;white-space:nowrap" class="py-2 text-right">Idle</th>
                        <th style="padding:0.5rem 1rem;white-space:nowrap" class="py-2 text-right">Utilization</th>
                        <th style="padding:0.5rem 1rem;white-space:nowrap" class="py-2 text-right">Blok</th>
                        <th style="padding:0.5rem 1rem;white-space:nowrap" class="py-2 text-right">Std Hrs</th>
                        <th style="padding:0.5rem 1rem;white-space:nowrap" class="py-2 text-right">Efficiency</th>
                    </tr>
                </thead>
                <tbody class="divide-y">
                    @forelse ($baris as $r)
                        <tr>
                            @foreach ($r as $i => $sel)
                                <td style="padding:0.5rem 1rem;white-space:nowrap" class="py-2 {{ $i === 0 ? '' : 'text-right tabular-nums' }}">{{ $sel }}</td>
                            @endforeach
                        </tr>
                    @empty
                        <tr><td colspan="9" class="py-4 text-center text-gray-500">Belum ada data mekanik untuk periode ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-filament::section>
</x-filament-widgets::widget>
