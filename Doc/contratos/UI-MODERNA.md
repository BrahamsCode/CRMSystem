# UI moderna: guía y contrato (S1, paso 0)

> Fase: `Doc/planificacion/fase-ui-moderna.md`. Regla: `CONVENCIONES.md` §0 «UI: moderna» (Antony, 2026-11-30).
> Galería viva: **`GET /system/ui-kit`** (fuera de producción, con sesión). Tema por defecto: **Coral** (mockups de `Doc/mockups/modulo-clientes/`).

La BD, las rutas, los campos, los textos en japonés y la función **no cambian**. Cambia la cara: tokens CSS, layout nuevo con rail de módulos, componentes Blade y un CSS puente que moderniza las vistas aún no migradas.

## 0. Qué hay

| Pieza | Dónde |
|---|---|
| Interruptor | `config('crm.ui')` ← `CRM_UI=moderna\|legacy` (por defecto `moderna`). Solo para comparar durante la fase; se quita en el paso 2 |
| Botón 旧デザイン | Barra superior moderna (`layouts/moderna/topbar`): misma pantalla en la UI anterior, `rtrim(config('crm.ui_alterna_url'), '/') . request()->getRequestUri()`, misma pestaña. `CRM_UI_ALTERNA_URL` vacía (por defecto, producción) = sin botón; no sale en popups ni en el login (Antony, 2026-12-01) |
| Layout del panel | `layouts.legacy` → `layouts/moderna/panel` (`nav`, `topbar`, `theme-menu`, `head`); con `CRM_UI=legacy`, `layouts/legacy/clasico` |
| Popup | `layouts.legacy-popup` → `layouts/moderna/popup`; clásico en `layouts/legacy/popup-clasico` |
| Layout simple | `layouts.moderno-simple`: sin rail ni menú del panel (gestión de `signage/`, S4) |
| Componentes | `resources/views/components/ui/*.blade.php` (`<x-ui.*>`) |
| CSS | `resources/css/app.css` → `ui/tokens.css`, `ui/base.css`, `ui/puente.css`, `ui/componentes.css`, `ui/paginas.css`, `ui/shell.css` |
| JS | `resources/js/app.js` (Alpine + collapse), `ui/theme.js` (tema), `ui/legacy.js` (retoques del contenido legacy) |
| Iconos | `App\Support\Ui\Icons` (trazos de Lucide, licencia ISC) y `<x-ui.icon name="…" />` |
| Pantallas rediseñadas | login (`admin/nucleo/moderna/login`), `select.php` y portadas (`admin/nucleo/category-top`) |
| Pruebas | `tests/Feature/Nucleo/LayoutTest.php` («UI moderna: …»), `LoginTest`, `CategoryTopTest`, `UiModernaArquitecturaTest` |

**Páginas públicas (paso 3):** la reserva web (`r/`, `reserve/`) usa su propia entrada de Vite, `resources/css/publico/reserva.css` (tokens + estilos del marcado del legacy, sin el CSS del panel). El JS del legacy no cambia. Inventario y contrato en `Doc/qa/ui-nucleo.md` §«Paso 3».

## 1. Tokens

Todo color, radio, sombra y tipografía es una variable `--crm-*` (`ui/tokens.css`). Las utilidades de Tailwind compilan a esas variables (`@theme inline` en `app.css`), así que el tema cambia **en caliente** con atributos en `<html>`, sin recompilar:

| Atributo | Efecto |
|---|---|
| `data-mode="dark"` | modo oscuro (también vale en un contenedor: la galería lo usa) |
| `data-theme="azul\|ambar\|minimal\|washi"` | otras propuestas de los mockups; sin atributo = Coral |
| `data-category="N"` | acento del módulo (solo en Coral): 0 基本情報 verde, 1 顧客 rojo, 2 販売 ámbar, 3 販促 morado, 5 業務支援 azul, 6 マイページ violeta, 7 端末 cian, 9 予約 verde azulado, 12 SNS rosa |

Cada usuario elige el modo (ライト/ダーク/自動) y el tema en el botón ☀/☾ de la barra superior; se guarda en `localStorage` (`crm-ui`), por navegador. No hay columnas nuevas.

