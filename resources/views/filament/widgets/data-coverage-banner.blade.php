<x-filament-widgets::widget>
    <div class="space-y-2">
        <div class="rounded-lg border border-gray-200 bg-white p-3 text-sm dark:border-white/10 dark:bg-gray-900">
            {{ $teks }}
        </div>
        @if ($peringatan)
            <div class="rounded-lg border border-amber-300 bg-amber-50 p-3 text-sm text-amber-900">
                {{ $peringatan }}
            </div>
        @endif
    </div>
</x-filament-widgets::widget>
