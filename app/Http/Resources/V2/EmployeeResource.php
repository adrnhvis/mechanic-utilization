<?php

namespace App\Http\Resources\V2;

use App\Http\Resources\V1\EnumValue;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Identitas akun karyawan untuk aplikasi mobile.
 *
 * @mixin User
 */
class EmployeeResource extends JsonResource
{
    /** @return array<string, mixed> */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'role' => EnumValue::of($this->role),
            'mechanic' => $this->mechanic === null ? null : [
                'id' => $this->mechanic->id,
                'code' => $this->mechanic->code,
                'name' => $this->mechanic->name,
            ],
        ];
    }
}
