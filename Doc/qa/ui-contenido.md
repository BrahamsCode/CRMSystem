# Inventario de UI: contenido y terminales (S4)

**Fase:** UI moderna (`Doc/planificacion/fase-ui-moderna.md`), «Mientras tanto». Es solo inventario: no se tocó ninguna vista ni CSS. Rama `l13/contenido` sobre `laravel13` 2717b7d, 2026-11-30.

## Resumen

- **Vistas de gestión:** 81 archivos.
  - `admin/mypage`: 25.
  - `admin/terminales`: 24.
  - `admin/senalizacion`: 32. Son 26 archivos de pantallas del legacy en `screens/*.php` (11 pantallas con sus `-head` y `-scripts`), más el layout y sus parciales.
- **Fuera (contrato):** los 48 fragmentos de diseño de `admin/senalizacion/designs/`, `admin/senalizacion/pdf/billing` y las 21 vistas de `publico/senalizacion` (8 Blade y 13 `signage-view/*.php`).
- **マイページ pública:** son las 18 vistas de `publico/integraciones/appview`, de S5. Van en la sección final, para el paso 3.

**Layouts:**
- `admin/mypage` y `admin/terminales` usan `layouts.legacy` o `layouts.legacy-popup`. Pasan al shell nuevo de S1 sin tocarlas.
- **signage/ tiene su propio layout:** `admin/senalizacion/layout.blade.php`, con su menú lateral y `/signage/css/{base,signage,signage_extlink}.css`, ya responsive (hamburguesa `#menuLink`/`#menu`/`#layout`).
  - No hereda el shell de S1.
  - Su migración es aparte: o se pasa a `layouts.legacy`, o se le aplica el tema dentro de su propio layout.
  - **Esto lo decide S0.**
  - Además, su cuerpo es PHP plano (`screens/*.php`) pintado por `SignageLegacyView::screen()`, no Blade con componentes.

**JS común:**
- `.ac1`…`.ac8`: es el acordeón del menú lateral (`left_navi`), que reabre la sección del módulo. Aparece en casi todas las vistas de `layouts.legacy`. Desaparece cuando el menú lo pinte el shell de S1 desde `config/menu/*.php`. No es JS de la pantalla, así que abajo no se repite.
- `kensuSet()` (`partials/kensu-select`): el select de 件数 recarga la página con `?kensu=`.
- La paginación está en `partials/pagination` y `paper-cards/partials/pagination`.

**Bibliotecas del legacy que siguen en uso:**

| Biblioteca | Pantallas |
|---|---|
| jQuery UI `dialog` | マイコレ, ペーパーサイネージ |
| jQuery UI `datepicker` (+ `ui.datepicker-ja`, `gcalendar-holidays`) | ガチャリン |
| jQuery UI `sortable` 1.8rc3, con 1.3.2 y `drag_io.js` | 放映プログラム |
| `ajaxupload-3.5` | オススメ, 求人, 電子看板 |
| `popupwindow-1.8` / `1.8_vizan` (`new $pop(url,…)`, popup en iframe) | 電子看板 |
| `jquery.maskedinput` | cargado en 電子看板, sin uso visible |
| `colorbox` | ICカード |
| `highcharts` | 集計 |
| `imageselect.js` (`.jqis_dropdown`) | バナー |

**Tablas anchas** (7 u 8 columnas):
- ICカード: カード, 端末;
- 電子看板: 素材, プログラム, ディスプレイ;
- ペーパーサイネージ: listado, y 集計 a 970 px;
- signage/: パッケージ (9) y 端末 (7);
- 放映プログラム (form) fija 900 px;
- signage/ fija 800 px en `contents`, `movie-contents` y `cycle`.

El resto son tablas de formulario `th | td`, que pasan a `field` sin problema.

**Prioridad:** ninguna pantalla de contenido entra en el uso diario del plan (búsqueda de clientes, 来店処理, reservas, 勤怠, ventas). Dentro del grupo:
- **P1**, lo que el personal usa en tienda a diario o casi: ICカード カード管理 (recepción), オススメ y ペーパーサイネージ.
- **P2:** 求人, 電子看板 (素材, プログラム, ディスプレイ), 端末管理 y 集計.
- **P3:** configuración que se toca poco (マイコレ, ガチャリン) y signage/, que es solo para master.

## Tabla

Tipos: lista, formulario, ficha, informe, popup, impresión, parcial (incluido por otra vista), fragmento AJAX (HTML que carga el JS) e intermedia (処理中, con meta Refresh).

### `admin/mypage` (マイページ管理, 求人, ガチャリン)

