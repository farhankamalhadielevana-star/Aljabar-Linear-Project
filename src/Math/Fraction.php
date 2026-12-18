<?php

declare(strict_types=1);

namespace App\Math;

use DivisionByZeroError;
use InvalidArgumentException;

/**
 * Bilangan rasional eksak (pembilang/penyebut) agar langkah OBE
 * tampil sebagai pecahan, bukan desimal yang dibulatkan.
 */
final class Fraction
{
    public readonly int $num;
    public readonly int $den;

    public function __construct(int $num, int $den = 1)
    {
        if ($den === 0) {
            throw new DivisionByZeroError('Penyebut tidak boleh nol.');
        }
        if ($den < 0) {
            $num = -$num;
            $den = -$den;
        }
        $g = self::gcd(abs($num), $den);
        $this->num = intdiv($num, $g);
        $this->den = intdiv($den, $g);
    }

    public static function zero(): self
    {
        return new self(0);
    }

    public static function one(): self
    {
        return new self(1);
    }

    public static function of(int|string|self $value): self
    {
        if ($value instanceof self) {
            return $value;
        }
        return is_int($value) ? new self($value) : self::parse($value);
    }

    /**
     * Menerima bilangan bulat (-3), pecahan (1/2) dan desimal (0,25 atau 0.25).
     * Sel kosong dianggap 0.
     */
    public static function parse(string $raw): self
    {
        $s = str_replace(['−', '–', ',', ' '], ['-', '-', '.', ''], trim($raw));
        if ($s === '') {
            return self::zero();
        }
        if (preg_match('/^([+-]?\d{1,12})$/', $s, $m)) {
            return new self((int) $m[1]);
        }
        if (preg_match('/^([+-]?\d{1,12})\/([+-]?\d{1,12})$/', $s, $m)) {
            if ((int) $m[2] === 0) {
                throw new InvalidArgumentException('penyebut tidak boleh nol');
            }
            return new self((int) $m[1], (int) $m[2]);
        }
        if (preg_match('/^([+-]?)(\d{0,9})\.(\d{1,9})$/', $s, $m)) {
            $den = 10 ** strlen($m[3]);
            $int = (int) (($m[2] === '' ? '0' : $m[2]) . $m[3]);
            return new self($m[1] === '-' ? -$int : $int, $den);
        }
        throw new InvalidArgumentException('bukan angka yang valid');
    }

    public function add(self $o): self
    {
        return new self($this->num * $o->den + $o->num * $this->den, $this->den * $o->den);
    }

    public function sub(self $o): self
    {
        return $this->add($o->neg());
    }

    public function mul(self $o): self
    {
        return new self($this->num * $o->num, $this->den * $o->den);
    }

    public function div(self $o): self
    {
        if ($o->isZero()) {
            throw new DivisionByZeroError('Pembagian dengan nol.');
        }
        return new self($this->num * $o->den, $this->den * $o->num);
    }

    public function neg(): self
    {
        return new self(-$this->num, $this->den);
    }

    public function inverse(): self
    {
        return self::one()->div($this);
    }

    public function isZero(): bool
    {
        return $this->num === 0;
    }

    public function isOne(): bool
    {
        return $this->num === 1 && $this->den === 1;
    }

    public function isNegative(): bool
    {
        return $this->num < 0;
    }

    public function isInteger(): bool
    {
        return $this->den === 1;
    }

    public function abs(): self
    {
        return new self(abs($this->num), $this->den);
    }

    public function equals(self $o): bool
    {
        return $this->num === $o->num && $this->den === $o->den;
    }

    public function __toString(): string
    {
        return $this->den === 1 ? (string) $this->num : $this->num . '/' . $this->den;
    }

    /** Tampilan HTML dengan tanda minus tipografis. */
    public function html(): string
    {
        return str_replace('-', '−', (string) $this);
    }

    private static function gcd(int $a, int $b): int
    {
        while ($b !== 0) {
            [$a, $b] = [$b, $a % $b];
        }
        return $a === 0 ? 1 : $a;
    }
}