| Utilidad Tailwind | Variable | Uso |
|---|---|---|
| `bg-paper` / `bg-surface` / `bg-surface2` | `--crm-paper`, `--crm-surface`, `--crm-surface-2` | fondo de página / tarjeta / cabecera de tabla |
| `text-ink` / `text-muted` / `text-faint` | `--crm-ink`, `--crm-muted`, `--crm-faint` | texto / secundario / terciario |
| `border-line` / `border-line-strong` | `--crm-line`, `--crm-line-strong` | bordes / borde de campos |
| `bg-accent` `text-on-accent` `bg-accent-soft` `text-accent-fg` | `--crm-accent…` | acento del módulo |
| `text-danger` `bg-danger-soft`… (`success`, `warning`, `info`) | `--crm-danger…` | estados |
| `rounded-card` / `rounded-ctl` | `--crm-radius-card` / `--crm-radius-ctl` | esquinas |
| `shadow-xs…lg` | `--crm-shadow-*` | sombras |
| `font-sans` / `font-heading` | `--crm-font-sans` / `--crm-font-head` | Manrope (latín, empaquetada con npm) + fuente japonesa del sistema |
| `dark:` | `[data-mode=dark]` | variante oscura (rara vez hace falta: los tokens ya cambian) |

**Reglas:** nada de colores sueltos (`#c00`, `rgb()`, `style="color…"`) en las vistas: tokens o componentes. Medidas en px dentro de CSS propio (Bootstrap 3 del módulo schedule fija `html{font-size:10px}` y rompería los `rem`); las utilidades de Tailwind sí se pueden usar en vistas sin BS3.

## 2. Layouts: el contrato no cambia

Las vistas siguen igual (`@extends('layouts.legacy')` y las mismas secciones `title`, `menu`, `css`, `js`, `content`, `body_class`, `wrapClass`, `top_page`, `jquery`, `jquery_ui`, `ui_version`). El shell moderno conserva lo que leen las pruebas y los JS:

- `<body id="pTop" class="pageCategory<N>…">` igual que el legacy (los atributos nuevos van en `<html>`: `data-ui`, `data-category`, `data-mode`, `data-theme`).
- El contenido va en `#container.crm-legacy > .wrap[.oneColumn][.wrapClass] > .main`.
- Rail: `id="selectCategory<N>"` por módulo, mismos permisos que las pestañas (`LegacyUi::visibleModules`).
- Menú del módulo: desde `config/menu/<clave>.php` con los mismos filtros (hijo, nieto, permisos). Cada bloque es `<div class="acN accordionBlock crm-group" data-open="0|1">`; se abre solo el bloque de la página actual (o el que la vista abra con `$(".acN").accordion('option', 'active', 0)`: el `<head>` moderno reemplaza `$.fn.accordion` por un shim que abre el grupo y nunca lanza «cannot call methods on accordion prior to initialization»).
- `<p class="loginName<N>"><b>LOGIN NAME</b><span>…</span></p>` en el menú.
- Barra superior: ruta (総合トップ › módulo › página, del `<title>`), tienda actual, 仕入れ, ショートカット (tb_bookmark con permisos), お問合せ (`window.open('/system/contact/?wintype=no_headers', …)`), サポート (dominio crm-s), tema y usuario (総合トップ, ログアウト). **Cambio de tienda:** el legacy no lo tiene (la tienda sale del staff al entrar; se sale y se entra con otro staff), así que no se añadió.
- Librerías globales que las vistas dan por cargadas (`Doc/qa/ui-operaciones.md` §2.6): jQuery de `@section('jquery')` (por defecto `jquery-1.3.2.min.js` = 3.7.1 + Migrate), jQuery UI de `@section('jquery_ui')`, `jquery-ui-dialog-compat.js`, `default.js`, **`jquery.alerts.js` siempre** (antes solo con la UI 2) y el CSRF de jQuery y de los `<form method="post">` (`layouts/legacy/csrf`). No se cargan `scrollsmoothly.js`, `iepngfix.js`, `crm2.js` ni `vRippleEffect`.
- **No se carga ningún `/system/css/*`.** Los CSS de widgets que enlaza cada vista en su `@section('css')` (`jquery.alerts.css`, `popInline.css`, `colorbox.css`, `calendar.css`, BS3 de schedule…) siguen cargándose hasta que su módulo los quite en el paso 1.
- Impresión: `@media print` oculta rail, menú, barra y pie; el contenido queda a ancho completo.
- Móvil (< 1024 px): rail + menú en un cajón (botón ☰, Esc o el fondo lo cierran); sin menú de módulo, el rail se abre con nombres.