| Vista | Pantalla (ja) | Tipo | JS del legacy y de qué ids/clases depende | Tablas anchas | Prioridad | Migrada (commit) |
|---|---|---|---|---|---|---|
| `mypage/app-images/edit` | マイコレ管理 (`all`), カバーフロー画像設定管理 (`cover`), バナー画像設定管理 (`banner`), HOMEメインイメージ管理 (`main`), サムネイル画像管理 (`thumbnail`) | formulario | `imageselect.js` (`.jqis_dropdown img`) y jQuery UI `dialog`. Monta los parciales y scripts de abajo según `{section}` | no | P3 | tanda 3 (201622f) |
| `mypage/app-images/partials/shop-select` | 店舗選択 (マイコレ) | parcial | el cambio de tienda recarga: `#shop_cd`, `#reload_shop_cd`, `#reload_form` (`scripts/page`, `scripts/shop-select`) | no | P3 | tanda 3 (201622f) |
| `mypage/app-images/partials/cover` | カバーフロー画像 | parcial | `.imageFrame`, `.imageDisplay`, `.addImage`, `.deletePic`, `#uploadDialog`, `#picUploadBtn` (`scripts/cover`, diálogo jQuery UI con subida) | no | P3 | tanda 3 (201622f) |
| `mypage/app-images/partials/banner` | バナー画像 | parcial | `.bannerFrame`, `.bannerDisplay`, `.bannerStatusList`, `.addBanner`, `.deleteBanner`, `#uploadBannerDialog`, `#bannerUploadBtn` (`scripts/banner`), más `imageselect.js` para ﾃﾞﾌｫﾙﾄ選択 | no | P3 | tanda 3 (201622f) |
| `mypage/app-images/partials/home-images` | HOMEメインイメージ / サムネイル | parcial | `#uploadDialog` y botones de cada hueco (`scripts/home-images`) | no (form 2 col.) | P3 | tanda 3 (201622f) |
| `mypage/app-images/partials/home-comment` | HOMEコメント | parcial | ninguno (form normal) | no | P3 | tanda 3 (201622f) |
| `mypage/app-images/partials/customer-group` | 顧客グループ表示 | parcial | ninguno | no | P3 | tanda 3 (201622f) |
| `mypage/app-images/partials/area-check-ui` | 表示エリア | parcial | `.areaBtn` y `.areaCheckWrap` (`scripts/area-check`: marcar/desmarcar zonas) | no | P3 | tanda 3 (201622f) |
| `mypage/app-images/partials/scripts/*` (6) | — | parcial (JS) | los selectores de arriba; `scripts/page` también lleva `#shop_cd_osusume`, `#reload_shop_cd_osusume` y `#reload_form_osusume` | — | P3 | tanda 3 (201622f) |
| `mypage/app-images/partials/styles` | — | parcial (CSS) | 243 líneas de CSS propio de los huecos de imagen; se sustituye por el tema | — | P3 | tanda 3 (201622f) |
| `mypage/lottery/edit` | ガチャリン管理 各種設定 | formulario | `datepicker` en `#time_limit_type2 input`. Muestra u oculta con `#time_limit`, `#time_limit_type1/2`, `#kujibiki_limit_flg(_form)`, `#kujibiki_rate_form`, `#kujibiki_rate_enter`, `#kujibiki_{gold,silver,bronze,dia}_rate`. `onchange="replace_value(…)"` | no (5 celdas: tabla de premios) | P3 | tanda 3 (201622f) |
| `mypage/recommendations/index` | オススメ管理 (alta, edición y listado en una página) | lista + formulario | `AjaxUpload('#photo')` → `#gazou`, `#pic_name`, `deletePic()`; formulario `#form1` con `#title`, `#naiyou`, `#kigen`, `#bangou`, `#revise`, `#link_type`/`#link_type_text`; `#zip_search`; `.accordionBlock` | sí, 6 columnas en el listado | P1 | tanda 1 (235cbc5) |
| `mypage/recruit-categories/index` | 職種管理 | lista + formulario | ninguno propio | no | P2 | tanda 2 (235cbc5) |
| `mypage/recruits/index` | 求人情報一覧 | lista | `kensuSet()` | no | P2 | tanda 2 (235cbc5) |
| `mypage/recruits/form` | 求人情報 新規登録 / 修正 | formulario | `AjaxUpload('#photo')` y `('#photo2')` → `#gazou1`/`#gazou2`, `#pic_name(2)`, `deletePic()`. `#tb_shop_cd` → AJAX `ajax_category.php` rellena `#boshu_shokushu`. `#form1` | no (form 2 col., 13 filas) | P2 | tanda 2 (235cbc5) |
| `mypage/recruits/show` | 求人情報 詳細 / 完了 | ficha | ninguno | no | P2 | tanda 2 (235cbc5) |
| `mypage/recruits/category-options` | — (opciones de 職種) | fragmento AJAX | `<option>` para `#boshu_shokushu`; **no lleva estilo**, es contrato con `form` | — | — | no aplica (fragmento sin estilo) |
| `mypage/processing` | 登録中です。/ 削除中です。 | intermedia | meta Refresh; no hay JS | no | P3 | tanda 2 (235cbc5) |
| `mypage/partials/page-control` | ページ送り | parcial | ninguno | — | P2 | tanda 1 (235cbc5) |
| `mypage/partials/image-tooltip` | 画像ツールチップ | parcial | ninguno (CSS hover) | — | P2 | tanda 1 (235cbc5) |

