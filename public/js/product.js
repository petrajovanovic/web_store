// Page of one product:
// - a message about the state when the size is selected ("Just two more pieces ...")
// - buttons -i + for the amount (not more than the number of pieces in a state)
// - checking that the size is selected before adding to the basket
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
  const LOW_STOCK = 3; // How many pieces do we write "Just..."
 
  function getSelectedSize() {
    return form.querySelector('input[name="item_size_id"]:checked');
  }
 
  function getMaxQuantity() {
    const selected = getSelectedSize();
    // Until size is selected, limit is 10 pieces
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
        const word = stock === 1 ? 'item' : 'items';
        stockNote.textContent = `Only ${stock} ${word} left in size ${size}!`;
        stockNote.classList.add('is-low');
      } else {
        stockNote.textContent = `Size ${size} is in stock.`;
        stockNote.classList.remove('is-low');
      }
 
      setQuantity(quantityInput.value); // If the quantity is greater than the state, reduce it
      hideError();
    });
  });
 
  // dugmici - i +
  form.querySelectorAll('.qty_btn').forEach((button) => {
    button.addEventListener('click', () => {
      setQuantity(Number(quantityInput.value) + Number(button.dataset.step));
    });
  });
 
  // if the user has written a number
  quantityInput.addEventListener('change', () => setQuantity(quantityInput.value));
 
  // A size is required before adding to the cart
  form.addEventListener('submit', (event) => {
        // The guest gets a link to the application.
    if (form.dataset.loggedIn !== '1') {
      event.preventDefault();

      const loginLink = document.createElement('a');
      loginLink.href = form.dataset.loginUrl;
      loginLink.textContent = 'Sign in';

      formError.replaceChildren(loginLink);
      formError.hidden = false;
      return;
    }
    if (!getSelectedSize()) {
      event.preventDefault();
      showError('Choose a size.');
      const firstAvailable = form.querySelector('input[name="item_size_id"]:not(:disabled)');
      if (firstAvailable) {
        firstAvailable.focus();
      }
    }
  });
 
})();