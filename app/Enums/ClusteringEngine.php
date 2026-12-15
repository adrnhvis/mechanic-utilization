<?php

namespace App\Enums;

enum ClusteringEngine: string
{
    case Python = 'python';
    case Php = 'php';

    public function label(): string
    {
        return match ($this) {
            self::Python => 'Python/scikit-learn (k otomatis)',
            self::Php => 'PHP php-kmeans (k dipilih manual)',
        };
    }
}
