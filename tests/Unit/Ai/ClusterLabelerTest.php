<?php

namespace Tests\Unit\Ai;

use App\Enums\ClusterLabel;
use App\Services\Ai\ClusterLabeler;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ClusterLabelerTest extends TestCase
{
    #[Test]
    public function label_k3_mengikuti_urutan_mean_vst_naik(): void
    {
        $centroid = [
            ['cluster_index' => 0, 'mean_vst' => 2000.0, 'mean_mo' => 9.0],
            ['cluster_index' => 1, 'mean_vst' => 1100.0, 'mean_mo' => 5.0],
            ['cluster_index' => 2, 'mean_vst' => 2900.0, 'mean_mo' => 14.0],
        ];

        $hasil = (new ClusterLabeler)->rank($centroid);

        $this->assertSame(ClusterLabel::Ringan, $hasil[1]);
        $this->assertSame(ClusterLabel::Normal, $hasil[0]);
        $this->assertSame(ClusterLabel::Puncak, $hasil[2]);
    }

    #[Test]
    public function mean_vst_sama_diurutkan_dengan_mean_mo(): void
    {
        $centroid = [
            ['cluster_index' => 0, 'mean_vst' => 2000.0, 'mean_mo' => 12.0],
            ['cluster_index' => 1, 'mean_vst' => 2000.0, 'mean_mo' => 6.0],
        ];

        $hasil = (new ClusterLabeler)->rank($centroid);

        $this->assertSame(ClusterLabel::Ringan, $hasil[1]);
        $this->assertSame(ClusterLabel::Puncak, $hasil[0]);
    }

    #[Test]
    public function k5_memakai_label_sangat_ringan_sampai_puncak(): void
    {
        $centroid = [];
        for ($i = 0; $i < 5; $i++) {
            $centroid[] = ['cluster_index' => $i, 'mean_vst' => 1000.0 + $i * 500, 'mean_mo' => 5.0];
        }

        $hasil = (new ClusterLabeler)->rank($centroid);

        $this->assertSame(ClusterLabel::SangatRingan, $hasil[0]);
        $this->assertSame(ClusterLabel::Puncak, $hasil[4]);
    }
}
