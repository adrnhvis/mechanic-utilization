<?php

namespace Tests\Feature\Ai;

use App\Services\Ai\PythonKMeansRunner;
use Symfony\Component\Process\Process;
use Tests\TestCase;

/**
 * Tes dengan Python asli (group "python"). Dilewati jika Python tidak siap.
 */
class PythonIntegrationTest extends TestCase
{
    private function fixture(): array
    {
        return json_decode(file_get_contents(base_path('ai/tests/fixtures/blobs.json')), true, 512, JSON_THROW_ON_ERROR);
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->markTestSkippedUnlessPythonReady();
    }

    private function markTestSkippedUnlessPythonReady(): void
    {
        $proses = new Process([(string) config('ai.python_bin'), '-c', 'import sklearn, numpy']);
        $proses->run();

        if (! $proses->isSuccessful()) {
            $this->markTestSkipped('Python atau sklearn tidak siap. Jalankan php artisan ai:check.');
        }
    }

    /** @group python */
    public function test_ac_09_6_input_sama_dua_kali_menghasilkan_partisi_identik(): void
    {
        $runner = new PythonKMeansRunner;

        $a = $runner->run($this->fixture());
        $b = $runner->run($this->fixture());

        $this->assertSame(
            array_column($a['labels'], 'cluster_index'),
            array_column($b['labels'], 'cluster_index'),
        );
    }

    /** @group python */
    public function test_ac_09_5_fixture_blob_memilih_k3_dan_blob_sama_satu_cluster(): void
    {
        $hasil = (new PythonKMeansRunner)->run($this->fixture());

        $this->assertSame(3, $hasil['selected_k']);
        $this->assertGreaterThan(0.7, $hasil['silhouette'], 'AC-09-5: silhouette harus > 0,7.');

        $grup = json_decode(file_get_contents(base_path('ai/tests/fixtures/blobs_groups.json')), true);
        $label = array_column($hasil['labels'], 'cluster_index');
        foreach (array_unique($grup) as $g) {
            $cluster = array_unique(array_intersect_key($label, array_flip(array_keys($grup, $g))));
            $this->assertCount(1, $cluster, "blob {$g} terpecah");
        }
    }

    /** @group python */
    public function test_ac_09_7_fitur_konstan_dibuang_dan_run_tetap_sukses(): void
    {
        $payload = $this->fixture();
        foreach ($payload['points'] as &$titik) {
            $titik['values'][4] = 6;
        }
        unset($titik);

        $hasil = (new PythonKMeansRunner)->run($payload);

        $this->assertSame('ok', $hasil['status']);
        $this->assertContains('active_mechanic_count', $hasil['dropped_features']);
    }
}
