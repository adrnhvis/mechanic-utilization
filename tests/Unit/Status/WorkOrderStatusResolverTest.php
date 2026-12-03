<?php

namespace Tests\Unit\Status;

use App\Enums\PendingReason;
use App\Enums\WorkOrderStatus;
use App\Services\Status\WorkOrderStatusResolver;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Tests\TestCase;

class WorkOrderStatusResolverTest extends TestCase
{
    /**
     * @return array<string, mixed>
     */
    private function log(string $tanggal, ?string $status, ?string $alasan = null, string $shift = 'morning', int $baris = 6): array
    {
        return [
            'work_date' => CarbonImmutable::parse($tanggal),
            'shift' => $shift,
            'start_at' => CarbonImmutable::parse($tanggal.' 08:00'),
            'sheet_name' => '01',
            'excel_row' => $baris,
            'status_hit' => $status,
            'pending_reason_hit' => $alasan,
        ];
    }

    public function test_as_of_dan_terkini_berbeda_saat_status_berubah(): void
    {
        // AC-04-4: waiting part (1 Nov) lalu completed (3 Nov)
        $logs = new Collection([
            $this->log('2026-11-01', 'pending', 'waiting_part', baris: 6),
            $this->log('2026-11-03', 'done', null, baris: 6),
        ]);
        $resolver = new WorkOrderStatusResolver;

        $terkini = $resolver->resolve($logs);
        $this->assertSame(WorkOrderStatus::Done, $terkini['status']);

        $asOf = $resolver->asOf($logs, CarbonImmutable::parse('2026-11-02'));
        $this->assertSame(WorkOrderStatus::Pending, $asOf['status']);
        $this->assertSame(PendingReason::WaitingPart, $asOf['pending_reason']);
    }

    public function test_tanpa_keyword_menjadi_pending_belum_ada_status(): void
    {
        // AC-04-5
        $logs = new Collection([$this->log('2026-11-01', null)]);

        $hasil = (new WorkOrderStatusResolver)->resolve($logs);

        $this->assertSame(WorkOrderStatus::Pending, $hasil['status']);
        $this->assertNull($hasil['pending_reason'], 'no_keyword disimpan sebagai null alasan di enum; label "Belum Ada Status" ditampilkan dari status tanpa alasan.');
    }

    public function test_alasan_prioritas_waiting_part_di_atas_hand_over(): void
    {
        $logs = new Collection([
            $this->log('2026-11-01', 'pending', 'hand_over', baris: 6),
            $this->log('2026-11-01', 'pending', 'waiting_part', baris: 7),
        ]);

        $hasil = (new WorkOrderStatusResolver)->resolve($logs);

        $this->assertSame(PendingReason::WaitingPart, $hasil['pending_reason']);
    }

    public function test_keyword_terakhir_menang_saat_pending_setelah_done(): void
    {
        $logs = new Collection([
            $this->log('2026-11-01', 'done', null, baris: 6),
            $this->log('2026-11-02', 'pending', 'move_job', baris: 6),
        ]);

        $hasil = (new WorkOrderStatusResolver)->resolve($logs);

        $this->assertSame(WorkOrderStatus::Pending, $hasil['status']);
        $this->assertSame(PendingReason::MoveJob, $hasil['pending_reason']);
    }
}
