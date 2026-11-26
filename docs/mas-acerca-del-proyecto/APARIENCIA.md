# Apariencia y personalización

[Índice](README.md) · [README principal](../../README.md)

Abre **Ajustes** en el encabezado o `?page=ajustes`. Hay tres temas claros y tres oscuros, además de una paleta personalizada:

| Familia | Claro | Oscuro |
| --- | --- | --- |
| Vino | Vino claro, paleta original del PPT | Vino oscuro |
| Bosque | Bosque claro | Bosque oscuro |
| Océano | Océano claro | Océano oscuro |

Puedes elegir los colores de botones/enlaces, fondo, tarjetas, texto y destacados. La pantalla ofrece vista previa inmediata, aviso de contraste y un botón para restablecer Vino oscuro.

El tema inicial es **Vino oscuro**, también sin JavaScript. Las preferencias
claras, oscuras o personalizadas ya guardadas se conservan.

- **Con sesión:** pulsa **Guardar apariencia** para conservarla en tu cuenta y recuperarla en otros dispositivos.
- **Como visitante:** se guarda en este navegador mediante `localStorage`, independientemente de las cuentas.
- La vista previa solo cambia tu experiencia. Navegar sin guardar descarta sus cambios.
- Las preferencias antiguas Papel, Medianoche y Lavanda se interpretan como Vino claro, Vino oscuro y Bosque claro, respectivamente. Las paletas personalizadas se conservan.

## Tipografía e iconos

La interfaz es minimalista, con tarjetas limpias e iconos SVG locales grandes. No depende de bancos de imágenes ni de librerías externas.

Títulos, tablas, textos y formularios usan la misma pila de fuentes: `-apple-system`, `BlinkMacSystemFont`, `SF Pro Text`, `SF Pro Display`, `Helvetica Neue`, `Segoe UI`, Arial y sans-serif. En dispositivos Apple se usa San Francisco cuando está disponible; en Linux/Windows, una alternativa local. No se descarga ni redistribuye la fuente propietaria de Apple.

## Dónde personalizar

- Textos y pantallas: `views/`.
- Encabezado, navegación y pie comunes: `views/layout.php`.
- Medidas, estilos y diseño adaptable: `public/assets/css/styles.css`.
- Paletas disponibles: `app/appearance.php`.
- Vista previa y preferencias del visitante: `public/assets/js/themes.js`.
- Catálogo SVG: `app/icons.php`.
