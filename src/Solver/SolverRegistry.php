<?php

declare(strict_types=1);

namespace App\Solver;

/** Daftar semua jenis soal yang tersedia, sesuai urutan tampil. */
final class SolverRegistry
{
    /** @var array<string, Solver> */
    private array $solvers = [];

    public function __construct()
    {
        foreach ([
            new KombinasiLinearSolver(),
            new MembangunSolver(),
            new BebasLinearSolver(),
            new BasisSolver(),
        ] as $solver) {
            $this->solvers[$solver->key()] = $solver;
        }
    }

    /** @return list<Solver> */
    public function all(): array
    {
        return array_values($this->solvers);
    }

    public function get(string $key): Solver
    {
        return $this->solvers[$key] ?? $this->all()[0];
    }
}
