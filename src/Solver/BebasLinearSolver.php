<?php

declare(strict_types=1);

namespace App\Solver;

use App\Math\Fraction;
use App\View\Html;

final class BebasLinearSolver extends Solver
{
    public function key(): string
    {
        return 'bebas-linear';
    }

    public function title(): string
    {
        return 'Bebas / Bergantung Linear';
    }

    public function summary(): string
    {
        return 'Apakah k₁v₁ + … + kₙvₙ = 0 hanya dipenuhi oleh solusi trivial k₁ = … = kₙ = 0?';
    }

    public function tag(): string
    {
        return 'ℝⁿ · Pₙ · Mₘₓₙ';
    }

    public function examples(): array
    {
        return [
            ['label' => 'v₁, v₂, v₃ di ℝ³', 'text' => 'v₁=(1,−2,3), v₂=(5,6,−1), v₃=(3,2,1)',
                'params' => ['space' => 'R', 'n' => 3, 'k' => 3, 'v' => [[1, -2, 3], [5, 6, -1], [3, 2, 1]]]],
            ['label' => 'u, a di ℝ³', 'text' => 'u=(−1,3,2), a=(1,1,−1)',
                'params' => ['space' => 'R', 'n' => 3, 'k' => 2, 'v' => [[-1, 3, 2], [1, 1, -1]]]],
            ['label' => 'a, b, c di ℝ³', 'text' => 'a=(−1,3,2), b=(1,1,−1), c=(2,−6,−4)',
                'params' => ['space' => 'R', 'n' => 3, 'k' => 3, 'v' => [[-1, 3, 2], [1, 1, -1], [2, -6, -4]]]],
        ];
    }

    public function solve(Problem $p): Result
    {
        $s = $p->space;
        $d = $s->dim();
        $names = $p->vectorNames();
        $k = count($names);
        $unknowns = self::names('k', $k);
        $aug = $p->columnsMatrix()->withColumn(array_fill(0, $d, Fraction::zero()));
        $r = $aug->rref($k);
        $rank = $r->rank();
        $res = new Result();

        $res->section('Tulis kombinasi linear sama dengan vektor nol',
            $this->coordinateNote($s) . $this->equationLines($p, $unknowns, '0', $s->format(array_fill(0, $d, Fraction::zero()))));
        $res->section('SPL homogen [' . implode(' ', $names) . ' | 0]', Html::fromMatrix($aug, $k));
        $res->section('Reduksi dengan OBE', Html::steps($r, $k));
        $res->stat('Rank', (string) $rank, 'banyak utama 1');
        $res->stat('Banyak vektor', (string) $k, 'variabel k₁ … k' . $k);

        $set = '{' . implode(', ', $names) . '}';
        if ($rank === $k) {
            $res->verdict(true, $set . ' bebas linear', 'satu-satunya solusi: ' . implode(' = ', $unknowns) . ' = 0');
            $res->section('Kesimpulan', Html::p('Setiap kolom memuat utama 1, tidak ada variabel bebas. Jadi satu-satunya solusi adalah '
                . 'solusi trivial, sehingga himpunan tersebut <strong>bebas linear</strong>.'));
            return $res;
        }

        $null = $r->nullSpaceBasis($k);
        $c = $null[0]['vector'];
        $html = '';
        if ($k > $d) {
            $html .= Html::p('Banyak vektor (' . $k . ') lebih dari dim V (' . $d . '), sehingga himpunan ini pasti bergantung linear.');
        }
        $free = array_map(static fn ($f) => $unknowns[$f], $r->freeColumns($k));
        $html .= Html::p('Terdapat variabel bebas (' . implode(', ', $free) . '), sehingga SPL homogen mempunyai solusi tak trivial. Contohnya:')
            . Html::list(['<span class="math">(' . implode(', ', $unknowns) . ') = (' . implode(', ', array_map(static fn ($x) => $x->html(), $c)) . ')</span>'
                . ' sehingga <span class="math">' . Html::combination($c, $names) . ' = 0</span>'])
            . Html::p('Vektor yang kolomnya tidak memuat utama 1 dapat ditulis dari vektor lainnya:')
            . Html::list($this->dependentRelations($r, $k, $names))
            . Html::p('Jadi himpunan tersebut <strong>bergantung linear</strong>.');
        $res->verdict(false, $set . ' bergantung linear', Html::combination($c, $names) . ' = 0');
        $res->section('Kesimpulan', $html);
        return $res;
    }
}
