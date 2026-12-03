'use strict';
(() => {
  const root = document.documentElement;
  const fields = ['acento', 'fondo', 'superficie', 'texto', 'destacado', 'borde'];
  const storageKey = 'netlinks.apariencia.invitado.v1';
  const legacyPresets = JSON.parse(root.dataset.legacyThemes || '{}');
  const defaultTheme = root.dataset.defaultTheme || 'midnight-blue';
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
  function normalize(value) {
    if (!value || typeof value.preset !== 'string') return null;
    const preset = legacyPresets[value.preset] || value.preset;
    if (Object.hasOwn(presets, preset)) return { preset, colores: { ...presets[preset].colores } };
    if (preset !== 'personalizado' || !fields.filter(key => key !== 'borde').every(key => /^#[0-9a-f]{6}$/i.test(value.colores?.[key]))) return null;
    const colores = { ...value.colores };
    if (!Object.hasOwn(colores, 'borde')) colores.borde = mix(colores.texto, colores.superficie, 0.17);
    const candidate = { preset, colores };
    return valid(candidate) ? candidate : null;
  }
  function apply(appearance) {
    const c = appearance.colores;
    const variables = {
      'texto-principal': c.texto, acento: c.acento, destacado: c.destacado, fondo: c.fondo, superficie: c.superficie, borde: c.borde,
      'texto-acento': contrast(c.acento, '#FFFFFF') >= contrast(c.acento, '#0B1220') ? '#FFFFFF' : '#0B1220',
    };
    Object.entries(variables).forEach(([name, value]) => root.style.setProperty('--' + name, value));
    root.dataset.mode = luminance(c.fondo) < 0.2 ? 'dark' : 'light';
    root.dataset.theme = appearance.preset;
  }
  try {
    presets = JSON.parse(root.dataset.presets);
    current = normalize(JSON.parse(root.dataset.appearance));
    if (!authenticated) {
      try {
        const stored = normalize(JSON.parse(localStorage.getItem(storageKey)));
        if (stored) current = stored;
      } catch { /* El tema sigue funcionando si el navegador bloquea el almacenamiento. */ }
    }
    if (!valid(current)) current = { preset: defaultTheme, colores: presets[defaultTheme].colores };
    apply(current);
  } catch { return; }

  function store(value) {
    try { localStorage.setItem(storageKey, JSON.stringify(value)); return true; } catch { return false; }
  }
  document.addEventListener('DOMContentLoaded', () => {
    // Interruptor claro/oscuro del menú lateral: cambia al tema pareja sin recargar.
    const switcher = document.querySelector('[data-theme-switch]');
    if (switcher) {
      const pairs = JSON.parse(switcher.dataset.pairs || '{}');
      const button = switcher.querySelector('[role="switch"]');
      const sync = () => {
        const dark = root.dataset.mode === 'dark';
        button.setAttribute('aria-checked', String(dark));
        switcher.elements.preset.value = pairs[current.preset] || (dark ? 'cloud-blue' : defaultTheme);
      };
      sync();
      switcher.addEventListener('submit', event => {
        event.preventDefault();
        const next = switcher.elements.preset.value;
        if (!Object.hasOwn(presets, next)) return;
        current = { preset: next, colores: { ...presets[next].colores } };
        apply(current);
        if (authenticated) {
          const data = new FormData(switcher);
          data.set('silencioso', '1');
          fetch(switcher.action || location.href, { method: 'POST', body: data, credentials: 'same-origin' }).catch(() => {});
        } else store(current);
        sync();
        document.dispatchEvent(new CustomEvent('appearance:changed'));
      });
    }
    // Estilo del marco: contraste o plano. Se guarda en cookie y PHP lo aplica al cargar.
    document.querySelectorAll('[name="marco"]').forEach(radio => radio.addEventListener('change', () => {
      root.dataset.frame = radio.value;
      document.cookie = `netlinks-frame=${radio.value}; path=/; max-age=31536000; SameSite=Lax`;
    }));
    const form = document.querySelector('#appearance-form');
    if (!form) return;
    document.addEventListener('appearance:changed', () => updateControls());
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
      current = { preset: defaultTheme, colores: { ...presets[defaultTheme].colores } };
      preview();
    });
    form.addEventListener('submit', event => {
      if (authenticated) return; // PHP valida y guarda las preferencias de cuentas autenticadas.
      event.preventDefault();
      status.textContent = store(current) ? 'Apariencia guardada en este navegador.' : 'El navegador bloquea el almacenamiento. La vista previa funciona, pero no se pudo guardar.';
    });
    updateControls();
  });
})();
