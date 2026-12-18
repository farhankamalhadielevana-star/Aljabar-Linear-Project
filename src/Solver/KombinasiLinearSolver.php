<?php

declare(strict_types=1);

namespace App\Solver;

use App\Math\LinearSystem;
use App\View\Html;

final class KombinasiLinearSolver extends Solver
{
    public function key(): string
    {
        return 'kombinasi-linear';
    }

    public function title(): string
    {
        return 'Kombinasi Linear';
    }

    public function summary(): string
    {
        return 'Apakah vektor w dapat ditulis sebagai k₁v₁ + … + kₙvₙ? Cari nilai skalarnya.';
    }

    public function tag(): string
    {
        return 'ℝⁿ · Pₙ · Mₘₓₙ';
    }

    public function usesTarget(): bool
    {
        return true;
    }

    public function vectorCountLabel(): string
    {
        return 'Jumlah vektor pembentuk';
    }

    public function examples(): array
    {
        return [
            ['label' => 'a = (4, 2, 6) dari u, v', 'text' => 'u=(2,4,0), v=(1,−1,3); a=(4,2,6)',
                'params' => ['space' => 'R', 'n' => 3, 'k' => 2, 'v' => [[2, 4, 0], [1, -1, 3]], 'w' => [4, 2, 6]]],
            ['label' => 'b = (1, 5, 6) dari u, v', 'text' => 'u=(2,4,0), v=(1,−1,3); b=(1,5,6)',
                'params' => ['space' => 'R', 'n' => 3, 'k' => 2, 'v' => [[2, 4, 0], [1, -1, 3]], 'w' => [1, 5, 6]]],
            ['label' => 'w = (9, 2, 7)', 'text' => 'u=(1,2,−1), v=(6,4,2); w=(9,2,7)',
                'params' => ['space' => 'R', 'n' => 3, 'k' => 2, 'v' => [[1, 2, -1], [6, 4, 2]], 'w' => [9, 2, 7]]],
        ];
    }

    public function solve(Problem $p): Result
    {
        $s = $p->space;
        $names = $p->vectorNames();
        $k = count($names);
        $t = $s->targetSymbol();
        $unknowns = self::names('k', $k);
        $sys = new LinearSystem($p->columnsMatrix(), $p->target);
        $res = new Result();

        $res->section('Tulis persamaan kombinasi linear', $this->coordinateNote($s)
            . $this->equationLines($p, $unknowns, $t, $s->format($p->target)));
        $res->section('Bentuk matriks diperbesar [' . implode(' ', $names) . ' | ' . $t . ']',
            Html::fromMatrix($sys->augmented, $k));
        $res->section('Reduksi dengan OBE', Html::steps($sys->rref, $k));

        $c = $this->systemConclusion($sys, $unknowns, $names, $t);
        $list = implode(', ', $names);
        if ($c['ok']) {
            $headline = $t . ' merupakan kombinasi linear dari ' . $list
                . ($sys->isUnique() ? '' : ' (dengan tak hingga banyak cara)');
            $res->verdict(true, $headline, $c['combo']);
            $res->section('Kesimpulan', $c['text'] . Html::p('Jadi ' . $headline . '.'));
        } else {
            $headline = $t . ' bukan kombinasi linear dari ' . $list;
            $res->verdict(false, $headline, 'tidak ada ' . implode(', ', $unknowns) . ' yang memenuhi');
            $res->section('Kesimpulan', $c['text'] . Html::p('Jadi ' . $headline . '.'));
        }
        return $res;
    }
}
