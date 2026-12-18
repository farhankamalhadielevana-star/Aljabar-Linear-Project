<?php

declare(strict_types=1);

namespace App\Solver;

use App\Math\LinearSystem;
use App\Math\RrefResult;
use App\Space\VectorSpace;
use App\View\Html;

/**
 * Kelas dasar setiap jenis soal. Subkelas cukup menjelaskan dirinya
 * (judul, contoh, jenis masukan) dan mengimplementasikan solve().
 */
abstract class Solver
{
    abstract public function key(): string;

    abstract public function title(): string;

    abstract public function summary(): string;

    /** Ruang vektor yang didukung, untuk label kartu di beranda. */
    abstract public function tag(): string;

    /**
     * Contoh soal (sebagian besar dari slide kuliah).
     *
     * @return list<array{label:string, text:string, params:array<string,mixed>}>
     */
    abstract public function examples(): array;

    abstract public function solve(Problem $p): Result;

    /** Apakah soal memakai vektor target (ruas kanan). */
    public function usesTarget(): bool
    {
        return false;
    }

    public function vectorCountLabel(): string
    {
        return 'Jumlah vektor';
    }

    /**
     * Kesimpulan SPL [A | b] dalam kalimat, dipakai oleh beberapa solver.
     *
     * @param list<string> $unknowns nama variabel (k₁, k₂, … atau x₁, x₂, …)
     * @param list<string> $colNames nama kolom (v₁, v₂, …)
     * @return array{ok:bool, text:string, combo:string}
     */
    protected function systemConclusion(LinearSystem $sys, array $unknowns, array $colNames, string $targetName): array
    {
        if (!$sys->isConsistent()) {
            $row = $sys->inconsistentRow;
            $c = $sys->rref->matrix->get($row, $sys->nVars)->html();
            $text = Html::p('Baris ke-' . ($row + 1) . ' berbentuk [0 … 0 | ' . $c . '], artinya <span class="math">0 = '
                . $c . '</span>. Ini mustahil, sehingga SPL <strong>tidak konsisten</strong> (tidak mempunyai solusi).');
            return ['ok' => false, 'text' => $text, 'combo' => ''];
        }

        $params = [];
        $n = 1;
        foreach ($sys->freeVars() as $f) {
            $params[$f] = Html::sub('t', $n++);
        }
        $lines = [];
        foreach ($sys->general() as $j => $g) {
            $lines[] = '<span class="math">' . $unknowns[$j] . ' = ' . Html::linearExpr($g['const'], $g['terms'], $params) . '</span>';
        }
        $combo = $targetName . ' = ' . Html::combination($sys->particular(), $colNames);

        if ($sys->isUnique()) {
            $text = Html::p('Setiap kolom variabel memuat utama 1, sehingga SPL <strong>konsisten dengan solusi tunggal</strong>:')
                . Html::list($lines);
        } else {
            $freeNames = array_map(static fn ($f) => $unknowns[$f], $sys->freeVars());
            $text = Html::p('SPL <strong>konsisten dengan tak hingga banyak solusi</strong>. Variabel bebas: '
                . implode(', ', $freeNames) . ', dimisalkan sebagai parameter ' . implode(', ', $params) . '. Solusi umumnya:')
                . Html::list($lines)
                . Html::p('Salah satu solusi (semua parameter = 0): <span class="math">' . $combo . '</span>.');
        }
        return ['ok' => true, 'text' => $text, 'combo' => $combo];
    }

    /**
     * Setiap vektor tanpa utama 1 ditulis sebagai kombinasi vektor-vektor utama,
     * dibaca langsung dari kolomnya di bentuk eselon tereduksi.
     *
     * @param list<string> $names
     * @return list<string>
     */
    protected function dependentRelations(RrefResult $r, int $k, array $names): array
    {
        $pivotNames = array_map(static fn ($p) => $names[$p], $r->pivots);
        $out = [];
        foreach ($r->freeColumns($k) as $f) {
            $coefs = [];
            foreach (array_keys($r->pivots) as $row) {
                $coefs[] = $r->matrix->get($row, $f);
            }
            $out[] = '<span class="math">' . $names[$f] . ' = ' . Html::combination($coefs, $pivotNames) . '</span>';
        }
        return $out;
    }

    /** "k₁v₁ + k₂v₂ = w" lalu dengan isi vektornya. */
    protected function equationLines(Problem $p, array $unknowns, string $rhsName, string $rhsValue): string
    {
        $s = $p->space;
        $names = $p->vectorNames();
        $sym = [];
        $val = [];
        foreach ($p->vectors as $i => $v) {
            $sym[] = $unknowns[$i] . $names[$i];
            $val[] = $unknowns[$i] . $this->grouped($s, $v);
        }
        return '<div class="eq"><span class="math">' . implode(' + ', $sym) . ' = ' . $rhsName . '</span>'
            . '<span class="math">' . implode(' + ', $val) . ' = ' . $rhsValue . '</span></div>';
    }

    /** @param list<\App\Math\Fraction> $v */
    protected function grouped(VectorSpace $s, array $v): string
    {
        return $s->type === VectorSpace::P ? '(' . $s->format($v) . ')' : $s->format($v);
    }

    /** @return list<string> */
    protected static function names(string $base, int $n): array
    {
        return array_map(static fn ($i) => Html::sub($base, $i + 1), range(0, max(0, $n - 1)));
    }

    protected function coordinateNote(VectorSpace $s): string
    {
        if ($s->type === VectorSpace::R) {
            return '';
        }
        $std = array_map(fn ($i) => $s->standardName($i), range(0, $s->dim() - 1));
        return Html::p('<span class="muted">Setiap anggota ' . $s->nameHtml() . ' dihitung sebagai vektor koordinat di ℝ<sup>'
            . $s->dim() . '</sup> terhadap basis standar {' . implode(', ', $std) . '}.</span>');
    }
}
