<?php

namespace App\Filament\Widgets;

use App\Enums\AnomalyCode;
use App\Filament\Resources\Anomalies\AnomalyResource;
use App\Models\Anomaly;
use App\Services\Metrics\MetricsService;
use Carbon\CarbonImmutable;
use Filament\Widgets\Concerns\InteractsWithPageFilters;
use Filament\Widgets\Widget;

/**
 * Data Quality & Anomaly Log (FEAT-08 bagian c, komponen 12). Ringkasan per kode dan 10 anomali terbaru.
 */
class DataQualityPanel extends Widget
{
    use InteractsWithPageFilters;

    protected string $view = 'filament.widgets.data-quality-panel';

    protected int|string|array $columnSpan = 'full';

    protected function getViewData(): array
    {
        $year = (int) ($this->pageFilters['year'] ?? now()->year);
        $month = isset($this->pageFilters['month']) && $this->pageFilters['month'] !== '' ? (int) $this->pageFilters['month'] : null;

        $m = app(MetricsService::class)->forPeriod($year, $month);
        $jumlah = $m['anomaly_counts'];

        $ringkasan = collect(AnomalyCode::cases())->map(fn (AnomalyCode $k): array => [
            'kode' => $k->label(),
            'jumlah' => (int) ($jumlah[$k->value] ?? 0),
            'url' => AnomalyResource::urlFor(code: $k->value, year: $year, month: $month),
        ])->all();

        $terbaru = Anomaly::query()
            ->whereHas('import', fn ($q) => $q->where('is_active', true))
            ->orderByDesc('work_date')->orderBy('excel_row')
            ->limit(10)->get()
            ->map(fn (Anomaly $a): array => [
                'tanggal' => $a->work_date ? CarbonImmutable::parse($a->work_date)->format('j M Y') : '—',
                'sheet' => $a->sheet_name ?? '—',
                'baris' => $a->excel_row ?? '—',
                'kode' => $a->code->label(),
                'pesan' => $a->message,
            ])->all();

        return [
            'ringkasan' => $ringkasan,
            'terbaru' => $terbaru,
            'bersih' => array_sum(array_column($ringkasan, 'jumlah')) === 0,
            'urlSemua' => AnomalyResource::urlFor(year: $year, month: $month),
        ];
    }
}
