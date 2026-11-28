(function () {
  document.querySelectorAll('[data-profile-toggle]').forEach((button) => {
    const target = document.getElementById(button.dataset.profileToggle);

    if (!target) {
      return;
    }

    button.addEventListener('click', () => {
      target.hidden = !target.hidden;
      button.setAttribute('aria-expanded', String(!target.hidden));

      if (!target.hidden) {
        target.querySelector('input:not([type="hidden"]):not(:disabled)')?.focus();
      }
    });
  });

  const form = document.getElementById('profile-form');
  if (!form) {
    return;
  }

  const street = document.getElementById('street_name');
  const number = document.getElementById('street_number');
  const cityInput = document.getElementById('city_choice');
  const cityOptions = Array.from(document.querySelectorAll('#city-options option'));
  const otherCity = document.getElementById('other_city');
  const cityGroup = document.getElementById('existing-city-group');
  const newCityFields = document.getElementById('new-city-fields');
  const newCity = document.getElementById('new_city_name');
  const postalCode = document.getElementById('new_postal_code');

  // Prazna adresa je opciona, a započeta se proverava kao celina.
  function updateAddressFields() {
    const manual = otherCity.checked;
    const hasCity = manual
      ? newCity.value.trim() !== '' || postalCode.value.trim() !== ''
      : cityInput.value.trim() !== '';
    const hasAddress = street.value.trim() !== '' || number.value.trim() !== '' || hasCity;

    cityGroup.hidden = manual;
    cityInput.disabled = manual;
    newCityFields.hidden = !manual;
    newCityFields.disabled = !manual;

    street.required = hasAddress;
    number.required = hasAddress;
    cityInput.required = hasAddress && !manual;
    newCity.required = hasAddress && manual;
    postalCode.required = hasAddress && manual;

    const choice = cityInput.value.trim().toLocaleLowerCase('sr');
    const selected = cityOptions.some((option) => option.value.toLocaleLowerCase('sr') === choice);
    cityInput.setCustomValidity(
      hasAddress && !manual && choice !== '' && !selected
        ? 'Izaberi ponuđeno mesto ili označi „Moje mesto nije na listi“.'
        : ''
    );
  }

  form.addEventListener('input', updateAddressFields);
  otherCity.addEventListener('change', updateAddressFields);
  window.addEventListener('pageshow', updateAddressFields);
  updateAddressFields();
})();
