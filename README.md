# VektorSolver

Aplikasi web PHP untuk menyelesaikan soal ruang vektor (Aljabar Linear Elementer)
langkah demi langkah dengan OBE. Semua perhitungan memakai pecahan eksak.

## Menjalankan

Butuh PHP 8.1+ (tanpa database, tanpa Composer).

```bash
php -S localhost:8000
```

Lalu buka http://localhost:8000. Bisa juga dengan menyalin folder ini ke `C:\laragon\www`.

## Jenis soal

Semua soal bisa dikerjakan di ℝⁿ, Pₙ (polinom), dan Mₘₓₙ (matriks).

| No | Soal |
|----|------|
| 1 | Kombinasi linear |
| 2 | Membangun (span), lengkap dengan syarat jika tidak membangun |
| 3 | Bebas / bergantung linear |
| 4 | Basis & dimensi (plus determinan bila persegi) |

Polinom dan matriks dimasukkan sebagai koefisien/entri, lalu dihitung sebagai
vektor koordinat terhadap basis standar.

## Struktur

```
index.php                 Beranda (daftar jenis soal)
solve.php                 Halaman penyelesai (form + hasil)
views/layout.php          Header dan footer
assets/                   CSS dan JS kecil (auto-resize tabel, salin hasil)
src/
  Math/Fraction.php       Bilangan rasional eksak
  Math/Matrix.php         Matriks, RREF dengan pencatatan langkah OBE, determinan
  Math/RrefResult.php     Hasil RREF: kolom utama, rank, basis ruang nol
  Math/LinearSystem.php   SPL [A | b]: konsistensi, solusi umum/khusus
  Space/VectorSpace.php   ℝⁿ / Pₙ / Mₘₓₙ: dimensi, label, format tampilan
  Solver/Solver.php       Kelas abstrak jenis soal
  Solver/*Solver.php      Satu kelas per jenis soal
  Solver/SolverRegistry.php
  Http/FormInput.php      Membaca dan memvalidasi isian form
```

Menambah jenis soal baru: buat kelas turunan `Solver`, lalu daftarkan di `SolverRegistry`.
