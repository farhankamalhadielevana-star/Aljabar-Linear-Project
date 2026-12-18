<?php

declare(strict_types=1);

namespace App\Math;

use App\View\Html;
use InvalidArgumentException;

/**
 * Matriks berisi Fraction yang tidak dapat diubah (immutable).
 * Reduksi baris mengembalikan setiap langkah OBE untuk ditampilkan.
 */
final class Matrix
{
    /** @var list<list<Fraction>> */
    private array $rows;

    /** @param array<array<int|string|Fraction>> $rows */
    public function __construct(array $rows)
    {
        $out = [];
        $width = null;
        foreach ($rows as $row) {
            $r = array_map(static fn ($v) => Fraction::of($v), array_values($row));
            if ($width !== null && count($r) !== $width) {
                throw new InvalidArgumentException('Semua baris matriks harus sama panjang.');
            }
            $width = count($r);
            $out[] = $r;
        }
        $this->rows = $out;
    }

    /** Menyusun matriks dengan setiap vektor sebagai satu kolom. */
    public static function fromColumns(array $columns): self
    {
        if ($columns === []) {
            return new self([]);
        }
        $rows = [];
        $height = count($columns[0]);
        for ($i = 0; $i < $height; $i++) {
            $rows[] = array_map(static fn (array $c) => $c[$i], $columns);
        }
        return new self($rows);
    }

    public static function identity(int $n): self
    {
        $rows = [];
        for ($i = 0; $i < $n; $i++) {
            $rows[] = array_map(static fn ($j) => $i === $j ? 1 : 0, range(0, $n - 1));
        }
        return new self($rows);
    }

    public function rowCount(): int
    {
        return count($this->rows);
    }

    public function colCount(): int
    {
        return count($this->rows[0] ?? []);
    }

    public function get(int $i, int $j): Fraction
    {
        return $this->rows[$i][$j];
    }

    /** @return list<list<Fraction>> */
    public function rows(): array
    {
        return $this->rows;
    }

    /** @return list<Fraction> */
    public function row(int $i): array
    {
        return $this->rows[$i];
    }

    /** @return list<Fraction> */
    public function column(int $j): array
    {
        return array_map(static fn (array $r) => $r[$j], $this->rows);
    }

    /** Menempelkan kolom-kolom matriks lain di sebelah kanan. */
    public function augment(self $other): self
    {
        $rows = [];
        foreach ($this->rows as $i => $r) {
            $rows[] = array_merge($r, $other->rows[$i]);
        }
        return new self($rows);
    }

    /** @param list<Fraction> $column */
    public function withColumn(array $column): self
    {
        return $this->augment(self::fromColumns([$column]));
    }

    public function isZeroRow(int $i, int $from = 0, ?int $to = null): bool
    {
        $to ??= $this->colCount();
        for ($j = $from; $j < $to; $j++) {
            if (!$this->rows[$i][$j]->isZero()) {
                return false;
            }
        }
        return true;
    }

    /**
     * Eliminasi Gauss-Jordan menuju bentuk eselon baris tereduksi.
     *
     * @param int|null $pivotLimit hanya kolom 0..pivotLimit-1 yang boleh menjadi kolom utama
     *                             (dipakai pada matriks diperbesar agar ruas kanan tidak ikut dinormalkan)
     */
    public function rref(?int $pivotLimit = null): RrefResult
    {
        $a = $this->rows;
        $m = $this->rowCount();
        $n = $this->colCount();
        $limit = min($pivotLimit ?? $n, $n);
        $pivots = [];
        $steps = [];
        $r = 0;

        for ($c = 0; $c < $limit && $r < $m; $c++) {
            $p = null;
            for ($i = $r; $i < $m; $i++) {
                if (!$a[$i][$c]->isZero()) {
                    $p = $i;
                    break;
                }
            }
            if ($p === null) {
                continue;
            }

            if ($p !== $r) {
                [$a[$r], $a[$p]] = [$a[$p], $a[$r]];
                $steps[] = new Step(Html::row($r + 1) . ' ↔ ' . Html::row($p + 1), new self($a));
            }

            $pivot = $a[$r][$c];
            if (!$pivot->isOne()) {
                $inv = $pivot->inverse();
                foreach ($a[$r] as $j => $val) {
                    $a[$r][$j] = $val->mul($inv);
                }
                $steps[] = new Step(Html::row($r + 1) . ' → ' . Html::coefTimes($inv, Html::row($r + 1)), new self($a));
            }

            for ($i = 0; $i < $m; $i++) {
                if ($i === $r || $a[$i][$c]->isZero()) {
                    continue;
                }
                $f = $a[$i][$c];
                foreach ($a[$i] as $j => $val) {
                    $a[$i][$j] = $val->sub($f->mul($a[$r][$j]));
                }
                $sign = $f->isNegative() ? ' + ' : ' − ';
                $steps[] = new Step(
                    Html::row($i + 1) . ' → ' . Html::row($i + 1) . $sign . Html::coefTimes($f->abs(), Html::row($r + 1)),
                    new self($a),
                );
            }

            $pivots[] = $c;
            $r++;
        }

        return new RrefResult(new self($a), $pivots, $steps);
    }

    public function rank(): int
    {
        return $this->rref()->rank();
    }

    public function determinant(): Fraction
    {
        $n = $this->rowCount();
        if ($n !== $this->colCount()) {
            throw new InvalidArgumentException('Determinan hanya untuk matriks persegi.');
        }
        $a = $this->rows;
        $det = Fraction::one();
        for ($c = 0; $c < $n; $c++) {
            $p = null;
            for ($i = $c; $i < $n; $i++) {
                if (!$a[$i][$c]->isZero()) {
                    $p = $i;
                    break;
                }
            }
            if ($p === null) {
                return Fraction::zero();
            }
            if ($p !== $c) {
                [$a[$c], $a[$p]] = [$a[$p], $a[$c]];
                $det = $det->neg();
            }
            $det = $det->mul($a[$c][$c]);
            for ($i = $c + 1; $i < $n; $i++) {
                $f = $a[$i][$c]->div($a[$c][$c]);
                for ($j = $c; $j < $n; $j++) {
                    $a[$i][$j] = $a[$i][$j]->sub($f->mul($a[$c][$j]));
                }
            }
        }
        return $det;
    }
}
