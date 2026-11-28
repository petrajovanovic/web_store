// Favorite - hearts on product list, home page and product page.
// A click on the heart sends the form in the background (fatch), without reloading the page:
//  - the heart fills immediately or emptys,
//  - server (model-preferred-change.php) writes a change in base and returns JSON,
//  - if something fails, the heart returns as it was and the message is displayed.
// Without JavaScript form is normally sent and pages are loaded again - do the same.

(function () {
  const forms = document.querySelectorAll('form[data-favorite-form]');
  if (forms.length === 0 || typeof window.fetch !== 'function') {
    return;
  }

  const favoritesUrl = 'index.php?modul=omiljeno';
  let toast = null;
  let toastTimer = null;

  // A small message at the bottom of the screen ("Product is added to your favorite. View favorite").
  function showToast(message, withLink) {
    if (!toast) {
      toast = document.createElement('div');
      toast.className = 'favorite_toast';
      toast.setAttribute('role', 'status');
      toast.setAttribute('aria-live', 'polite');
      document.body.append(toast);
    }

    toast.textContent = message;   // textContent - poruka se ispisuje kao tekst, ne kao HTML
    if (withLink) {
      const link = document.createElement('a');
      link.href = favoritesUrl;
      link.textContent = 'View favorites';
      toast.append(' ', link);
    }

    toast.classList.add('is-visible');
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => toast.classList.remove('is-visible'), 3500);
  }

  // Changes the appearance of all hearts for the same product (the same product may be on page twice).
  function setFavorite(itemId, isFavorite) {
    document.querySelectorAll('[data-favorite-item="' + itemId + '"]').forEach((button) => {
      const label = isFavorite ? 'Remove from favorites' : 'Add to favorites';
      button.setAttribute('aria-pressed', String(isFavorite));
      button.title = label;
      button.setAttribute('aria-label', button.dataset.favoriteName ? label + ': ' + button.dataset.favoriteName : label);

      // the next click works the opposite (button.form - and button that is out of form, over the attribute form="...")
      const actionInput = button.form ? button.form.querySelector('input[name="akcija"]') : null;
      if (actionInput) {
        actionInput.value = isFavorite ? 'ukloni' : 'dodaj';
      }
    });
  }

  forms.forEach((form) => {
    form.addEventListener('submit', async (event) => {
      event.preventDefault();

      // While waiting for a server response, a new click on the same heart is ignored
      if (form.dataset.busy === '1') {
        return;
      }
      form.dataset.busy = '1';

      const itemId = form.querySelector('input[name="item_id"]').value;
      const adding = form.querySelector('input[name="akcija"]').value === 'dodaj';
      const body = new FormData(form);   // The data is taken prior to appearance changes
      setFavorite(itemId, adding);       // The heart changes immediately, without waiting

      try {
        const response = await fetch(form.action, {
          method: 'POST',
          body: body,
          headers: { 'X-Requested-With': 'fetch' },
          credentials: 'same-origin',
        });
        const data = await response.json();

        // Saving favorites requires signing in
        if (response.status === 401 && data.login) {
          window.location.href = data.login;
          return;
        }

        if (!response.ok || !data.ok) {
          setFavorite(itemId, !adding);
          showToast(data.message || 'Favorites could not be updated. Try again.', false);
          return;
        }

        setFavorite(itemId, data.favorite);
        showToast(data.message, data.favorite);
      } catch (error) {
        setFavorite(itemId, !adding);
        showToast('Favorites could not be updated. Try again.', false);
      } finally {
        delete form.dataset.busy;
      }
    });
  });
})();