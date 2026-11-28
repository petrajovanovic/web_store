// Pretraga u headeru:
// - while the user knocks (from 2 letters), the drop down menu shows products
// - arrows up/down select the product, Enter it opens
// - Enter without a choice (or "Show all results") leads to the filter page
// Escape or click outside the search closes the menu
 
(function () {
  const form = document.querySelector('.header_search_form');
  if (!form) {
    return;
  }
 
  const input = form.querySelector('.header_search');
  const panel = document.getElementById('search-results');
  const MIN_LENGTH = 2;    // from how many letters the search starts
  const DELAY = 250;       // Waits for 250 ms after the last letter, not to send a request for every letter.
 
  let timer = null;
  let controller = null;   // to cancel the previous request if the user continues to type
  let activeIndex = -1;    // which product was selected by arrow
 
  // JSON address: index.php?module=search&q=...
  function searchUrl(query) {
    const url = new URL(form.getAttribute('action'), window.location.href);
    url.searchParams.set('modul', 'pretraga');
    url.searchParams.set('q', query);
    return url;
  }
 
  function getOptions() {
    return Array.from(panel.querySelectorAll('.search_item'));
  }
 
  function openPanel() {
    panel.hidden = false;
    input.setAttribute('aria-expanded', 'true');
  }
 
  function closePanel() {
    panel.hidden = true;
    input.setAttribute('aria-expanded', 'false');
    setActive(-1);
  }
 
  // marks the product selected by arrows
  function setActive(index) {
    const options = getOptions();
    options.forEach((option, i) => {
      const isActive = i === index;
      option.classList.toggle('is-active', isActive);
      option.setAttribute('aria-selected', String(isActive));
    });
    activeIndex = index;
 
    if (index >= 0 && options[index]) {
      input.setAttribute('aria-activedescendant', options[index].id);
      options[index].scrollIntoView({ block: 'nearest' });
    } else {
      input.removeAttribute('aria-activedescendant');
    }
  }
 
  // text with an expanded part matching a search (make without insideHTML - secure)
  function highlight(text, query) {
    const fragment = document.createDocumentFragment();
    const start = text.toLocaleLowerCase('sr').indexOf(query.toLocaleLowerCase('sr'));
 
    if (start === -1) {
      fragment.append(text);
      return fragment;
    }
 
    const mark = document.createElement('mark');
    mark.textContent = text.slice(start, start + query.length);
    fragment.append(text.slice(0, start), mark, text.slice(start + query.length));
    return fragment;
  }
 
  function showMessage(text) {
    const message = document.createElement('p');
    message.className = 'search_message';
    message.textContent = text;
    panel.replaceChildren(message);
    openPanel();
  }
 
  function render(data) {
    if (!data.items.length) {
      showMessage(`No results for "${data.query}"`);
      return;
    }
 
    const list = document.createElement('ul');
    list.className = 'search_list';
    list.setAttribute('role', 'listbox');
 
    data.items.forEach((item, index) => {
      const li = document.createElement('li');
 
      const link = document.createElement('a');
      link.className = 'search_item';
      link.href = item.url;
      link.id = `search-option-${index}`;
      link.setAttribute('role', 'option');
      link.setAttribute('aria-selected', 'false');
 
      const image = document.createElement('img');
      image.className = 'search_item_image';
      image.src = item.image;
      image.alt = '';
      image.loading = 'lazy';
 
      const text = document.createElement('span');
      text.className = 'search_item_text';
 
      const name = document.createElement('span');
      name.className = 'search_item_name';
      name.append(highlight(item.name, data.query));
 
      const category = document.createElement('span');
      category.className = 'search_item_category';
      category.textContent = item.category;
 
      const price = document.createElement('span');
      price.className = 'search_item_price';
      price.textContent = item.price;
 
      text.append(name, category);
      link.append(image, text, price);
      link.addEventListener('mouseenter', () => setActive(index));
      li.append(link);
      list.append(li);
    });
 
    const all = document.createElement('a');
    all.className = 'search_all';
    all.href = data.all_url;
    all.textContent = data.total > data.items.length
      ? `See all results (${data.total})`
      : 'See results with filters';
 
    panel.replaceChildren(list, all);
    activeIndex = -1;
    openPanel();
  }
 
  async function search(query) {
    if (controller) {
      controller.abort();
    }
    controller = new AbortController();
    panel.classList.add('is-loading');
 
    try {
      const response = await fetch(searchUrl(query), {
        signal: controller.signal,
        headers: { Accept: 'application/json' },
      });
      const data = await response.json();
 
      // If the user has changed the text in the meantime, this answer is no longer valid
      if (input.value.trim() !== query) {
        return;
      }
 
      if (!response.ok || data.error) {
        showMessage(data.error || 'The search is currently unavailable.');
        return;
      }
 
      render(data);
    } catch (error) {
      if (error.name !== 'AbortError') {
        showMessage('The search is currently unavailable.');
      }
    } finally {
      panel.classList.remove('is-loading');
    }
  }
 
  // kucanje
  input.addEventListener('input', () => {
    clearTimeout(timer);
    const query = input.value.trim().replace(/\s+/g, ' ');
 
    if (query.length < MIN_LENGTH) {
      if (controller) {
        controller.abort();
      }
      closePanel();
      return;
    }
 
    timer = setTimeout(() => search(query), DELAY);
  });
 
  // When returned to the field, re-show last results
  input.addEventListener('focus', () => {
    if (input.value.trim().length >= MIN_LENGTH && panel.childElementCount > 0) {
      openPanel();
    }
  });
 
  // tastatura
  input.addEventListener('keydown', (event) => {
    const options = getOptions();
 
    if (event.key === 'ArrowDown' && options.length) {
      event.preventDefault();
      openPanel();
      setActive(activeIndex < options.length - 1 ? activeIndex + 1 : 0);
    } else if (event.key === 'ArrowUp' && options.length) {
      event.preventDefault();
      setActive(activeIndex > 0 ? activeIndex - 1 : options.length - 1);
    } else if (event.key === 'Enter' && !panel.hidden && activeIndex >= 0 && options[activeIndex]) {
      event.preventDefault();
      window.location.href = options[activeIndex].href;
    } else if (event.key === 'Escape') {
      closePanel();
    }
  });
 
  // prazna pretraga se ne salje
  form.addEventListener('submit', (event) => {
    if (input.value.trim() === '') {
      event.preventDefault();
      input.focus();
    }
  });
 
  // klik van pretrage zatvara meni
  document.addEventListener('click', (event) => {
    if (!form.contains(event.target)) {
      closePanel();
    }
  });
})();