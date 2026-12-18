<?php

declare(strict_types=1);

namespace App\Solver;

use App\View\Html;

final class BasisSolver extends Solver
{
    public function key(): string
    {
        return 'basis';
    }

    public function title(): string
    {
        return 'Basis & Dimensi';
    }

    public function summary(): string
    {
        return 'Periksa apakah S basis bagi V: bebas linear dan membangun V. Sekaligus dimensinya.';
    }

    public function tag(): string
    {
        return 'ℝⁿ · Pₙ · Mₘₓₙ';
    }

    public function examples(): array
    {
        return [
            ['label' => 'X di ℝ³', 'text' => 'X={(1,0,1),(1,1,2),(−1,1,−2)}',
                'params' => ['space' => 'R', 'n' => 3, 'k' => 3, 'v' => [[1, 0, 1], [1, 1, 2], [-1, 1, -2]]]],
            ['label' => 'Himpunan M di M₂ₓ₂', 'text' => '[3 6;3 −6], [0 −1;−1 0], [0 −8;−12 −4], [1 0;−1 2]',
                'params' => ['space' => 'M', 'mr' => 2, 'mc' => 2, 'k' => 4,
                    'v' => [[3, 6, 3, -6], [0, -1, -1, 0], [0, -8, -12, -4], [1, 0, -1, 2]]]],
            ['label' => 'Soal 22: basis M₂', 'text' => '[1 1;0 0], [0 0;1 1], [1 0;0 1], [0 1;1 1]',
                'params' => ['space' => 'M', 'mr' => 2, 'mc' => 2, 'k' => 4,
                    'v' => [[1, 1, 0, 0], [0, 0, 1, 1], [1, 0, 0, 1], [0, 1, 1, 1]]]],
        ];
    }

    public function solve(Problem $p): Result
    {
        $s = $p->space;
        $d = $s->dim();
        $names = $p->vectorNames();
        $k = count($names);
        $a = $p->columnsMatrix();
        $r = $a->rref();
        $rank = $r->rank();
        $indep = $rank === $k;
        $spans = $rank === $d;
        $res = new Result();

        $res->section('Syarat basis', $this->coordinateNote($s)
            . Html::p('S = {' . implode(', ', $names) . '} basis bagi ' . $s->nameHtml() . ' jika (1) S bebas linear dan (2) S membangun '
                . $s->nameHtml() . '. Keduanya dibaca dari rank matriks [' . implode(' ', $names) . '].'));
        $res->section('Matriks koefisien [' . implode(' ', $names) . ']', Html::fromMatrix($a));
        $res->section('Reduksi dengan OBE', Html::steps($r));

        $res->stat('Rank', (string) $rank);
        $res->stat('Banyak vektor', (string) $k);
        $res->stat('dim ' . $s->nameHtml(), (string) $d);
        if ($k === $d) {
            $det = $a->determinant();
            $res->stat('Determinan', $det->html(), $det->isZero() ? 'det = 0' : 'det ≠ 0', $det->isZero() ? 'bad' : 'good');
        }

        $mark = static fn (bool $ok) => $ok ? '<span class="ok">✓</span>' : '<span class="bad">✗</span>';
        $checks = [
            $mark($indep) . ' <strong>Bebas linear</strong>: rank = ' . $rank . ($indep ? ' = ' : ' ≠ ') . $k . ' (banyak vektor)'
                . ($indep ? ', tidak ada variabel bebas.' : ', ada variabel bebas sehingga ada solusi tak trivial.'),
            $mark($spans) . ' <strong>Membangun</strong>: rank = ' . $rank . ($spans ? ' = ' : ' ≠ ') . $d . ' (dim V)'
                . ($spans ? ', SPL konsisten untuk setiap vektor di V.' : ', ada vektor di V yang tidak dapat dibangun.'),
        ];
        $html = Html::list($checks);
        if (!$indep) {
            $html .= Html::p('Hubungan ketergantungannya:') . Html::list($this->dependentRelations($r, $k, $names));
        }

        if ($indep && $spans) {
            $res->verdict(true, 'S merupakan basis bagi ' . $s->nameHtml(), 'dim ' . $s->nameHtml() . ' = ' . $d);
            $html .= Html::p('Karena S bebas linear dan membangun, S <strong>basis</strong> bagi ' . $s->nameHtml()
                . ' dan dimensinya ' . $d . '.');
        } else {
            $why = !$indep && !$spans ? 'tidak bebas linear dan tidak membangun' : (!$indep ? 'tidak bebas linear' : 'tidak membangun ' . $s->nameHtml());
            $res->verdict(false, 'S bukan basis bagi ' . $s->nameHtml(), 'S ' . $why);
            $html .= Html::p('Jadi S <strong>bukan basis</strong> bagi ' . $s->nameHtml() . '. Dimensi span S adalah ' . $rank . '.');
        }
        $res->section('Pemeriksaan', $html);
        return $res;
    }
}
