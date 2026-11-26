'use strict';
(() => {
  const root = document.documentElement;
  const key = 'netlinks.motion.v1';
  const system = window.matchMedia('(prefers-reduced-motion: reduce)');
  let preference = 'system';
  let observer;
  try {
    const saved = localStorage.getItem(key);
    if (['system', 'reduced', 'off'].includes(saved)) preference = saved;
  } catch { /* La selección sigue funcionando sin almacenamiento. */ }
  function apply() {
    root.dataset.motion = preference === 'system' ? (system.matches ? 'reduced' : 'full') : preference;
    if (root.dataset.motion !== 'full') {
      observer?.disconnect();
      document.querySelectorAll('.reveal-pending').forEach(element => element.classList.remove('reveal-pending'));
    }
  }
  apply();
  system.addEventListener('change', apply);
  document.addEventListener('DOMContentLoaded', () => {
    const control = document.querySelector('#motion-preference');
    if (control) {
      control.value = preference;
      control.addEventListener('change', () => {
        preference = control.value;
        try { localStorage.setItem(key, preference); } catch { /* Almacenamiento opcional. */ }
        apply();
        document.querySelector('#motion-status').textContent = 'Preferencia de movimiento actualizada.';
      });
    }
    if (root.dataset.motion !== 'full' || !('IntersectionObserver' in window)) return;
    observer = new IntersectionObserver(entries => {
      entries.forEach(entry => {
        if (!entry.isIntersecting) return;
        entry.target.classList.remove('reveal-pending');
        observer.unobserve(entry.target);
      });
    }, { threshold: 0.08 });
    document.querySelectorAll('.service-card, .join-banner, .demo-section > .section-heading').forEach(element => {
      // Solo entradas fuera de pantalla: el contenido inicial nunca se oculta.
      if (element.getBoundingClientRect().top >= window.innerHeight) {
        element.classList.add('reveal-item', 'reveal-pending');
        observer.observe(element);
      }
    });
  });
})();
