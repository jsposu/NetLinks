'use strict';
// Menú lateral: el estado se guarda en una cookie para que PHP lo pinte desde el primer render.
const sidebarToggle = document.querySelector('[data-sidebar-toggle]');
sidebarToggle?.addEventListener('click', () => {
  const root = document.documentElement;
  const collapsed = root.dataset.sidebar !== 'collapsed';
  root.dataset.sidebar = collapsed ? 'collapsed' : 'expanded';
  document.cookie = `netlinks-sidebar=${root.dataset.sidebar}; path=/; max-age=31536000; SameSite=Lax`;
  const label = collapsed ? 'Expandir menú' : 'Contraer menú';
  sidebarToggle.setAttribute('aria-expanded', String(!collapsed));
  sidebarToggle.setAttribute('aria-label', label);
  sidebarToggle.title = label;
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
