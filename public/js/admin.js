// Zajednicki JavaScript za admin panel:
// 1. prozor sa porukom posle neke radnje (view/admin-flash.php)
// 2. prozor "Da li ste sigurni?" pre brisanja proizvoda

// Zatvaranje prozora klikom na zatamnjeni deo oko njega (Escape ga zatvara sam od sebe).
// Klik unutar prozora pogadja omotac (.admin_dialog_inner), pa ga ne zatvara.
function adminCloseOnBackdrop(dialog) {
  dialog.addEventListener('click', (event) => {
    if (event.target === dialog) {
      dialog.close();
    }
  });
}

// 1. PORUKA POSLE RADNJE
(function () {
  const dialog = document.getElementById('save-success');
  if (!dialog || typeof dialog.showModal !== 'function') {
    return;
  }

  // showModal = prozor na sredini ekrana, a ostatak stranice se zatamni i ne moze da se klikne
  dialog.showModal();

  // posle zatvaranja, ako je na stranici forma za proizvod, kursor ide u prvo polje
  dialog.addEventListener('close', () => {
    document.getElementById('product-name')?.focus();
  });

  dialog.querySelector('[data-dialog-close]')?.addEventListener('click', () => dialog.close());
  adminCloseOnBackdrop(dialog);
})();

// 2. POTVRDA BRISANJA
// Svaka kanta u tabeli je mala forma sa atributom data-confirm-delete.
// Kad se klikne, umesto slanja otvaramo prozor; forma se salje tek kad admin potvrdi.
(function () {
  const dialog = document.getElementById('confirm-delete');
  const forms = document.querySelectorAll('form[data-confirm-delete]');
  if (!dialog || typeof dialog.showModal !== 'function' || forms.length === 0) {
    return;
  }

  const nameField = dialog.querySelector('[data-confirm-name]');
  const confirmButton = dialog.querySelector('[data-confirm-yes]');
  const cancelButton = dialog.querySelector('[data-confirm-no]');
  let pendingForm = null;   // forma koju treba poslati ako admin potvrdi

  forms.forEach((form) => {
    form.addEventListener('submit', (event) => {
      if (form.dataset.confirmed === '1') {
        return;   // potvrdjeno - forma se salje normalno
      }
      event.preventDefault();
      pendingForm = form;
      nameField.textContent = form.dataset.name;   // textContent - naziv se ispisuje kao tekst, ne kao HTML
      dialog.showModal();
      cancelButton.focus();   // podrazumevano je oznaceno "Otkaži", da se ne obrise slucajno na Enter
    });
  });

  confirmButton.addEventListener('click', () => {
    const form = pendingForm;
    if (!form) {
      return;
    }
    form.dataset.confirmed = '1';
    confirmButton.disabled = true;   // da se ne posalje dva puta
    dialog.close();
    form.submit();
  });

  cancelButton.addEventListener('click', () => dialog.close());
  dialog.addEventListener('close', () => {
    pendingForm = null;
  });
  adminCloseOnBackdrop(dialog);
})();
