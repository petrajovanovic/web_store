// Admin forma za proizvod - pregled slike:
// kad admin izabere sliku, odmah je prikazujemo (pre slanja), sa nazivom i velicinom fajla
// (kod izmene, ako se izbor ponisti, ponovo se prikazuje trenutna slika).
// Ovo je samo za udobnost - prava provera slike je u PHP-u, na serveru.
// Prozor sa porukom posle cuvanja otvara public/js/admin.js.

(function () {
  const input = document.getElementById('product-photo');
  const preview = document.getElementById('image-preview');
  const hint = document.getElementById('image-hint');
  if (!input || !preview || !hint) {
    return;
  }

  const defaultHint = hint.textContent;
  const maxBytes = Number(input.dataset.maxMb) * 1024 * 1024;
  let objectUrl = null;

  // ono sto je u pregledu na pocetku: kod izmene trenutna slika, kod dodavanja tekst "Slika još nije izabrana"
  const initialPreview = Array.from(preview.childNodes).map((node) => node.cloneNode(true));

  input.addEventListener('change', () => {
    const file = input.files[0];

    // oslobadjamo prethodnu privremenu adresu slike
    if (objectUrl) {
      URL.revokeObjectURL(objectUrl);
      objectUrl = null;
    }

    // izbor je ponisten - vracamo pocetni pregled (kod izmene to je trenutna slika)
    if (!file) {
      preview.replaceChildren(...initialPreview.map((node) => node.cloneNode(true)));
      hint.textContent = defaultHint;
      hint.classList.remove('is-error');
      return;
    }

    // privremena adresa fajla sa racunara, da browser moze da ga prikaze
    objectUrl = URL.createObjectURL(file);
    const image = document.createElement('img');
    image.src = objectUrl;
    image.alt = 'Pregled izabrane slike';
    preview.replaceChildren(image);

    const sizeMb = (file.size / 1024 / 1024).toFixed(2);
    if (file.size > maxBytes) {
      hint.textContent = `${file.name} (${sizeMb} MB) je prevelika. Najviše ${input.dataset.maxMb} MB.`;
      hint.classList.add('is-error');
    } else {
      hint.textContent = `${file.name} (${sizeMb} MB)`;
      hint.classList.remove('is-error');
    }
  });
})();
