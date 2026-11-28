// Admin form for product - image preview:
// When the admin selects an image, we immediately display it (before sending), with the name and size of the file
// (In the change, if the selection is undone, the current image is shown again).
// This is just for comfort - a real image check is in PHP, on the server.
// The message window opens public/js/admin.js.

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

  // what is in the preview at the beginning: when editing the current image, when adding the text "Image has not yet been selected"
  const initialPreview = Array.from(preview.childNodes).map((node) => node.cloneNode(true));

  input.addEventListener('change', () => {
    const file = input.files[0];

    // oslobadjamo prethodnu privremenu adresu slike
    if (objectUrl) {
      URL.revokeObjectURL(objectUrl);
      objectUrl = null;
    }

    // the selection is revoked - we are returning the initial review (when the change is the current image)
    if (!file) {
      preview.replaceChildren(...initialPreview.map((node) => node.cloneNode(true)));
      hint.textContent = defaultHint;
      hint.classList.remove('is-error');
      return;
    }

    // temporary address of the computer file, that the browser can display it
    objectUrl = URL.createObjectURL(file);
    const image = document.createElement('img');
    image.src = objectUrl;
    image.alt = 'Preview of the selected image';
    preview.replaceChildren(image);

    const sizeMb = (file.size / 1024 / 1024).toFixed(2);
    if (file.size > maxBytes) {
      hint.textContent = `${file.name} (${sizeMb} MB) is too large. The limit is ${input.dataset.maxMb} MB.`;
      hint.classList.add('is-error');
    } else {
      hint.textContent = `${file.name} (${sizeMb} MB)`;
      hint.classList.remove('is-error');
    }
  });
})();
