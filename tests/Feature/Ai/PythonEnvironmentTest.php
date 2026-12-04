<?php

namespace Tests\Feature\Ai;

use App\Console\Commands\AiCheck;
use App\Enums\AiErrorCode;
use App\Services\Ai\KMeansRunnerException;
use App\Services\Ai\PythonKMeansRunner;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class PythonEnvironmentTest extends TestCase
{
    public function test_ac_09_8_python_tidak_ada_menghasilkan_galat_environment(): void
    {
        config(['ai.python_bin' => 'python_tidak_ada_sama_sekali']);

        try {
            (new PythonKMeansRunner)->run(['schema_version' => '1.0', 'params' => ['min_points' => 20], 'feature_names' => [], 'points' => []]);
            $this->fail('Seharusnya melempar KMeansRunnerException.');
        } catch (KMeansRunnerException $galat) {
            $this->assertSame(AiErrorCode::Environment, $galat->errorCode);
        }
    }

    public function test_ac_09_8_ai_check_gagal_dan_tidak_menyimpan_cache_saat_python_salah(): void
    {
        config(['ai.python_bin' => 'python_tidak_ada_sama_sekali']);
        Cache::forget(AiCheck::CACHE_KEY);

        $this->artisan('ai:check')->assertExitCode(1);

        $this->assertFalse(Cache::has(AiCheck::CACHE_KEY));
    }
}
