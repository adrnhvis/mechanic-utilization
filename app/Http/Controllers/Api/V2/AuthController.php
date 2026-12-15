<?php

namespace App\Http\Controllers\Api\V2;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Resources\V2\EmployeeResource;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

/**
 * Login aplikasi karyawan. Identifier adalah kode mekanik (email internal hanya cadangan),
 * dan hanya akun role employee yang dilayani di sini.
 */
class AuthController extends Controller
{
    public function token(Request $request): JsonResponse
    {
        $data = $request->validate([
            'login' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string'],
            'device_name' => ['required', 'string', 'max:100'],
        ]);

        $login = trim($data['login']);

        $user = User::query()
            ->where('role', UserRole::Employee->value)
            ->where(function (Builder $query) use ($login): void {
                $query->where('email', $login)
                    ->orWhereHas('mechanic', fn (Builder $mechanic): Builder => $mechanic->whereRaw('lower(code) = ?', [mb_strtolower($login)]));
            })
            ->first();

        if ($user === null || ! Hash::check($data['password'], $user->password)) {
            throw ValidationException::withMessages(['login' => 'Kode mekanik atau kata sandi salah.']);
        }

        if (! $user->is_active) {
            abort(Response::HTTP_FORBIDDEN, 'Akun karyawan nonaktif. Hubungi SOH.');
        }

        if ($user->mechanic_id === null) {
            abort(Response::HTTP_FORBIDDEN, 'Akun belum terhubung ke data karyawan.');
        }

        $menitBerlaku = config('sanctum.expiration');
        $token = $user->createToken(
            $data['device_name'],
            ['employee'],
            $menitBerlaku ? now()->addMinutes((int) $menitBerlaku) : null,
        );

        return response()->json([
            'token' => $token->plainTextToken,
            'token_type' => 'Bearer',
            'expires_at' => $token->accessToken->expires_at?->toIso8601String(),
            'user' => EmployeeResource::make($user->loadMissing('mechanic'))->resolve(),
        ], 201);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Token dicabut.']);
    }
}
