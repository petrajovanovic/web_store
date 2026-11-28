// Product page:
// - filters are applied as soon as the category/colour is checked or the sorting is changed
// - empty price boxes are not sent (to be address clear)
// - on the phone the "Filters" button opens/closes the left column
 
(function () {
  const form = document.getElementById('filter-form');
  if (!form) {
    return;
  }
 
  const sortSelect = document.querySelector('select[form="filter-form"]');
  const toggleButton = document.querySelector('.filters_toggle');
  const filtersPanel = document.getElementById('shop-filters');
 
  // requestSubmit (as opposed to submit) starts and "submit" event below
  function applyFilters() {
    if (typeof form.requestSubmit === 'function') {
      form.requestSubmit();
    } else {
      form.submit();
    }
  }
 
  // Category or colour checking immediately applies filter
  form.addEventListener('change', (event) => {
    if (event.target.type === 'checkbox') {
      applyFilters();
    }
  });
 
  // promena sortiranja
  if (sortSelect) {
    sortSelect.addEventListener('change', applyFilters);
  }
 
  // Before sending, disable empty boxes for price and default sorting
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
 
  // When the user returns "Back" button, the fields must be active again
  window.addEventListener('pageshow', () => {
    form.querySelectorAll('input[type="number"]').forEach((input) => {
      input.disabled = false;
    });
    if (sortSelect) {
      sortSelect.disabled = false;
    }
  });
 
  // Open and close filters on smaller screens
  if (toggleButton && filtersPanel) {
    const closeButton = filtersPanel.querySelector('.filters_close');
 
    function setOpen(isOpen) {
      filtersPanel.classList.toggle('is-open', isOpen);
      toggleButton.setAttribute('aria-expanded', String(isOpen));
      document.body.style.overflow = isOpen ? 'hidden' : ''; // The page is not scrolling while the panel is open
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