### `admin/terminales` (端末管理: 電子看板, ペーパーサイネージ, ICカード)

| Vista | Pantalla (ja) | Tipo | JS del legacy y de qué ids/clases depende | Tablas anchas | Prioridad | Migrada (commit) |
|---|---|---|---|---|---|---|
| `terminales/signage-materials/index` | 放映プログラム管理 (素材一覧) | lista | ▲▼ `onclick` → ruta `sort` (`thisCd`, `thisRow`, `kind`); `kensuSet()` | **sí, 7 columnas** | P2 | tanda 2 (235cbc5) |
| `terminales/signage-materials/form` | 放映ファイル管理 新規登録 / 修正 | popup (`legacy-popup`) | `user.js`, jQuery 1.3.2 + UI 1.7.2. `#filetype` muestra `#pic_forms`, `#swf_forms` o `#flv_forms` | no | P2 | tanda 2 (235cbc5) |
| `terminales/signage-materials/show` | 放映ファイル管理 詳細 | popup | `ajaxupload` y `maskedinput` cargados sin uso | no (5 celdas) | P2 | tanda 2 (235cbc5) |
| `terminales/signage-materials/deleted` | 放映ファイル管理 (削除済み) | popup | ninguno (el legacy pedía `shopping_entry.js`, que no existe) | no | P3 | tanda 2 (235cbc5) |
| `terminales/signage-programs/index` | 放映プログラム管理 (一覧) | lista | `kensuSet()` | **sí, 7 columnas** | P2 | tanda 2 (235cbc5) |
| `terminales/signage-programs/form` | 放映プログラム管理 新規登録 / 修正 | formulario | **el más delicado**: jQuery 1.3.2, UI 1.7.2 y UI 1.8rc3, `drag_io.js`, `jquery-ui-dialog-compat`, `popupwindow-1.8_vizan`. `#list_trash.sortable({connectWith:'.ui-widget-content'})`, `#list_gallery`, `div.list_gallery > div`, ítems `#listItem-{cd}` con `.ui-widget-content.ui-draggable`, icono 「選択する」 `a.ui-icon-trash`; `#disp_conf` muestra `#selected_program1`, `#selected_program1_2`, `#selected_program1_3` y `#selected_program2`; `#tb_dispaly_systems_cds`, `#selectCoupon`, `#non_coupon_flg`, `#selected_kaiin_flg`, `#act_flg`; `new $pop(url)` para 「ファイル追加 +」 y 「編集」; `#send` con `document.form1.submit()` | ancho fijo 900 px | P2 | tanda 2 (235cbc5) |
| `terminales/signage-programs/show` | 放映プログラム管理 詳細 | ficha | `popupwindow-1.8` (`$pop` プレビュー) | no (6 celdas) | P2 | tanda 2 (235cbc5) |
| `terminales/signage-displays/index` | ディスプレイ管理 | lista | ▲▼ → `sort`; `kensuSet()` | **sí, 7 columnas** | P2 | tanda 2 (235cbc5) |
| `terminales/signage-displays/form` | ディスプレイ管理 新規登録 / 修正 | formulario | `user.js` (`#coupon_kubun`, `#shouhi_point`), jQuery 1.3.2 + UI 1.7.2 | no | P2 | tanda 2 (235cbc5) |
| `terminales/signage-displays/show` | ディスプレイ管理 詳細 | ficha | `popupwindow-1.8` (`$pop` プレビュー, con el tamaño de `vertical_setting`) | no | P2 | tanda 2 (235cbc5) |
| `terminales/partials/processing` | 登録中です。/ 削除中です。 | intermedia | meta Refresh; no hay JS | no | P3 | tanda 2 (235cbc5) |
| `terminales/partials/sub-navi` | 電子看板 サブメニュー | parcial | ninguno | — | P2 | tanda 2 (235cbc5) |
| `terminales/partials/pagination` | ページ送り | parcial | ninguno | — | P2 | tanda 1 (235cbc5) |
| `terminales/partials/kensu-select` | 表示件数 | parcial | `kensuSet()` | — | P2 | tanda 1 (235cbc5) |
| `terminales/partials/swf-placeholder` | (SWF/FLV sin vista previa, (f) f1) | parcial | ninguno | — | P3 | tanda 2 (235cbc5) |
| `terminales/partials/sort-arrows` (nuevo) | 並び ▲▼ | parcial | enlaces a la URL de `sort` (antes `href="#"` + `onclick`) | — | P2 | tanda 2 (235cbc5) |
| `terminales/partials/preview-modal` (nuevo) | プレビュー | parcial | `x-ui.modal` «signage-preview» con iframe; lo abre `.cnt-preview[data-preview-src]` (antes `$pop` de popupwindow-1.8) | — | P2 | tanda 2 (235cbc5) |
| `terminales/paper-cards/index` | ペーパーサイネージ (カード一覧, alta en la misma página) | lista + formulario | jQuery UI `dialog`. `#toolTip` (carga `edit` con `.load()`), `#qrDialog`, `.qr`, `.qrCodeDownload`, `.pop`, `#popClose`; formulario `#title`, `#url`, `#touroku_btn`, `#check_url_btn`, `#delete_btn`, `#hyouji_flg`, `#cd`, `#id`, `#result` → POST `control.php` | **sí, 7 columnas**, ancho 600 | P1 | tanda 1 (235cbc5) |
| `terminales/paper-cards/create` | ペーパーサイネージ 新規登録 | formulario | `#title`, `#url`, `#touroku_btn`, `#result` → `control.php` | no | P1 | tanda 1 (235cbc5) |
| `terminales/paper-cards/edit` | ペーパーサイネージ 詳細/編集 | fragmento AJAX (en `#toolTip`) | `#tooltipBody`, `#result`; los botones los engancha `index` (`#check_url_btn`, `#touroku_btn`, `#delete_btn`). **Hay que conservar esos ids** | no | P1 | tanda 1 (235cbc5) |
| `terminales/paper-cards/aggregate` | 集計 (sin título, como el legacy) | informe | `highcharts` en `#chart` (24 puntos). `.customerDetail` abre `customer_detail.php?wintype=no_headers` con `window.open` | **sí**, tabla de 970 px | P2 | tanda 2 (235cbc5) |
| `terminales/paper-cards/partials/pagination` | ページ送り | parcial | ninguno | — | P1 | tanda 1 (235cbc5) |
| `terminales/felica/cards` | ICカード カード管理 | lista + formulario | `colorbox` (con su CSS `add.css` y `colorbox.css`): `.kaiin` abre el 会員検索 inline; `#btn_search`, `#member_name`, `#member_id`, `#felica_no`, `#result`, `setMember()`. `.delcheck` → AJAX `ajax_del.php/card`, que quita `#row_tr{cd}` | **sí, 8 columnas** | P1 | tanda 1 (235cbc5) |
| `terminales/felica/terminals` | ICカード 端末管理 | lista | ▲▼ → `sort`; `.delcheck` → `ajax_del.php/terminal` | **sí, 8 columnas** | P2 | tanda 2 (235cbc5) |
| `terminales/felica/ajax-search-kaiin` | 会員検索 結果 | fragmento AJAX (en el colorbox) | filas con `onclick="setMember(…)"` | no (4 col.) | P1 | tanda 1 (235cbc5) |
| `terminales/felica/ajax-del` | — | fragmento AJAX | script `$('#row_tr{cd}').remove()`; **sin estilo** | — | — | no aplica (fragmento sin estilo) |

