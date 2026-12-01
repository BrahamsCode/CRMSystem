# Auditoría de compatibilidad con jQuery 3 (JS del legacy en vistas migradas)

S3, 2026-12-01, a petición de S0.

**Motivo:** tres sospechas de la misma clase de fallo (colorbox, QR印刷, 各店舗設定). Tras comprobarlas en el navegador, solo colorbox era un fallo real.

**Alcance:**
- `public/legacy/**` que cargue alguna vista de `resources/views/admin/**`, `layouts/` o `components/` (55 archivos JS);
- los `<script>` en línea de esas vistas (255 vistas).

## 1. Qué jQuery corre de verdad

Comprobado en el navegador (`$.fn.jquery`, `$.migrateVersion`, `$.ui.version`). Todos los `system/js/jquery-*.min.js` (`1.3.2`, `1.4.4`, `1.11.2`, `2.1.1`) son el mismo archivo compuesto: **jQuery 3.7.1 + jQuery Migrate 3.5.2 + la capa de compatibilidad del CRM** (`common/js/jquery-compat-legacy.js`). `jquery-ui-*.js` es **jQuery UI 1.13.3** completo, con efectos y easings. La señalización (`admin/senalizacion`) usa su propio documento con `signage/js/jquery-3.1.1.js`, como el legacy, que ya estaba escrito para jQuery 3.

Con esa combinación:

| API antigua | Estado | Por qué |
|---|---|---|
| `attr('checked'\|'selected'\|'disabled'\|'readonly')`, `attr('value')` (leer y escribir) | **funciona** | La capa del CRM pone `attrHooks` que leen y escriben el estado vivo, como 1.3–1.8. |
| `.removeAttr('checked'\|'selected')` | funciona | Comprobado: desmarca. |
| `.size()`, `.andSelf()`, `.load()`/`.unload()`/`.error()` como eventos | funciona (Migrate) | |
| `.live()`/`.die()`, `$.browser`, `$.boxModel`, `$.curCSS`, `.selector`/`.context` | funciona (capa del CRM) | |
| `.bind`/`.unbind`/`.delegate` | funciona | Siguen en jQuery 3.7 (obsoletas). |
| JSON inválido en `$.getJSON` / `dataType:'json'` | funciona | La capa lo evalúa como 1.3, con aviso. |
| Selectores con `[name=a[]]` sin comillas | funciona | La capa reintenta con comillas. |
| `$(" <b>x</b>")` (HTML con espacio delante) | funciona | |
| jQuery UI: `accordion('option',…)`, `dialog` (con `jquery-ui-dialog-compat.js`), `datepicker`, `sortable`, easings `easeInQuart`…, `effect('highlight')`, `show('slide')` | funciona | jQuery UI 1.13.3 completo. |
| **`$.support.opacity`, `$.support.boxModel` y otras claves quitadas de `$.support`** | **roto** | Son `undefined` en 3.x: `!$.support.opacity` pasa a ser `true` (el caso de colorbox). |
| **`.toggle(fn, fn)` como alternancia de clic** | **roto** | Quitado en 1.9: oculta o muestra el elemento y no llama a las funciones. Migrate 3 no lo restaura. |
| **`.data('events')`** | **roto** | Devuelve `undefined`. |
| **`$.sub()`**, **`on('ready')`**, **pseudoevento `hover`** en `on`/`bind`, **`$(window).offset()`** | **roto** | Quitados en 1.9 / 3.0. |
| jQuery UI: `accordion('activate')`, `tabs('select'\|'add'\|'remove'…)`, `tabs({selected})`, `$.ui.dialog.overlay` | roto | Quitados en jQuery UI 1.10+. |

## 2. Hallazgos

**Resultado:** con el jQuery compuesto, **no queda ningún fallo de jQuery 3 activo** en las pantallas migradas. Hechos verificados:
- el único fallo real que encontró el escaneo, `$.support.opacity` en colorbox, ya está arreglado en las dos copias que se cargan;
- el recorrido de 229 pantallas GET de `admin/` no dio ningún error de JS atribuible a jQuery;
- el resto son APIs obsoletas que hoy funcionan gracias a Migrate y a la capa del CRM.

