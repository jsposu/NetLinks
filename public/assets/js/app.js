'use strict';
const toggle = document.querySelector('.menu-toggle');
const navigation = document.querySelector('#navigation');
toggle?.addEventListener('click', () => {
  const expanded = toggle.getAttribute('aria-expanded') === 'true';
  toggle.setAttribute('aria-expanded', String(!expanded));
  navigation.classList.toggle('is-open', !expanded);
});
document.querySelectorAll('form[data-confirm]').forEach(form => {
  form.addEventListener('submit', event => {
    if (!window.confirm(form.dataset.confirm)) event.preventDefault();
  });
});
document.querySelectorAll('select[data-autosubmit]').forEach(select => {
  select.addEventListener('change', () => select.form.submit());
});
const category = document.querySelector('#service-category');
const newCategory = document.querySelector('#new-category-fields');
if (category && newCategory) {
  const input = newCategory.querySelector('input');
  category.addEventListener('change', () => {
    newCategory.open = category.value === 'nueva';
    input.required = newCategory.open;
    if (newCategory.open) input.focus();
  });
  newCategory.addEventListener('toggle', () => {
    if (newCategory.open) category.value = 'nueva';
    else if (category.value === 'nueva') category.value = '';
    input.required = newCategory.open;
  });
}