### `admin/senalizacion` (signage/ サイネージ管理画面, solo master)

Todas usan su propio layout. El JS común es el de `partials/footer`: `#menuLink`, `#menu` y `#layout` (cajón de móvil), con jQuery 3.1.1.

| Vista | Pantalla (ja) | Tipo | JS del legacy y de qué ids/clases depende | Tablas anchas | Prioridad | Migrada (commit) |
|---|---|---|---|---|---|---|
| `senalizacion/layout` | (documento: head + menú + pie) | layout | — | — | P3 | quitada (e537281): layouts.moderno-simple |
| `senalizacion/partials/head` | `<title>管理画面</title>`, CSS `/signage/css/*` | parcial | — | — | P3 | quitada (e537281): layouts.moderno-simple |
| `senalizacion/partials/side` | サイネージ管理画面 (menú: 管理画面, 端末一覧, 画像サイズ別一覧, パッケージ一覧, volver a `select.php`) | parcial | botones `input[type=button]` con `location.href`; `#menuLink`, `#menu` | — | P3 | tanda 3 (e537281) |
| `senalizacion/partials/footer` | — | parcial | `#menuLink`, `#menu`, `#layout` (abrir y cerrar el menú) | — | P3 | tanda 3 (e537281) |
| `senalizacion/screen` | (marco con menú lateral) | layout | inserta `screens/<name>{,-head,-scripts}.php` | — | P3 | tanda 3 (e537281) |
| `senalizacion/popup` | (marco sin menú) | layout popup | igual que `screen`, sin `side` | — | P3 | tanda 3 (e537281) |
| `senalizacion/screens/home` | ホーム / 現在表示中のサイネージ | ficha | ninguno | no | P3 | tanda 3 (e537281) |
| `senalizacion/screens/terminal` (+`-head`, `-scripts`) | 端末一覧 (alta y 更新 en la misma página) | lista + formulario | `select[name=display_direction]`, `select[name=display_number]`, `.display_base`, `.display_number_v_N`, `.display_number_h_N`, `input[name=display_type]`, `#review_frame`, `#packages_cd`; el `-head` incluye `designs/inc_js/<display_type>` | **sí, 7 columnas**, ancho 640 | P3 | tanda 3 (e537281) |
| `senalizacion/screens/packages` (+`-head`, `-scripts`) | パッケージ一覧 | lista + formulario | igual que `terminal` (los mismos selectores, `init_flg` en lugar de `init_check`); filas `tbody.b6` y `.b4`; preview en `#review_frame` | **sí, 9 columnas** | P3 | tanda 3 (e537281) |
| `senalizacion/screens/cycle` (+`-head`, `-scripts`) | サイクル一覧 (更新, 新規追加: 常に表示 / 毎日特定の時間帯のみ / 特定の期間のみ, フェード / スライド) | formulario + lista | `.tr_Rebase`, `.frame_table8`, `.frame_table_wrap` (scroll de 200 px); `.view_img` con `window.open` de la imagen | **sí**, ancho 800, 6 celdas | P3 | tanda 3 (e537281) |
| `senalizacion/screens/contents-category` | 画像サイズ別一覧 (新規追加 + 設定一覧) | lista + formulario | ninguno | no (5 celdas) | P3 | tanda 3 (e537281) |
| `senalizacion/screens/movie-contents-category` | 動画: サイズ別一覧 | lista + formulario | ninguno | no (5 celdas) | P3 | tanda 3 (e537281) |
| `senalizacion/screens/contents` (+`-head`, `-scripts`) | サイネージ管理: 画像 データ一覧 (更新 / 新規追加) | lista + formulario | `#input_form` con `input[name=upfile]` (aviso ファイルを選択してください。); `ul.datatable li` en cuadrícula, con sus media queries de 320/640 px; `window.open` del detalle y de la imagen | ancho 800 | P3 | tanda 3 (e537281) |
| `senalizacion/screens/movie-contents` (+`-head`, `-scripts`) | サイネージ管理: 動画 データ一覧 | lista + formulario | igual que `contents` | ancho 800 | P3 | tanda 3 (e537281) |
| `senalizacion/screens/contents-detail` (+`-head`, `-scripts`) | 名称 / ファイル / サイズ編集 (ventana) | popup (`window.open`) | `#input_form`; 「閉じる」 hace `window.opener.location.href=…` y cierra. **Hay que seguir abriéndolo como ventana**, o rehacer ese cierre | no | P3 | tanda 3 (e537281) |
| `senalizacion/screens/movie-contents-detail` (+`-head`, `-scripts`) | (lo mismo para vídeo) | popup | igual que `contents-detail` | no | P3 | tanda 3 (e537281) |
| `senalizacion/screens/files` | ファイル (新規追加 / データ一覧) | lista + formulario | ninguno | no | P3 | tanda 3 (e537281) |
| `senalizacion/screens/contact` | GoTel管理 / お問い合わせ (入力フォーム) | formulario | ninguno | no | P3 | tanda 3 (e537281) |
| `senalizacion/contact-message` | (cuerpo del correo de お問い合わせ) | correo | fuera de la fase (plantilla de correo) | — | — | no aplica (correo) |

