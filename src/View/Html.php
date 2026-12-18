<?php

declare(strict_types=1);

namespace App\View;

use App\Math\Fraction;
use App\Math\Matrix;
use App\Math\RrefResult;

/** Helper kecil untuk menyusun potongan HTML matematika. */
final class Html
{
    public static function e(string $s): string
    {
        return htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    public static function sub(string $base, int|string $index): string
    {
        return $base . '<sub>' . $index . '</sub>';
    }

    public static function row(int $i): string
    {
        return self::sub('R', $i);
    }

    public static function power(string $base, int $exp): string
    {
        return $exp === 1 ? $base : $base . '<sup>' . $exp . '</sup>';
    }

    /** "3R₁", "−R₂", "(1/2)R₁" */
    public static function coefTimes(Fraction $c, string $symbol): string
    {
        $abs = $c->abs();
        $sign = $c->isNegative() ? '−' : '';
        if ($abs->isOne()) {
            return $sign . $symbol;
        }
        $coef = $abs->isInteger() ? $abs->html() : '(' . $abs->html() . ')';
        return $sign . $coef . $symbol;
    }

    /**
     * Kombinasi linear Σ cᵢ·nameᵢ, suku nol dilewati.
     *
     * @param list<Fraction> $coefs
     * @param list<string>   $names
     */
    public static function combination(array $coefs, array $names, string $times = ''): string
    {
        $out = '';
        foreach ($coefs as $i => $c) {
            if ($c->isZero()) {
                continue;
            }
            $abs = $c->abs();
            if ($abs->isOne()) {
                $term = $names[$i];
            } else {
                $term = ($abs->isInteger() ? $abs->html() : '(' . $abs->html() . ')') . $times . $names[$i];
            }
            if ($out === '') {
                $out = ($c->isNegative() ? '−' : '') . $term;
            } else {
                $out .= ($c->isNegative() ? ' − ' : ' + ') . $term;
            }
        }
        return $out === '' ? '0' : $out;
    }

    /**
     * Ekspresi linear: konstanta + Σ koef·simbol, mis. "2 − 3t₁".
     *
     * @param array<int,Fraction> $terms
     * @param array<int,string>   $symbols
     */
    public static function linearExpr(Fraction $const, array $terms, array $symbols): string
    {
        $coefs = [];
        $names = [];
        foreach ($terms as $k => $c) {
            $coefs[] = $c;
            $names[] = $symbols[$k];
        }
        $rest = self::combination($coefs, $names);
        if ($rest === '0') {
            return $const->html();
        }
        if ($const->isZero()) {
            return $rest;
        }
        if (str_starts_with($rest, '−')) {
            return $const->html() . ' − ' . mb_substr($rest, 1);
        }
        return $const->html() . ' + ' . $rest;
    }

    /**
     * Matriks dengan kurung siku.
     *
     * @param list<list<string>>  $cells     sel dalam HTML
     * @param int|null            $augAt     kolom tempat garis putus-putus pemisah ruas kanan
     * @param array<string,true>  $highlight kunci "baris,kolom" yang disorot
     */
    public static function matrix(array $cells, ?int $augAt = null, array $highlight = [], bool $inline = false): string
    {
        $cols = max(1, count($cells[0] ?? []));
        $cls = $inline ? 'mat mat-inline' : 'mat';
        $h = '<span class="' . $cls . '" style="grid-template-columns:repeat(' . $cols . ',auto)">';
        foreach ($cells as $i => $row) {
            foreach ($row as $j => $c) {
                $k = 'c';
                if ($augAt !== null && $j === $augAt) {
                    $k .= ' aug';
                }
                if (isset($highlight["$i,$j"])) {
                    $k .= ' piv';
                }
                $h .= '<span class="' . $k . '">' . $c . '</span>';
            }
        }
        return $h . '</span>';
    }

    /** @param array<string,true> $highlight */
    public static function fromMatrix(Matrix $m, ?int $augAt = null, array $highlight = []): string
    {
        $cells = array_map(
            static fn (array $r) => array_map(static fn (Fraction $f) => $f->html(), $r),
            $m->rows(),
        );
        return self::matrix($cells, $augAt, $highlight);
    }

    /**
     * Daftar langkah OBE.
     *
     * @param callable(Matrix):string|null $render cara menampilkan tiap matriks (bawaan: fromMatrix)
     */
    public static function steps(RrefResult $r, ?int $augAt = null, ?callable $render = null): string
    {
        $render ??= static fn (Matrix $m) => self::fromMatrix($m, $augAt);
        if ($r->steps === []) {
            return '<p class="muted">Matriks sudah dalam bentuk eselon baris tereduksi, tidak perlu OBE.</p>';
        }
        $h = '<div class="steps">';
        foreach ($r->steps as $n => $s) {
            $h .= '<div class="step"><span class="op"><span class="op-no">' . ($n + 1) . '.</span> '
                . $s->operationHtml . '</span>' . $render($s->matrix) . '</div>';
        }
        return $h . '</div>';
    }

    /** @param list<string> $items */
    public static function list(array $items): string
    {
        return '<ul class="vec-list">' . implode('', array_map(static fn ($i) => '<li>' . $i . '</li>', $items)) . '</ul>';
    }

    public static function p(string $html): string
    {
        return '<p>' . $html . '</p>';
    }
}
