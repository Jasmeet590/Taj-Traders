(() => {
  const cards = Array.from(document.querySelectorAll('.card-cart'));
  if (!cards.length) return;
  const csrf = document.querySelector('meta[name="csrf-token"]')?.content;
  const pending = new Set();
  let queue = Promise.resolve();

  function render(card, quantity) {
    card.dataset.quantity = String(quantity);
    card.querySelector('.card-cart-add').hidden = quantity > 0;
    card.querySelector('.card-cart-controls').hidden = quantity === 0;
    card.querySelector('.card-cart-quantity').textContent = String(quantity);
    const busy = pending.has(card.dataset.productId);
    card.querySelector('.card-cart-plus').disabled = busy || quantity >= Number(card.dataset.max);
    card.querySelector('.card-cart-minus').disabled = busy;
    card.querySelector('.card-cart-add button').disabled = busy;
  }

  function updateBadge(count) {
    document.querySelectorAll('[data-cart-count]').forEach((badge) => {
      badge.textContent = String(count);
      badge.hidden = count === 0;
    });
    document.querySelectorAll('[data-cart-link]').forEach((link) => link.setAttribute('aria-label', `Cart, ${count} items`));
    const bar = document.querySelector('[data-mobile-cart-bar]');
    if (bar) {
      bar.hidden = count === 0;
      bar.querySelector('[data-mobile-cart-count]').textContent = `${count} ${count === 1 ? 'item' : 'items'}`;
      document.body.classList.toggle('has-mobile-cart-bar', count > 0);
    }
  }

  function change(card, action) {
    const productId = card.dataset.productId;
    if (pending.has(productId) || !csrf) return;
    const current = Number(card.dataset.quantity);
    const maximum = Number(card.dataset.max);
    if (action === 'plus' && current >= maximum) return;
    const remove = action === 'minus' && current <= 1;
    const adding = action === 'add';
    const url = adding ? card.dataset.addUrl : (remove ? card.dataset.removeUrl : card.dataset.updateUrl);
    const payload = new FormData();
    if (!adding) payload.append('_method', remove ? 'DELETE' : 'PATCH');
    const next = remove ? 0 : (adding ? 1 : current + (action === 'plus' ? 1 : -1));
    if (!remove) payload.append('quantity', String(next));
    const status = card.querySelector('.card-cart-status');
    const matching = cards.filter((other) => other.dataset.productId === productId);
    pending.add(productId);
    matching.forEach((other) => render(other, next));
    status.classList.remove('text-danger');
    status.classList.add('text-secondary');
    status.textContent = '';
    // Keep requests in order so guest-cart cookie changes cannot overwrite each other.
    queue = queue.then(async () => {
      try {
        const response = await fetch(url, { method: 'POST', headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf }, body: payload });
        const result = await response.json();
        if (!response.ok) throw new Error(result.message || 'Could not update your cart.');
        matching.forEach((other) => render(other, Number(result.quantity)));
        updateBadge(Number(result.cartCount));
        status.textContent = result.message || '';
      } catch (error) {
        matching.forEach((other) => render(other, current));
        status.classList.remove('text-secondary');
        status.classList.add('text-danger');
        status.textContent = error.message || 'Could not update your cart. Please try again.';
      } finally {
        pending.delete(productId);
        matching.forEach((other) => render(other, Number(other.dataset.quantity)));
      }
    });
  }

  cards.forEach((card) => {
    card.querySelector('.card-cart-add').addEventListener('submit', (event) => { event.preventDefault(); change(card, 'add'); });
    card.querySelector('.card-cart-plus').addEventListener('click', () => change(card, 'plus'));
    card.querySelector('.card-cart-minus').addEventListener('click', () => change(card, 'minus'));
  });
})();