### Fuera (contrato)

Se mantienen tal cual, sin tema nuevo.

| Vista | Qué es | Por qué |
|---|---|---|
| `publico/senalizacion/player` y `partials/player-files` | reproductor `digitalsignage/index2.php` | lo cargan los equipos de la tienda |
| `publico/senalizacion/roulette`, `slot`, `partials/game-style`, `partials/tig-game` | ルーレット, スロット y juego TIG del reproductor | lo mismo |
| `publico/senalizacion/partials/floormap` | `floormap.xml` y su HTML | lo mismo |
| `publico/senalizacion/busy` | respuesta 「準備中」 | lo mismo |
| `publico/senalizacion/signage-view/*.php` (13) | reproductor web `signage/view` por tipo de pantalla | lo mismo |
| `admin/senalizacion/designs/{inc,inc_flame_cd,inc_js}/*.php` (48) | marcos de pantalla `h_*`/`v_*` del reproductor `signage/view`; la preview de パッケージ y 端末 los reutiliza | son la salida del reproductor |
| `admin/senalizacion/pdf/billing` | 請求書 / 領収書 PDF de signage/ | PDF, fuera de la fase |

## Paso 1: migración (terminado)

**Tandas hechas** (commit 235cbc5):
- **Tanda 1 (P1):** ICカード カード管理, オススメ y ペーパーサイネージ (listado, alta y 詳細).
- **Tanda 2 (P2):** todo 電子看板 (素材, プログラム y ディスプレイ: listados, formularios, fichas, 処理中 y 削除済み), 集計, ICカード 端末管理, 求人 (listado, formulario, ficha), 職種 y el 処理中 de マイページ.
- **Con eso `admin/terminales` queda completo** y entra en `MODULOS_MIGRADOS` de `UiModernaArquitecturaTest`.
- **Tanda 3 (P3):** マイコレ (las 5 secciones) y ガチャリン (201622f), y la gestión de signage/ (e537281). Con eso `mypage` y `senalizacion` también entran en `MODULOS_MIGRADOS`: **el paso 1 de S4 está completo**.

