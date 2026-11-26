'use strict';
(() => {
  const dialog = document.querySelector('#image-editor');
  if (!dialog || !window.createImageBitmap || !window.DataTransfer) return;
  const canvas = dialog.querySelector('canvas');
  const ctx = canvas.getContext('2d');
  const zoom = dialog.querySelector('#crop-zoom');
  const x = dialog.querySelector('#crop-x');
  const y = dialog.querySelector('#crop-y');
  const status = dialog.querySelector('#crop-status');
  const apply = dialog.querySelector('#crop-apply');
  let input, bitmap, accepted = false, busy = false, drag;
  const previous = new WeakMap();
  const previewURLs = new WeakMap();
  function bounds() {
    const scale = Math.max(canvas.width / bitmap.width, canvas.height / bitmap.height) * Number(zoom.value);
    return { w: bitmap.width * scale, h: bitmap.height * scale };
  }
  function draw() {
    if (!bitmap) return;
    const { w, h } = bounds();
    ctx.fillStyle = '#fff';
    ctx.fillRect(0, 0, canvas.width, canvas.height);
    ctx.drawImage(bitmap, -(w - canvas.width) * Number(x.value) / 100, -(h - canvas.height) * Number(y.value) / 100, w, h);
  }
  [zoom, x, y].forEach(control => control.addEventListener('input', draw));
  canvas.addEventListener('pointerdown', event => {
    if (!bitmap || busy) return;
    drag = { x: event.clientX, y: event.clientY, px: Number(x.value), py: Number(y.value) };
    canvas.setPointerCapture(event.pointerId);
  });
  canvas.addEventListener('pointermove', event => {
    if (!drag || !bitmap) return;
    const { w, h } = bounds();
    const scale = canvas.width / canvas.getBoundingClientRect().width;
    const clamp = value => Math.max(0, Math.min(100, value));
    x.value = clamp(drag.px - (event.clientX - drag.x) * scale / Math.max(1, w - canvas.width) * 100);
    y.value = clamp(drag.py - (event.clientY - drag.y) * scale / Math.max(1, h - canvas.height) * 100);
    draw();
  });
  canvas.addEventListener('pointerup', () => { drag = null; });
  canvas.addEventListener('pointercancel', () => { drag = null; });
  function restore() {
    const transfer = new DataTransfer();
    const file = previous.get(input);
    if (file) transfer.items.add(file);
    input.files = transfer.files;
  }
  dialog.addEventListener('close', () => {
    if (busy) return;
    if (input && !accepted) restore();
    bitmap?.close(); bitmap = null; drag = null;
    input?.focus();
  });
  dialog.addEventListener('cancel', event => { if (busy) event.preventDefault(); });
  dialog.querySelector('#crop-cancel').addEventListener('click', () => { if (!busy) dialog.close(); });
  document.querySelectorAll('[data-image-crop]').forEach(field => {
    const message = document.createElement('p');
    message.className = 'muted image-upload-status';
    message.setAttribute('role', 'status');
    field.closest('label').after(message);
    field.form.addEventListener('submit', event => { if (busy || dialog.open) event.preventDefault(); });
    field.addEventListener('change', async () => {
      const file = field.files[0];
      if (!file) { previous.delete(field); field.dispatchEvent(new Event('image:cropped', { bubbles: true })); return; }
      input = field; accepted = false; busy = true; message.textContent = 'Preparando editor…';
      try {
        if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type) || file.size > 20 * 1024 * 1024) throw new Error('Usa JPG, PNG o WebP de hasta 20 MB.');
        bitmap = await createImageBitmap(file, { imageOrientation: 'from-image' });
        if (bitmap.width * bitmap.height > 24000000 || bitmap.width > 12000 || bitmap.height > 12000) throw new Error('La imagen supera 24 megapíxeles o 12000 píxeles por lado.');
        const banner = field.dataset.imageCrop === 'banner';
        canvas.width = banner ? 1500 : 500;
        canvas.height = banner ? 800 : 500;
        zoom.value = '1'; x.value = '50'; y.value = '50';
        status.textContent = `Se guardará como JPG de ${canvas.width} × ${canvas.height}.`;
        draw(); dialog.showModal();
        message.textContent = '';
      } catch (error) {
        bitmap?.close(); bitmap = null;
        restore(); message.textContent = error.message || 'No se pudo abrir la imagen.';
      } finally { busy = false; }
    });
  });
  apply.addEventListener('click', () => {
    if (!bitmap || busy) return;
    busy = true; apply.disabled = true;
    canvas.toBlob(blob => {
      busy = false; apply.disabled = false;
      if (!blob) { status.textContent = 'No se pudo crear el recorte. Intenta otra imagen.'; return; }
      const file = new File([blob], 'recorte.jpg', { type: 'image/jpeg' });
      const transfer = new DataTransfer();
      transfer.items.add(file); input.files = transfer.files;
      previous.set(input, file); accepted = true;
      const preview = input.form.querySelector(`[data-crop-preview="${input.name}"]`);
      if (preview) {
        const oldURL = previewURLs.get(input);
        if (oldURL) URL.revokeObjectURL(oldURL);
        const url = URL.createObjectURL(blob);
        previewURLs.set(input, url); preview.src = url; preview.hidden = false;
      }
      input.dispatchEvent(new Event('image:cropped', { bubbles: true }));
      dialog.close();
    }, 'image/jpeg', 0.85);
  });
})();
