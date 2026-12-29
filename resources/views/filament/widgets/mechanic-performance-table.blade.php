<x-filament-widgets::widget>
    <x-filament::section heading="Utilisasi & Efisiensi Mekanik">
        <p class="mb-2 text-xs text-gray-500">Utilisasi per mekanik = jam kerja ÷ jam tersedia (jumlah shift yang dikerjakan × jam per shift), jadi tidak sama dengan Utilisasi keseluruhan di kartu.</p>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="text-left text-gray-500">
                        <th style="padding:0.5rem 1rem;white-space:nowrap" class="py-2">Mekanik</th>
                        <th style="padding:0.5rem 1rem;white-space:nowrap" class="py-2 text-right">Shift</th>
                        <th style="padding:0.5rem 1rem;white-space:nowrap" class="py-2 text-right">Jam Tersedia</th>
                        <th style="padding:0.5rem 1rem;white-space:nowrap" class="py-2 text-right">Jam Kerja</th>
                        <th style="padding:0.5rem 1rem;white-space:nowrap" class="py-2 text-right">Utilisasi</th>
                        <th style="padding:0.5rem 1rem;white-space:nowrap" class="py-2 text-right">Efisiensi</th>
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
                        <tr><td colspan="6" class="py-4 text-center text-gray-500">Belum ada data mekanik untuk periode ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </x-filament::section>
</x-filament-widgets::widget>