`layouts.moderno-simple`: `title`, `heading`, `home`, `actions`, `css`, `js`, `content`, `body_class`; `@section('jquery', …)` carga jQuery + CSRF (sin ella no carga nada del legacy); `@section('legacy', '1')` envuelve el contenido en `.crm-legacy` para usar el puente.

## 3. Componentes `<x-ui.*>`

| Componente | Props principales | Ejemplo |
|---|---|---|
| `page-header` | `title`, `description`; slot `actions` | `<x-ui.page-header title="顧客検索"><x-slot:actions>…</x-slot:actions></x-ui.page-header>` |
| `card` | `title`, `description`, `flush`; slots `actions`, `footer` | `<x-ui.card title="基本情報">…<x-slot:footer>…</x-slot:footer></x-ui.card>` |
| `section` | `title`, `level` | sustituye a `<p class="h2Title">■…</p>` |
| `button` | `variant` primary\|secondary\|danger\|ghost, `size` sm\|md\|lg, `href`, `type`, `icon`, `iconRight`, `block`, `iconOnly` | `<x-ui.button variant="primary" type="submit" name="enter" value="この内容で登録する">この内容で登録する</x-ui.button>` |
| `field` | `label`, `for`, `help`, `error`, `required`, `inline` | envuelve un control propio (`<select>` del legacy, grupos de radios) |
| `input` / `select` / `textarea` | `name`, `id`, `label`, `help`, `error`, `required`, `invalid`; `select`: `options`, `selected`, `placeholder` | `<x-ui.input name="title" label="店舗グループ名" :value="$title" :error="$check->text('title')" />` |
| `checkbox` / `radio` | `name`, `value`, `label`, `checked`, `id` | `<x-ui.radio name="sex" value="女性" label="女性" :checked="$sex === '女性'" />` |
| `table` + `th` | `empty`, `emptyDescription`, `scroll`, `caption`; slots `head`, `foot`; `th`: `href`, `direction` asc\|desc, `numeric` | cabecera fija, scroll propio, estado vacío si no hay filas |
| `pager` | `paginator` (Laravel) **o** `page`, `last`, `url` (closure) | `<x-ui.pager :page="$page" :last="$maxpage" :url="fn ($p) => $base . '&page=' . $p . '&kensu=' . $kensu" />` |
| `tabs` + `tab-panel` | `tabs` [clave ⇒ texto] o [clave ⇒ [label, href]], `active` | Alpine en la página, o enlaces (una URL por pestaña, como el legacy) |
| `badge` | `variant` neutral\|accent\|success\|warning\|danger\|info, `plain` | `<x-ui.badge variant="success">登録済</x-ui.badge>` |
| `alert` / `flash` | `variant`, `title`, `dismissible`; `flash` lee `session('status'\|'success'\|'warning'\|'error')` | `<x-ui.alert variant="danger" title="入力内容を確認してください">…</x-ui.alert>` |
| `modal` | `name`, `title`, `size` md\|lg, `show`; slot `footer` | abrir: `$dispatch('open-modal', 'nombre')`; cerrar: Esc, fondo, ✕, `close-modal` |
| `empty` | `icon`, `title`, `description`; slot (acciones) | `<x-ui.empty icon="search" title="該当するデータはありません" />` |
| `stats` + `stat` | `label`, `value`, `unit`, `icon`, `hint`, `href` | métricas de portada |
| `toolbar` | slot (campos), slot `actions` | filtros encima de una lista (dentro del `<form>` de la pantalla) |
| `icon` | `name`, `size`, `stroke`, `class` | nombres en `App\Support\Ui\Icons::PATHS` |

`required` marca la etiqueta (必須) y pone `aria-required="true"`, **sin** el `required` nativo: la validación sigue siendo la del servidor, con los mensajes del legacy (el navegador no debe bloquear el envío antes).

Todos los componentes aceptan atributos extra (`id`, `name`, `onclick`, `data-*`, `x-*`), que pasan al elemento: así se conservan los ids y nombres que leen el servidor y los JS.

