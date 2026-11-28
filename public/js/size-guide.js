// Tabela velicina (view/size-guide.php) - iskacuci prozor koji zatamni ostatak stranice.
// Otvara se klikom na bilo koji link ili dugme sa atributom data-size-guide,
// na primer "Vodič za Veličine" u footeru i "Tabela veličina" na stranici proizvoda.
 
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
 
    // zatvaranje na X
    if (event.target.closest('[data-size-guide-close]')) {
      dialog.close();
    }
  });
 
  // klik na tamnu pozadinu oko prozora ga zatvara (Escape ga zatvara sam od sebe)
  dialog.addEventListener('click', (event) => {
    if (event.target === dialog) {
      dialog.close();
    }
  });
})();
 