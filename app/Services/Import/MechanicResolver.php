<?php

namespace App\Services\Import;

use App\Models\Mechanic;

/**
 * Mencocokkan nilai Mechanic ke tabel mechanics (PRD §7.6, FR-022).
 * Urutan: kode (uppercase) lalu nama ternormalisasi. Tidak cocok → mekanik tak terdaftar.
 */
final class MechanicResolver
{
    /** @var array<string, int> code => id */
    private array $byCode = [];

    /** @var array<string, int> name_normalized => id */
    private array $byName = [];

    public function __construct()
    {
        Mechanic::query()->get()->each(function (Mechanic $m): void {
            $this->byCode[$m->code] = $m->id;
            $this->byName[$m->name_normalized] = $m->id;
        });
    }

    /**
     * @return array{mechanic_id: int, is_new: bool, unknown: bool, raw: string}|null null jika nilai kosong
     */
    public function resolve(?string $raw): ?array
    {
        if ($raw === null || trim($raw) === '') {
            return null;
        }

        $trimmed = trim((string) preg_replace('/\s+/', ' ', $raw));
        $code = strtoupper($trimmed);
        $name = strtolower($trimmed);

        if (isset($this->byCode[$code])) {
            return ['mechanic_id' => $this->byCode[$code], 'is_new' => false, 'unknown' => false, 'raw' => $raw];
        }

        if (isset($this->byName[$name])) {
            return ['mechanic_id' => $this->byName[$name], 'is_new' => false, 'unknown' => false, 'raw' => $raw];
        }

        $mechanic = Mechanic::query()->create([
            'code' => mb_substr($code, 0, 20),
            'name' => $trimmed,
            'name_normalized' => $name,
            'is_registered' => false,
        ]);

        $this->byCode[$mechanic->code] = $mechanic->id;
        $this->byName[$name] = $mechanic->id;

        return ['mechanic_id' => $mechanic->id, 'is_new' => true, 'unknown' => true, 'raw' => $raw];
    }

    /**
     * Mendaftarkan mekanik dari sheet "Mekanik" (kode + nama). Upsert, is_registered = true.
     * Jika kode sudah dipakai mekanik dengan nama berbeda, data lama tidak ditimpa dan
     * mengembalikan pesan peringatan untuk disimpan di import.
     */
    public function registerFromSheet(string $code, string $name): ?string
    {
        $code = strtoupper(trim($code));
        $name = trim((string) preg_replace('/\s+/', ' ', $name));
        $normalized = strtolower($name);

        $existing = Mechanic::query()->where('code', $code)->first();

        if ($existing !== null && $existing->name_normalized !== $normalized) {
            $this->byCode[$code] = $existing->id;

            return "Kode mekanik {$code} sudah dipakai oleh {$existing->name}; data {$name} dilewati";
        }

        $mechanic = Mechanic::query()->updateOrCreate(
            ['code' => $code],
            ['name' => $name, 'name_normalized' => $normalized, 'is_registered' => true],
        );

        $this->byCode[$code] = $mechanic->id;
        $this->byName[$normalized] = $mechanic->id;

        return null;
    }
}
