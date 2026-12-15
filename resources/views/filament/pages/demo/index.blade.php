<x-filament-panels::page>
    <x-filament::section>
        <p class="text-sm">
            <strong>Halaman demo.</strong> Semua angka dan baris di sini adalah data contoh tetap.
            Demo tidak membaca atau menulis data operasional, jadi aman dibuka kapan saja dan tidak
            mengubah laporan asli. Pilih satu fitur di bawah untuk melihat contoh alurnya.
        </p>
    </x-filament::section>

    <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(260px,1fr));gap:1rem">
        @foreach ($menu as $item)
            <a href="{{ $item['url'] }}"
               style="display:block;border:1px solid #374151;border-radius:0.5rem;padding:1rem;text-decoration:none;color:inherit">
                <div style="font-weight:600">{{ $item['judul'] }}</div>
                <div style="margin-top:0.375rem;font-size:0.875rem;color:#6b7280">{{ $item['ringkas'] }}</div>
                <div style="margin-top:0.75rem;font-size:0.75rem;color:#9ca3af">Buka demo →</div>
            </a>
        @endforeach
    </div>
</x-filament-panels::page>
