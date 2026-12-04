<?php

namespace App\Services\Ai;

use App\Enums\AiErrorCode;
use RuntimeException;

final class KMeansRunnerException extends RuntimeException
{
    /** @param  array<string, mixed>  $details */
    public function __construct(
        public readonly AiErrorCode $errorCode,
        string $message,
        public readonly ?int $exitCode = null,
        public readonly array $details = [],
        public readonly ?string $stderr = null,
    ) {
        parent::__construct($message);
    }
}
