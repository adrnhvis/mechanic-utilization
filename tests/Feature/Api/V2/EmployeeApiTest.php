<?php

namespace Tests\Feature\Api\V2;

use App\Enums\ImportStatus;
use App\Enums\UserRole;
use App\Models\Import;
use App\Models\JobBlock;
use App\Models\Mechanic;
use App\Models\User;
use App\Models\WorkLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EmployeeApiTest extends TestCase
{
    use RefreshDatabase;

    private function mekanik(string $kode): Mechanic
    {
        return Mechanic::query()->create([
            'code' => $kode,
            'name' => 'Mekanik '.$kode,
            'name_normalized' => strtolower('Mekanik '.$kode),
            'is_registered' => true,
        ]);
    }

    /**
     * @param  array<string, mixed>  $atribut
     * @return array{0: Mechanic, 1: User}
     */
    private function karyawan(string $kode = 'MP', array $atribut = []): array
    {
        $mekanik = $this->mekanik($kode);
        $user = User::factory()->create(array_merge([
            'role' => UserRole::Employee,
            'is_active' => true,
            'mechanic_id' => $mekanik->id,
        ], $atribut));

        return [$mekanik, $user];
    }

    private function blok(Mechanic $mekanik, string $tanggal, string $mo, string $status = 'done'): JobBlock
    {
        return JobBlock::query()->create([
            'job_block_code' => $tanggal.'|S1|'.$mekanik->code.'|'.$mo.'|1',
            'display_job_id' => substr($tanggal, 8, 2).'|S1|'.$mekanik->code.'|1',
            'work_date' => $tanggal,
            'period_year' => (int) substr($tanggal, 0, 4),
            'period_month' => (int) substr($tanggal, 5, 2),
            'shift' => 'morning',
            'mechanic_id' => $mekanik->id,
            'mo_number' => $mo,
            'unit_number' => 'RTP0168',
            'seq' => 1,
            'entry_count' => 1,
            'total_minutes' => 120,
            'vst_excel_minutes' => 150,
            'vst_excel_count' => 1,
            'block_status' => $status,
            'exceeds_shift_limit' => false,
        ]);
    }

    private function log(JobBlock $blok, string $deskripsi = 'Ganti filter'): WorkLog
    {
        $import = Import::query()->create([
            'user_id' => User::factory()->create()->id,
            'original_filename' => 'daily.xlsx',
            'stored_path' => 'imports/2026/12/daily.xlsx',
            'file_hash' => str_repeat('e', 64),
            'period_year' => 2026,
            'period_month' => 12,
            'status' => ImportStatus::Completed,
            'is_active' => true,
        ]);

        return WorkLog::query()->create([
            'import_id' => $import->id,
            'job_block_id' => $blok->id,
            'sheet_name' => '01',
            'excel_row' => 6,
            'row_seq' => 0,
            'work_date' => $blok->work_date,
            'period_year' => 2026,
            'period_month' => 12,
            'iso_year' => 2026,
            'iso_week' => 49,
            'shift' => 'morning',
            'mechanic_id' => $blok->mechanic_id,
            'mechanic_raw' => 'MP',
            'mo_number' => $blok->mo_number,
            'description' => $deskripsi,
            'remarks' => 'catatan internal',
            'vst_raw_minutes' => 150,
            'start_minute' => 420,
            'finish_minute' => 540,
            'duration_minutes' => 120,
            'is_duration_valid' => true,
            'carried_fields' => [],
        ]);
    }

    public function test_login_memakai_kode_mekanik(): void
    {
        [$mekanik] = $this->karyawan();

        $respons = $this->postJson('/api/v2/auth/token', [
            'login' => strtolower($mekanik->code),
            'password' => 'password',
            'device_name' => 'Pixel Test',
        ]);

        $respons->assertCreated()
            ->assertJsonPath('token_type', 'Bearer')
            ->assertJsonPath('user.mechanic.code', 'MP')
            ->assertJsonPath('user.role.value', 'employee')
            ->assertJsonStructure(['token', 'expires_at']);
    }

    public function test_login_sandi_salah_ditolak(): void
    {
        $this->karyawan();

        $this->postJson('/api/v2/auth/token', [
            'login' => 'MP',
            'password' => 'salah',
            'device_name' => 'Pixel Test',
        ])->assertStatus(422)->assertJsonValidationErrors('login');
    }

    public function test_manajer_tidak_bisa_login_lewat_api_karyawan(): void
    {
        User::factory()->create(['email' => 'soh@example.test']);

        $this->postJson('/api/v2/auth/token', [
            'login' => 'soh@example.test',
            'password' => 'password',
            'device_name' => 'Pixel Test',
        ])->assertStatus(422);
    }

    public function test_akun_nonaktif_tidak_bisa_login(): void
    {
        $this->karyawan('MP', ['is_active' => false]);

        $this->postJson('/api/v2/auth/token', [
            'login' => 'MP',
            'password' => 'password',
            'device_name' => 'Pixel Test',
        ])->assertForbidden();
    }

    public function test_daftar_kerja_hanya_berisi_data_sendiri(): void
    {
        [$mp, $user] = $this->karyawan('MP');
        [$ar] = $this->karyawan('AR');
        $milikSendiri = $this->blok($mp, '2026-12-05', 'MO-MP-1');
        $this->blok($ar, '2026-12-05', 'MO-AR-1');

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/v2/work')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $milikSendiri->id)
            ->assertJsonPath('data.0.shift.code', 'S1')
            ->assertJsonPath('data.0.status.label', 'Done')
            ->assertJsonPath('data.0.efficiency_bp', 12500);
    }

    public function test_detail_blok_berisi_log_tanpa_remarks(): void
    {
        [$mp, $user] = $this->karyawan('MP');
        $blok = $this->blok($mp, '2026-12-05', 'MO-MP-1');
        $this->log($blok);

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/v2/work/'.$blok->id)
            ->assertOk()
            ->assertJsonPath('data.logs.0.start_time', '07:00')
            ->assertJsonPath('data.logs.0.finish_time', '09:00')
            ->assertJsonPath('data.logs.0.duration_minutes', 120)
            ->assertJsonMissingPath('data.logs.0.remarks');
    }

    public function test_detail_blok_karyawan_lain_menjadi_404(): void
    {
        [$mp, $user] = $this->karyawan('MP');
        [$ar] = $this->karyawan('AR');
        $blokOrangLain = $this->blok($ar, '2026-12-05', 'MO-AR-1');

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/v2/work/'.$blokOrangLain->id)
            ->assertNotFound();
    }

    public function test_tanpa_token_menjadi_401(): void
    {
        $this->getJson('/api/v2/work')->assertUnauthorized();
    }

    public function test_manajer_tidak_bisa_memakai_api_karyawan(): void
    {
        $manajer = User::factory()->create();
        $token = $manajer->createToken('web')->plainTextToken;

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/v2/me')
            ->assertForbidden();
    }

    public function test_logout_mencabut_token(): void
    {
        [, $user] = $this->karyawan();
        $token = $user->createToken('hp')->plainTextToken;

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/v2/auth/logout')
            ->assertOk();

        $this->assertSame(0, $user->tokens()->count());
    }

    public function test_token_tidak_dikenal_menjadi_401(): void
    {
        $this->withHeader('Authorization', 'Bearer 999|tidak-ada')
            ->getJson('/api/v2/me')
            ->assertUnauthorized();
    }

    public function test_filter_tanggal_dan_status(): void
    {
        [$mp, $user] = $this->karyawan('MP');
        $this->blok($mp, '2026-11-01', 'MO-LAMA', 'pending');
        $sasaran = $this->blok($mp, '2026-12-05', 'MO-BARU', 'done');

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/v2/work?from=2026-12-01&to=2026-12-31&status=done')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $sasaran->id);
    }
}
