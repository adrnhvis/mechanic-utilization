<?php

namespace App\Http\Resources\V2;

use App\Enums\Shift;
use App\Enums\StatusHit;
use App\Http\Resources\V1\EnumValue;
use App\Models\JobBlock;
use App\Services\Settings\SettingsRepository;
use App\Support\Format;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Satu blok pekerjaan milik karyawan. Angka menit dan basis point dikirim mentah.
 *
 * @mixin JobBlock
 */
class WorkBlockResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        $defaultVst = (int) app(SettingsRepository::class)->current()->default_vst_minutes;
        $vst = $this->effectiveVstMinutes($defaultVst);

        return [
            'id' => $this->id,
            'job_id' => $this->display_job_id,
            'work_date' => $this->work_date?->toDateString(),
            'shift' => self::shift($this->shift),
            'mo_number' => $this->mo_number,
            'unit_number' => $this->unit_number,
            'status' => self::status($this->block_status),
            'entry_count' => $this->entry_count,
            'total_minutes' => $this->total_minutes,
            'first_start_at' => $this->first_start_at?->toIso8601String(),
            'last_finish_at' => $this->last_finish_at?->toIso8601String(),
            'vst_minutes' => $vst,
            'vst_source' => EnumValue::of($this->vstSource()),
            'efficiency_bp' => Format::ratioBasisPoints($vst, $this->total_minutes),
        ];
    }

    /** @return array{value: string, code: string, label: string}|null */
    public static function shift(?string $shift): ?array
    {
        if ($shift === null) {
            return null;
        }

        $enum = Shift::tryFrom($shift);

        return [
            'value' => $shift,
            'code' => $enum?->code() ?? 'SX',
            'label' => match ($enum) {
                Shift::Morning => 'Pagi',
                Shift::Evening => 'Sore',
                Shift::Overnight => 'Malam',
                default => 'Tidak dikenal',
            },
        ];
    }

    /** @return array{value: string, label: string}|null */
    public static function status(?StatusHit $status): ?array
    {
        if ($status === null) {
            return null;
        }

        return [
            'value' => $status->value,
            'label' => $status === StatusHit::Done ? 'Done' : 'Pending',
        ];
    }
}
