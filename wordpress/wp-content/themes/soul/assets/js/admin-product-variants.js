/**
 * Product Commerce — add/remove variant groups & values (classic metabox).
 */
(function () {
  const root = document.getElementById('soul-variants-editor');
  if (!root) return;

  const groupsEl = root.querySelector('[data-soul-variant-groups]');
  const groupTpl = document.getElementById('soul-variant-group-tpl');
  const valueTpl = document.getElementById('soul-variant-value-tpl');
  if (!groupsEl || !groupTpl || !valueTpl) return;

  function reindex() {
    const groups = groupsEl.querySelectorAll('[data-soul-variant-group]');
    groups.forEach((group, gi) => {
      group.dataset.index = String(gi);
      const num = group.querySelector('[data-soul-group-num]');
      if (num) num.textContent = String(gi + 1);

      group.querySelectorAll('input[name^="soul_variant_groups"]').forEach((input) => {
        const name = input.getAttribute('name') || '';
        input.setAttribute(
          'name',
          name
            .replace(/soul_variant_groups\[\d+]/, 'soul_variant_groups[' + gi + ']')
            .replace(/soul_variant_groups\[9999\]/, 'soul_variant_groups[' + gi + ']')
        );
      });

      const rows = group.querySelectorAll('[data-soul-variant-value]');
      rows.forEach((row, vi) => {
        row.querySelectorAll('input[name*="[values]"]').forEach((input) => {
          const name = input.getAttribute('name') || '';
          input.setAttribute(
            'name',
            name.replace(/\[values\]\[\d+\]/, '[values][' + vi + ']').replace(/\[values\]\[9999\]/, '[values][' + vi + ']')
          );
        });
      });
    });
  }

  function cloneGroup() {
    const node = groupTpl.content.firstElementChild.cloneNode(true);
    node.querySelectorAll('input').forEach((input) => {
      if (input.type === 'number') {
        input.value = input.name.includes('[mult]') ? '1' : '';
      } else {
        input.value = '';
      }
    });
    return node;
  }

  function cloneValueRow() {
    const tr = valueTpl.content.querySelector('[data-soul-variant-value]');
    if (!tr) return null;
    const row = tr.cloneNode(true);
    row.querySelectorAll('input').forEach((input) => {
      if (input.type === 'number') {
        input.value = '1';
      } else {
        input.value = '';
      }
    });
    return row;
  }

  root.addEventListener('click', (e) => {
    const t = e.target;
    if (!(t instanceof Element)) return;

    if (t.closest('[data-soul-add-group]')) {
      e.preventDefault();
      groupsEl.appendChild(cloneGroup());
      reindex();
      return;
    }

    const addVal = t.closest('[data-soul-add-value]');
    if (addVal) {
      e.preventDefault();
      const group = addVal.closest('[data-soul-variant-group]');
      const body = group?.querySelector('[data-soul-values-body]');
      const row = cloneValueRow();
      if (body && row) {
        body.appendChild(row);
        reindex();
      }
      return;
    }

    const remVal = t.closest('[data-soul-remove-value]');
    if (remVal) {
      e.preventDefault();
      const row = remVal.closest('[data-soul-variant-value]');
      const body = row?.parentElement;
      if (row && body) {
        if (body.querySelectorAll('[data-soul-variant-value]').length <= 1) {
          row.querySelectorAll('input').forEach((input) => {
            if (input.type === 'number') input.value = '1';
            else input.value = '';
          });
        } else {
          row.remove();
        }
        reindex();
      }
      return;
    }

    const remGroup = t.closest('[data-soul-remove-group]');
    if (remGroup) {
      e.preventDefault();
      const group = remGroup.closest('[data-soul-variant-group]');
      if (!group) return;
      const all = groupsEl.querySelectorAll('[data-soul-variant-group]');
      if (all.length <= 1) {
        group.querySelectorAll('input').forEach((input) => {
          if (input.type === 'number') input.value = '1';
          else input.value = '';
        });
      } else {
        group.remove();
      }
      reindex();
    }
  });
})();