**Props con valores de PHP: siempre `:prop="…"`, nunca `prop="{{ … }}"`** (aviso de S3). Blade escapa el valor de un atributo de componente y el componente lo vuelve a escapar al pintarlo con `{{ }}`: `<x-ui.button href="{{ $url }}">` saca `&` como `&amp;amp;` y el enlace se rompe. Se escribe `:href="$url"`, `:href="route(...)"`, `:title="$pageTitle . ' 登録'"`. Vale para cualquier prop de `@props` (`title`, `description`, `label`, `error`, `help`, `href`, `value`…). Los atributos que **no** son props pasan por `$attributes` y se escapan una sola vez: `onclick="submitChk2({{ $n }})"` está bien. Lo comprueba la prueba de arquitectura (§7, punto 4).

## 4. CSS puente

`ui/puente.css`, capa `puente` (por debajo de `components` y `utilities`; el CSS propio de cada página, sin capa, gana siempre). Actúa solo dentro de `.crm-legacy`:

- Reproduce el reset de `base.css` del legacy (márgenes 0, `div`/`table` centrados **solo en horizontal** (`margin-inline: auto`: en vertical centraba los items de una rejilla o un flex), listas sin viñeta, `fieldset` con `min-width: 0`, `select`/`input`/`textarea` con `max-width: 100%`) y **deja `content-box`** (geometría en px de `add.shift.js`, `dtree`, popups).
- `.contents` → tarjeta; `.h2Title`/`.h2TitleLeft`/`.h3Title`/`.h4Title` → títulos con barra de acento (el ■ inicial se envuelve en `<span class="crm-mark">` y se oculta, `ui/legacy.js`; el texto sigue en el HTML).
- Tablas `tableBox*`, `tablebox`, `calenderTable`, `tableDisp`, `table.table`: bordes, cabecera gris, hover en listas. En móvil, las listas hacen scroll dentro de la tabla y los formularios en tabla (`th` + `td`, sin `thead`) se apilan.
- Campos (`input`, `select`, `textarea`, anchos `input3S…inputL`, `writeArea`), `.Ng` (error de `LegacyCheck`), `#errorCom`, `.error_area`, `.success_area`.
- Botones: `submit` = principal; `戻る`, `書き直す`, `キャンセル`, `閉じる`, `クリア`, `リセット` = secundario; `削除` = peligro (por el `value`); `btnStyle*`, `backBtnStyle*`, `existBtn`, `a.btn`; `.btnBox`, `.btnBox2`.
- Paginador de `LegacyHtml::pager` (`ul.btnBox2`, `li.now b`, GIF de 戻る/次へ sustituidos por texto), `.pagination` de Bootstrap.
- Pestañas `.tabHeadline`/`.tabBody` (activa = `.now/.active/.selected/.on` o sin `style` en línea, que es como marca el legacy las inactivas).
- Utilidades del legacy (`m0`, `mB10`, `textCenter`, `bold`, `text2L`, `WD200`, `floatLeft`…) y las que ocultan (`displayNone`, `dl.toolTip .toolTipBody`, `.couponDispChild`, `#printImg`, `#popWindow`, `#popFormWrap`, `#newYoyakuList`): las usan los JS.
- Widgets: `jquery.alerts` (`#popup_container`), jQuery UI dialog y **datepicker** (`#ui-datepicker-div`: fondo, borde, sombra, hoy = acento suave, elegido = acento, 日 rojo y 土 azul, modo oscuro). El datepicker va **sin capa** y con el id delante, para ganar también al tema de jQuery UI que aún enlazan algunas vistas sin migrar.
- Modo oscuro de los widgets: `jquery.alerts` (jAlert/jConfirm) y jQuery UI ya van con tokens; el **marco de CKEditor 4** (barra, bordes, iconos invertidos) también, sin capa y con `:root[data-mode='dark']` delante para ganar al skin. El área de edición y los paneles de sus listas siguen claros.
- **Calendario YahhoCal (YUI 2)**: sustituido por `resources/js/ui/fecha.js`, que define `window.YahhoCal` con la misma API (`format.delimiter`/`padZero`, `render(id[, mes, día, insertId])`) y el mismo valor en el campo (`2009/12/01` con `padZero`). Las vistas siguen con `onclick="format1(this.id);"` y ya no cargan `js/cal/*` ni `calendar.css` (lo vigila la prueba de arquitectura). Calendario con tokens (`.crm-cal`, en `componentes.css`). Los festivos de `GCalHolidays.js` no se portan: su API de Google se cerró en 2014.
- Fuera del puente, `base.css` limita también `select`/`input`/`textarea` a `max-width: 100%` en todo el layout moderno.

