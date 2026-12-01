# Inventario y migración de UI — S1 Nucleo

Fase de UI moderna (`Doc/planificacion/fase-ui-moderna.md`); guía `Doc/contratos/UI-MODERNA.md`. Carpetas de S1: `admin/nucleo`, layout y cabecera, y en `admin/base` solo la portada y ショートカット (el resto de `admin/base` lo migra S5, en préstamo).

- **Prioridad**: **1** = lo ve todo el personal a diario (login, select, cabecera y portadas), **2** = uso ocasional (お問い合わせ, ショートカット), **3** = sin cambio de aspecto (iframes de gráfico).
- **Migrada**: commit de `l13/nucleo` en que la vista pasó a los componentes `x-ui.*` (o al shell moderno).

| vista | pantalla (ja) | tipo | JS del legacy e ids/clases de los que depende | tablas anchas | prioridad | migrada (commit) |
|---|---|---|---|---|---|---|
| `layouts/legacy` → `layouts/moderna/*` | cabecera, menú lateral y pie de todas las pantallas | layout | `.acN.accordionBlock` (shim de `$.fn.accordion`), `#container .wrap .main`, `body#pTop.pageCategory<N>`, `p.loginName<N>`, `#selectCategory<N>`, お問合せ `window.open('/system/contact/?wintype=no_headers')` | — | **1** | 0f0557a |
| `layouts/legacy-popup` → `layouts/moderna/popup` | ventanas emergentes | layout | `#container .wrap .main`, mismas librerías globales | — | **1** | 0f0557a |
| `layouts/moderno-simple` | (nuevo) layout sin rail para signage/ | layout | jQuery solo con `@section('jquery')` | — | **2** | 0f0557a |
| `nucleo/login` (`moderna/login`, `clasico/login`) | ログイン | formulario | `form1` → POST `/system/login.php`; `admin_id`, `admin_pass`, `logincheck`, `act`, `login`; `#statusMsg`, `#errorMsg` | — | **1** | 0f0557a |
| `nucleo/select` | システム選択 (機能選択) | lista (tarjetas) | `#functionSelect_<cd>`; sin JS (el `vRippleEffect` de la UI 2 queda solo en la cara clásica) | — | **1** | 0f0557a |
| `nucleo/category-top` + `nucleo/partials/portada` | 顧客管理トップ, 販売促進管理トップ, 業務支援管理トップ, マイページ管理トップ, 端末管理トップ | portada + contadores | `$(".ac1").accordion(...)`; enlaces de los contadores a `customer_list.php` (mismas URL) | — | **1** | 0f0557a (portada común: 837a39c) |
| `base/index` | 基本情報管理トップ | portada | `$(".ac1").accordion(...)` | — | **1** | 837a39c |
| `base/bookmarks/index` | ショートカット管理 (登録済み一覧) | lista ordenable | jQuery UI `sortable` sobre `#bookmarkList > li.ui-state-default[cd]`, `containment: '.wrap'`, `placeholder: 'ui-state-highlight'`; AJAX `ajax_bookmark.php` con `bm_<cd>=<n>`; aviso `#result > .tsuchiArea` (easing `easeInQuart`) | — | **2** | 837a39c |
| `base/bookmarks/list` | ショートカット管理 (登録できる機能一覧) | formulario (casillas) | `.submitBtn[frm][mess]` → `jConfirm` → submit de `#form1` / `#resetForm`; `bookmark_<cd>=1`, `act_flg` | — | **2** | 837a39c |
| `nucleo/contact/form` | 要望・お問い合わせ [入力] | popup formulario | límite de 400 caracteres en `#comment` (keydown…); `form1` → `/system/contact/index.php`; `act=up`, `domain` | — | **2** | 837a39c |
| `nucleo/contact/confirm` | 要望・お問い合わせ [確認] | popup ficha | dos formularios (内容を修正 / この内容で送信 con `verify`); `_hidden` devuelve los campos | — | **2** | 837a39c |
| `nucleo/contact/complete` | 要望・お問い合わせ [送信] | popup intermedia | 戻る (si falló) | — | **2** | 837a39c |
| `nucleo/contact/_close`, `_hidden` | 閉じる / campos ocultos | parcial | `window.close()` | — | **2** | 837a39c |
| `nucleo/ui-kit` + `ui-kit/muestras` | UIキット (galería, fuera de producción) | informe | Alpine (tabs, modal, tema) | — | — | 0f0557a |
| `nucleo/graph-bar`, `graph-pie` | gráficos (iframe de los informes) | informe (iframe) | página propia con fondo por parámetro (`$background`) y su librería de gráficos: es contrato con los informes que la incrustan | — | **3** | se queda (sin layout ni CSS del legacy) |

## Comprobación de la tanda (2026-12-01)

- Worktree servido en local con la BD de desarrollo de S1: `base/index`, `bookmarks/index`, `bookmarks/list`, お問い合わせ (popup) a 1440 y 390 px, claro y oscuro: sin errores de consola ni scroll horizontal.
- Flujos usados: reordenar ショートカット arrastrando (AJAX 200, aviso 表示順を更新しました。, orden guardado al recargar); marcar una función y 更新 con `jConfirm` (guardado y restaurado); お問い合わせ vacío (※本文を入力してください。) → 確認 → 送信 (要望を送信しました。, correo al mailpit local).
- CSS puente, a raíz de 来店処理 (S0): campos y botones con altura mínima y relleno vertical en vez de altura fija, para que crezcan juntos cuando la página agranda la letra; el fondo de `jConfirm` se oscurece.
- Componentes: `required` ya no pone el `required` nativo (bloqueaba el envío antes del mensaje del servidor); nuevos `ui-static`, `ui-dl`, `ui-choices`, `ui-actions`.
- Pedidos de S3 vía S0 (2026-12-01): botón 画像選択 de AjaxUpload (`p[id^=contents_img]`, `#photo`, `#photo0`, `#photo2`, `.up_photo`) con aspecto de botón secundario y el texto como `::before` en `puente.css`, sin tocar ids ni JS; comprobado subiendo un JPG en `clientes/photos/create` (AjaxUpload pone su input encima, miniatura en `#gazou1`). `public/legacy/system/js/jquery.colorbox.js` (copia común) con el mismo arreglo para jQuery 3 que S3 hizo en la de category3 (2e1fcfd); el layout no lo carga: el `?v=filemtime` va en las vistas de S2.