**Cómo se comprobó:**
- Pruebas del grupo (`Terminales`, `Mypage`, `Senalizacion`, `Contenido`, el recorrido, `UiModernaArquitecturaTest` y `LayoutTest`): 215 en verde y 1 omitida.
- Navegador, sobre un servidor propio del worktree (`php -S` en :8094, BD `crmsystem2_contenido`), a 1440 y 390 px, en claro y oscuro: sin scroll horizontal de página y sin errores de consola. Las tablas anchas hacen scroll dentro de su tarjeta.
- Flujos usados de verdad:
  - ICカード: buscar, abrir el 会員検索, buscar socios y asignar uno a la fila.
  - オススメ: subir imagen por AjaxUpload, alta, edición y borrado.
  - ペーパーサイネージ: alta, 詳細 con su cambio por AJAX, QR con descarga y borrado.
  - 放映プログラム:
    - 「選択する」 y orden por arrastre;
    - データ編集 en el modal: 編集する → subida de una imagen de 素材 → 登録中です。 → ficha con las imágenes;
    - al cerrar el modal se recarga, como `fnc_reload()`;
    - registro del programa.
  - 求人: alta con las dos imágenes, 職種 por AJAX al cambiar de tienda, ficha y borrado.
  - 集計: gráfico y CSV.
  - Los registros de prueba se crearon y borraron en la BD del worktree.

**Decisiones:**
- **CSS:** `resources/css/ui/contenido.css` (prefijo `cnt-`), importado en `app.css` detrás de `paginas.css`. Solo lo que los componentes no cubren: rejillas, fichas `dl`, huecos de archivo, el selector de 放映プログラム y los ▲▼.
- **Partials compartidos con el estilo de `x-ui.pager`:** la paginación de 端末管理, la de ペーパーサイネージ y `page-control` de マイページ. Conservan la ventana de páginas y las reglas de 戻る/次へ del legacy y ya no pintan `<ul class="btnBox2">`.
- **Modales en lugar de widgets del legacy (mismos ids y URL):**
  - el colorbox del 会員検索 (ICカード);
  - los `$pop` de popupwindow-1.8 y 1.8_vizan (プレビュー, データ編集, データ作成).
- **Diálogos que se quedan:** los de jQuery UI de ペーパーサイネージ (`#toolTip`, `#qrDialog`), con el estilo del puente.
- **Ajustes de JS:** `.live()` pasa a `$(document).on()`. Los botones de AjaxUpload (`#photo`, `#photo2`) son botones 「画像を選択する」, el texto del GIF del legacy. Antes, sin el CSS legacy, no se veían.
- **Errores de validación:** se muestran con `x-ui.field`: el mismo texto «※…» y `aria-invalid` en lugar de `td.Ng`.
- **Pruebas ajustadas:** solo las de marcado (■ en títulos, `td.Ng`/`p.m0`, `li.now`, `alt="修正"`, `td.right` del 集計, `width: 550, height: 900` de la プレビュー). Los textos, datos y permisos se siguen comprobando.

**Tanda 3, notas:**
- **マイコレ:** se conserva la estructura de `.imageDisplay` que recorre el JS (`.imageFrame` + `div > input[type=file]`, `tg.parent().prev()`). El CSS pasa a un solo bloque con tokens; se quitan los `sample_*`, `templateThum` y `selectFamily` del `<head>` legacy, que no se usaban. Probado: subida en カバーフロー, guardado (アップロード), imagen mostrada y 画像を削除する (diálogo jQuery UI).
- **ガチャリン:** una tarjeta por formulario, con los mismos `act=` e ids y el datepicker.
- **signage/:**
  - Va sobre `layouts.moderno-simple` con el puente (`@section('legacy')`) y estilos `.cnt-signage`. El cuerpo sigue siendo el PHP del legacy (`screens/*.php`).
  - El menú lateral pasa a una barra de pestañas con las mismas URL; «戻る» a `select.php` está en la barra superior. `signagePost()` no cambia.
  - Los `<script>` de cada pantalla van al final del contenido, como antes.
  - Se quitan `admin/senalizacion/layout.blade.php` y `partials/head.blade.php` (que cargaban `/signage/css/*`).
  - Revisado en navegador contra `crmsystem2`, solo lectura y sin enviar formularios: mi BD de desarrollo no tiene el esquema de signage/.
  - Las imágenes subidas de signage/ dan 404 fuera del checkout principal, porque están en su `storage`. Es un límite del entorno, no de la vista.
- **Regla de S0 (de S3):** en `x-ui` no se interpolan props (`attr="{{ }}"`); se usa `:attr`. Revisadas todas mis vistas.

**Estáticos legacy sin uso desde 235cbc5** (se quitan juntos en la limpieza del paso 2, como pidió S0):
- `legacy/system/category7/felica/js/jquery.colorbox.js`, `felica/css/colorbox.css` y `felica/css/add.css`.
- Desde e537281: `/signage/css/base.css`, `signage.css`, `signage_extlink.css` y `/signage/js/jquery-3.1.1.js`. Se queda `/signage/css/pdf.css`, que usa el PDF `admin/senalizacion/pdf/billing` (fuera de la fase).
- No entran `popupwindow-1.8*.js` ni `popupwindow.css`: S4 ya no los carga, pero `admin/promocion` (S3) sí.

