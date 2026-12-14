/**
 * Product Commerce — add/remove PDP specs rows (classic metabox).
 */
(function () {
  const root = document.getElementById('soul-specs-editor');
  if (!root) return;

  const body = root.querySelector('[data-soul-specs-body]');
  const tpl = document.getElementById('soul-spec-row-tpl');
  if (!body || !tpl) return;

  function reindex() {
    const rows = body.querySelectorAll('[data-soul-spec-row]');
    rows.forEach((row, si) => {
      row.querySelectorAll('input[name^="soul_specs"]').forEach((input) => {
        const name = input.getAttribute('name') || '';
        input.setAttribute(
          'name',
          name
            .replace(/soul_specs\[\d+\]/, 'soul_specs[' + si + ']')
            .replace(/soul_specs\[9999\]/, 'soul_specs[' + si + ']')
        );
      });
    });
  }

  function cloneRow() {
    const tr = tpl.content.querySelector('[data-soul-spec-row]');
    if (!tr) return null;
    const row = tr.cloneNode(true);
    row.querySelectorAll('input').forEach((input) => {
      input.value = '';
    });
    return row;
  }

  root.addEventListener('click', (e) => {
    const t = e.target;
    if (!(t instanceof Element)) return;

    if (t.closest('[data-soul-add-spec]')) {
      e.preventDefault();
      const row = cloneRow();
      if (row) {
        body.appendChild(row);
        reindex();
      }
      return;
    }

    const rem = t.closest('[data-soul-remove-spec]');
    if (rem) {
      e.preventDefault();
      const row = rem.closest('[data-soul-spec-row]');
      if (!row) return;
      const all = body.querySelectorAll('[data-soul-spec-row]');
      if (all.length <= 1) {
        row.querySelectorAll('input').forEach((input) => {
          input.value = '';
        });
      } else {
        row.remove();
      }
      reindex();
    }
  });
})();
