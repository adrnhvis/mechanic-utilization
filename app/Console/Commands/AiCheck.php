<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\Process\Process;

#[Signature('ai:check')]
#[Description('Memeriksa lingkungan Python untuk K-Means (FEAT-09)')]
class AiCheck extends Command
{
    public const CACHE_KEY = 'ai:check:ok';

    public function handle(): int
    {
        $python = (string) config('ai.python_bin');
        $hasil = [];

        $hasil[] = $this->cek('PYTHON_BIN dapat dieksekusi', fn (): array => $this->jalankan([$python, '--version']));
        $hasil[] = $this->cek('Python >= 3.11', fn (): array => $this->versiPython($python));
        $hasil[] = $this->cek('sklearn dan numpy terpasang', fn (): array => $this->jalankan([$python, '-c', 'import sklearn, numpy; print(sklearn.__version__, numpy.__version__)']));
        $hasil[] = $this->cek('Skrip menghasilkan k = 3 pada fixture', fn (): array => $this->uji($python));
        $hasil[] = $this->cek('storage/app/ai/tmp dapat ditulis', fn (): array => $this->cekTulis());

        $this->table(['Pemeriksaan', 'Status', 'Keterangan'], array_map(
            fn (array $r): array => [$r['nama'], $r['ok'] ? 'OK' : 'FAIL', $r['keterangan']],
            $hasil,
        ));

        $semuaOk = collect($hasil)->every(fn (array $r): bool => $r['ok']);

        if ($semuaOk) {
            Cache::put(self::CACHE_KEY, true, now()->addMinutes(10));
            $this->info('Lingkungan siap. Hasil disimpan 10 menit.');

            return self::SUCCESS;
        }

        Cache::forget(self::CACHE_KEY);
        $this->error('Ada pemeriksaan yang gagal.');

        return self::FAILURE;
    }

    /**
     * @param  callable(): array{ok: bool, keterangan: string}  $fungsi
     * @return array{nama: string, ok: bool, keterangan: string}
     */
    private function cek(string $nama, callable $fungsi): array
    {
        $r = $fungsi();

        return ['nama' => $nama, 'ok' => $r['ok'], 'keterangan' => $r['keterangan']];
    }

    /** @param  list<string>  $perintah  @return array{ok: bool, keterangan: string} */
    private function jalankan(array $perintah): array
    {
        try {
            $proses = new Process($perintah);
            $proses->setTimeout(60);
            $proses->run();
        } catch (\Throwable $galat) {
            return ['ok' => false, 'keterangan' => $galat->getMessage()];
        }

        return $proses->isSuccessful()
            ? ['ok' => true, 'keterangan' => trim($proses->getOutput())]
            : ['ok' => false, 'keterangan' => trim($proses->getErrorOutput()) ?: 'exit '.$proses->getExitCode()];
    }

    /** @return array{ok: bool, keterangan: string} */
    private function versiPython(string $python): array
    {
        $r = $this->jalankan([$python, '-c', 'import sys; print("%d.%d" % sys.version_info[:2])']);
        if (! $r['ok']) {
            return $r;
        }

        [$mayor, $minor] = array_map('intval', explode('.', $r['keterangan']));
        $cukup = $mayor > 3 || ($mayor === 3 && $minor >= 11);

        return ['ok' => $cukup, 'keterangan' => "Python {$r['keterangan']}"];
    }

    /** @return array{ok: bool, keterangan: string} */
    private function uji(string $python): array
    {
        $skrip = base_path('ai/kmeans_cluster.py');
        $fixture = base_path('ai/tests/fixtures/blobs.json');

        try {
            $proses = new Process([$python, $skrip, '--input', $fixture]);
            $proses->setTimeout(120);
            $proses->run();
        } catch (\Throwable $galat) {
            return ['ok' => false, 'keterangan' => $galat->getMessage()];
        }

        if (! $proses->isSuccessful()) {
            return ['ok' => false, 'keterangan' => 'exit '.$proses->getExitCode()];
        }

        $keluaran = json_decode($proses->getOutput(), true);
        $k = is_array($keluaran) ? ($keluaran['selected_k'] ?? null) : null;

        return ['ok' => $k === 3, 'keterangan' => "selected_k = {$k}"];
    }

    /** @return array{ok: bool, keterangan: string} */
    private function cekTulis(): array
    {
        $direktori = storage_path('app/ai/tmp');
        if (! is_dir($direktori)) {
            @mkdir($direktori, 0775, true);
        }

        $ok = is_dir($direktori) && is_writable($direktori);

        return ['ok' => $ok, 'keterangan' => $direktori];
    }
}
