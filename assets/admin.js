/* SMARTini Bedienhilfen – settings page: live contrast check of both colours against white. */
(() => {
  'use strict';
  const text = (window.smrtBhAdmin && window.smrtBhAdmin.current) || '%s';

  const ratioOnWhite = (hex) => {
    const m = /^#?([0-9a-f]{6})$/i.exec(hex);
    if (!m) { return 1; }
    const lum = [0, 2, 4].reduce((sum, pos, i) => {
      const c = parseInt(m[1].substr(pos, 2), 16) / 255;
      const lin = c <= 0.04045 ? c / 12.92 : ((c + 0.055) / 1.055) ** 2.4;
      return sum + lin * [0.2126, 0.7152, 0.0722][i];
    }, 0);
    return 1.05 / (lum + 0.05);
  };

  document.querySelectorAll('input[data-smrt-bh-contrast]').forEach((input) => {
    const cell = input.closest('td');
    const warning = cell && cell.querySelector('.smrt-bh-contrast-warning');
    if (!warning) { return; }
    const min = parseFloat(input.dataset.smrtBhContrast);
    const update = () => {
      const ratio = ratioOnWhite(input.value);
      warning.hidden = ratio >= min;
      const out = warning.querySelector('.smrt-bh-ratio');
      if (out) { out.textContent = text.replace('%s', ratio.toFixed(1).replace('.', ',') + ':1'); }
    };
    input.addEventListener('input', update);
    update();
  });
})();
