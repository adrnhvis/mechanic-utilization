<x-filament-panels::page>
    <div class="space-y-6">
        <div class="rounded-lg border border-amber-300 bg-amber-50 p-4 text-sm text-amber-900">
            Perubahan berlaku untuk seluruh periode (retroaktif) dan akan menghitung ulang dashboard.
        </div>

        {{ $this->form }}

        <div>
            <h2 class="mb-2 text-base font-semibold">Riwayat Perubahan</h2>
            <div class="overflow-x-auto rounded-lg border">
                <table class="min-w-full divide-y text-sm">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-3 py-2 text-left">Waktu</th>
                            <th class="px-3 py-2 text-left">Oleh</th>
                            <th class="px-3 py-2 text-left">Parameter</th>
                            <th class="px-3 py-2 text-left">Nilai Lama</th>
                            <th class="px-3 py-2 text-left">Nilai Baru</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        @forelse ($this->riwayat() as $baris)
                            @foreach (($baris['properties']['attributes'] ?? []) as $kunci => $nilaiBaru)
                                <tr>
                                    <td class="px-3 py-2">{{ $baris['waktu'] }}</td>
                                    <td class="px-3 py-2">{{ $baris['oleh'] }}</td>
                                    <td class="px-3 py-2">{{ $kunci }}</td>
                                    <td class="px-3 py-2">{{ $baris['properties']['old'][$kunci] ?? '—' }}</td>
                                    <td class="px-3 py-2">{{ $nilaiBaru }}</td>
                                </tr>
                            @endforeach
                        @empty
                            <tr>
                                <td colspan="5" class="px-3 py-4 text-center text-gray-500">Belum ada perubahan.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-filament-panels::page>
