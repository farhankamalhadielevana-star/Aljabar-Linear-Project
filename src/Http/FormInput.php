<?php

declare(strict_types=1);

namespace App\Http;

use App\Math\Fraction;
use App\Solver\Problem;
use App\Solver\Solver;
use App\Space\VectorSpace;
use App\View\Html;
use InvalidArgumentException;

/**
 * Membaca isian form (query string), menyimpan teks mentah untuk ditampilkan
 * ulang, lalu mengubahnya menjadi Problem jika semua sel valid.
 */
final class FormInput
{
    public const MAX = 8;

    public string $space = VectorSpace::R;
    public int $n = 3;
    public int $deg = 2;
    public int $mr = 2;
    public int $mc = 2;
    public int $k = 2;

    /** @var list<list<string>> [vektor][komponen] */
    public array $v = [];
    /** @var list<string> */
    public array $w = [];

    public bool $solve = false;
    /** @var list<string> */
    public array $errors = [];

    public function __construct(public readonly Solver $solver)
    {
    }

    /** @param array<string,mixed> $q biasanya $_GET */
    public static function fromQuery(array $q, Solver $solver): self
    {
        $f = new self($solver);

        if (isset($q['ex']) || !isset($q['k'])) {
            $examples = $solver->examples();
            $ex = $examples[(int) ($q['ex'] ?? 0)] ?? $examples[0];
            $q = $ex['params'] + ['action' => isset($q['ex']) ? 'solve' : ''];
        }

        $space = (string) ($q['space'] ?? VectorSpace::R);
        $f->space = in_array($space, [VectorSpace::R, VectorSpace::P, VectorSpace::M], true) ? $space : VectorSpace::R;
        $f->n = self::clamp($q['n'] ?? 3, 1, self::MAX);
        $f->deg = self::clamp($q['deg'] ?? 2, 0, self::MAX - 1);
        $f->mr = self::clamp($q['mr'] ?? 2, 1, 3);
        $f->mc = self::clamp($q['mc'] ?? 2, 1, 3);
        $f->k = self::clamp($q['k'] ?? 2, 1, self::MAX);

        $clear = !empty($q['clear']);
        $d = $f->spaceObject()->dim();
        $f->v = self::grid($clear ? [] : ($q['v'] ?? []), $f->k, $d);
        $f->w = self::line($clear ? [] : ($q['w'] ?? []), $d);
        $f->solve = ($q['action'] ?? '') === 'solve';
        return $f;
    }

    public function spaceObject(): VectorSpace
    {
        return match ($this->space) {
            VectorSpace::P => new VectorSpace(VectorSpace::P, $this->deg),
            VectorSpace::M => new VectorSpace(VectorSpace::M, $this->mr, $this->mc),
            default => new VectorSpace(VectorSpace::R, $this->n),
        };
    }

    /** Mengubah isian menjadi Problem; null jika ada sel yang tidak valid (lihat $errors). */
    public function toProblem(): ?Problem
    {
        $this->errors = [];
        $space = $this->spaceObject();
        $sym = $space->symbol();
        $vectors = [];
        foreach ($this->v as $j => $vec) {
            foreach ($vec as $i => $raw) {
                $vectors[$j][$i] = $this->parse($raw, $sym . ($j + 1) . ', ' . $space->componentLabelText($i));
            }
        }
        $target = null;
        if ($this->solver->usesTarget()) {
            $target = [];
            foreach ($this->w as $i => $raw) {
                $target[] = $this->parse($raw, $space->targetSymbol() . ', ' . $space->componentLabelText($i));
            }
        }
        return $this->errors === [] ? new Problem($space, $vectors, $target) : null;
    }

    /** Parameter ukuran saat ini, untuk menyusun tautan. */
    public function sizeParams(): array
    {
        return [
            'type' => $this->solver->key(), 'space' => $this->space, 'n' => $this->n, 'deg' => $this->deg,
            'mr' => $this->mr, 'mc' => $this->mc, 'k' => $this->k,
        ];
    }

    private function parse(string $raw, string $where): Fraction
    {
        try {
            return Fraction::parse($raw);
        } catch (InvalidArgumentException $e) {
            $this->errors[] = Html::e($where) . ': «' . Html::e($raw) . '» ' . Html::e($e->getMessage())
                . '. Gunakan bilangan bulat, pecahan (1/2), atau desimal (0,5).';
            return Fraction::zero();
        }
    }

    private static function clamp(mixed $v, int $min, int $max): int
    {
        return max($min, min($max, is_numeric($v) ? (int) $v : $min));
    }

    /** @return list<list<string>> */
    private static function grid(mixed $src, int $outer, int $inner): array
    {
        $src = is_array($src) ? $src : [];
        $out = [];
        for ($i = 0; $i < $outer; $i++) {
            $out[] = self::line($src[$i] ?? [], $inner);
        }
        return $out;
    }

    /** @return list<string> */
    private static function line(mixed $src, int $len): array
    {
        $src = is_array($src) ? $src : [];
        $out = [];
        for ($i = 0; $i < $len; $i++) {
            $v = $src[$i] ?? '';
            $out[] = is_scalar($v) ? mb_substr(trim((string) $v), 0, 24) : '';
        }
        return $out;
    }
}