No cubre lo que el JS pinta con estilos en línea (`creatForm()`, `dtree.js`, `#appendArea`/`#popwindow`, `.reserve` de `add.shift.js`): se estiliza por id/clase en el paso 1 (ui-operaciones.md §2.8).

### CSS propio de un módulo

Cada módulo tiene **un** archivo suyo, `resources/css/ui/<modulo>.css`. `app.css` ya los importa todos, entre `paginas.css` y `puente.css`, en este **orden fijo**: `clientes`, `reservas`, `ventas`, `promocion`, `mypage`, `contenido`, `operaciones`, `nucleo` (los que no se usaban se crearon vacíos, con su cabecera). **Nadie vuelve a tocar `app.css`**: cada sesión edita solo su archivo (cada línea nueva en `app.css` daba un conflicto en cada fusión). Un módulo nuevo se pide a S1. Solo para lo que no se pueda hacer con utilidades de Tailwind ni con `x-ui.*`, y **sin colores sueltos**: tokens `--crm-*` (o `color-mix()` sobre ellos), para que funcione con los cinco temas y el modo oscuro. Las reglas van dentro de `@layer components { … }` y con clases `crm-…` propias de la pantalla; nada de selectores globales (`table`, `input`…). Lo común a varios módulos va en `paginas.css` (S1).

## 5. Cómo migrar una vista (paso 1)

1. Quitar las `<table>` de maquetación, `<font>`, `style=` sueltos, imágenes de botón y títulos con GIF.
2. Títulos ■ → `x-ui.section` o `x-ui.card title`; formularios → `x-ui.field`/`input`/`select`; listas → `x-ui.table` + `x-ui.pager`; fichas → `x-ui.tabs`; popups de selección → `x-ui.modal` si compensa (sin cambiar lo que se envía).
3. **Conservar** `name`/`id` de formularios y campos, valores, `action`, `method`, `onsubmit`, `onclick`, los ids y clases que lean los JS (§6), los textos en japonés y el orden de los campos.
4. Quitar los `<link href="/system/css/…">` de la vista y, al cerrar el módulo, añadirlo a `MODULOS_MIGRADOS` (§7).
5. Ajustar solo las pruebas que miran marcado viejo (clases, estructura); las de textos, campos, datos, permisos y respuestas no se debilitan.
6. Ver la vista en el navegador a 1440 y 390 px, claro y oscuro, sin scroll horizontal ni errores de consola, y usar su flujo principal.

### Lista (`admin/base/shop-categories/index`)

Antes:
```blade
<div class="contents">
<p class="h2Title">■店舗グループ一覧</p>
<p class="textCenter">{{ $rows->count() }}件の該当結果を表示しています。</p>
<table class="tableBox2">
  <tr><th>店舗グループ名</th><th>修正・削除</th><th>並び</th></tr>
  @foreach ($rows as $i => $row)<tr{!! $i % 2 != 0 ? ' class="tableBg"' : '' !!}><td>{{ $row->title }}</td>…</tr>@endforeach
</table>
</div>
```
Después:
```blade
<x-ui.card title="店舗グループ一覧" :description="$rows->count() . '件の該当結果を表示しています。'" flush>
<x-ui.table empty="店舗グループはありません">
  <x-slot:head><tr><th scope="col">店舗グループ名</th><th scope="col">修正・削除</th><th scope="col">並び</th></tr></x-slot:head>
  @foreach ($rows as $row)<tr><td>{{ $row->title }}</td>…</tr>@endforeach
</x-ui.table>
</x-ui.card>
```

### Formulario (misma vista, alta)

Antes:
```blade
<form method="post" name="form1" id="form1" class="form" action="shop_category.php" onsubmit="return submitChk()">
<table class="tableBox"><tr><th>店舗グループ名</th>
<td><input type="text" name="title" id="title" class="writeArea" value="{{ $title }}" /></td></tr></table>
<div class="btnBox"><input type="submit" name="enter" id="reivse" class="btnStyleM" value="この内容で登録する" />
<input type="hidden" name="act" value="new" /></div>
</form>
```
Después (mismos `name`, `id`, `action`, `onsubmit` y valor del botón):
```blade
<form method="post" name="form1" id="form1" action="shop_category.php" onsubmit="return submitChk()">
<x-ui.card title="店舗グループ 登録">
  <x-ui.input name="title" id="title" label="店舗グループ名" :value="$title" :error="$check?->text('title')" />
  <x-slot:footer>
    <input type="hidden" name="act" value="new" />
    <x-ui.button variant="primary" type="submit" name="enter" id="reivse" value="この内容で登録する">この内容で登録する</x-ui.button>
  </x-slot:footer>
</x-ui.card>
</form>
```

