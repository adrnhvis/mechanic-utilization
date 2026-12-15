<x-filament-panels::page>
    <x-filament::section>
        <p class="text-sm">
            <strong>Data contoh.</strong> Halaman ini hanya menampilkan fixture demo. Tidak ada query ke
            tabel operasional dan tidak ada data yang tersimpan saat halaman dibuka.
        </p>
    </x-filament::section>

    @include('filament.pages.demo.sections.'.$this->bagian)

    <p style="font-size:0.875rem">
        <x-filament::link :href="\App\Filament\Pages\Demo\DemoIndex::getUrl()">← Kembali ke daftar demo</x-filament::link>
    </p>
</x-filament-panels::page>
