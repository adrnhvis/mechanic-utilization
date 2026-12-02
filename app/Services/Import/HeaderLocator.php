<?php

namespace App\Services\Import;

/**
 * Mencari baris header pada baris 4–8 berdasarkan teks kolom (PRD §7.2, FR-016).
 * Murni: menerima matriks nilai teks, mengembalikan posisi kolom.
 */
final class HeaderLocator
{
    /** Header inti wajib; tanpa ini sheet dilewati (HEADER_NOT_FOUND). */
    public const CORE = ['shift', 'mechanic', 'mo_number', 'description', 'start', 'finish'];

    /** Alias teks yang sudah dinormalisasi → kolom kanonik. */
    private const ALIASES = [
        'date' => ['date', 'tanggal', 'tgl'],
        'shift' => ['shift'],
        'mechanic' => ['mechanic', 'mekanik', 'mechanic name'],
        'unit_number' => ['unit number', 'unit no', 'unit'],
        'mo_number' => ['mo number', 'mo no', 'mo'],
        'function_group' => ['function group', 'fg'],
        'description' => ['description', 'job description', 'deskripsi'],
        'job_category' => ['job category', 'activity type', 'category'],
        'vst' => ['vst', 'vst hrs', 'vst hours'],
        'start' => ['start', 'start time', 'mulai'],
        'finish' => ['finish', 'finish time', 'end', 'selesai'],
        'mech_avl' => ['mech avl hrs', 'mech avl'],
        'remarks' => ['remarks', 'remark', 'keterangan'],
    ];

    /**
     * @param  array<int, array<int, string|null>>  $grid  baris (1-based) => kolom (1-based) => teks
     * @return array{header_row: int, columns: array<string, int>, data_start: int}|array{missing: list<string>, best_row: int}
     */
    public function locate(array $grid): array
    {
        $bestRow = 4;
        $bestMissing = self::CORE;

        for ($row = 4; $row <= 8; $row++) {
            $columns = [];
            $maxCol = max(count($grid[$row] ?? []), count($grid[$row + 1] ?? []));

            for ($col = 1; $col <= $maxCol; $col++) {
                $top = $grid[$row][$col] ?? null;
                $single = $this->canonical($top);
                // Header dua baris: hanya jika baris atas punya teks dan baris bawah melengkapinya.
                $bawah = $grid[$row + 1][$col] ?? null;
                $pair = ($single === null && $top !== null && trim($top) !== '' && $bawah !== null && trim($bawah) !== '')
                    ? $this->canonical(trim($top.' '.$bawah))
                    : null;
                $canon = $single ?? $pair;

                if ($canon !== null && ! isset($columns[$canon])) {
                    $columns[$canon] = $col;
                }
            }

            $missing = array_values(array_diff(self::CORE, array_keys($columns)));
            if ($missing === []) {
                return ['header_row' => $row, 'columns' => $columns, 'data_start' => $row + 1];
            }

            if (count($missing) < count($bestMissing)) {
                $bestMissing = $missing;
                $bestRow = $row;
            }
        }

        return ['missing' => $bestMissing, 'best_row' => $bestRow];
    }

    /**
     * Normalisasi: lowercase, titik/kurung dihapus, spasi dikompres. Null jika tidak cocok alias mana pun.
     */
    public function canonical(?string $text): ?string
    {
        if ($text === null) {
            return null;
        }

        $normal = strtolower($text);
        $normal = str_replace(['.', '(', ')'], '', $normal);
        $normal = trim((string) preg_replace('/\s+/', ' ', $normal));

        if ($normal === '') {
            return null;
        }

        foreach (self::ALIASES as $canonical => $aliases) {
            if (in_array($normal, $aliases, true)) {
                return $canonical;
            }
        }

        return null;
    }
}
