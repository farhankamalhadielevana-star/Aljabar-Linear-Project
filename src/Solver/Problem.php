<?php

declare(strict_types=1);

namespace App\Solver;

use App\Math\Fraction;
use App\Math\Matrix;
use App\Space\VectorSpace;
use App\View\Html;

/** Data soal yang sudah divalidasi dan diubah menjadi Fraction. */
final class Problem
{
    /**
     * @param list<list<Fraction>> $vectors vektor-vektor (koordinat)
     * @param list<Fraction>|null  $target  vektor target (khusus kombinasi linear)
     */
    public function __construct(
        public readonly VectorSpace $space,
        public readonly array $vectors = [],
        public readonly ?array $target = null,
    ) {
    }

    /** @return list<string> v₁, v₂, … */
    public function vectorNames(): array
    {
        $sym = $this->space->symbol();
        return array_map(static fn ($i) => Html::sub($sym, $i + 1), array_keys($this->vectors));
    }

    /** Matriks dengan vektor-vektor sebagai kolom. */
    public function columnsMatrix(): Matrix
    {
        return Matrix::fromColumns($this->vectors);
    }
}
