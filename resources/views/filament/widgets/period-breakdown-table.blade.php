<x-filament-widgets::widget>
    <x-filament::section :heading="$judul">
        <div class="overflow-x-auto">
            <table class="w-full min-w-[640px] text-sm">
                <thead>
                    <tr class="text-left text-gray-500">
                        <th class="whitespace-nowrap px-4 py-2">Periode</th>
                        <th class="whitespace-nowrap px-4 py-2 text-right">Hari</th>
                        <th class="whitespace-nowrap px-4 py-2 text-right">Billed</th>
                        <th class="whitespace-nowrap px-4 py-2 text-right">Recorded</th>
                        <th class="whitespace-nowrap px-4 py-2 text-right">Utilization</th>
                        <th class="whitespace-nowrap px-4 py-2 text-right">Fee prorata</th>
                    </tr>
                </thead>
                <tbody class="divide-y">
                    @forelse ($baris as $r)
                        <tr>
                            @foreach ($r as $i => $sel)
                                <td class="whitespace-nowrap px-4 py-2 {{ $i === 0 ? '' : 'text-right tabular-nums' }}">{{ $sel }}</td>
                            @endforeach
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-4 text-center text-gray-500">Belum ada data.</td></tr>
                    @endforelse
                    <tr class="font-semibold">
                        @foreach ($total as $i => $sel)
                            <td class="whitespace-nowrap px-4 py-2 {{ $i === 0 ? '' : 'text-right tabular-nums' }}">{{ $sel }}</td>
                        @endforeach
                    </tr>
                </tbody>
            </table>
        </div>
    </x-filament::section>
</x-filament-widgets::widget>
