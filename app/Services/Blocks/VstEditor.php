<?php

namespace App\Services\Blocks;

use App\Models\JobBlock;
use App\Models\User;
use App\Services\Metrics\MetricsCache;

/**
 * Mengubah dan mereset VST manual per blok (FEAT-05 FR-042 dan FR-043).
 * Nilai disimpan integer menit. Setiap perubahan dicatat di activity log (nilai lama dan baru).
 */
final class VstEditor
{
    public const MIN_HOURS = 0.1;

    public const MAX_HOURS = 99.9;

    /**
     * @throws \InvalidArgumentException jika di luar rentang
     */
    public function set(JobBlock $block, string $hoursInput, User $user): JobBlock
    {
        $hours = $this->parseHours($hoursInput);
        $minutes = (int) round($hours * 60);

        $old = $block->vst_manual_minutes;

        $block->forceFill([
            'vst_manual_minutes' => $minutes,
            'vst_manual_by' => $user->id,
            'vst_manual_at' => now(),
        ])->save();

        $this->log($block, $user, $old, $minutes);
        MetricsCache::bump();

        return $block->refresh();
    }

    public function reset(JobBlock $block, User $user): JobBlock
    {
        $old = $block->vst_manual_minutes;

        $block->forceFill([
            'vst_manual_minutes' => null,
            'vst_manual_by' => null,
            'vst_manual_at' => null,
        ])->save();

        $this->log($block, $user, $old, null);
        MetricsCache::bump();

        return $block->refresh();
    }

    /**
     * Angka dengan koma atau titik. Menolak nilai di luar 0,1 sampai 99,9 (AC-05-6).
     */
    public function parseHours(string $input): float
    {
        $text = trim($input);
        if (str_contains($text, ',') && str_contains($text, '.')) {
            $text = str_replace('.', '', $text);
        }
        $text = str_replace(',', '.', $text);

        if (! is_numeric($text)) {
            throw new \InvalidArgumentException('VST harus berupa angka.');
        }

        $hours = (float) $text;
        if ($hours < self::MIN_HOURS || $hours > self::MAX_HOURS) {
            throw new \InvalidArgumentException('VST harus antara 0,1 dan 99,9 jam.');
        }

        return $hours;
    }

    private function log(JobBlock $block, User $user, ?int $old, ?int $new): void
    {
        activity('vst')
            ->performedOn($block)
            ->causedBy($user)
            ->withProperties(['old' => ['vst_manual_minutes' => $old], 'attributes' => ['vst_manual_minutes' => $new]])
            ->log($new === null ? 'VST manual direset' : 'VST manual diubah');
    }
}
