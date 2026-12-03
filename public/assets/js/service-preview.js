'use strict';
(() => {
  const form = document.querySelector('#service-form');
  const preview = document.querySelector('#service-preview');
  if (!form || !preview) return;
  const art = preview.querySelector('.service-art');
  const original = art.querySelector('img')?.getAttribute('src');
  let uploadURL;
  function update() {
    const value = name => form.elements.namedItem(name)?.value || '';
    const text = (key, content) => { const node = preview.querySelector(`[data-preview="${key}"]`); if (node) node.textContent = content; };
    text('title', value('titulo') || 'Título del servicio');
    const price = Number(value('precio'));
    text('price', new Intl.NumberFormat('es-PA', { style: 'currency', currency: 'USD' }).format(Number.isFinite(price) ? price : 0));
    const category = form.elements.namedItem('categoria_id');
    text('category', category.value === 'nueva' ? value('nueva_categoria') || 'Nueva categoría' : category.value ? category.selectedOptions[0].textContent : 'Tu categoría');
    const owner = form.elements.namedItem('id_usuario_profesional');
    if (owner) text('provider', owner.value ? owner.selectedOptions[0].textContent : 'Profesional');
    text('state', value('estado') === 'INACTIVO' ? 'Oculto' : 'Borrador');
    const selected = form.querySelector('[name="icono"]:checked')?.closest('label').querySelector('svg');
    if (selected) preview.querySelector('.service-icon').replaceChildren(selected.cloneNode(true));
    const src = uploadURL || (form.elements.namedItem('eliminar_banner')?.checked ? null : original);
    let image = art.querySelector('img');
    if (src) {
      if (!image) {
        image = document.createElement('img');
        image.className = 'service-banner';
        image.alt = '';
        image.width = 1500; image.height = 800;
        art.prepend(image);
      }
      if (image.getAttribute('src') !== src) image.src = src;
    } else image?.remove();
    art.classList.toggle('has-banner', Boolean(src));
  }
  form.addEventListener('input', update);
  form.addEventListener('change', update);
  form.addEventListener('image:cropped', event => {
    if (event.target.name !== 'banner') return;
    if (uploadURL) URL.revokeObjectURL(uploadURL);
    uploadURL = event.target.files[0] ? URL.createObjectURL(event.target.files[0]) : null;
    update();
  });
  window.addEventListener('pagehide', () => { if (uploadURL) URL.revokeObjectURL(uploadURL); });
  update();
})();