| archivo:línea | patrón | qué pantalla rompe | dueño | arreglado (commit) o pendiente |
|---|---|---|---|---|
| `public/legacy/system/category3/js/jquery.colorbox.js:12` | `$.support.opacity` (+ `#colorbox` oculto al animar y `$()` en Esc) | colorbox de 画像選択 / テストメール en `promocion/inc/mail_confirm_frm` y `push/push_new`; también lo cargan `clientes/index` y `clientes/reports/visit-csv` | S3 | **arreglado (2e1fcfd, 21c881e)** |
| `public/legacy/system/js/jquery.colorbox.js:23` | `$.support.opacity` | colorbox en `clientes/confirm`, `clientes/form`, `clientes/visit-records/create`, `reservas/create`, `reservas/customer_select` | S1 | **arreglado** (`CRM L13` en el archivo; reparto de S0 tras 2e1fcfd) |
| `public/legacy/system/category3/anketo/js/jquery.colorbox.js:12`, `…/anketo2/js/jquery.colorbox.js:12` | `$.support.opacity` | ninguna: ninguna vista migrada los carga | S3 | pendiente **sin efecto** (copias muertas del legacy) |
| `public/legacy/system/category7/felica/js/jquery.colorbox.js:12` | `$.support.opacity` | ninguna: ninguna vista migrada lo carga | S5 (terminales) | pendiente **sin efecto** |
| `resources/views/admin/operaciones/staff/form.blade.php:27` | `$(window).on('load')` (en 3.x no se dispara si se registra después de `load`) | — | S5 | **sin acción**: se registra fuera de `ready`. Comprobado en el navegador: el foco va a `name_kana` |
| `resources/views/admin/ventas/sales/form.blade.php:93,109,121,131,151` | `.live()` | — | S2 | funciona (capa del CRM). Obsoleto: pasar a `$(document).on()` si se quita la capa |
| `public/legacy/system/js/formToWizard.js:12` (asistentes de `promocion/auto`, `follow`, `reminder`); `resources/views/admin/reservas/menus.blade.php:86,109,171` | `.size()` | — | S1 / S2 | funciona (Migrate). Obsoleto: `.length` |
| `clientes/create`, `operaciones/staff/create` | `attr('readonly')` | — | S2 / S5 | funciona (capa del CRM). Obsoleto: `.prop('readonly')` |
| ~110 pantallas | atajos de evento (`.click()`, `.change()`…), `.bind/.unbind/.delegate` | — | todos | funciona (jQuery 3.7 + Migrate). Solo importa si algún día se quita Migrate o se pasa a jQuery 4 |
| `public/legacy/system/js/cal/yuiloader-dom-event.js` (`reservas/simple/create`), `category3/decomail/js/tiny_mce/classes/dom/DOMUtils.js` (`promocion/mail_mag/mail_template_entry`) | listener de `unload` | — | S1 / S3 | **sin acción**: aviso de Chrome («Permissions policy violation: unload»). Son limpiezas para IE de librerías de terceros; no es de jQuery y no afecta |
| `promocion/mail_mag/base` (QR印刷), `reservas/settings/shop` (各店舗設定) | `attr('checked')` | — | S3 | **no era fallo** (ver §3); ya usan `.prop()` desde 6005d4e / 8584f38 |
| `admin/senalizacion/*` | `signage/js/jquery-3.1.1.js` propio | — | S4 | no aplica: documento propio con jQuery 3.1.1, como el legacy |

**Recomendación (para S1, no urgente):** la capa del CRM y Migrate son las que sostienen todo lo marcado como «funciona». Si en algún momento se quieren quitar, la lista de esta tabla y la del recorrido (atajos de evento, `bind`, `size`, `live`, `attr('readonly')`) es el trabajo previo.

## 3. Correcciones a lo dicho antes

- **QR印刷 (`mail_mag/base`, 6005d4e)** y **各店舗設定 (`reservas/settings/shop`, 8584f38)**: no eran fallos. Con la capa del CRM, `attr('checked')` devuelve el estado real y `attr('checked', true)` marca la casilla aunque se haya tocado. Lo comprobé en el navegador: tras el clic, `$(c).attr('checked') === true`. El cambio a `.prop()` es inocuo y se queda. Los comentarios y `ui-promocion.md` ya están corregidos.
- **colorbox** sí era un fallo real: `$.support.opacity` es `undefined`.

## 4. Cómo se hizo

1. **Escaneo estático** (`Doc/qa/scripts/jq3scan.py`, uso: `python Doc/qa/scripts/jq3scan.py salida.json`): reúne los `<script src>` de las vistas, los resuelve en `public/legacy`, y busca los patrones rotos de la tabla en esos archivos y en los `<script>` en línea. Quedan fuera las librerías de terceros enteras (tiny_mce, ckeditor, highcharts, Chart.js, bootstrap, html2canvas).
2. **Recorrido en el navegador** (`Doc/qa/scripts/jq3_crawl.js`, para `browser_run_code` de Playwright; la lista de URL sale de `php artisan route:list`) de las pantallas GET de `admin/` sin parámetros, sin enviar formularios. Por pantalla recoge:
   - `jQuery.migrateWarnings`, que Migrate rellena aunque esté silenciado;
   - los avisos «JQMIGRATE (legacy)» de la capa;
   - los errores de JS.
