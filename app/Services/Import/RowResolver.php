<?php

namespace App\Services\Import;

/**
 * Carry-forward dua level dalam satu sheet (PRD §7.3, FEAT-03 bagian e, FR-018).
 *
 * - Level shift (date, shift): dibawa lintas baris kosong; reset hanya di awal sheet.
 * - Level blok (mechanic, unit_number, mo_number): reset saat baris kosong,
 *   atau saat mekanik/MO berubah.
 * - VST TIDAK ikut carry-forward (agar tidak terhitung ganda).
 *
 * Kelas ini tanpa DB. Input berupa baris ternormalisasi, output berupa baris yang sudah terisi.
 */
final class RowResolver
{
    /** Kolom yang diisi dari konteks dan dicatat di carried_fields. */
    public const CARRY_FIELDS = ['date', 'shift', 'mechanic', 'unit_number', 'mo_number'];

    /** Berhenti setelah sejumlah baris kosong berturut-turut (PRD FR-02.3.3). */
    public const EMPTY_ROW_STOP = 50;

    /** @var array{date: ?string, shift: ?string} */
    private array $shiftCtx = ['date' => null, 'shift' => null];

    /** @var array{mechanic: ?string, unit_number: ?string, mo_number: ?string} */
    private array $blockCtx = ['mechanic' => null, 'unit_number' => null, 'mo_number' => null];

    private int $blankRun = 0;

    /**
     * Memproses satu baris. Mengembalikan null jika baris kosong / hanya konteks.
     *
     * @param  array{date: ?string, shift: ?string, mechanic: ?string, unit_number: ?string, mo_number: ?string, description: ?string, start: mixed, finish: mixed}  $row
     * @return array{row: array<string, mixed>, carried_fields: list<string>}|null
     */
    public function resolve(array $row): ?array
    {
        if ($this->isBlank($row)) {
            $this->blankRun++;
            $this->blockCtx = ['mechanic' => null, 'unit_number' => null, 'mo_number' => null];

            return null;
        }

        $this->blankRun = 0;

        if ($row['date'] !== null) {
            $this->shiftCtx['date'] = $row['date'];
        }
        if ($row['shift'] !== null) {
            $this->shiftCtx['shift'] = $row['shift'];
        }

        $moExplicit = $row['mo_number'] !== null;
        $moValue = $this->normalizeMo($row['mo_number']);
        $mechChanged = $row['mechanic'] !== null
            && $this->normalizeName($row['mechanic']) !== $this->normalizeName($this->blockCtx['mechanic']);
        $moChanged = $moExplicit && $moValue !== $this->blockCtx['mo_number'];

        if ($mechChanged || $moChanged) {
            $this->blockCtx = [
                'mechanic' => $row['mechanic'] ?? $this->blockCtx['mechanic'],
                'unit_number' => $row['unit_number'],
                'mo_number' => $moExplicit ? $moValue : null,
            ];
        } elseif ($row['unit_number'] !== null) {
            $this->blockCtx['unit_number'] = $row['unit_number'];
        }

        if ($row['description'] === null && $row['start'] === null && $row['finish'] === null) {
            return null;
        }

        $carried = [];
        $resolved = $row;
        $resolved['mo_number'] = $moValue;

        if ($resolved['date'] === null && $this->shiftCtx['date'] !== null) {
            $resolved['date'] = $this->shiftCtx['date'];
            $carried[] = 'date';
        }
        if ($resolved['shift'] === null && $this->shiftCtx['shift'] !== null) {
            $resolved['shift'] = $this->shiftCtx['shift'];
            $carried[] = 'shift';
        }
        if ($resolved['mechanic'] === null && $this->blockCtx['mechanic'] !== null) {
            $resolved['mechanic'] = $this->blockCtx['mechanic'];
            $carried[] = 'mechanic';
        }
        if ($resolved['unit_number'] === null && $this->blockCtx['unit_number'] !== null) {
            $resolved['unit_number'] = $this->blockCtx['unit_number'];
            $carried[] = 'unit_number';
        }
        if ($resolved['mo_number'] === null && $this->blockCtx['mo_number'] !== null) {
            $resolved['mo_number'] = $this->blockCtx['mo_number'];
            $carried[] = 'mo_number';
        }

        return ['row' => $resolved, 'carried_fields' => $carried];
    }

    /**
     * Baris berhenti dibaca bila sudah EMPTY_ROW_STOP baris kosong berturut-turut.
     */
    public function shouldStop(): bool
    {
        return $this->blankRun >= self::EMPTY_ROW_STOP;
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private function isBlank(array $row): bool
    {
        foreach (['date', 'shift', 'mechanic', 'unit_number', 'mo_number', 'description', 'start', 'finish', 'vst', 'remarks', 'function_group', 'job_category'] as $key) {
            if (($row[$key] ?? null) !== null && $row[$key] !== '') {
                return false;
            }
        }

        return true;
    }

    /** "-" dan "--" berarti tanpa MO (PRD FR-02.5). */
    private function normalizeMo(?string $mo): ?string
    {
        if ($mo === null) {
            return null;
        }

        $mo = strtoupper(trim($mo));

        return ($mo === '-' || $mo === '--' || $mo === '') ? null : $mo;
    }

    private function normalizeName(?string $name): ?string
    {
        if ($name === null) {
            return null;
        }

        return strtolower(trim((string) preg_replace('/\s+/', ' ', $name)));
    }
}
