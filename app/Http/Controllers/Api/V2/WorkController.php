<?php

namespace App\Http\Controllers\Api\V2;

use App\Enums\Shift;
use App\Enums\StatusHit;
use App\Http\Controllers\Controller;
use App\Http\Resources\V2\WorkBlockDetailResource;
use App\Http\Resources\V2\WorkBlockResource;
use App\Models\JobBlock;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

/**
 * Daftar dan detail pekerjaan milik karyawan yang sedang login. Semua query dikunci
 * ke mechanic_id dari token, sehingga akun lain tidak bisa melihat apa pun.
 */
class WorkController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $data = $request->validate([
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'status' => ['nullable', Rule::enum(StatusHit::class)],
            'shift' => ['nullable', Rule::enum(Shift::class)],
            'per_page' => ['nullable', 'integer', 'between:1,50'],
        ]);

        $blocks = JobBlock::query()
            ->where('mechanic_id', $request->user()->mechanic_id)
            ->when($data['from'] ?? null, fn (Builder $query, string $from): Builder => $query->whereDate('work_date', '>=', $from))
            ->when($data['to'] ?? null, fn (Builder $query, string $to): Builder => $query->whereDate('work_date', '<=', $to))
            ->when($data['status'] ?? null, fn (Builder $query, string $status): Builder => $query->where('block_status', $status))
            ->when($data['shift'] ?? null, fn (Builder $query, string $shift): Builder => $query->where('shift', $shift))
            ->orderByDesc('work_date')
            ->orderByDesc('id')
            ->paginate((int) ($data['per_page'] ?? 20));

        return WorkBlockResource::collection($blocks);
    }

    public function show(Request $request, int $work): JsonResponse
    {
        // 404 (bukan 403) bila blok milik karyawan lain: keberadaan data tidak dibocorkan.
        $block = JobBlock::query()
            ->where('mechanic_id', $request->user()->mechanic_id)
            ->findOrFail($work);

        return response()->json([
            'data' => WorkBlockDetailResource::make($block)->resolve(),
        ]);
    }
}
