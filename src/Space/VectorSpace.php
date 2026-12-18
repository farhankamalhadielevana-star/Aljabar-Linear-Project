<?php

declare(strict_types=1);

namespace App\Space;

use App\Math\Fraction;
use App\View\Html;

/**
 * Ruang vektor tempat soal berada. Polinom dan matriks disimpan sebagai
 * vektor koordinat terhadap basis standarnya, sehingga semua perhitungan
 * tetap dilakukan di ℝ^dim.
 */
final class VectorSpace
{
    public const R = 'R';
    public const P = 'P';
    public const M = 'M';

    /**
     * @param int $a ℝⁿ: n · Pₙ: derajat n · M: banyak baris
     * @param int $b M: banyak kolom (diabaikan untuk ℝⁿ dan Pₙ)
     */
    public function __construct(
        public readonly string $type,
        public readonly int $a,
        public readonly int $b = 1,
    ) {
    }

    public function dim(): int
    {
        return match ($this->type) {
            self::P => $this->a + 1,
            self::M => $this->a * $this->b,
            default => $this->a,
        };
    }

    public function nameHtml(): string
    {
        return match ($this->type) {
            self::P => 'P<sub>' . $this->a . '</sub>',
            self::M => 'M<sub>' . $this->a . '×' . $this->b . '</sub>',
            default => 'ℝ<sup>' . $this->a . '</sup>',
        };
    }

    public function symbol(): string
    {
        return match ($this->type) {
            self::P => 'p',
            self::M => 'A',
            default => 'v',
        };
    }

    public function targetSymbol(): string
    {
        return match ($this->type) {
            self::P => 'q',
            self::M => 'B',
            default => 'w',
        };
    }

    /** Label baris input untuk komponen ke-i (mulai 0). */
    public function componentLabel(int $i): string
    {
        return match ($this->type) {
            self::P => $i === 0 ? 'konstanta' : Html::power('x', $i),
            self::M => 'a<sub>' . (intdiv($i, $this->b) + 1) . (($i % $this->b) + 1) . '</sub>',
            default => 'x<sub>' . ($i + 1) . '</sub>',
        };
    }

    /** Teks polos untuk aria-label. */
    public function componentLabelText(int $i): string
    {
        return match ($this->type) {
            self::P => $i === 0 ? 'konstanta' : 'koefisien x pangkat ' . $i,
            self::M => 'entri baris ' . (intdiv($i, $this->b) + 1) . ' kolom ' . (($i % $this->b) + 1),
            default => 'komponen ' . ($i + 1),
        };
    }

    /** Nama vektor basis standar ke-i. */
    public function standardName(int $i): string
    {
        return match ($this->type) {
            self::P => $i === 0 ? '1' : Html::power('x', $i),
            self::M => 'E<sub>' . (intdiv($i, $this->b) + 1) . (($i % $this->b) + 1) . '</sub>',
            default => 'e<sub>' . ($i + 1) . '</sub>',
        };
    }

    /** @return list<Fraction> vektor koordinat basis standar ke-i */
    public function standardVector(int $i): array
    {
        $v = array_fill(0, $this->dim(), Fraction::zero());
        $v[$i] = Fraction::one();
        return $v;
    }

    /**
     * Menampilkan vektor koordinat dalam bentuk aslinya:
     * (1, 2, 3), 1 + 2x − x², atau matriks kecil.
     *
     * @param list<Fraction> $v
     */
    public function format(array $v): string
    {
        return match ($this->type) {
            self::P => $this->formatPolynomial($v),
            self::M => $this->formatMatrix($v),
            default => '(' . implode(', ', array_map(static fn (Fraction $f) => $f->html(), $v)) . ')',
        };
    }

    /** @param list<Fraction> $v */
    private function formatPolynomial(array $v): string
    {
        $out = '';
        foreach ($v as $deg => $c) {
            if ($c->isZero()) {
                continue;
            }
            $var = $deg === 0 ? '' : Html::power('x', $deg);
            $abs = $c->abs();
            if ($var === '') {
                $term = $abs->html();
            } elseif ($abs->isOne()) {
                $term = $var;
            } elseif ($abs->isInteger()) {
                $term = $abs->html() . $var;
            } else {
                $term = '(' . $abs->html() . ')' . $var;
            }
            if ($out === '') {
                $out = ($c->isNegative() ? '−' : '') . $term;
            } else {
                $out .= ($c->isNegative() ? ' − ' : ' + ') . $term;
            }
        }
        return $out === '' ? '0' : $out;
    }

    /** @param list<Fraction> $v */
    private function formatMatrix(array $v): string
    {
        $rows = array_chunk(array_map(static fn (Fraction $f) => $f->html(), $v), $this->b);
        return Html::matrix($rows, null, [], true);
    }
}