**Para el entorno de trabajo:** `php artisan serve` no pasa al proceso hijo el `DB_DATABASE` del contenedor y usa el del `.env` (`crmsystem2`). Para mirar un worktree en el navegador hay que usar `php -S … server.php` desde `public/`.
- **Incidente:** un primer intento escribió así en `crmsystem2` una オススメ `QA-contenido UI` (cd 60). Se borró enseguida desde la pantalla (`disp_flg` 9), como los demás registros QA.

## Préstamo a S2

### P2 (terminado)

| vista | commit |
|---|---|
| `admin/clientes/kartes/*` (カルテ) | 8f38869 |
| `admin/clientes/photos/*` (フォトアルバム) | d5b047d |
| `admin/clientes/point-history/index` (ポイント利用一覧) | 1c8d445 |
| `admin/ventas/expenses` (経費) | 87041d7 |
| `admin/ventas/products/*` (商品) | ef5cf76 |

### P3, partes 3/4 y 4/4 (terminado lo de S4)

Reparto final de S0: los 9 popups de reservas (`settings/*`, `menus`, `menu_categories`, `facilities`, `free_yoyaku` y `staff_works`) pasan a S3. S4 se queda con el resto, más `slots/edit` (P2), que comparte parciales con `slots/bulk`.

| vista | commit |
|---|---|
| `admin/ventas/discounts` (+ `discounts_list`) | 3d16350 |
| `admin/ventas/menus` (+ `menus_list`) | 4d0ea65 |
| `admin/clientes/table-export/index` | f432c5c |
| `admin/clientes/import/create` | 7435133 |
| `admin/clientes/field-settings/index` + `settings/processing` | f0435f4 |
| `admin/clientes/entries/calendar` | 9e83336 |
| `admin/clientes/point-settings/index` | b481426, bd09e3f |
| `admin/reservas/simple/config` | d329e98 |
| `admin/reservas/model_changes` | d2806b8 |
| `admin/reservas/simple/categories` | 997756c |
| `admin/reservas/slots/edit` (+ `slots/partials/*`) | b88a0b3 |
| `admin/reservas/slots/bulk` | af8c868 |
| `admin/reservas/slots/deleted` | 2cfbf02 |

**Notas de la tanda:**
- **Leyendas de colores** (表示・検索・CSV項目設定, 予約項目設定): la rejilla con `bgcolor` pasa a una fila por 項目. Cada columna lleva por cabecera el texto de su leyenda, como badge con tokens.
- **Fallo previo de S2, avisado a S0:** `PointSettingImageStore::files()` usa `strstr(...) ?: basename`. Con `0.jpg`, strstr devuelve `'0'` (falsy) y la imagen de 全店舗用 nunca se muestra, aunque se guarda bien.
- **Entorno:** en `crmsystem2_contenido` las secuencias van por detrás de los datos copiados, así que `create()` repite cd que ya existen (`tb_reserve_name`, `tb_yoyaku_uketsuke_day`). Los registros QA se marcaron con `disp_flg` 9 por cd y otro campo, para no tocar la fila gemela.

### P3, inventario inicial (histórico)

**Origen:** `Doc/qa/ui-clientes.md` en `origin/l13/clientes` (d267783), filas P3 sin commit en «migrada».
**Ya hechas por S1:** la parte 1/4 (3d67c93) y la 2/4 (89e85dc), es decir config, custom-*, masters, ranks y service-categories.

