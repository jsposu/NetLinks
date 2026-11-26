'use strict';
(() => {
  const root = document.documentElement;
  const fields = ['acento', 'fondo', 'superficie', 'texto', 'destacado'];
  const storageKey = 'netlinks.apariencia.invitado.v1';
  const legacyPresets = { claro: 'vino', noche: 'vino-oscuro', lavanda: 'bosque' };
  let presets;
  let current;
  const authenticated = Number(root.dataset.user) > 0;
  function valid(value) {
    return value && (value.preset === 'personalizado' || Object.hasOwn(presets, value.preset))
      && fields.every(key => /^#[0-9a-f]{6}$/i.test(value.colores?.[key]));
  }
  function rgb(hex) {
    return [1, 3, 5].map(index => parseInt(hex.slice(index, index + 2), 16));
  }
  function mix(a, b, weight) {
    return '#' + rgb(a).map((value, index) => Math.round(value * weight + rgb(b)[index] * (1 - weight)).toString(16).padStart(2, '0')).join('');
  }
  function luminance(hex) {
    const linear = rgb(hex).map(value => {
      const channel = value / 255;
      return channel <= 0.04045 ? channel / 12.92 : ((channel + 0.055) / 1.055) ** 2.4;
    });
    return linear[0] * 0.2126 + linear[1] * 0.7152 + linear[2] * 0.0722;
  }
  function contrast(a, b) {
    const values = [luminance(a), luminance(b)].sort((x, y) => y - x);
    return (values[0] + 0.05) / (values[1] + 0.05);
  }
  function apply(appearance) {
    const c = appearance.colores;
    const variables = {
      wine: c.texto, primary: c.acento, gold: c.destacado, cream: c.fondo, white: c.superficie,
      muted: mix(c.texto, c.superficie, 0.72), line: mix(c.texto, c.superficie, 0.17),
      soft: mix(c.acento, c.superficie, 0.08), 'on-primary': contrast(c.acento, '#FFFFFF') >= contrast(c.acento, '#151515') ? '#FFFFFF' : '#151515',
    };
    Object.entries(variables).forEach(([name, value]) => root.style.setProperty('--' + name, value));
    root.style.colorScheme = luminance(c.fondo) < 0.2 ? 'dark' : 'light';
    root.dataset.theme = appearance.preset;
  }
  try {
    presets = JSON.parse(root.dataset.presets);
    current = JSON.parse(root.dataset.appearance);
    if (!authenticated) {
      try {
        let stored = JSON.parse(localStorage.getItem(storageKey));
        if (stored && typeof stored.preset === 'string' && Object.hasOwn(legacyPresets, stored.preset)) {
          const preset = legacyPresets[stored.preset];
          stored = { preset, colores: presets[preset].colores };
        }
        if (valid(stored)) current = stored;
      } catch { /* El tema sigue funcionando si el navegador bloquea el almacenamiento. */ }
    }
    if (!valid(current)) current = { preset: 'vino-oscuro', colores: presets['vino-oscuro'].colores };
    apply(current);
  } catch { return; }

  document.addEventListener('DOMContentLoaded', () => {
    const form = document.querySelector('#appearance-form');
    if (!form) return;
    const status = document.querySelector('#appearance-status');
    const warning = document.querySelector('#contrast-message');
    function updateControls() {
      form.querySelectorAll('[name="preset"]').forEach(radio => { radio.checked = radio.value === current.preset; });
      fields.forEach(key => {
        form.querySelector(`[data-color="${key}"]`).value = current.colores[key];
        form.querySelector(`[data-color-value="${key}"]`).textContent = current.colores[key].toUpperCase();
      });
      const c = current.colores;
      const ratio = Math.min(contrast(c.texto, c.fondo), contrast(c.texto, c.superficie));
      warning.textContent = ratio < 4.5 ? 'Contraste bajo: el texto podría ser difícil de leer. Ajusta los fondos o el texto (recomendado: 4.5:1).' : `Contraste de texto: ${ratio.toFixed(1)}:1. Buena legibilidad.`;
    }
    function preview() {
      apply(current);
      updateControls();
      status.textContent = 'Vista previa activa. Pulsa Guardar apariencia para conservar esta combinación.';
    }
    form.querySelectorAll('[name="preset"]').forEach(radio => radio.addEventListener('change', () => {
      if (radio.value !== 'personalizado') current = { preset: radio.value, colores: { ...presets[radio.value].colores } };
      else current = { ...current, preset: 'personalizado' };
      preview();
    }));
    form.querySelectorAll('[data-color]').forEach(input => input.addEventListener('input', () => {
      current = { preset: 'personalizado', colores: { ...current.colores, [input.dataset.color]: input.value } };
      preview();
    }));
    document.querySelector('#reset-appearance').addEventListener('click', () => {
      current = { preset: 'vino-oscuro', colores: { ...presets['vino-oscuro'].colores } };
      preview();
    });
    form.addEventListener('submit', event => {
      if (authenticated) return; // PHP valida y guarda las preferencias de cuentas autenticadas.
      event.preventDefault();
      try {
        localStorage.setItem(storageKey, JSON.stringify(current));
        status.textContent = 'Apariencia guardada en este navegador.';
      } catch {
        status.textContent = 'El navegador bloquea el almacenamiento. La vista previa funciona, pero no se pudo guardar.';
      }
    });
    updateControls();
  });
})();
