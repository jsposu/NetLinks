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

// Avisos flotantes: los de éxito se ocultan solos; todos se pueden cerrar.
function showToast(message, type = 'success') {
  const toast = document.createElement('div');
  toast.className = 'toast ' + type;
  toast.setAttribute('role', 'status');
  toast.dataset.toast = '';
  const text = document.createElement('span');
  text.textContent = message;
  const close = document.createElement('button');
  close.type = 'button'; close.className = 'toast-close'; close.setAttribute('aria-label', 'Cerrar aviso'); close.textContent = '×';
  toast.append(text, close);
  document.body.append(toast);
  bindToast(toast);
}
function bindToast(toast) {
  const hide = () => toast.remove();
  toast.querySelector('.toast-close')?.addEventListener('click', hide);
  if (!toast.classList.contains('error')) setTimeout(hide, 6000);
}
document.querySelectorAll('[data-toast]').forEach(bindToast);

// Campana: se cierra al hacer clic fuera o con Escape, y se actualiza cada minuto.
document.querySelectorAll('[data-notif]').forEach(menu => {
  document.addEventListener('click', event => { if (menu.open && !menu.contains(event.target)) menu.open = false; });
  menu.addEventListener('keydown', event => { if (event.key === 'Escape' && menu.open) { menu.open = false; menu.querySelector('summary').focus(); } });
});
const bells = document.querySelectorAll('[data-notif]');
if (bells.length) {
  let latest = null;
  const refresh = async () => {
    if (document.hidden) return;
    try {
      const response = await fetch('notifications.php', { credentials: 'same-origin', cache: 'no-store' });
      if (!response.ok) return;
      const data = await response.json();
      bells.forEach(menu => {
        const count = menu.querySelector('[data-notif-count]');
        count.hidden = data.unread === 0;
        count.textContent = data.unread > 99 ? '99+' : String(data.unread);
        menu.querySelector('summary').setAttribute('aria-label', 'Notificaciones' + (data.unread ? ` (${data.unread} sin leer)` : ''));
        if (!menu.open) menu.querySelector('[data-notif-list]').innerHTML = data.html;
      });
      if (latest !== null && data.latest > latest && data.title) showToast(data.title, 'info');
      latest = data.latest;
    } catch { /* Sin conexión: se reintenta en el siguiente ciclo. */ }
  };
  refresh();
  setInterval(refresh, 60000);
  document.addEventListener('visibilitychange', () => { if (!document.hidden) refresh(); });
}
// Contraseñas: botón de ojo para mostrar u ocultar lo que se escribe (sin JS, el campo sigue oculto).
const eyeSvg = hidden => `<svg class="icon" width="32" height="32" viewBox="0 0 32 32" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M2 16s5-9 14-9 14 9 14 9-5 9-14 9S2 16 2 16Z"/><circle cx="16" cy="16" r="4"/>${hidden ? '' : '<path d="M4 4l24 24"/>'}</svg>`;
document.querySelectorAll('input[type="password"]').forEach(input => {
  const wrap = document.createElement('span');
  wrap.className = 'password-field';
  input.replaceWith(wrap);
  const toggle = document.createElement('button');
  toggle.type = 'button';
  toggle.className = 'password-toggle';
  const render = () => {
    const visible = input.type === 'text';
    toggle.innerHTML = eyeSvg(!visible);
    toggle.setAttribute('aria-label', visible ? 'Ocultar contraseña' : 'Mostrar contraseña');
    toggle.setAttribute('aria-pressed', String(visible));
    toggle.title = toggle.getAttribute('aria-label');
  };
  toggle.addEventListener('click', event => {
    event.preventDefault();
    input.type = input.type === 'password' ? 'text' : 'password';
    render();
    input.focus();
  });
  // Al enviar, vuelve a ocultarse para que el navegador no la guarde como texto visible.
  input.form?.addEventListener('submit', () => { input.type = 'password'; render(); });
  render();
  wrap.append(input, toggle);
});
