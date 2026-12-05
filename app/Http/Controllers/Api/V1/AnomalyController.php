<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\AnomalyCode;
use App\Enums\Severity;
use App\Http\Controllers\Controller;
use App\Http\Resources\V1\AnomalyResource;
use App\Models\Anomaly;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

/**
 * Daftar anomali data (FEAT-06) untuk mobile, hanya baca.
 */
class AnomalyController extends Controller
{
    public function __invoke(Request $request): AnonymousResourceCollection
    {
        $data = $request->validate([
            'code' => ['nullable', Rule::enum(AnomalyCode::class)],
            'severity' => ['nullable', Rule::enum(Severity::class)],
            'import_id' => ['nullable', 'integer'],
        ]);

        $anomali = Anomaly::query()
            ->when($data['code'] ?? null, fn ($q, $v) => $q->where('code', $v))
            ->when($data['severity'] ?? null, fn ($q, $v) => $q->where('severity', $v))
            ->when($data['import_id'] ?? null, fn ($q, $v) => $q->where('import_id', $v))
            ->latest('id')
            ->paginate(50);

        return AnomalyResource::collection($anomali);
    }
}
