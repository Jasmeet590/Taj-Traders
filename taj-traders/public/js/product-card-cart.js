(() => {
  const cards = Array.from(document.querySelectorAll('.card-cart'));
  if (!cards.length) return;
  const csrf = document.querySelector('meta[name="csrf-token"]')?.content;
  let busy = false;

  function render(card, quantity) {
    card.dataset.quantity = String(quantity);
    card.querySelector('.card-cart-add').hidden = quantity > 0;
    card.querySelector('.card-cart-controls').hidden = quantity === 0;
    card.querySelector('.card-cart-quantity').textContent = String(quantity);
    card.querySelector('.card-cart-plus').disabled = busy || quantity >= Number(card.dataset.max);
    card.querySelector('.card-cart-minus').disabled = busy;
    card.querySelector('.card-cart-add button').disabled = busy;
  }

  function setBusy(value) {
    busy = value;
    cards.forEach((card) => render(card, Number(card.dataset.quantity)));
  }

  function updateBadge(count) {
    document.querySelectorAll('[data-cart-count]').forEach((badge) => {
      badge.textContent = String(count);
      badge.hidden = count === 0;
    });
    document.querySelectorAll('[data-cart-link]').forEach((link) => link.setAttribute('aria-label', `Cart, ${count} items`));
  }

  async function change(card, action) {
    if (busy || !csrf) return;
    const current = Number(card.dataset.quantity);
    const maximum = Number(card.dataset.max);
    if (action === 'plus' && current >= maximum) return;
    const remove = action === 'minus' && current <= 1;
    const adding = action === 'add';
    const url = adding ? card.dataset.addUrl : (remove ? card.dataset.removeUrl : card.dataset.updateUrl);
    const payload = new FormData();
    if (!adding) payload.append('_method', remove ? 'DELETE' : 'PATCH');
    if (!remove) payload.append('quantity', String(adding ? 1 : current + (action === 'plus' ? 1 : -1)));
    const status = card.querySelector('.card-cart-status');
    status.textContent = '';
    setBusy(true);
    try {
      const response = await fetch(url, { method: 'POST', headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf }, body: payload });
      const result = await response.json();
      if (!response.ok) throw new Error(result.message || 'Could not update your cart.');
      cards.filter((other) => other.dataset.productId === card.dataset.productId).forEach((other) => render(other, Number(result.quantity)));
      updateBadge(Number(result.cartCount));
      status.textContent = result.message || '';
    } catch (error) {
      status.textContent = error.message || 'Could not update your cart. Please try again.';
    } finally {
      setBusy(false);
    }
  }

  cards.forEach((card) => {
    card.querySelector('.card-cart-add').addEventListener('submit', (event) => { event.preventDefault(); change(card, 'add'); });
    card.querySelector('.card-cart-plus').addEventListener('click', () => change(card, 'plus'));
    card.querySelector('.card-cart-minus').addEventListener('click', () => change(card, 'minus'));
  });
})();
