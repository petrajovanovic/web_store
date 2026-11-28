// Stranica sa proizvodima:
// - filteri se primenjuju cim se cekira kategorija/boja ili promeni sortiranje
// - prazna polja za cenu se ne salju (da adresa bude cista)
// - na telefonu dugme "Filteri" otvara/zatvara levu kolonu
 
(function () {
  const form = document.getElementById('filter-form');
  if (!form) {
    return;
  }
 
  const sortSelect = document.querySelector('select[form="filter-form"]');
  const toggleButton = document.querySelector('.filters_toggle');
  const filtersPanel = document.getElementById('shop-filters');
 
  // requestSubmit (za razliku od submit) pokrece i "submit" dogadjaj ispod
  function applyFilters() {
    if (typeof form.requestSubmit === 'function') {
      form.requestSubmit();
    } else {
      form.submit();
    }
  }
 
  // cekiranje kategorije ili boje odmah primenjuje filter
  form.addEventListener('change', (event) => {
    if (event.target.type === 'checkbox') {
      applyFilters();
    }
  });
 
  // promena sortiranja
  if (sortSelect) {
    sortSelect.addEventListener('change', applyFilters);
  }
 
  // pre slanja iskljucujemo prazna polja za cenu i podrazumevano sortiranje
  form.addEventListener('submit', () => {
    form.querySelectorAll('input[type="number"]').forEach((input) => {
      if (input.value.trim() === '') {
        input.disabled = true;
      }
    });
 
    if (sortSelect && sortSelect.value === 'najnovije') {
      sortSelect.disabled = true;
    }
  });
 
  // kad se korisnik vrati dugmetom "Nazad", polja ponovo moraju biti aktivna
  window.addEventListener('pageshow', () => {
    form.querySelectorAll('input[type="number"]').forEach((input) => {
      input.disabled = false;
    });
    if (sortSelect) {
      sortSelect.disabled = false;
    }
  });
 
  // otvaranje i zatvaranje filtera na manjim ekranima
  if (toggleButton && filtersPanel) {
    const closeButton = filtersPanel.querySelector('.filters_close');
 
    function setOpen(isOpen) {
      filtersPanel.classList.toggle('is-open', isOpen);
      toggleButton.setAttribute('aria-expanded', String(isOpen));
      document.body.style.overflow = isOpen ? 'hidden' : ''; // stranica se ne skroluje dok je panel otvoren
      if (isOpen && closeButton) {
        closeButton.focus();
      }
    }
 
    toggleButton.addEventListener('click', (event) => {
      event.stopPropagation();
      setOpen(!filtersPanel.classList.contains('is-open'));
    });
 
    if (closeButton) {
      closeButton.addEventListener('click', () => {
        setOpen(false);
        toggleButton.focus();
      });
    }
 
    // klik van panela ga zatvara
    document.addEventListener('click', (event) => {
      if (filtersPanel.classList.contains('is-open') && !filtersPanel.contains(event.target)) {
        setOpen(false);
      }
    });
 
    // taster Escape ga zatvara
    document.addEventListener('keydown', (event) => {
      if (event.key === 'Escape' && filtersPanel.classList.contains('is-open')) {
        setOpen(false);
        toggleButton.focus();
      }
    });
  }
})();