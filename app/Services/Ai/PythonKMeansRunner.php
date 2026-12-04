<?php

namespace App\Services\Ai;

use App\Enums\AiErrorCode;
use Symfony\Component\Process\Exception\ProcessTimedOutException;
use Symfony\Component\Process\Process;

/**
 * Menjalankan ai/kmeans_cluster.py lewat PYTHON_BIN (FEAT-09 bagian e, kontrak 1.0).
 */
final class PythonKMeansRunner implements KMeansRunner
{
    private const STDERR_MAKS = 10000;

    public function run(array $input): array
    {
        $berkas = $this->tulisInput($input);

        try {
            $proses = new Process([
                (string) config('ai.python_bin'),
                base_path('ai/kmeans_cluster.py'),
                '--input',
                $berkas,
            ]);
            $proses->setTimeout((float) config('ai.timeout'));
            $proses->run();
        } catch (ProcessTimedOutException) {
            throw new KMeansRunnerException(AiErrorCode::Timeout, 'Melebihi batas waktu.');
        } catch (\Throwable $galat) {
            throw new KMeansRunnerException(AiErrorCode::Environment, $galat->getMessage());
        } finally {
            if (! config('ai.keep_tmp')) {
                @unlink($berkas);
            }
        }

        $stderr = mb_substr($proses->getErrorOutput(), 0, self::STDERR_MAKS);
        $kode = $proses->getExitCode();

        // Binary tidak ada: Windows memberi exit 1 dengan "not recognized", Unix 127 dengan "not found".
        $binaryTidakAda = in_array($kode, [127, 9009], true)
            || (bool) preg_match('/not recognized|not found|No such file/i', $stderr);

        if ($binaryTidakAda) {
            throw new KMeansRunnerException(AiErrorCode::Environment, 'Python tidak ditemukan.', $kode, stderr: $stderr);
        }

        $keluaran = json_decode($proses->getOutput(), true);

        if ($kode !== 0) {
            if (is_array($keluaran) && isset($keluaran['error_code'])) {
                $kodeGalat = AiErrorCode::tryFrom((string) $keluaran['error_code']) ?? AiErrorCode::Unexpected;

                throw new KMeansRunnerException(
                    $kodeGalat,
                    (string) ($keluaran['message'] ?? ''),
                    $kode,
                    (array) ($keluaran['details'] ?? []),
                    $stderr,
                );
            }

            throw new KMeansRunnerException(AiErrorCode::Unexpected, 'Exit code '.$kode, $kode, stderr: $stderr);
        }

        if (! is_array($keluaran) || ($keluaran['schema_version'] ?? null) !== '1.0') {
            throw new KMeansRunnerException(AiErrorCode::BadOutput, 'JSON tidak valid atau schema_version bukan 1.0', $kode, stderr: $stderr);
        }

        return $keluaran;
    }

    /** @param  array<string, mixed>  $input */
    private function tulisInput(array $input): string
    {
        $direktori = storage_path('app/ai/tmp');
        if (! is_dir($direktori)) {
            mkdir($direktori, 0775, true);
        }

        $berkas = $direktori.DIRECTORY_SEPARATOR.uniqid('kmeans-', true).'-in.json';
        file_put_contents($berkas, json_encode($input, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));

        return $berkas;
    }
}