| vista | pantalla | layout | líneas | JS del legacy a conservar | pruebas con ■ |
|---|---|---|---|---|---|
| `admin/clientes/entries/calendar` | 営業日設定 (h2: ■入退室一覧) | legacy | 101 | — (rejilla 7 col) | `CustomerConfigEntranceTest:147,166` |
| `admin/clientes/field-settings/index` | 表示・検索・CSV項目設定 | legacy | 155 | — (12 col) | — |
| `admin/clientes/settings/processing` | 表示・検索・CSV項目設定 (resultado) | legacy | 35 | — | — |
| `admin/clientes/import/create` | CSVインポート | legacy | 127 | — | `CustomerImportTest:59,63` |
| `admin/clientes/table-export/index` | CSVエクスポート | legacy | 39 | — | `CustomerImportTest:173` |
| `admin/clientes/point-settings/index` | ポイント設定管理 | legacy | 425 | #picMainUploadBtn #sort_form #uploadDialog, .addMainImage .deleteMainPic; dialog | — |
| `admin/reservas/facilities` | 設備管理 | legacy-popup | 200 | jquery.alerts, ajaxupload; #shop .popCloseBtn form1 | — |
| `admin/reservas/free_yoyaku` | フリー予約設定 | legacy-popup | 198 | ajaxupload; #shop .popCloseBtn .tableDisp form1; jConfirm | — |
| `admin/reservas/menu_categories` | 予約項目カテゴリ管理 | legacy-popup | 122 | #name .tableDisp; popInline | `ReservationMenuCategoryTest:21` |
| `admin/reservas/menus` | 予約項目管理 | legacy-popup | 425 | ajaxupload; #alertDialog #confirmDialog #koumokuDeleteDialog #menu_end_time_* #revise #shop; dialog, jAlert | — |
| `admin/reservas/model_changes` | 予約機種一覧 | legacy | 124 | #checkAll .delCheckbox (9 col) | `SimpleReservationTest:310` |
| `admin/reservas/settings/comment` | 予約設定: 注釈設定 | legacy-popup | 92 | ajaxupload; #mess; window.open | — |
| `admin/reservas/settings/features` | 予約設定: 機能設定 | legacy-popup | 101 | ajaxupload; #mess .tsuchiArea | — |
| `admin/reservas/settings/form` | 予約設定: 予約フォーム設定 | legacy-popup | 142 | ajaxupload; #mess; window.open | — |
| `admin/reservas/settings/shop` | 予約設定: 各店舗設定 | legacy-popup | 286 | ajaxupload; #automail* #end_time* #mess #setsubi_capacity #shimekiri* .hideSection | — |
| `admin/reservas/simple/categories` | 予約カテゴリー管理 | legacy | 171 | form1 form_ | — |
| `admin/reservas/simple/config` | 予約項目設定 | legacy | 62 | — | `SimpleReservationTest:288` |
| `admin/reservas/slots/bulk` | 受付日設定 (一括) | legacy-popup | 77 | parciales `slots/partials/form_js`, `time_rows` | `ReservationSlotTest:43,142` |
| `admin/reservas/slots/deleted` | 予約受付削除 (resultado) | legacy-popup | 62 | #mess; window.open | — |
| `admin/reservas/staff_works` | スタッフ施術管理 | legacy-popup | 147 | ajaxupload; #menu #mess #shop #staff | — |
| `admin/ventas/discounts` (+ `discounts_list`, AJAX) | 割引管理 | legacy | 176 + 57 | ajaxupload; #shop .tableDisp form1 form_; parciales de ventas (`numbersonly`, `shop_options`) | `KaruteMenuTest:47` |
| `admin/ventas/menus` (+ `menus_list`, AJAX) | メニュー管理 | legacy | 171 + 56 | igual que discounts | `KaruteMenuTest:45` |

**Total:** 24 vistas (22 pantallas y 2 parciales AJAX), unas 3 550 líneas.

**Notas:**
- **Popups:** 12 van en `layouts.legacy-popup`, que con `CRM_UI=moderna` ya pinta `layouts/moderna/popup`. Hay que mirarlos dentro de su ventana o iframe (popInline) y a 390 px.
- **CSS:** de S2, en `reservas.css` y `ventas.css` (existen en `l13/clientes`), solo si es imprescindible y avisando. S1 95602c7 importa ya el CSS de todos los módulos en orden fijo: hay que traerlo antes de empezar.
- **Botones de jquery.alerts:** responden a `mouseup`, no a `click` (útil para probarlos con Playwright).
- **Orden propuesto:**
  1. ventas (割引, メニュー);
  2. clientes (CSV, 表示項目, 営業日, ポイント設定);
  3. reservas simple y model_changes;
  4. popups de reservas (settings/*, menus, facilities, free_yoyaku, staff_works, slots).

## マイページ pública del cliente final (paso 3)

La マイページ que ve el socio es la **WebView de la app**, `appview/*.php`. No es una vista de S4:
- **Rutas:** las lleva S5, en `routes/publico/integraciones.php`, `prefix('appview')`.
- **Vistas:** las 18 de `resources/views/publico/integraciones/appview/`.

| Vista | Pantalla |
|---|---|
| `member-id`, `qr-code` | 会員証 / QR |
| `member-init`, `member-comp`, `member-login` | vinculación e inicio de sesión del socio |
| `member-kiyaku`, `member-regist`, `member-comfirm`, `member-complete` | alta de socio (規約 → 入力 → 確認 → 完了) |
| `customer-update` | 会員情報変更 |
| `coupon`, `coupon-detail`, `coupon-use`, `used-coupons` | クーポン |
| `stamp` | スタンプカード |
| `photo-gallery`, `visit-history` | フォトギャラリー / 来店履歴 |
| `privacy` | プライバシーポリシー |

**Lo que S4 administra y la app enseña:** マイコレ (portada, banner, HOME, miniaturas y comentario), オススメ y 顧客グループ表示. Llega a la app nativa por `api/` (`appview/class/Util.php`), no por estas vistas.

**Decidido por S0 (2026-11-30):** la マイページ pública es `appview` (S5) y queda fuera de la fase por ser integración con la app. El paso 3 es solo `r/` y `reserve/` (S2).
- El sorteo de ガチャリン de cara al cliente estaba en `hp/user/sc/kujibiki`, fuera de alcance, y no tiene vista en Laravel.
