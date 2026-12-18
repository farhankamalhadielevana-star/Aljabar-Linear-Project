<?php

declare(strict_types=1);

require __DIR__ . '/src/bootstrap.php';
require __DIR__ . '/views/layout.php';

use App\Http\FormInput;
use App\Solver\SolverRegistry;
use App\Space\VectorSpace;

$registry = new SolverRegistry();
$solver = $registry->get((string) ($_GET['type'] ?? ''));
$form = FormInput::fromQuery($_GET, $solver);

$result = null;
$fatal = null;
if ($form->solve) {
    $problem = $form->toProblem();
    if ($problem !== null) {
        try {
            $result = $solver->solve($problem);
        } catch (Throwable) {
            // Biasanya bilangan bulat meluap karena pecahan menjadi terlalu besar.
            $fatal = 'Perhitungan gagal karena angkanya menjadi terlalu besar untuk dihitung secara eksak. Coba gunakan angka yang lebih kecil.';
        }
    }
}

$space = $form->spaceObject();
$link = static fn (array $params) => 'solve.php?' . http_build_query($params);

page_header($solver->title(), 'solve');
?>
<div class="wrap solve-layout">
  <aside class="sidebar" aria-label="Jenis soal">
    <span class="sidebar-title">Jenis soal</span>
    <?php foreach ($registry->all() as $i => $s): ?>
      <a href="solve.php?type=<?= e($s->key()) ?>"<?= $s === $solver ? ' class="active" aria-current="page"' : '' ?>>
        <span class="mono"><?= sprintf('%02d', $i + 1) ?></span><?= e($s->title()) ?>
      </a>
    <?php endforeach; ?>
  </aside>

  <main class="solve-main">
    <div class="page-head">
      <h1><?= e($solver->title()) ?></h1>
      <p><?= e($solver->summary()) ?></p>
    </div>

    <form class="panel" method="get" action="solve.php" id="solver-form">
      <input type="hidden" name="type" value="<?= e($solver->key()) ?>">
      <div class="panel-head">
        <h2>Masukan</h2>
        <div class="examples">
          <span class="muted">Contoh soal:</span>
          <?php foreach ($solver->examples() as $i => $ex): ?>
            <a class="pill" href="<?= e($link(['type' => $solver->key(), 'ex' => $i])) ?>"><?= e($ex['label']) ?></a>
          <?php endforeach; ?>
        </div>
      </div>

      <div class="controls">
          <fieldset class="segmented">
            <legend>Ruang vektor</legend>
            <div class="segmented-row">
              <?php foreach ([VectorSpace::R => 'ℝⁿ vektor', VectorSpace::P => 'Pₙ polinom', VectorSpace::M => 'Mₘₓₙ matriks'] as $val => $label): ?>
                <label><input type="radio" name="space" value="<?= $val ?>" data-resize<?= $form->space === $val ? ' checked' : '' ?>><span><?= e($label) ?></span></label>
              <?php endforeach; ?>
            </div>
          </fieldset>

          <?php if ($form->space === VectorSpace::R): ?>
            <label class="field">Dimensi n <input class="num" type="number" name="n" min="1" max="<?= FormInput::MAX ?>" value="<?= $form->n ?>" data-resize></label>
          <?php elseif ($form->space === VectorSpace::P): ?>
            <label class="field">Derajat maksimum n <input class="num" type="number" name="deg" min="0" max="<?= FormInput::MAX - 1 ?>" value="<?= $form->deg ?>" data-resize></label>
          <?php else: ?>
            <label class="field">Baris <input class="num" type="number" name="mr" min="1" max="3" value="<?= $form->mr ?>" data-resize></label>
            <label class="field">Kolom <input class="num" type="number" name="mc" min="1" max="3" value="<?= $form->mc ?>" data-resize></label>
          <?php endif; ?>
          <label class="field"><?= e($solver->vectorCountLabel()) ?> <input class="num" type="number" name="k" min="1" max="<?= FormInput::MAX ?>" value="<?= $form->k ?>" data-resize></label>
          <?php foreach (['n', 'deg', 'mr', 'mc'] as $hidden): ?>
            <?php if (!in_array($hidden, match ($form->space) { VectorSpace::R => ['n'], VectorSpace::P => ['deg'], default => ['mr', 'mc'] }, true)): ?>
              <input type="hidden" name="<?= $hidden ?>" value="<?= $form->$hidden ?>">
            <?php endif; ?>
          <?php endforeach; ?>
      </div>

      <div class="grid-scroll">
          <table class="grid">
            <thead>
              <tr>
                <th></th>
                <?php for ($j = 0; $j < $form->k; $j++): ?><th scope="col"><?= $space->symbol() ?><sub><?= $j + 1 ?></sub></th><?php endfor; ?>
                <?php if ($solver->usesTarget()): ?><th scope="col" class="target"><?= $space->targetSymbol() ?> <span class="muted">(target)</span></th><?php endif; ?>
              </tr>
            </thead>
            <tbody>
              <?php for ($i = 0; $i < $space->dim(); $i++): ?>
                <tr>
                  <th scope="row"><?= $space->componentLabel($i) ?></th>
                  <?php for ($j = 0; $j < $form->k; $j++): ?>
                    <td><input class="num" name="v[<?= $j ?>][<?= $i ?>]" value="<?= e($form->v[$j][$i]) ?>" placeholder="0" inputmode="decimal" aria-label="<?= e($space->symbol() . ($j + 1) . ', ' . $space->componentLabelText($i)) ?>"></td>
                  <?php endfor; ?>
                  <?php if ($solver->usesTarget()): ?>
                    <td class="target"><input class="num" name="w[<?= $i ?>]" value="<?= e($form->w[$i]) ?>" placeholder="0" inputmode="decimal" aria-label="<?= e($space->targetSymbol() . ', ' . $space->componentLabelText($i)) ?>"></td>
                  <?php endif; ?>
                </tr>
              <?php endfor; ?>
            </tbody>
          </table>
          <p class="hint">Setiap kolom adalah satu <?= $space->type === VectorSpace::P ? 'polinom (isi koefisiennya)' : ($space->type === VectorSpace::M ? 'matriks (isi entrinya baris demi baris)' : 'vektor') ?>. Sel kosong dianggap 0.</p>
      </div>

      <?php if ($form->errors !== []): ?>
        <div class="alert" role="alert">
          <strong>Ada isian yang belum valid:</strong>
          <ul><?php foreach ($form->errors as $err): ?><li><?= $err ?></li><?php endforeach; ?></ul>
        </div>
      <?php endif; ?>

      <div class="actions">
        <button class="btn btn-primary" type="submit" name="action" value="solve">Selesaikan</button>
        <button class="btn btn-secondary js-hide" type="submit" name="action" value="resize" id="resize-btn">Terapkan ukuran</button>
        <a class="btn btn-ghost" href="<?= e($link($form->sizeParams() + ['clear' => 1])) ?>">Kosongkan</a>
      </div>
    </form>

    <?php if ($fatal !== null): ?>
      <div class="alert" role="alert"><?= e($fatal) ?></div>
    <?php endif; ?>

    <?php if ($result !== null): ?>
      <section class="panel result" aria-labelledby="hasil-h" id="hasil">
        <div class="panel-head">
          <h2 id="hasil-h">Hasil</h2>
          <button class="btn btn-secondary btn-sm" type="button" data-copy="#hasil">Salin penyelesaian</button>
        </div>

        <div class="verdict verdict-<?= $result->status ?>">
          <span class="badge"><?= e($result->badge) ?></span>
          <div>
            <div class="verdict-text"><?= $result->headline ?></div>
            <?php if ($result->math !== ''): ?><div class="verdict-math"><?= $result->math ?></div><?php endif; ?>
          </div>
        </div>

        <?php if ($result->stats !== []): ?>
          <div class="stats">
            <?php foreach ($result->stats as $st): ?>
              <div class="stat stat-<?= e($st['tone']) ?>">
                <span class="stat-label"><?= $st['label'] ?></span>
                <span class="stat-value"><?= $st['value'] ?></span>
                <?php if ($st['note'] !== ''): ?><span class="stat-note"><?= $st['note'] ?></span><?php endif; ?>
              </div>
            <?php endforeach; ?>
          </div>
        <?php endif; ?>

        <ol class="sections">
          <?php foreach ($result->sections as $n => $sec): ?>
            <li>
              <span class="sec-no" aria-hidden="true"><?= $n + 1 ?></span>
              <div class="sec-body">
                <h3><?= $sec['title'] ?></h3>
                <?= $sec['html'] ?>
              </div>
            </li>
          <?php endforeach; ?>
        </ol>
      </section>
    <?php endif; ?>
  </main>
</div>
<?php page_footer();
