# Diseño y movimiento

La interfaz conserva la identidad de NetLinks y ofrece seis paletas. El rediseño
usa tipografía de sistema, superficies diferenciadas y una ilustración compuesta con los
SVG locales de `app/icons.php`. No añade fuentes, fotografías, librerías ni
peticiones externas. El área de la ilustración tiene dimensiones reservadas para
evitar saltos de contenido.

El tema inicial es Midnight Blue; se adaptan las preferencias anteriores.
La ilustración del inicio deja espacio para mostrar completas sus órbitas,
sin recortar el círculo en móvil. Los ejemplos no están en la portada: solo
aparecen al final del formulario de nueva oferta del profesional.

La vista previa está en `service-preview.js`; el editor compartido de imágenes,
en `image-editor.js` y `views/image-editor.php`. `images.css` controla su diseño,
y `app/images.php` impone las dimensiones finales y la validación del servidor.

## Ajustar colores y efectos

Edita el bloque `:root` de `public/assets/css/design.css`, cargado después de los
estilos base:

| Variable | Uso |
| --- | --- |
| `--page-bg` | Fondo de toda el área entre header y footer, en todas las páginas |
| `--header-bg`, `--footer-bg` | Fondos del header y footer |
| `--card-bg`, `--art-bg` | Tarjetas y áreas de ilustraciones |
| `--design-radius` | Redondeado de tarjetas |
| `--motion-duration` | Duración de apariciones y entrada del hero |
| `--motion-hover-duration` | Duración de hover |
| `--motion-distance` | Desplazamiento de aparición; `0px` elimina desplazamiento |
| `--motion-lift` | Elevación de tarjetas; `0px` la elimina |
| `--motion-hero-angle` | Inclinación del bloque central del hero |
| `--motion-ease` | Curva de transición |

Los colores se derivan de las variables existentes para conservar los temas
claros/oscuros y las paletas personalizadas. Puedes sustituirlos por colores hex,
pero comprueba contraste y diferenciación de superficies en todos los temas.
Las paletas están en `app/appearance.php`, las variables semánticas y estados en
`public/assets/css/themes.css`, y `public/themes.php` genera el CSS de las seis
opciones. Consulta [Apariencia](APARIENCIA.md) para guardar y probar los temas.

## Preferencia del visitante

En el pie de cada página, **Movimiento** ofrece:

- **Según tu sistema**: movimiento discreto, o desactivado si el sistema pide reducción.
- **Reducido**: sin animaciones ni desplazamiento suave.
- **Sin animaciones**: desactiva los efectos.

`public/assets/js/motion.js` guarda la selección en
`localStorage` con la clave `netlinks.motion.v1`. No modifica cuentas ni la base
de datos. Si el almacenamiento está bloqueado, funciona durante la página actual.
`prefers-reduced-motion` también se respeta mediante CSS y se escucha cuando
cambia durante la visita.

Las apariciones se aplican una sola vez a tarjetas/secciones fuera de pantalla,
mediante `IntersectionObserver`; el hero tiene una sola entrada, sin bucles,
parallax ni escucha continua del scroll. Sin JavaScript, el contenido permanece
visible y los formularios PHP funcionan normalmente.

## Comprobaciones

```bash
python3 tests/run.py
NODE_PATH=/tmp/opencode/netlinks-browser/node_modules python3 tests/integration.py \
  --php /opt/lampp/bin/php --browser \
  --screenshots /tmp/opencode/netlinks-redesign
```

Playwright solo se usa para pruebas. Se comprueban anchos de 375, 768 y 1440 px,
temas, preferencia de movimiento guardada, reducción del sistema, fondo consistente,
contenido sin JavaScript y flujos administrativos existentes.
