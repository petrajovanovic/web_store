// OMILJENO - srca na listi proizvoda, početnoj i stranici proizvoda.
// Klik na srce šalje formu u pozadini (fetch), bez ponovnog učitavanja stranice:
//  - srce se odmah popuni ili isprazni,
//  - server (model-omiljeno-izmeni.php) upisuje promenu u bazu i vraća JSON,
//  - ako nešto ne uspe, srce se vraća kako je bilo i prikazuje se poruka.
// Bez JavaScript-a forma se šalje obično i stranica se učita ponovo - radi isto.

(function () {
  const forms = document.querySelectorAll('form[data-favorite-form]');
  if (forms.length === 0 || typeof window.fetch !== 'function') {
    return;
  }

  const favoritesUrl = 'index.php?modul=omiljeno';
  let toast = null;
  let toastTimer = null;

  // Mala poruka na dnu ekrana ("Proizvod je dodat u omiljeno. Pogledaj omiljeno").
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
      link.textContent = 'Pogledaj omiljeno';
      toast.append(' ', link);
    }

    toast.classList.add('is-visible');
    clearTimeout(toastTimer);
    toastTimer = setTimeout(() => toast.classList.remove('is-visible'), 3500);
  }

  // Menja izgled svih srca za isti proizvod (isti proizvod može biti na stranici dva puta).
  function setFavorite(itemId, isFavorite) {
    document.querySelectorAll('[data-favorite-item="' + itemId + '"]').forEach((button) => {
      const label = isFavorite ? 'Remove from favorites' : 'Add to favorites';
      button.setAttribute('aria-pressed', String(isFavorite));
      button.title = label;
      button.setAttribute('aria-label', button.dataset.favoriteName ? label + ': ' + button.dataset.favoriteName : label);

      // sledeći klik radi suprotno (button.form - i dugme koje je van forme, preko atributa form="...")
      const actionInput = button.form ? button.form.querySelector('input[name="akcija"]') : null;
      if (actionInput) {
        actionInput.value = isFavorite ? 'ukloni' : 'dodaj';
      }
    });
  }

  forms.forEach((form) => {
    form.addEventListener('submit', async (event) => {
      event.preventDefault();

      // dok čekamo odgovor servera, novi klik na isto srce se ignoriše
      if (form.dataset.busy === '1') {
        return;
      }
      form.dataset.busy = '1';

      const itemId = form.querySelector('input[name="item_id"]').value;
      const adding = form.querySelector('input[name="akcija"]').value === 'dodaj';
      const body = new FormData(form);   // podaci se uzimaju PRE promene izgleda
      setFavorite(itemId, adding);       // srce se menja odmah, bez čekanja

      try {
        const response = await fetch(form.action, {
          method: 'POST',
          body: body,
          headers: { 'X-Requested-With': 'fetch' },
          credentials: 'same-origin',
        });
        const data = await response.json();

        // gost - omiljeno imaju samo prijavljeni korisnici
        if (response.status === 401 && data.login) {
          window.location.href = data.login;
          return;
        }

        if (!response.ok || !data.ok) {
          setFavorite(itemId, !adding);
          showToast(data.message || 'Omiljeno trenutno ne može da se sačuva. Pokušajte ponovo.', false);
          return;
        }

        setFavorite(itemId, data.favorite);
        showToast(data.message, data.favorite);
      } catch (error) {
        setFavorite(itemId, !adding);
        showToast('Omiljeno trenutno ne može da se sačuva. Pokušajte ponovo.', false);
      } finally {
        delete form.dataset.busy;
      }
    });
  });
})();