<?php

namespace App\Jobs;

use App\Enums\AiErrorCode;
use App\Enums\AnalysisUnit;
use App\Enums\ClusteringEngine;
use App\Enums\RunStatus;
use App\Models\ClusteringRun;
use App\Services\Ai\ClusteringRunPersister;
use App\Services\Ai\DatasetBuilder;
use App\Services\Ai\KMeansRunnerException;
use App\Services\Ai\PhpKMeansRunner;
use Carbon\CarbonImmutable;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * Menjalankan satu run K-Means di queue (FEAT-09 bagian e). tries = 1, timeout job 180 detik.
 */
class RunClusteringJob implements ShouldQueue
{
    use Dispatchable, Queueable, SerializesModels;

    public int $tries = 1;

    public int $timeout = 180;

    public function __construct(public int $clusteringRunId) {}

    public function handle(PhpKMeansRunner $runner, DatasetBuilder $builder, ClusteringRunPersister $persister): void
    {
        $run = ClusteringRun::query()->findOrFail($this->clusteringRunId);
        $mulai = microtime(true);

        if ($run->engine !== ClusteringEngine::Php) {
            $this->gagal($run, AiErrorCode::InvalidInput, 'Run arsip dengan mesin Python tidak dapat diproses oleh mesin PHP.', null, null);
            $run->update(['duration_ms' => (int) round((microtime(true) - $mulai) * 1000)]);

            return;
        }

        $run->forceFill(['status' => RunStatus::Running, 'started_at' => now()])->save();

        try {
            $dari = CarbonImmutable::parse($run->date_from);
            $sampai = CarbonImmutable::parse($run->date_to);
            $dataset = $builder->build($dari, $sampai, (bool) $run->exclude_incomplete);

            $input = [
                'schema_version' => '1.0',
                'run_uuid' => $run->uuid,
                'params' => [
                    'k_min' => 2,
                    'k_max' => min(5, max(2, count($dataset) - 1)),
                    'random_state' => (int) $run->random_state,
                    'n_init' => (int) $run->n_init,
                    'max_iter' => 300,
                    'tie_tolerance' => 0.02,
                    'weak_threshold' => 0.25,
                    'min_points' => AnalysisUnit::Daily->minPoints(),
                    'outlier_z' => 3.0,
                ],
                'feature_names' => $run->requested_features,
                'points' => array_map(
                    fn (array $t): array => ['id' => $t['id'], 'values' => $t['values']],
                    $dataset,
                ),
            ];

            if ($run->requested_k !== null) {
                $input['params']['k_fixed'] = (int) $run->requested_k;
            }

            $keluaran = $runner->run($input);

            $run->update(['k_max_effective' => $input['params']['k_max'], 'n_points' => count($dataset)]);

            $persister->simpan($run, $keluaran, $dataset, $run->settings_snapshot);
        } catch (KMeansRunnerException $galat) {
            $this->gagal($run, $galat->errorCode, $galat->getMessage(), $galat->exitCode, $galat->stderr);
        } catch (\Throwable $galat) {
            $this->gagal($run, AiErrorCode::Unexpected, $galat->getMessage(), null, null);
        } finally {
            $run->update(['duration_ms' => (int) round((microtime(true) - $mulai) * 1000)]);
        }
    }

    private function gagal(ClusteringRun $run, AiErrorCode $kode, string $pesan, ?int $exit, ?string $stderr): void
    {
        $run->forceFill([
            'status' => RunStatus::Failed,
            'error_code' => $kode,
            'error_message' => mb_substr($stderr ?? $pesan, 0, 10000),
            'exit_code' => $exit,
            'finished_at' => now(),
        ])->save();
    }
}
