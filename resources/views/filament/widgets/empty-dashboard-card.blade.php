<x-filament-widgets::widget>
    <x-filament::section>
        <div class="py-6 text-center">
            <p class="text-base font-semibold">Belum ada data untuk {{ $periode }}.</p>
            <a href="{{ $urlImport }}" class="mt-3 inline-block rounded-lg bg-amber-500 px-4 py-2 text-sm font-medium text-white">Import Excel</a>
        </div>
    </x-filament::section>
</x-filament-widgets::widget>