## Paso 3: reserva web pública (préstamo de S2, 2026-12-01)

Fuente: `publico/reservas/{index,check}.blade.php` (`PublicReservationController`, `routes/publico/reservas.php`), servidas en `r/` y en su alias `reserve/` con los mismos archivos. Es la cara que ve el cliente final, casi siempre en el móvil.

| Vista | URL | Qué es | JS e ids que hay que conservar |
|---|---|---|---|
| `publico/reservas/index` | `r/index.php`, `reserve/index.php` (y `/` → `index.php`) | Web予約: tienda → スタッフ → メニュー → 日時 → 確認・顧客情報 | `main.js` (siempre `/r/js/main.js`): `#reserve_form` (`start_date`, `end_date`, `sess`), `#shop_choice` (radios `shop_cd`, `#shop_cd_N`), `#staffArea`/`#staff_choice` (los pinta el JS: `.staffBox > .staffImg + .radio > input[name=staff_cd]#staff_cd_N + label`), `#menuArea`/`#menu_choice` (`.menuBox > .menuImg + .radio > input[name="menu_cd[]"][price] + label + .price`), `#reserveStatusDisp`, `#freeReserveBtn`, `#errorMsgArea`/`#errorMsg`, `#select*Annotation`, `#scheduleResult` (lo pinta el JS: `#changeDateMonthPrev/Next`, `#calendarArea > table#calendar`, `.scheduleChangePrev/Next`, `button.reserveIcon[data-date][data-time]` con `.active`), `#reserveBtnArea`/`#reserveBtn` (oculto hasta elegir hueco), `#confirmDialog` (se muestra ocultando `.container`), `#reserveDetails`, `#customerForm` (`name`, `name_kana`, `mail`, `tel`, `free_koumoku[N]`, `customer_cd`, `token`), `#btnSaveOk`, `#btnClose`, `#btnMyReserves`; `var defaults`, `var shopArray` |
| `publico/reservas/check` | `r/check.php`, `reserve/check.php` | 登録済み予約一覧 del socio, con 取消 | `check.js`: `#sess`, `.btnCancelReserve[scd][cd]`; vuelta `./index.php?…` |

Comunes (`/r/js/common.js`): `myAlert`/`myConfirm` con **BootstrapDialog** (marcado `.modal.bootstrap-dialog`, `.modal-backdrop`, `.btn`) y `showLoadingDivision()` (`.loading_frame`, `.windows8_wrap`, `.container.blur`). Los radios y casillas los envuelve **iCheck** (`div.iradio_square-green` / `div.icheckbox_square-green` con `checked`, `hover`, `disabled`); el JS escucha sus eventos (`ifClicked`, `ifChecked`).

**Contrato que no cambia:** URL, parámetros (`shop_cd`, `staff_cd`, `menu_cd[]` en la entrada; `sess`, `selectedDate`, `selectedTime`… en los AJAX), nombres de campos, el `token` de `r/`, los correos, los textos y el comportamiento. Por eso **el JS del legacy (jQuery 1.11, bootstrap.js, bootstrap-dialog.js, iCheck, `common.js`, `main.js`, `check.js`) se queda tal cual**; lo que se sustituye es la capa visual.

**Plan:**
- Fuera Bootstrap CSS, `bootstrap-dialog.min.css`, los skins de iCheck, `css/main.css` y `loading.css`. Entra una hoja propia, `resources/css/publico/reserva.css` (entrada de Vite aparte, solo con los tokens: no carga el CSS del panel), que pinta el mismo marcado.
- Marca de la tienda: el nombre de la tienda elegida en la cabecera (dato que ya muestra el legacy; `tb_shop` no tiene logo, y no se añaden campos).
- Móvil primero: tiendas, スタッフ y メニュー como tarjetas que se tocan enteras (la etiqueta cubre la tarjeta), tabla de huecos con la columna de horas fija y scroll propio, barra inferior fija con safe-area, diálogos a ancho de pantalla. Modo oscuro según el sistema (`prefers-color-scheme`).

**Hecho (2026-12-01):** las dos vistas cargan solo `@vite('resources/css/publico/reserva.css')` (parcial `publico/reservas/partials/head`, con `data-mode` según `prefers-color-scheme`); mismo JS y mismo marcado de campos e ids. Cabecera fija con la marca (nombre de la tienda elegida, con un listener de `ifChecked` que no toca `main.js`). Comprobado en el navegador a 390 y 1440 px, claro y oscuro, sin scroll horizontal ni errores de consola: elegir tienda, スタッフ, 指名無し, メニュー, cambiar de semana y de mes, elegir hueco, 予約内容の確認, 戻る, 予約する → myConfirm → 予約登録完了 (mismo POST a `ajax_reserveRegister.php`), aviso 登録済み予約 del socio, `check.php` con 取消 → myConfirm (キャンセル). Pruebas: `PublicReservationTest` y `AppviewReservationTest` (12).

