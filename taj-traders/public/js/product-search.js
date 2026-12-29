(() => {
  const form = document.querySelector('[data-product-search]');
  if (!form) return;
  const input = form.querySelector('input[name="search"]');
  const panel = form.querySelector('[data-search-suggestions]');
  const status = form.querySelector('[data-search-status]');
  let timer;
  let request;
  let version = 0;

  function close() {
    panel.hidden = true;
  }

  function invalidate() {
    version++;
    clearTimeout(timer);
    if (request) request.abort();
    close();
    status.textContent = '';
  }

  function showResults(products, query) {
    panel.replaceChildren();
    if (!products.length) {
      const message = document.createElement('div');
      message.className = 'search-suggestions-message';
      message.textContent = 'No matching products. Try another search.';
      panel.append(message);
    }
    products.forEach((product) => {
      const link = document.createElement('a');
      link.className = 'search-suggestion';
      link.href = product.url;
      const img = document.createElement('img');
      img.src = product.image;
      img.alt = '';
      const info = document.createElement('span');
      info.className = 'search-suggestion-info';
      const name = document.createElement('strong');
      name.textContent = product.name;
      info.append(name);
      if (!product.in_stock) {
        const stock = document.createElement('small');
        stock.textContent = 'Out of stock';
        info.append(stock);
      }
      const price = document.createElement('span');
      price.className = 'search-suggestion-price';
      price.textContent = product.price;
      link.append(img, info, price);
      panel.append(link);
    });
    if (products.length) {
      const all = document.createElement('a');
      const url = new URL(form.action, window.location.href);
      url.searchParams.set('search', query);
      all.href = url.toString();
      all.className = 'search-suggestions-all';
      all.textContent = 'View all search results →';
      panel.append(all);
    }
    panel.hidden = false;
    status.textContent = products.length ? `${products.length} product suggestions available.` : 'No product suggestions found.';
  }

  function schedule() {
    invalidate();
    const query = input.value.trim();
    if (query.length < 2) return;
    const current = version;
    timer = setTimeout(async () => {
      request = new AbortController();
      const url = new URL(form.dataset.suggestionsUrl, window.location.href);
      url.searchParams.set('search', query);
      try {
        const response = await fetch(url, { headers: { 'Accept': 'application/json' }, signal: request.signal });
        if (!response.ok) throw new Error('Search unavailable');
        const result = await response.json();
        if (current === version && form.contains(document.activeElement)) showResults(result.products, query);
      } catch (error) {
        if (error.name !== 'AbortError' && current === version) {
          close();
          status.textContent = 'Suggestions unavailable. Press Enter to search.';
        }
      }
    }, 300);
  }

  input.addEventListener('input', schedule);
  input.addEventListener('focus', schedule);
  form.addEventListener('keydown', (event) => {
    if (event.key === 'Escape') { invalidate(); input.focus(); }
  });
  form.addEventListener('focusout', () => {
    setTimeout(() => { if (!form.contains(document.activeElement)) invalidate(); }, 0);
  });
  document.addEventListener('pointerdown', (event) => { if (!form.contains(event.target)) invalidate(); });
})();