### Ficha con pestañas (`admin/operaciones/staff/show`)

Antes: `<p class="tabHeadline"{!! $tabStyle('2') !!}><a href="{{ $tabUrl('2') }}">スタッフ情報2</a></p>` … `<div class="tabBody">…</div>`.
Después (enlaces: cada pestaña sigue siendo una URL del servidor):
```blade
<x-ui.tabs :active="$tab" :tabs="['' => ['label' => 'スタッフ情報1', 'href' => $tabUrl('')], '2' => ['label' => 'スタッフ情報2', 'href' => $tabUrl('2')], '3' => ['label' => '交通費情報', 'href' => $tabUrl('3')]]" />
<x-ui.card>…contenido de la pestaña…</x-ui.card>
```
Si las pestañas cambian con JS (`send_tab()` de `clientes/show`), se deja el `onclick` en un `<button>` propio con las clases `ui-tabs__tab` hasta reemplazar el JS (con prueba).

### Informe (`admin/clientes/reports/*`)

Cabecera con `x-ui.page-header` (título, periodo en `description`, botones CSV/印刷 en `actions`), métricas con `x-ui.stats`/`x-ui.stat`, tablas con `x-ui.table` (`th numeric` para cifras, clase `tnum`). La hoja de impresión: el shell ya oculta la navegación; si el legacy imprimía, comprobar `@media print` de la vista.

### Popup (`layouts.legacy-popup`, p. ej. `admin/nucleo/contact/form`)

Sigue con `@extends('layouts.legacy-popup')` (el shell moderno del popup no tiene rail). Dentro, igual que un formulario: `x-ui.card`, `x-ui.field`. Lo que vuelve a la ventana madre (`window.opener…`, `popUpWinReloadClose`) no cambia. Si es un selector de dato (店舗, 顧客…), puede pasar a `x-ui.modal` en la pantalla madre, enviando los mismos campos.

## 6. Qué conservar por el JS

- **Formularios por nombre** (`document.form1`, `form_search`, `sche_body`, `form_change_page`, `ichiran_form`): `name` del `<form>` intacto.
- **Ids y clases que leen los JS**: `.acN`/`.accordionBlock` (menú, ya en el shell), `#printArea`, `#screen_image`, `.timeTable`, `.reserve`, `td.staffCD`, `div.center-block`, `#calendarControlWrap`, `.submitWrap`, `#modal<cd>`, `.modal-body`, `.modal-footer`, `*_select`, `#appendArea`, `#popwindow`, `#popWindow`, `#popFormWrap`, `#bookmarkAreaList`…, y los `data-*` de las tablas de シフト (ui-operaciones.md §2.1).
- **Geometría en px**: no cambiar `padding`, `border` ni `box-sizing` de `.timeTable`, `.reserve`, `td.staffCD` sin revisar `add.shift.js`; la cuadrícula sigue dentro de un contenedor con scroll propio.
- **Bootstrap 3 de schedule** (`shifts/day`, `shifts/month`, `working/report`): se carga en la vista y redefine `body`, `.btn`, `.modal`…; el shell no usa esas clases y mide en px, así que no se rompe. Paso 1: modal de Alpine conservando `.modal-body`, `.modal-footer`, `*_select` y `[name=…]` (recomendación de S5).
- **Impresión de 日別シフト**: su `<style>` en línea oculta `#header`, `.leftNavi`, `.main2`, que no existen en el shell moderno; el `@media print` del shell ya oculta la navegación. Revisar el resultado al migrar.
- **`.h2Title`**: el ■ queda en un `<span class="crm-mark">`; `$('.h2Title').text()` sigue devolviendo el texto completo.

## 7. Prueba de arquitectura

