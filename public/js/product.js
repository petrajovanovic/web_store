// Stranica jednog proizvoda:
// - poruka o stanju kad se izabere velicina ("Još samo 2 komada...")
// - dugmici - i + za kolicinu (ne vise od broja komada na stanju)
// - provera da je velicina izabrana pre dodavanja u korpu
// (srce - omiljeno - radi public/js/favorites.js)
 
(function () {
  const form = document.getElementById('add-to-cart');
  if (!form) {
    return;
  }
 
  const sizeInputs = form.querySelectorAll('input[name="item_size_id"]');
  const stockNote = document.getElementById('stock-note');
  const quantityInput = document.getElementById('quantity');
  const formError = document.getElementById('form-error');
  const LOW_STOCK = 3; // od koliko komada pisemo "Još samo..."
 
  function getSelectedSize() {
    return form.querySelector('input[name="item_size_id"]:checked');
  }
 
  function getMaxQuantity() {
    const selected = getSelectedSize();
    // dok velicina nije izabrana, ogranicenje je 10 komada
    return selected ? Math.min(Number(selected.dataset.stock), 10) : 10;
  }
 
  function setQuantity(value) {
    const max = getMaxQuantity();
    const safeValue = Math.min(Math.max(Number(value) || 1, 1), max);
    quantityInput.value = safeValue;
    quantityInput.max = max;
  }
 
  function showError(message) {
    formError.textContent = message;
    formError.hidden = false;
  }
 
  function hideError() {
    formError.hidden = true;
    formError.textContent = '';
  }
 
  // izbor velicine
  sizeInputs.forEach((input) => {
    input.addEventListener('change', () => {
      const stock = Number(input.dataset.stock);
      const size = input.dataset.size;
 
      if (stock <= LOW_STOCK) {
        const word = stock === 1 ? 'komad' : 'komada';
        stockNote.textContent = `Još samo ${stock} ${word} u veličini ${size}!`;
        stockNote.classList.add('is-low');
      } else {
        stockNote.textContent = `Veličina ${size} je na stanju.`;
        stockNote.classList.remove('is-low');
      }
 
      setQuantity(quantityInput.value); // ako je kolicina veca od stanja, smanji je
      hideError();
    });
  });
 
  // dugmici - i +
  form.querySelectorAll('.qty_btn').forEach((button) => {
    button.addEventListener('click', () => {
      setQuantity(Number(quantityInput.value) + Number(button.dataset.step));
    });
  });
 
  // ako korisnik sam upise broj
  quantityInput.addEventListener('change', () => setQuantity(quantityInput.value));
 
  // pre slanja u korpu mora biti izabrana velicina
  form.addEventListener('submit', (event) => {
        // Gost dobija link za prijavu.
    if (form.dataset.loggedIn !== '1') {
      event.preventDefault();

      const loginLink = document.createElement('a');
      loginLink.href = form.dataset.loginUrl;
      loginLink.textContent = 'Prijavite se';

      formError.replaceChildren(loginLink);
      formError.hidden = false;
      return;
    }
    if (!getSelectedSize()) {
      event.preventDefault();
      showError('Izaberite veličinu.');
      const firstAvailable = form.querySelector('input[name="item_size_id"]:not(:disabled)');
      if (firstAvailable) {
        firstAvailable.focus();
      }
    }
  });
 
})();