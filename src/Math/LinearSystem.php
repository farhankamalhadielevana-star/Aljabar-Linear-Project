<?php

declare(strict_types=1);

namespace App\Math;

/** Penyelesaian SPL Ax = b lewat matriks diperbesar [A | b]. */
final class LinearSystem
{
    public readonly Matrix $augmented;
    public readonly RrefResult $rref;
    public readonly int $nVars;
    /** Indeks baris berbentuk [0 … 0 | c], c ≠ 0, atau null jika konsisten. */
    public readonly ?int $inconsistentRow;

    /** @param list<Fraction> $b */
    public function __construct(Matrix $a, array $b)
    {
        $this->nVars = $a->colCount();
        $this->augmented = $a->withColumn($b);
        $this->rref = $this->augmented->rref($this->nVars);

        $bad = null;
        for ($i = $this->rref->rank(); $i < $this->augmented->rowCount(); $i++) {
            if (!$this->rref->matrix->get($i, $this->nVars)->isZero()) {
                $bad = $i;
                break;
            }
        }
        $this->inconsistentRow = $bad;
    }

    public function isConsistent(): bool
    {
        return $this->inconsistentRow === null;
    }

    public function isUnique(): bool
    {
        return $this->isConsistent() && $this->rref->rank() === $this->nVars;
    }

    /** @return list<int> */
    public function freeVars(): array
    {
        return $this->rref->freeColumns($this->nVars);
    }

    /**
     * Solusi umum: tiap variabel = konstanta + Σ koef · parameter.
     *
     * @return list<array{const:Fraction, terms:array<int,Fraction>}> terms dikunci dengan indeks variabel bebas
     */
    public function general(): array
    {
        $sol = [];
        for ($j = 0; $j < $this->nVars; $j++) {
            $sol[$j] = ['const' => Fraction::zero(), 'terms' => [$j => Fraction::one()]];
        }
        $free = $this->freeVars();
        foreach ($this->rref->pivots as $row => $p) {
            $terms = [];
            foreach ($free as $f) {
                $c = $this->rref->matrix->get($row, $f);
                if (!$c->isZero()) {
                    $terms[$f] = $c->neg();
                }
            }
            $sol[$p] = ['const' => $this->rref->matrix->get($row, $this->nVars), 'terms' => $terms];
        }
        return $sol;
    }

    /** Solusi khusus dengan semua parameter = 0. @return list<Fraction> */
    public function particular(): array
    {
        $x = array_fill(0, $this->nVars, Fraction::zero());
        foreach ($this->rref->pivots as $row => $p) {
            $x[$p] = $this->rref->matrix->get($row, $this->nVars);
        }
        return $x;
    }
}
