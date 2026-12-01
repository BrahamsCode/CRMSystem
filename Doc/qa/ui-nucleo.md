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
