<?php

declare(strict_types=1);

namespace App\Solver;

use App\Math\Fraction;
use App\Math\Matrix;
use App\View\Html;

final class MembangunSolver extends Solver
{
    public function key(): string
    {
        return 'membangun';
    }

    public function title(): string
    {
        return 'Membangun (Span)';
    }

    public function summary(): string
    {
        return 'Apakah himpunan S membangun seluruh ruang vektor V? Jika tidak, tampilkan syaratnya.';
    }

    public function tag(): string
    {
        return 'ℝⁿ · Pₙ · Mₘₓₙ';
    }

    public function examples(): array
    {
        return [
            ['label' => 'v₁, v₂, v₃ di ℝ³', 'text' => 'v₁=(1,1,2), v₂=(1,0,1), v₃=(2,1,3)',
                'params' => ['space' => 'R', 'n' => 3, 'k' => 3, 'v' => [[1, 1, 2], [1, 0, 1], [2, 1, 3]]]],
            ['label' => 'Polinom di P₃', 'text' => 't³+2t+1, t²−t+2, t³+2, −t³+t²−5t+2',
                'params' => ['space' => 'P', 'deg' => 3, 'k' => 4, 'v' => [[1, 2, 0, 1], [2, -1, 1, 0], [2, 0, 0, 1], [2, -5, 1, -1]]]],
            ['label' => 'Basis standar ℝ³', 'text' => 'e₁, e₂, e₃',
                'params' => ['space' => 'R', 'n' => 3, 'k' => 3, 'v' => [[1, 0, 0], [0, 1, 0], [0, 0, 1]]]],
        ];
    }

    public function solve(Problem $p): Result
    {
        $s = $p->space;
        $d = $s->dim();
        $names = $p->vectorNames();
        $k = count($names);
        $a = $p->columnsMatrix();
        $r = $a->augment(Matrix::identity($d))->rref($k);
        $rank = $r->rank();
        $bNames = self::names('b', $d);
        $res = new Result();

        // Kolom ruas kanan ditampilkan sebagai ekspresi dalam b₁, …, b_d.
        $render = static function (Matrix $m) use ($k, $d, $bNames): string {
            $cells = [];
            for ($i = 0; $i < $d; $i++) {
                $row = [];
                for ($j = 0; $j < $k; $j++) {
                    $row[] = $m->get($i, $j)->html();
                }
                $coefs = [];
                for ($t = 0; $t < $d; $t++) {
                    $coefs[] = $m->get($i, $k + $t);
                }
                $row[] = Html::combination($coefs, $bNames);
                $cells[] = $row;
            }
            return Html::matrix($cells, $k);
        };

        $b = 'b';
        $bTuple = '(' . implode(', ', $bNames) . ')';
        $res->section('Ambil sembarang vektor b di ' . $s->nameHtml(),
            $this->coordinateNote($s)
            . Html::p('Misalkan <span class="math">b = ' . $bTuple . '</span>. S membangun V jika SPL berikut konsisten untuk <em>setiap</em> b:')
            . $this->equationLines($p, self::names('k', $k), $b, $bTuple));
        $res->section('Matriks diperbesar [' . implode(' ', $names) . ' | b]', $render($a->augment(Matrix::identity($d))));
        $res->section('Reduksi dengan OBE', Html::steps($r, $k, $render));

        $res->stat('Rank S', (string) $rank, 'banyak utama 1');
        $res->stat('dim ' . $s->nameHtml(), (string) $d, 'yang harus dicapai');
        if ($k === $d) {
            $res->stat('det [' . implode(' ', $names) . ']', $a->determinant()->html(), 'matriks koefisien persegi');
        }

        if ($rank === $d) {
            $res->verdict(true, 'S membangun ' . $s->nameHtml(), 'span S = ' . $s->nameHtml());
            $res->section('Kesimpulan', Html::p('Setiap baris memiliki utama 1 (rank = ' . $rank . ' = dim V), sehingga tidak ada baris '
                . '[0 … 0 | ekspresi b]. SPL selalu konsisten untuk setiap b, jadi S <strong>membangun</strong> ' . $s->nameHtml() . '.'));
            return $res;
        }

        $conditions = [];
        $example = null;
        for ($i = $rank; $i < $d; $i++) {
            $y = [];
            for ($t = 0; $t < $d; $t++) {
                $y[] = $r->matrix->get($i, $k + $t);
            }
            $y = self::toIntegers($y);
            $example ??= $y;
            $conditions[] = '<span class="math">' . Html::combination($y, $bNames) . ' = 0</span>';
        }
        $html = '';
        if ($k < $d) {
            $html .= Html::p('Banyak vektor (' . $k . ') kurang dari dim V (' . $d . '), sehingga S pasti tidak dapat membangun V.');
        }
        $html .= Html::p('Baris terakhir pada bagian kiri menjadi nol. Agar SPL konsisten haruslah:')
            . Html::list($conditions)
            . Html::p('Ini kontradiksi dengan pengambilan vektor sembarang (unsur-unsurnya bebas, tak bersyarat). '
                . 'Contoh vektor yang tidak dapat dibangun S: <span class="math">b = ' . $s->format($example) . '</span>.')
            . Html::p('Jadi S <strong>tidak membangun</strong> ' . $s->nameHtml() . '. S hanya membangun subruang berdimensi ' . $rank . '.');
        $res->verdict(false, 'S tidak membangun ' . $s->nameHtml(), 'rank S = ' . $rank . ' &lt; ' . $d . ' = dim V');
        $res->section('Kesimpulan', $html);
        return $res;
    }

    /**
     * Mengalikan syarat dengan KPK penyebut agar koefisiennya bulat
     * (syarat "= 0" tidak berubah).
     *
     * @param list<Fraction> $y
     * @return list<Fraction>
     */
    private static function toIntegers(array $y): array
    {
        $lcm = 1;
        foreach ($y as $f) {
            $a = $lcm;
            $b = $f->den;
            while ($b !== 0) {
                [$a, $b] = [$b, $a % $b];
            }
            $lcm = intdiv($lcm * $f->den, $a);
        }
        $scale = new Fraction($lcm);
        return array_map(static fn (Fraction $f) => $f->mul($scale), $y);
    }
}
