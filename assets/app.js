// Ukuran / ruang vektor berubah → form dikirim ulang agar tabel isian menyesuaikan.
(function () {
  const resizeBtn = document.getElementById('resize-btn');
  if (resizeBtn) {
    resizeBtn.hidden = true;
    document.querySelectorAll('[data-resize]').forEach(function (el) {
      el.addEventListener('change', function () {
        resizeBtn.click();
      });
    });
  }

  // Salin penyelesaian sebagai teks biasa.
  document.querySelectorAll('[data-copy]').forEach(function (btn) {
    btn.addEventListener('click', function () {
      const target = document.querySelector(btn.getAttribute('data-copy'));
      if (!target || !navigator.clipboard) return;
      const clone = target.cloneNode(true);
      clone.querySelectorAll('button').forEach(function (b) { b.remove(); });
      clone.querySelectorAll('.mat').forEach(function (m) {
        const cols = parseInt(m.style.gridTemplateColumns.replace(/\D+/g, ' ').trim().split(' ')[0], 10) || 1;
        const cells = Array.from(m.children).map(function (c) { return c.innerText; });
        const rows = [];
        for (let i = 0; i < cells.length; i += cols) rows.push('[ ' + cells.slice(i, i + cols).join('  ') + ' ]');
        m.replaceWith(document.createTextNode('\n' + rows.join('\n') + '\n'));
      });
      document.body.appendChild(clone);
      clone.style.position = 'absolute';
      clone.style.left = '-9999px';
      const text = clone.innerText;
      clone.remove();
      navigator.clipboard.writeText(text).then(function () {
        const old = btn.textContent;
        btn.textContent = 'Tersalin';
        setTimeout(function () { btn.textContent = old; }, 1600);
      });
    });
  });
})();
