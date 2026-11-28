// Common JavaScript for admin panel:
// 1st window with message after action (view/admin-flash.php)
// 2nd window "Are you sure?" before deleting the product

// Closing windows by clicking on a darkened area around it (Escape closes it on its own).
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

  // showModal = window in the middle of the screen, and the rest of the page gets darkened and cannot be clicked
  dialog.showModal();

  // after closing, if the form for the product is on the page, the cursor goes to the first box
  dialog.addEventListener('close', () => {
    document.getElementById('product-name')?.focus();
  });

  dialog.querySelector('[data-dialog-close]')?.addEventListener('click', () => dialog.close());
  adminCloseOnBackdrop(dialog);
})();

// 2/ REFERENCE
// Each cant in the table is a small form with data-firm-delete attribute.
// When clicked, instead of sending, we open the window; form is sent only when admin confirms.
(function () {
  const dialog = document.getElementById('confirm-delete');
  const forms = document.querySelectorAll('form[data-confirm-delete]');
  if (!dialog || typeof dialog.showModal !== 'function' || forms.length === 0) {
    return;
  }

  const nameField = dialog.querySelector('[data-confirm-name]');
  const confirmButton = dialog.querySelector('[data-confirm-yes]');
  const cancelButton = dialog.querySelector('[data-confirm-no]');
  let pendingForm = null;   // form to send if admin confirms

  forms.forEach((form) => {
    form.addEventListener('submit', (event) => {
      if (form.dataset.confirmed === '1') {
        return;   // confirmed - form is sent normally
      }
      event.preventDefault();
      pendingForm = form;
      nameField.textContent = form.dataset.name;   // textContent - name is printed as text, not as HTML
      dialog.showModal();
      cancelButton.focus();   // default is marked "Cancel" to avoid accidentally deleting it on Enter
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
