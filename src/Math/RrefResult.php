<?php

declare(strict_types=1);

namespace App\Math;

/** Hasil reduksi baris: matriks akhir, kolom-kolom utama, dan langkah OBE. */
final class RrefResult
{
    /**
     * @param list<int>  $pivots kolom utama, berurutan menurut barisnya
     * @param list<Step> $steps
     */
    public function __construct(
        public readonly Matrix $matrix,
        public readonly array $pivots,
        public readonly array $steps,
    ) {
    }

    public function rank(): int
    {
        return count($this->pivots);
    }

    public function isPivot(int $col): bool
    {
        return in_array($col, $this->pivots, true);
    }

    /** @return list<int> kolom tanpa utama 1 di antara 0..nCols-1 */
    public function freeColumns(int $nCols): array
    {
        return array_values(array_filter(range(0, $nCols - 1), fn ($c) => !$this->isPivot($c)));
    }

    /**
     * Basis ruang nol dari bagian kiri (nCols kolom pertama).
     *
     * @return list<array{free:int, vector:list<Fraction>}>
     */
    public function nullSpaceBasis(int $nCols): array
    {
        $basis = [];
        foreach ($this->freeColumns($nCols) as $f) {
            $x = array_fill(0, $nCols, Fraction::zero());
            $x[$f] = Fraction::one();
            foreach ($this->pivots as $row => $p) {
                $x[$p] = $this->matrix->get($row, $f)->neg();
            }
            $basis[] = ['free' => $f, 'vector' => $x];
        }
        return $basis;
    }
}
