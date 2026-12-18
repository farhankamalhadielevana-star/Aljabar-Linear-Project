<?php

declare(strict_types=1);

namespace App\Solver;

/** Jawaban akhir beserta bagian-bagian penyelesaian yang ditampilkan berurutan. */
final class Result
{
    public const YES = 'yes';
    public const NO = 'no';
    public const INFO = 'info';

    public string $status = self::INFO;
    public string $badge = 'Hasil';
    public string $headline = '';
    public string $math = '';

    /** @var list<array{label:string, value:string, note:string, tone:string}> */
    public array $stats = [];

    /** @var list<array{title:string, html:string}> */
    public array $sections = [];

    public function verdict(bool $yes, string $headline, string $math = ''): self
    {
        $this->status = $yes ? self::YES : self::NO;
        $this->badge = $yes ? 'Ya' : 'Tidak';
        $this->headline = $headline;
        $this->math = $math;
        return $this;
    }

    public function info(string $headline, string $math = ''): self
    {
        $this->status = self::INFO;
        $this->badge = 'Hasil';
        $this->headline = $headline;
        $this->math = $math;
        return $this;
    }

    public function stat(string $label, string $value, string $note = '', string $tone = 'plain'): self
    {
        $this->stats[] = ['label' => $label, 'value' => $value, 'note' => $note, 'tone' => $tone];
        return $this;
    }

    public function section(string $title, string $html): self
    {
        $this->sections[] = ['title' => $title, 'html' => $html];
        return $this;
    }
}
