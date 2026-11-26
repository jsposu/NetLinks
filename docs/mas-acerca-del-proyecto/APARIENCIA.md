# Apariencia y personalización

[Índice](README.md) · [README principal](../../README.md)

Abre **Ajustes → Apariencia** (`?page=ajustes`). Primero aparecen los oscuros.
**Midnight Blue** es el predeterminado.

| Tema | Fondo | Superficie | Texto | Acento | Borde |
| --- | --- | --- | --- | --- | --- |
| Midnight Blue · oscuro | `#0B1220` | `#162033` | `#F1F5F9` | `#60A5FA` | `#334155` |
| Graphite Teal · oscuro | `#111827` | `#1F2937` | `#F9FAFB` | `#2DD4BF` | `#374151` |
| Deep Violet · oscuro | `#14111F` | `#211B30` | `#F5F3FF` | `#A78BFA` | `#3B334D` |
| Cloud Blue · claro | `#F6F9FC` | `#FFFFFF` | `#172033` | `#2563EB` | `#DCE4EE` |
| Warm Stone · claro | `#FAF9F6` | `#FFFFFF` | `#292524` | `#0F766E` | `#E7E5E4` |
| Soft Lavender · claro | `#F8F7FC` | `#FFFFFF` | `#27213A` | `#6D4CC2` | `#E5E0EF` |

## Probar y guardar

1. Selecciona una tarjeta para previsualizar.
2. Pulsa **Guardar apariencia**.
3. Recarga o navega para comprobar que se conserva.

Con sesión se guarda en tu cuenta y se recupera en otros dispositivos.
Como visitante se guarda en este navegador mediante `localStorage`.
La vista previa no guardada no persiste al navegar ni afecta a otros usuarios.
**Restablecer tema original** selecciona Midnight Blue; pulsa Guardar para conservarlo.

Se mantiene la opción personalizada: acento, fondo, superficie, texto, borde y
destacados. Su aviso de contraste es orientativo; colores arbitrarios pueden
necesitar ajustes.

## Compatibilidad

Sin cambios de esquema ni reescritura masiva de cuentas. PHP y JavaScript
interpretan las preferencias anteriores:

| Anterior | Actual |
| --- | --- |
| Vino claro / Bosque claro | Warm Stone |
| Océano claro / Claro | Cloud Blue |
| Vino oscuro | Deep Violet |
| Bosque oscuro | Graphite Teal |
| Océano oscuro / Noche | Midnight Blue |
| Lavanda | Soft Lavender |

Los colores personalizados anteriores se conservan; si faltaba el borde se deriva
de texto y superficie. Una preferencia inválida vuelve al predeterminado.

## Variables y componentes

`app/appearance.php` es la fuente de las paletas. `public/themes.php` genera CSS
sin sesiones ni MySQL. `public/assets/css/themes.css` define los tokens:

- `--fondo`, `--superficie`, `--texto-principal`, `--texto-secundario`.
- `--acento`, `--texto-acento`, `--borde`, `--borde-control`.
- `--hover`, `--acento-hover`, `--foco`, `--fondo-disabled`.
- `--exito`, `--advertencia`, `--error` y sus fondos.
- `--modal-backdrop`, `--editor-bg` y `--grafico-1` a `--grafico-4`.

Los nombres anteriores (`--wine`, `--cream`, `--primary`, etc.) quedan como alias
para reutilizar navegación, formularios, tablas, tarjetas, reportes y diálogos
sin cambiar su estructura. Los reportes existentes usan indicadores/tablas y
estados: no se añadió una biblioteca de gráficos ni otra función del producto.

El área principal usa exactamente el fondo de la tabla; header, footer y tarjetas
usan superficie. Los bordes decorativos son los solicitados; los controles usan
un borde derivado más fuerte. Los colores de estado y el texto de los botones se
adaptan al modo.

Los temas predefinidos funcionan sin JavaScript mediante `data-theme` renderizado
en PHP. Vista previa y preferencias de visitantes requieren JavaScript, como antes.

## Pruebas automatizadas

```bash
python3 tests/run.py
NODE_PATH=/tmp/opencode/netlinks-browser/node_modules python3 tests/integration.py \
  --php /opt/lampp/bin/php --browser --screenshots /tmp/opencode/netlinks-paletas
```

Se comprueban valores exactos, orden, contraste 4.5:1 de textos y 3:1 de foco y
controles, persistencia, migración de preferencias, errores JS/CSP y presentación
móvil/tablet/escritorio. Se generan capturas `tema-<nombre>.png`.
