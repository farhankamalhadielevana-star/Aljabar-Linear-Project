<?php

declare(strict_types=1);

function page_header(string $title, string $active): void
{
    $nav = [
        'home' => ['Beranda', 'index.php'],
        'solve' => ['Penyelesai', 'solve.php'],
        'guide' => ['Panduan', 'index.php#panduan'],
    ];
    ?>
<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?> · VektorSolver</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600&family=Space+Grotesk:wght@500;600;700&family=JetBrains+Mono:wght@400;500&display=swap">
<link rel="stylesheet" href="assets/style.css">
</head>
<body>
<header class="topbar">
  <div class="wrap topbar-inner">
    <a class="brand" href="index.php"><span class="brand-mark" aria-hidden="true">[v]</span><span>VektorSolver</span></a>
    <nav aria-label="Navigasi utama" class="nav">
      <?php foreach ($nav as $key => [$label, $href]): ?>
        <a href="<?= e($href) ?>"<?= $key === $active ? ' class="active" aria-current="page"' : '' ?>><?= e($label) ?></a>
      <?php endforeach; ?>
    </nav>
  </div>
</header>
    <?php
}

function page_footer(): void
{
    ?>
<footer class="footer"><div class="wrap">VektorSolver · Proyek Aljabar Linear · Perhitungan memakai pecahan eksak</div></footer>
<script src="assets/app.js"></script>
</body>
</html>
    <?php
}