`tests/Feature/Nucleo/UiModernaArquitecturaTest.php`:
1. `layouts/moderna`, `layouts/moderno-simple` y `components/ui` no enlazan `/system/css/` (ni `legacy/system/css/`).
2. **Ninguna vista de un módulo migrado enlaza `/system/css/`**: lista `MODULOS_MIGRADOS` (hoy `['nucleo']`). Quien cierre su módulo en el paso 1 lo añade. Hoy la incumplen 5 vistas de `base`, 6 de `clientes`, 4 de `operaciones`, 11 de `promocion` (entre ellas `push_new` y `anketo_answer_analyze`), 9 de `reservas`, 3 de `terminales` y 6 de `ventas`.
3. Sin colores sueltos en `components/ui` ni en `layouts/moderna`.
4. Ninguna vista de `admin`, `layouts` ni `components` pasa `{{ }}` a un prop de `x-ui.*` (lee los `@props` de cada componente; ver §3).

Además, `LayoutTest` comprueba en el HTML de una pantalla real que el layout moderno no carga `/system/css/`.

## 8. Vite: compilar en un worktree y `public/build`

- `public/build` está **fuera de git**. Compilar en el worktree: `bash scripts/en-docker.sh npm run build` (Node 24 de la imagen `crmsystem2-app`, como uid 1000). Si `node_modules` o `public/build` son de root (instalaciones viejas), devolverlos a 1000 con `docker run --rm -v "$PWD/public_html:/var/www" crmsystem2-app chown -R 1000:1000 /var/www/node_modules /var/www/public/build`.
- `npm run build` guarda la **huella** de los fuentes (md5 de `package-lock.json`, `vite.config.js`, `resources/css`, `resources/js`) en `public/build/.fuente` (`postbuild` → `vite-huella.mjs`).
- `scripts/en-docker.sh` calcula esa huella antes de cada comando (salvo `npm`/`node`/`composer`): si `public/build` no corresponde, copia el del principal **solo si tiene la misma huella**; si no, compila en el worktree (con `npm ci` si falta `node_modules`). Así no se usa un build viejo copiado ni uno de antes de un merge. Las vistas Blade no entran en la huella: tras usar una clase de Tailwind nueva en una vista, `npm run build` antes de mirarla.
- **Integración (S0):** después de cada merge con cambios de CSS/JS, `npm run build` en el checkout principal como apache, para que :8081 sirva el build nuevo (y escriba su `.fuente`, que los worktrees reutilizan).
- **Producción:** etapa `assets` del `Dockerfile` (`node:24-trixie-slim`: `npm ci` + `npm run build` con `package*.json`, `vite.config.js`, `vite-huella.mjs`, `resources/` y `app/Support/Ui`); la imagen final copia solo `public/build`, sin Node. Fuentes: `@fontsource-variable/manrope` (npm), sin CDN.

## 9. Lista de comprobación de cada vista

- 360 px sin scroll horizontal de la página; tablas anchas con scroll propio.
- Contraste AA (los tokens lo cumplen en claro y oscuro); foco visible (anillo del acento).
- `<label>` en cada campo (los componentes lo ponen con `for`); botones de verdad, no imágenes clicables.
- Estados: hover, foco, deshabilitado, vacío (`x-ui.empty` / `table empty`), error (`field error`, `aria-invalid`).
- Claro y oscuro; los 5 temas no se rompen (solo tokens).
- Impresión limpia si el legacy imprimía.

## 10. Decisiones del paso 0

- Sin preflight de Tailwind (solo `theme` y `utilities`): el contenido legacy depende de su propio reset.
- Capas: `theme < base < puente < components < utilities`; el shell, sin capa (gana a los CSS de página, p. ej. BS3).
- `jquery.alerts.js` se carga siempre en el layout moderno (S5: `bookmarks/list` lo usaba sin cargarlo).
- Modo por defecto: claro (el tema Coral de los mockups); `自動` sigue al sistema.
- Las otras propuestas (azul, ámbar, minimal, washi) usan su propio acento en todos los módulos; Coral usa el de cada módulo.
- Textos nuevos solo de navegación (総合トップ, ショートカット, 表示テーマ, ライト/ダーク/自動, nombres de tema) y el resumen de cada módulo en `select.php` y portadas (`LegacyUi::MODULE_DESCRIPTIONS`): **revisar con Japón**.
- Portadas: sin `coverN.gif`; métricas enlazadas (mismas URL del legacy) y el menú del módulo en tarjetas.
