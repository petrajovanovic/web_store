// Table size (view/size-guide.php) - pop up a window that darkens the rest of the page.
// Open by clicking on any link or button with data-size-guide attribute,
// For example, "The Guide to Sizes" in the footer and "The Table Size" on the product page.
 
(function () {
  const dialog = document.getElementById('size-guide');
  if (!dialog || typeof dialog.showModal !== 'function') {
    return;
  }
 
  document.addEventListener('click', (event) => {
    // otvaranje
    const opener = event.target.closest('[data-size-guide]');
    if (opener) {
      event.preventDefault(); // link u footeru ne vodi nigde, samo otvara prozor
      dialog.showModal();
      return;
    }
 
    // Close to X
    if (event.target.closest('[data-size-guide-close]')) {
      dialog.close();
    }
  });
 
  // Clicking on a dark background around the window closes it (Escape closes it on its own)
  dialog.addEventListener('click', (event) => {
    if (event.target === dialog) {
      dialog.close();
    }
  });
})();
 