<?php

namespace Tests\Unit\Status;

use App\Enums\PendingReason;
use App\Enums\StatusHit;
use App\Services\Status\KeywordClassifier;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class KeywordClassifierTest extends TestCase
{
    public static function kasusProvider(): array
    {
        return [
            '1 Replace broken bolt' => ['Replace broken bolt', null, null, null],
            '2 Change socket relay' => ['Change socket relay', null, null, null],
            '3 Remove top cover' => ['Remove top cover', null, null, null],
            '4 Test run OK' => ['Test run OK', null, StatusHit::Done, null],
            '5 Job completed' => ['Job completed', null, StatusHit::Done, null],
            '6 Unit READY for operation' => ['Unit READY for operation', null, StatusHit::Done, null],
            '7 Waiting part; move job to RTP0174' => ['Waiting part; move job to RTP0174', null, StatusHit::Pending, PendingReason::WaitingPart],
            '8 Hand over job to night shift' => ['Hand over job to night shift', null, StatusHit::Pending, PendingReason::HandOver],
            '9 Moved to workshop bay 2' => ['Moved to workshop bay 2', null, StatusHit::Pending, PendingReason::MoveJob],
            '10 Hand over, waiting part from WH' => ['Hand over, waiting part from WH', null, StatusHit::Pending, PendingReason::WaitingPart],
            '11 Hand over to next shift, unit ready' => ['Hand over to next shift, unit ready', null, StatusHit::Done, PendingReason::HandOver],
            '12a ok.' => ['ok.', null, StatusHit::Done, null],
            '12b (OK)' => ['(OK)', null, StatusHit::Done, null],
            '12c OK,' => ['OK,', null, StatusHit::Done, null],
            '13a Bookcase' => ['Bookcase', null, null, null],
            '13b Okay' => ['Okay', null, null, null],
            '14 Overhandle to S2' => ['Overhandle to S2', null, StatusHit::Pending, PendingReason::HandOver],
            '15 Over handle job to night shift' => ['Over handle job to night shift', null, StatusHit::Pending, PendingReason::HandOver],
            '16 Handover unit to evening shift' => ['Handover unit to evening shift', null, StatusHit::Pending, PendingReason::HandOver],
            '17 Remove top cover, handover' => ['Remove top cover, handover', null, StatusHit::Pending, PendingReason::HandOver],
            '18 Unit not ready (negasi)' => ['Unit not ready', null, null, null],
            '19 Test not ok, waiting part (negasi)' => ['Test not ok, waiting part', null, StatusHit::Pending, PendingReason::WaitingPart],
            '20 Belum ready (negasi)' => ['Belum ready', null, null, null],
            '21 Not ok, re-test ok (negasi)' => ['Not ok, re-test ok', null, StatusHit::Done, null],
        ];
    }

    #[DataProvider('kasusProvider')]
    public function test_klasifikasi_keyword(string $description, ?string $remarks, ?StatusHit $status, ?PendingReason $reason): void
    {
        $hasil = (new KeywordClassifier)->classify($description, $remarks);

        $this->assertSame($status, $hasil['status_hit']);
        $this->assertSame($reason, $hasil['pending_reason_hit']);
    }

    public function test_flag_travel_dan_waiting(): void
    {
        $classifier = new KeywordClassifier;

        $this->assertTrue($classifier->classify('Travelling to site PIT 3', null)['is_waiting_travel']);
        $this->assertTrue($classifier->classify('Waiting unit from operator', null)['is_waiting_travel']);
        $this->assertFalse($classifier->classify('Check AT/SA cable', null)['is_waiting_travel']);
    }

    public function test_remarks_ikut_dievaluasi(): void
    {
        $hasil = (new KeywordClassifier)->classify('Repair pump', 'Waiting part');

        $this->assertSame(StatusHit::Pending, $hasil['status_hit']);
        $this->assertSame(PendingReason::WaitingPart, $hasil['pending_reason_hit']);
    }

    public function test_negasi_hanya_berlaku_dalam_dua_kata(): void
    {
        $classifier = new KeywordClassifier;

        // "not" terlalu jauh dari "ok" (lebih dari 2 kata), jadi "ok" tetap done.
        $jauh = $classifier->classify('Not related to pump, checked and ok', null);
        $this->assertSame(StatusHit::Done, $jauh['status_hit']);

        // "not" tepat 2 kata sebelum "ready" dan membatalkannya.
        $dekat = $classifier->classify('not really ready', null);
        $this->assertNull($dekat['status_hit']);
    }
}
