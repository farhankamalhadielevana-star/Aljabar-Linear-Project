<?php

declare(strict_types=1);

require __DIR__ . '/src/bootstrap.php';
require __DIR__ . '/views/layout.php';

use App\Solver\SolverRegistry;

$registry = new SolverRegistry();

page_header('Beranda', 'home');
?>
<main class="wrap home">
  <section class="hero">
    <span class="eyebrow">Aljabar Linear Elementer · Ruang Vektor</span>
    <h1>Selesaikan soal ruang vektor, langkah demi langkah.</h1>
    <p class="lead">Pilih jenis soal, masukkan angka vektor atau matriks, lalu lihat penyelesaian lengkap dengan Operasi Baris Elementer (OBE). Tanpa daftar, tanpa login.</p>
    <div class="actions">
      <a class="btn btn-primary" href="solve.php">Mulai menyelesaikan</a>
      <a class="btn btn-secondary" href="#jenis-soal">Lihat jenis soal</a>
    </div>
  </section>

  <section id="jenis-soal" class="topics">
    <h2>Pilih jenis soal</h2>
    <div class="card-grid">
      <?php foreach ($registry->all() as $i => $solver): ?>
        <a class="card" href="solve.php?type=<?= e($solver->key()) ?>">
          <span class="card-top">
            <span class="chip"><?= sprintf('%02d', $i + 1) ?></span>
            <span class="tag"><?= e($solver->tag()) ?></span>
          </span>
          <span class="card-title"><?= e($solver->title()) ?></span>
          <span class="card-desc"><?= e($solver->summary()) ?></span>
          <span class="card-ex"><?= e($solver->examples()[0]['text']) ?></span>
        </a>
      <?php endforeach; ?>
    </div>
  </section>

  <section id="panduan" class="guide">
    <div>
      <span class="guide-no">1</span>
      <h3>Pilih jenis soal</h3>
      <p>Kombinasi linear, membangun (span), bebas linear, atau basis &amp; dimensi.</p>
    </div>
    <div>
      <span class="guide-no">2</span>
      <h3>Masukkan angka</h3>
      <p>Atur ukuran, lalu isi komponennya. Boleh bilangan bulat, pecahan (1/2), atau desimal (0,5). Sel kosong dianggap 0. Polinom dan matriks diisi sebagai koefisien.</p>
    </div>
    <div>
      <span class="guide-no">3</span>
      <h3>Baca penyelesaian</h3>
      <p>Jawaban akhir plus setiap langkah OBE dalam pecahan eksak, siap dipelajari atau disalin.</p>
    </div>
  </section>
</main>
<?php page_footer();
