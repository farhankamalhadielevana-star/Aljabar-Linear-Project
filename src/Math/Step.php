<?php

declare(strict_types=1);

namespace App\Math;

/** Satu operasi baris elementer beserta matriks hasilnya. */
final class Step
{
    public function __construct(
        public readonly string $operationHtml,
        public readonly Matrix $matrix,
    ) {
    }
}
