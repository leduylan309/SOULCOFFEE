// Shop listing: live search + quick-add variant picker (SoT Shop.dc.html).
import { $$ } from '../core/dom.js';
import { openVariantPicker } from '../components/variant-picker.js';

export default function collection() {
  const input = document.getElementById('shop-q');
  const countEl = document.querySelector('.s-shop-toolbar__count');
  const cards = () => $$('[data-shop-card]');

  const applySearch = () => {
    const q = (input?.value || '').trim().toLowerCase();
    let n = 0;
    cards().forEach((card) => {
      const name = (card.dataset.name || '').toLowerCase();
      const show = !q || name.includes(q);
      card.closest('li').hidden = !show;
      if (show) n += 1;
    });
    if (countEl) countEl.textContent = `${n} sản phẩm`;
  };

  if (input) {
    input.addEventListener('input', applySearch);
  }

  document.addEventListener('click', (e) => {
    const btn = e.target.closest('[data-shop-quick]');
    if (!btn) return;
    e.preventDefault();
    let product;
    try {
      product = JSON.parse(btn.getAttribute('data-product') || '{}');
    } catch {
      return;
    }
    const href = btn.closest('.s-shop-card')?.querySelector('.s-shop-card__title a')?.href;
    openVariantPicker(product, href);
  });
}
