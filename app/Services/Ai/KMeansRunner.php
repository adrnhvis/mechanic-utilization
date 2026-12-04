<?php

namespace App\Services\Ai;

interface KMeansRunner
{
    /**
     * @throws KMeansRunnerException dengan kode galat AiErrorCode
     */
    public function run(array $input): array;
}
