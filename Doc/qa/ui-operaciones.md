# Inventario de UI — S5 Operaciones (`admin/operaciones`, `admin/base`)

Fase de UI moderna, «mientras tanto» (`Doc/planificacion/fase-ui-moderna.md`). Es solo inventario: **no se tocó ninguna vista ni CSS**. Base: `l13/operaciones` en 2717b7d.

- **65 vistas Blade**: 41 de `admin/operaciones` (14 son parciales) y 24 de `admin/base` (3 son parciales o fragmentos).
- Las API, appview, `tool/api` y CTI quedan fuera; ninguna tiene vista en estas carpetas.
- **Prioridad**: **1** = uso diario (勤怠 y シフト), **2** = uso frecuente (staff, インフォメーション, 営業日, 集計), **3** = configuración que se usa poco (`admin/base`, grupos y campos de staff).
- **Tipos**: lista, formulario, ficha, informe, popup, impresión, intermedia (pantallas de «登録中です» o terminado) y parcial (`@include` o fragmento AJAX).
- **«`.acN` (menú)»**: llamada a `$(".acN").accordion('option','active',0)`, que abre el bloque N del menú lateral del layout. La llevan 44 de las vistas.

## 1. Tabla

Paso 1 (S0, 2026-12-01): la columna «migrada (commit)» marca el commit de cada vista ya pasada a `x-ui.*`. Se migró por tandas, siguiendo el orden de §3, y cada tanda se revisó en el navegador a 1440 y 390 px, en claro y oscuro, usando su flujo principal (§4).

### 1.1 `admin/operaciones` — 勤怠 y シフト (prioridad 1)

| vista | pantalla (ja) | tipo | JS del legacy que usa y de qué ids/clases depende | tablas anchas | prioridad | migrada (commit) |
|---|---|---|---|---|---|---|
| `shifts/day` | 日別シフト管理 (`staff_shift.php`) | lista editable (cuadrícula de horas) + impresión | `bootstrap.min.js` + `bootstrap-modalmanager.js` + `bootstrap-modal.js` (BS3), `add.shift.js?v=` y `html2canvas.js`. En línea, las globales que lee `add.shift.js`: `$1113`, `data`, `INTERVAL=34`, `unixData`, `houeData`, `minuData`, `staffKindAry`, `staffKindColorAry`, `timeStrData` y `shopWorkTime`. Ids: `#sche_body` (form), `#timeTable<cd>`, `#printArea`, `#printAreaInner`, `#screen_image`, `#results`, `#modal<cd>`, `#modalEdit`, `#calendarControlWrap`, `#shop_cd`. Clases: `.timeTable`, `.timeTableWrapper.staffCD[data-staff_cd]`, `.reserve[data-key][data-kubun][data-komment]`, `.cell`, `.resize`, `.viewStr`, `.edit`, `.delete`, `.modalEdit`, `.sch<key>` (hidden `sch[key]`), `.setShift[data-staff_cd]`, `.setShiftEdit`, `div.center-block` (scroll), `.setTh`, `.dataTh`, `.timeTableBase`. Forms `form1` y `sche_body` con `onclick="document.X.submit()"`. CSS del módulo: `bootstrap.min.css`, `time_table.css`, `bootstrap-modal*.css` y `add.style.css` | **Sí**: la cuadrícula mide 34 px × franja (≈3 300 px con 24 h × 4) y ya hace scroll dentro de `#printArea` (alto fijo de 420 px, `overflow:scroll`) | **1** | ad2f89c |
| `shifts/month` | 月別シフト管理 (`staff_shift_month.php`) | lista editable (un día por fila) | Igual que `shifts/day`, sin `html2canvas`. Además, `.setTimeYM[data-value]`, que escribe en `.d` (hidden `d`) y envía el form, y `data-day` en cada `td.staffCD`: `add.shift.js` suma `(day-1)×86400`. Modales `#modal<key>` en línea, no en el parcial. Ids: `#sche_body`, `#shop_cd`, `#staff_cd`, `#timeTable<key>`, `#results` | **Sí**, como `shifts/day` (28–31 filas × ≈3 300 px) | **1** | ad2f89c |
| `shifts/partials/shift-modal` | スケジュール設定 (modal) | parcial (modal BS3) | Lo lee `add.shift.js`: `.modal`, `.modal-body`, `.modal-footer` (busca con `closest(".modal-footer").prev(".modal-body")`), `.sk_select`, `.ek_select`, `.kubun_select`, `.komment_textarea`, `[name=key]`, `[name=staff_cd]`, `[name=sk/ek/kubun/komment]`, `.staffName`, `data-dismiss="modal"` y `.setShift[data-staff_cd]` / `.setShiftEdit` | — | **1** | ad2f89c |
| `shifts/partials/small-calendar` | 月カレンダー (dispCalendar) | parcial | Sin JS. Clases `.smallCal`, `.today` y `.selectday` (estilo en `time_table.css`) | — | **1** | ad2f89c (sin cambios de marcado: estilos en `operaciones.css`) |
| `kintai/index` | 日付別勤怠データ一覧 (`kintai/index.php`) | lista | `jquery.alerts.js` y su CSS: `jConfirm` en `recordDelete()`, que crea un form POST con CSRF en `document.body`. `recordUpdate()` navega con `location.href`. Ids: `#scheduleTbl`, `#shop` (onchange cambia de tienda), `#act`, `#delete_<cd>` y `#update_<cd>`. `.ac2` (menú) | **Sí**: 9 columnas (名前, 勤務状況, ステータス, 出勤, 外出, 戻り, 退勤, 備考 y botones); 外出/戻り con varias horas por celda | **1** | aec37ea |
| `kintai/create` | 勤怠データ新規追加 (`kintai_new.php`) | formulario | `jquery.alerts.js`. `undisabled()` en 登録 (`$('#scheduleTbl select')`) y `pageBack()` (`location.href`). Ids: `#scheduleTbl`, `#status`, `#user`, `#bikou`, `#shop`, `#act` y `#<key>_h` / `#<key>_m` (horas y minutos). `.ac2` (menú) | No (formulario de 6 filas con selects de hora) | **1** | aec37ea |
| `kintai/edit` | 勤怠データ編集 (`kintai_update.php`) | formulario | `jquery.alerts.js`. `statusChange()` en `#status`: si no es 出勤, desactiva `#scheduleTbl select`. `undisabled()` en 更新, `dataDelete()` (jConfirm, envía `#deleteForm`) y `pageBack()`. Las casillas `#gaishutu_del_<k>` y `#modori_del_<k>` se marcan en pareja (`input[name="..."]`). Ids: `#form1`, `#deleteForm`, `#enter`, `#bikou`, `#userStatus1/2`, `#shukkin_h/m`, `#taikin_h/m`, `#gaishutu_h/m_<k|new>` y `#modori_h/m_<k|new>`. `.ac2` (menú) | Media: 8 columnas; 外出/戻り en filas repetidas | **1** | aec37ea |
| `kintai/done` | 勤怠データ 登録/更新 完了 | intermedia | Solo `.ac2` (menú). Form 「戻る」 GET | — | **1** | aec37ea |
| `kintai/partials/date-selects` | 年/月/日 選択 | parcial | Ids `#yy`, `#mm` y `#dd` (los lee el JS de la página) | — | **1** | aec37ea |
| `kintai/partials/time-options` | 時/分 `<option>` | parcial | — | — | **1** | aec37ea (sin cambios: solo `<option>`) |
| `kintai/config` | 各種設定データ (`kintai/config.php`) | formulario | `jquery.alerts.js`. `csvOutput()` arma la URL del CSV mensual con `#monthly_csv_yy`, `#monthly_csv_mm`, `#monthly_csv_user` y `#shop`. `submitCheck()` usa jAlert. `#shop` onchange cambia la página. Ids: `#csv`, `#upfile` (背景画像) y `#act` | No | **1** | aec37ea |
| `kintai/password` | 端末パスワード変更 (`password_update.php`) | formulario | Sin JS. Ids `#passwordTbl`, `#passBefore`, `#passAfter`, `#shop` y `#act` | No | 2 | aec37ea |
| `kintai/password-complete` | 端末パスワード変更 完了 | intermedia | — | — | 2 | aec37ea |
| `working/calendar` | 勤怠一覧 (calendario, `working_calendar.php`) | lista (calendario mensual) | Solo `.ac2` (menú). Forms GET por flecha de mes y por 表示 de cada día. Clases `.calenderTable`, `.holidaySet`, `.inputDay` y la clase del día (`$days[d]['class']`, que da color a 土/日/祝) | Media: calendario de 7 columnas; en móvil hay que reducir celdas o pasarlo a lista | **1** | aec37ea |
| `working/day` | 勤怠一覧 del día (`work_list.php`) | lista con edición en la fila | `creatForm(i)` (parcial `edit-js`) cambia las celdas `#syukkin_time<i>`, `#taikin_time<i>`, `#syukkin_flg<i>` y `#syukkin_kubun<i>` por selects y botones en `#btnArea<i>`, y oculta `.img_btn`. 決定 crea un form POST con el CSRF de `meta[name="csrf-token"]`. Hidden por fila: `#staffID<i>`, `#staffName<i>`, `#syukkin_hour/min<i>`, `#taikin_hour/min<i>` y `#gaisyutu_cnt<i>`. `kensuSet()` usa `document.form_search` (`#kensu`, `#kensu_act`, `#page`). Ids: `#form_search`, `#koushin_form`, `#send_work_list(_btn)` (CSV), `#dd`, `#se_flg` y `#shop_cd`. `.ac2` (menú) | **Sí**: 9 columnas, y al editar cada celda lleva 2 selects | **1** | aec37ea |
| `working/day2` | 勤怠一覧 (variante AJAX, `work_list2.php`) | lista con edición en la fila | El mismo `creatForm(i)` con `class="selectBox"`. 決定 hace `$("#dummy").load(change_syukkin)` y recarga al terminar. 表示件数 con `onchange` → `location.href`. Mismos ids por fila que `working/day`, más `#dummy`. `.ac2` (menú) | **Sí**, como `working/day` | **1** | aec37ea |
| `working/ng` | 勤怠一覧 (variante NG, `ng_work_list.php`) | lista con edición en ventanita | Su `creatForm(i)` en línea abre `.henkouArea` con `#syukkin_flg`/`#syukkin_kubun` → `#user_syukkin_flg`/`#user_syukkin_kubun`, y `#kettei`/`#close` hacen `$.post(changeUrl)`. Ids: `#btnArea`, `#dd`, `#staffID<i>` y `#staffName<i>`. `.ac2` (menú) | **Sí**: 9 columnas | **1** | aec37ea |
| `working/partials/edit-js` | creatForm() | parcial (JS) | Construye el HTML de edición por cadena: `#user_syukkin_hour/min`, `#user_taikin_hour/min`, `#user_syukkin_flg`, `#user_syukkin_kubun`, `#kettei` y `#close`. Lee `#syukkin_time<i>` y `#taikin_time<i>`, y oculta `.img_btn`. Lo usan `working/day` y `working/day2` | — | **1** | aec37ea |
| `working/partials/pager` | ページコントロール | parcial | Sin JS. `<ul class="btnBox2">` | — | **1** | aec37ea |
| `working/report` | 帳票管理 (`working_chouhyou.php`) | informe | BS3 (`bootstrap*.js`) y `bootstrap-datepicker.js` + `.ja.min.js` en `#datetimepicker1` (`$1113`). Ids `#shop_cd` y `#staff_cd`. CSS del módulo `bootstrap.min.css`, `bootstrap-modal*.css` y `datepicker.css`. `.ac2` (menú) | **Sí**: 10 columnas × los días del mes, y una fila de totales | 2 | f2b0742 |
| `working/monthly` | スタッフ一覧 (`working_list.php`, comentada en el menú del legacy) | informe | `document.form_search` (`act`, `kensu`, `submit`). `.ac2` (menú) | **Sí**: 9 columnas | 2 | f2b0742 |
| `working/totals` | スタッフ勤怠集計一覧 (`working_total_list.php`, comentada en el menú del legacy) | informe | `document.form_search` (`act`, `kensu`, `submit`). `.ac2` (menú) | **Sí**: 8 columnas con cabeceras largas | 2 | f2b0742 |
| `working/partials/summary-pager` | 表示件数・ページ | parcial | `kensuSet(this)` en el select de 表示件数 | — | 2 | f2b0742 |
| `working/partials/summary-search-form` | ■スタッフ検索 | parcial | Form `form_search` (lo usan `kensuSet` y `working/monthly`/`totals`) | — | 2 | f2b0742 |
| `working/partials/summary-staff-search` | スタッフ検索項目 (`staff_search_set1.php`) | parcial | Sin JS; 5 campos por fila en una `<table>` | Media: 5 pares de label y campo por fila | 2 | f2b0742 |
| `working/update` | 勤怠情報 (`work_list_update.php`) | intermedia | `<meta http-equiv="Refresh">` de 1 s a la lista; `.ac2` (menú) | — | 2 | aec37ea |

### 1.2 `admin/operaciones` — staff, información y calendario (prioridad 2–3)

| vista | pantalla (ja) | tipo | JS del legacy que usa y de qué ids/clases depende | tablas anchas | prioridad | migrada (commit) |
|---|---|---|---|---|---|---|
| `staff/index` | スタッフ一覧 (`staff_list.php`) | lista + búsqueda | `ChangePage(n)` (`document.form_change_page.page`) y `kensuSet()` (`document.form_search.kensu`). Ids: `#form_search`, `#form_change_page`, `#kensu`, `#kensu_act`, `#page`, `#result` y `#enter`. Clases `.now` (página actual) y `.maxListLength`. `.ac1` (menú) | Media: 5 columnas, pero la búsqueda de 3 campos por fila es ancha | 2 | f2b0742 |
| `staff/partials/search-fields` | 検索条件 (`search_set1.php`) | parcial | Sin JS. Cada campo con su hidden `<campo>_type`, que lee `StaffSearch` | Media: 3 pares por fila | 2 | f2b0742 |
| `staff/show` | スタッフ登録情報 (`staff_detail.php`) | ficha | `submitChk()` (confirm 削除, `#form1`/`#delete`) y `submitChk2()` (`#felica_separate_form`, 解除 de tarjeta). Ids: `#form2`, `#gazou`, `#send_staff_list(_btn)` y `#act`. `.tabHeadline` y `.tabBody` son estáticas, sin JS. `.ac1` (menú) | **Sí**: ficha de 4 columnas (th/td × 2) en 4 tablas | 2 | f2b0742 |
| `staff/form` | スタッフ新規登録 / スタッフ登録情報 修正 (`staff_entry.php`) | formulario | `ajaxupload-3.5.js` (`AjaxUpload` sobre `#gazou`, con el nombre en `#pic_name` y la vista previa) y `deletePic()`. `jquery.maskedinput-1.2.2.js` y `change_addr()`: `$.getJSON("/system/category5/staff/zip.php")` desde `#zip_search`/`#zip` escribe en `#pref`, `#add` y `#add_kana`. Ids por campo (`#name`, `#mtel1`…) y `#form1`/`#enter`. Las celdas con error llevan `class="Ng"`. `.ac1` (menú) | **Sí**: formulario de 4 columnas en 5 tablas (48 th) | 2 | f2b0742 |
| `staff/confirm` | スタッフ登録 確認 | ficha | Solo `.ac1` (menú). Dos forms con hidden (書き直す / 登録) | Sí (usa `summary`) | 2 | f2b0742 |
| `staff/complete` | スタッフ登録情報 (terminado) | ficha | Solo `.ac1` (menú) | Sí (usa `summary`) | 2 | f2b0742 |
| `staff/partials/summary` | ficha de solo lectura | parcial | — | **Sí**: 4 columnas en 5 tablas | 2 | f2b0742 |
| `staff/restore` | スタッフ登録情報 (削除を取り消す, `staff_recover_confirm.php`) | ficha | Solo `.ac1` (menú) | **Sí**: 4 columnas (38 th) | 3 | f2b0742 |
| `information/index` | インフォメーション管理 (`information.php`) | formulario + lista | `submitChk()` y `submitChk2(n)` (confirm, `#form_<n>`). `#all_checkbox` marca `.checkboxes`. Ids: `#form1`, `#shop_cd`, `#employmentsystem`, `#officialposition<i>`, `#belongpost`, `#comment`, `#cd` y `#revise`/`#reivse` (los dos, como el legacy). `.ac1` (menú) | **Sí**: lista de 5 columnas con texto largo (配信条件) | 2 | f2b0742 |
| `shop-work/edit` | 営業日設定 (`shop_work_calendar.php`) | formulario (calendario) | Solo `.ac4` (menú). Casillas con `id="<día>"`, `#year` y `#mon`, y las clases `.calenderTable`, `.holidaySet` y `.inputDay` | Media: calendario de 7 columnas | 2 | f2b0742 |
| `shift-kinds/index` | シフト区分管理 (sección de `kintai/config.php`) | formulario + lista con ▲▼ | `colorpicker.js` y su CSS: `$('#colorSelector').ColorPicker`, que escribe `#color` y el fondo de `#colorSelector div`. `submitChk()` y `submitChk2(n)`. Ids `#form1`, `#form_<n>`, `#name`, `#cd` y `#revise`/`#reivse`. `.displayNone` y `.btnBox2` (▲▼). `.ac3` (menú) | No | 2 | f2b0742 |
| `staff-groups/index` | スタッフグループ設定 (`staff_group.php`) | formulario + lista con ▲▼ | `submitChk()` y `submitChk2(n)`. Ids `#form1`, `#form_<n>`, `#name` y `#revise`/`#reivse`. `.ac1` (menú) | No | 3 | f2b0742 |
| `staff-fields/edit` | スタッフ検索項目設定 (`form_config.php`) | formulario | Sin JS. Ids `#item_cd<n>`, `#item_cd3_<n>` y `#item_cd4_<n>` (■ verde = 検索条件, ■ amarillo = CSV) | Media: 5 campos por fila | 3 | f2b0742 |
| `partials/options` | `<option>` ▼…選択 | parcial | — | — | 2 | f2b0742 (sin cambios: solo `<option>`) |

### 1.3 `admin/base` — 基本情報管理 (prioridad 3)

| vista | pantalla (ja) | tipo | JS del legacy que usa y de qué ids/clases depende | tablas anchas | prioridad | migrada (commit) |
|---|---|---|---|---|---|---|
| `index` | 基本情報管理トップ (`category0/index.php`) | portada | Solo `.ac1` (menú). **Ojo:** el plan da las portadas de categoría a S1 | — | 3 | — |
| `config/form` | 基本情報確認・変更 (`config.php`); con `$setup`, 基本情報登録 de primer acceso, sin menú | formulario | `jquery.maskedinput-1.2.2.js` (`$("#zip").mask("9999999")`) y `$.getJSON(zip.php)` desde `#zip_search` → `#pref`, `#add` y `#add_kana`. Celdas `class="Ng"`. `.ac1` (menú) | **Sí**: 28 th en 3 tablas de 4 columnas | 3 | f2b0742 |
| `config/confirm` | 基本情報 確認 | ficha | Solo `.ac1` (menú) | **Sí**: 28 th | 3 | f2b0742 |
| `shops/index` | 店舗一覧 (`shop_list.php`) | lista + búsqueda | jQuery UI accordion en cada `.accordionBlock` (bloques plegables por tienda) y `.ac2`. `kensuSet()` usa `document.form_search` | Media: 10 th en 2 tablas | 3 | f2b0742 |
| `shops/show` | 店舗・営業所詳細 (`shop_detail.php`) | ficha | `submitChk()` (confirm 削除). `.ac2` (menú) | Sí (usa `_display`) | 3 | f2b0742 |
| `shops/form` | 店舗新規登録 / 修正 (`shop_new.php`) | formulario | `ui.datepicker-ja.js` (jQuery UI datepicker) en `input[name=new_store_start_date]` y `[name=new_store_end_date]`, con su CSS. `jquery.maskedinput` (ruta relativa `../../js/…`) en `#zip`, y `$.getJSON("zip.php")` → `#pref`, `#add` y `#add_kana`. Celdas `class="Ng"`. `.ac2` (menú) | **Sí**: 27 th | 3 | f2b0742 |
| `shops/confirm` | 店舗登録 確認 | ficha | Solo `.ac2` (menú) | Sí (usa `_display`) | 3 | f2b0742 |
| `shops/complete` | 店舗登録情報 (完了) | ficha | Solo `.ac2` (menú) | Sí (usa `_display`) | 3 | f2b0742 |
| `shops/_display` | ficha de tienda | parcial | — | **Sí**: 30 th | 3 | f2b0742 |
| `shops/wait` | 登録中です / 削除中です | intermedia | `.acN` dinámico y Refresh a los 2 s | — | 3 | f2b0742 |
| `shop-categories/index` | 店舗グループ管理 (`shop_category.php`) | formulario + lista con ▲▼ | `submitChk()` y `submitChk2(n)`. `onclick` → `location.href` (修正). `.ac2` (menú) | No | 3 | f2b0742 |
| `areas/index` | エリア管理一覧 (`area.php`) | lista + árbol | `dtree.js` y su CSS (parcial `_tree`: `new dTree('d')`, que escribe con `document.write` y usa los ids `d<n>`, `sd<n>`, `id<n>` y `jd<n>`). `jquery.betterTooltip.js` y `fukidashi.css` en `.tTip` (con `id="cloud1"` repetido, como el legacy). `.ac1` (menú) | Media: 6 th en 3 tablas, más el árbol al 30 % con `float` | 3 | f2b0742 |
| `areas/edit` | エリア 新規登録 / 情報更新 (`area_edit.php`) | formulario + árbol | `dtree.js` (`_tree`), `fukidashi.css` y `onclick="document.ichiran_form.submit()"`. `.ac1` (menú) | No | 3 | f2b0742 |
| `areas/confirm` | エリア 確認 (`area_confirm.php`) | ficha + árbol | `dtree.js` (`_tree`). `.ac1` (menú) | No | 3 | f2b0742 |
| `areas/_tree` | árbol dTree | parcial | `dtree.js`, con `document.write` en el sitio, dentro de `<div style="width:30%;float:left">` | — | 3 | f2b0742 |
| `authority/index` | 権限管理 (`authority.php`) | formulario | `popInline.js` y su CSS (crea `#appendArea`). `getGroupData()` en `#staff_group` onchange: `$.get("ajax_group_authority.php")` → `#kengen_data`. El guardado va por `$.ajax("ajax_group_authority_register.php")` desde `#form1` y escribe en `#mess`. `.ac1` (menú) | — | 3 | f2b0742 |
| `authority/group` | fragmento AJAX de 権限管理 (`ajax_group_authority.php`) | parcial (AJAX) | `onclick` en línea: marca o desmarca `.funcArea input:checkbox` y `.kojinArea input:checkbox`, y `submitForm()` (definida en `authority/index`) | **Sí**: 9 th en 3 tablas de casillas | 3 | f2b0742 |
| `authority-contents/index` | 権限項目管理 (`authority_contents_list.php`) | lista | `popInline.js` y su CSS: `openPopWindow(url, w, h)` abre `authority-contents/form` en un iframe dentro de `#appendArea`. `.ac1` (menú) | Media: 6 th | 3 | f2b0742 |
| `authority-contents/form` | 権限項目管理 (alta/edición) | popup (`layouts.legacy-popup`, en iframe) | `submitChk()`: `$.ajax("ajax_authority_contents_register.php")` desde `#form1` y cierra el popup del padre. Usa `import.css` del legacy | Media: 5 th | 3 | f2b0742 |
| `features/index` | 機能設定 (`features_config.php`) | formulario (15 bloques con su `act`) | `popInline.js` y su CSS. `replace_value(this)`, `numbersonly()`, `checkSend()` en cada submit y `changePasscode()`, que copia `#allPasscode` a todos los `passcode[]`. `.ac1` (menú) | **Sí**: 18 tablas de formulario apiladas | 3 | f2b0742 |
| `system/index` | システム管理 (`system.php`) | formulario (14 bloques) | jQuery por botón: `#base_system_version_btn`, `#application_use_flg_btn`, `#smatopi_environment_btn`, `#<flag>_btn` y `#app_layout_mode_btn` (confirm y luego `form[name=...]`.submit). Todos con `style="color:red"`. `.ac1` (menú) | Media: 11 tablas de 2 columnas | 3 | f2b0742 |
| `bookmarks/index` | ショートカット管理 (登録済み一覧, `bookmark.php`) | lista ordenable | jQuery UI `sortable` en `#bookmarkList` (`.ui-state-default[cd]`). Al soltar, `$.ajax("ajax_bookmark.php")` → `#result`. `.tsuchiArea` y `.ac1` (menú). **Ojo:** el plan da ショートカット a S1 | — | 3 | — |
| `bookmarks/list` | ショートカット管理 (登録できる機能一覧, `bookmark_list.php`) | formulario | `.submitBtn[frm][mess]`: `jConfirm(mess)` y luego `$("#"+frm).submit()` (necesita `jquery.alerts`). `.ac1` (menú) | No | 3 | — |
| `access-terminals/index` | CRM端末管理 (`slim_list.php`) | lista | `setPopWindow.js` (`new SetPopWindow(...).setIframe(url, cd)`), que crea `#popwindow`, `#popwindowBack`, `#popContents`, `#closeBtn`, `#dispTb` y `#processImage/Prog/Stage`. Usa `openPopWindow`. `onsubmit` con confirm. `.ac1` (menú) | Media: 5 th | 3 | f2b0742 |
| `access-terminals/callback` | vuelta del popup de ac.crm-s.jp | popup (HTML completo propio, sin layout) | `scrollsmoothly.js`, `iepngfix.js`, `setPopWindow.js` y `/system/css/import.css`. Recarga al padre | — | 3 | sin cambios (iframe del popup de ac.crm-s.jp, HTML propio) |

## 2. Lo que el paso 0 (S1) y el paso 1 tienen que respetar

**1. `add.shift.js` (シフト) depende de la geometría en píxeles.**
- `INTERVAL = 34` px por franja; las filas se colocan con `top = 86 × n (+24)`; el arrastre usa `offset()`, `width()` y `pageX`; y la columna fija sigue a `div.center-block` con `scrollLeft()`.
- Por eso, en el paso 1:
  - la cuadrícula no puede encogerse con `%` ni con `flex`; tiene que seguir dentro de un contenedor con scroll propio (`#printArea`);
  - no se pueden cambiar `padding`, `border` ni `box-sizing` de `.timeTable`, `.reserve` ni `td.staffCD` sin revisar el JS;
  - hay que conservar todos los ids, clases y `data-*` de la tabla 1.1.

**2. シフト no funciona con el dedo.**
- `add.shift.js` solo escucha `mousedown`, `mousemove` y `mouseup`. En móvil (390 px) no se pueden crear, mover ni estirar turnos arrastrando.
- Lo que sí funciona en móvil es el botón con el nombre del empleado, que abre `#modal<cd>`, elige hora, 役職 y メモ, y deja el turno con `setCellElement`.
- Propuesta para el paso 1: en móvil, dar de alta y editar solo por el modal, con un botón visible. En escritorio se queda el arrastre. Añadir Pointer Events a `add.shift.js` sería cambiar JS del legacy, con prueba; **lo decide S0**.

**3. Bootstrap 3 del módulo schedule.**
- `shifts/day`, `shifts/month` y `working/report` cargan `/system/category5/schedule/css/bootstrap.min.css`, que redefine `body`, `.btn`, `.table`, `.modal`, `.row`, `.col-*`, `h1` y `a` para toda la página, layout incluido.
- Además, `bootstrap.min.js` y `bootstrap-modal*.js` dan los modales (`data-toggle="modal"`, `data-dismiss`), y `bootstrap-datepicker` va en 帳票.
- Para el layout moderno hay dos caminos:
  - **(a)** aislar ese CSS: compilar un BS3 con prefijo o ámbito `.legacy-bs3`, solo para el contenido;
  - **(b)** reemplazar el modal BS3 por el `modal` de Alpine, conservando `.modal-body`, `.modal-footer`, las clases `*_select` y `[name=...]`, que es lo que lee `add.shift.js`.
- Mi recomendación: **(b)** en el paso 1, con prueba Pest del marcado que lee `add.shift.js`.
- En el paso 0, S1 tiene que comprobar que esas 3 páginas no rompen el shell.

**4. Impresión de 日別シフト.**
- `?print` abre una ventana; `html2canvas` captura `#printArea`, la pone en `#screen_image` y llama a `window.print()`.
- El CSS de impresión en línea oculta `#header`, `.h2Title`, `.leftNavi`, `.submitWrap` y `#calendarControlWrap`, y quita el margen de `.main2`. Esos son ids y clases del **layout legacy**.
- Si el layout nuevo los cambia, hay que actualizar ese `<style>` (o usar `@media print` en el layout) para que la ventana de impresión salga limpia.

**5. Menú `.acN`.**
- 44 vistas llaman a `$(".acN").accordion('option', 'active', 0)` dentro de `$(document).ready`.
- Si en el layout moderno existe un `.acN` sin inicializar, jQuery UI lanza «cannot call methods on accordion prior to initialization», y el error corta el resto del mismo `ready`. Pasa, por ejemplo, en `shops/index`, `bookmarks/list` y `shifts/day`.
- Si `.acN` no existe, la llamada no hace nada.
- S1 tiene que hacer una de estas dos cosas:
  - no emitir `.acN` en el shell nuevo;
  - o envolver la llamada en `if ($.fn.accordion)` con el elemento inicializado.

**6. Bibliotecas globales que estas vistas dan por cargadas** en `layouts/legacy/head.blade.php`:
- `jquery-1.3.2.min.js`, que por dentro es jQuery 3.7.1 + Migrate 3.5.2 (las de シフト lo usan también con el alias `$1113`), y `jquery-ui-1.7.2.custom.min.js` con `accordion`, `sortable` y `datepicker`;
- `shops/index` pide en su lugar `jquery-1.11.2` y `jquery-ui-1.11.4` con `@section('jquery'/'jquery_ui')`;
- `jquery.alerts` (`jConfirm`/`jAlert`): el `head` solo lo carga con la UI 2. `bookmarks/list` lo usa sin cargarlo, y las de 勤怠 lo cargan ellas mismas;
- el `jQuery.ajaxSetup` con `X-CSRF-TOKEN` y el `_token` que se añade a cada `<form method="post">`: los usan todos los AJAX y forms de la tabla (`authority-contents/form` lo indica en su comentario).
- El layout moderno tiene que mantener esto o una carga equivalente.

**7. Formularios por nombre.** Muchas vistas usan `document.form_search`, `document.form1`, `document.sche_body`, `document.form_change_page` y `document.ichiran_form`. Los atributos `name` de esos `<form>` no se pueden cambiar.

**8. JS que escribe HTML con estilos en línea.** No lo cubre el CSS puente: hay que darle estilo por id y clase.
- `creatForm()` (勤怠一覧): selects y `img_btn`;
- `dtree.js`: `document.write`;
- `popInline.js` y `setPopWindow.js`: capas `#appendArea` y `#popwindow` con tamaño en px;
- `add.shift.js`: `.reserve` con `position:absolute` y el color de `staffKindColorAry`.

**9. Pruebas que miran marcado.**
- `StaffShiftTest`: URL versionada de `add.shift.js` y `komment` codificado.
- `OperacionesRecorridoTest`: escape en 12 pantallas y enlaces del menú.
- En el paso 1 se ajustan solo las que comprueban estructura; las de textos, campos, datos y permisos no se tocan.

## 3. Orden propuesto para el paso 1

1. **勤怠**: `kintai/index`, `create`, `edit` y `config`.
2. **勤怠一覧**: `working/calendar`, `day`, `day2` y `ng`, con el parcial `edit-js`.
3. **シフト**: `shifts/day` y `month`, con el modal (punto 2.3) y la impresión (punto 2.4). Es la tanda de más riesgo, así que va sola y con navegador.
4. **Staff**: `staff/*`, `information` y `shop-work`.
5. **Resto de 業務支援**: `shift-kinds`, `staff-groups`, `staff-fields`, `working/report`, `monthly` y `totals`, y `kintai/password`.
6. **`admin/base`** (de S1, migrado por S5 en préstamo; S0, 2026-11-30): tiendas, エリア, 権限, 機能設定, システム管理, 端末 y 基本情報. `index` (portada) y `bookmarks/*` (ショートカット) se quedan con S1.

**Decisión de S0 sobre el punto 2.2:** sí a los Pointer Events. En la tanda 3, `add.shift.js` añade el arrastre táctil (crear, mover y estirar turnos) con el mismo resultado que con ratón, con su prueba.

## 4. Paso 1: tandas migradas

| Tanda | Vistas | Commit | Comprobado |
|---|---|---|---|
| 1. 勤怠 | `kintai/*` | aec37ea | Vistas `index`, `create`, `edit`, `config` y `password`, a 1440 y 390 px, en claro y oscuro: sin scroll horizontal de la página y sin errores de consola. Flujos en la BD del worktree: alta → 完了 → 戻る, 編集 y 更新, marca de 外出 y 戻り en pareja con 一括削除 (jConfirm), 欠勤 que desactiva los selects, 削除 de la jornada (jConfirm), jAlert y CSV mensual de 各種設定 con confirm al guardar, y error de 端末パスワード変更 |
| 2. 勤怠一覧 | `working/calendar`, `day`, `day2`, `ng`, `update` y los parciales `edit-js` y `pager` | aec37ea | Vistas `calendar`, `day`, `day2` y `ng`, igual que la tanda 1. Flujos: 表示 desde el calendario, 表示件数, 次へ, CSV, y `creatForm()` con 閉じる y 決定 (POST, 勤怠情報 y vuelta a la lista). En `day2`, 決定 por AJAX con recarga; en `ng`, la ventanita con `$.post` |
| 3. シフト | `shifts/day`, `shifts/month` y los parciales `shift-modal`, y `small-calendar`; estilos en `resources/css/ui/operaciones.css` (nuevo); `add.shift.js` (capa táctil) | ad2f89c | Vistas a 1440 y 390 px, en claro y oscuro. Ratón y táctil (toques reales con CDP) dan el mismo `sch[…]` para el mismo arrastre. Con el dedo: crear, estirar desde `.resize`, mover dentro de la fila y a otra fila, scroll de la cuadrícula sin crear nada y toque corto sin efecto. Modales: alta desde el botón del empleado, 編 con los valores y 設定, 閉じる y Esc. También 更新 con recarga (la メモ `A&B/メモ` intacta), ×, 月別 con 設定, 更新 y los botones de mes. 印刷: html2canvas genera la imagen, la ventana oculta la navegación del shell y la hoja sale limpia |
| 4. Staff, インフォメーション, 営業日 | `staff/index`, `show`, `form`, `confirm`, `complete`, los parciales `search-fields` y `summary`, `information/index` y `shop-work/edit` (`staff/restore` pasa a la tanda 5) | f2b0742 | Vistas `index` (con resultados), `show` (pestañas 1 y 2), `create`, `information` y `shop-work`, a 1440 y 390 px, en claro y oscuro. Flujos: búsqueda; alta con errores (`.Ng` en rojo y mensajes de LegacyCheck), confirmación, 書き直す, 登録 y 完了 (`QA-operaciones UI 太郎` en la BD del worktree); インフォメーション con 全て選択, alta, 修正 y 削除; 営業日 con un 休日 y vuelta atrás |
| 5. Resto de 業務支援 | `shift-kinds`, `staff-groups`, `staff-fields`, `staff/restore`, `working/report`, `monthly` y `totals`, y los parciales de resumen | f2b0742 | Vistas a 1440 y 390 px, en claro y oscuro (帳票 con `CRM_WORKING_REPORT=true`). Flujos: シフト区分 con alta y color, ▲▼ y 削除; 削除する → 削除を取り消す → 復元する con el staff QA; 帳票 con datepicker. Con esta tanda, **todo `admin/operaciones` está migrado** y entra en `MODULOS_MIGRADOS` de `UiModernaArquitecturaTest` |
| 6. `admin/base` (en préstamo de S1) | `system`, `access-terminals/index`, `authority-contents/*`, `authority/*`, `areas/*`, `config/*`, `features`, `shops/*` y `shop-categories` (no `index` ni `bookmarks/*`, que son de S1; `access-terminals/callback` queda igual) | f2b0742 | Las 12 pantallas (más el popup 権限項目) a 1440 y 390 px, en claro y oscuro: sin scroll horizontal ni errores de consola. Flujos: 権限 con un grupo por AJAX y 登録する (「登録しました。」); エリア QA alta → 確認 → 登録 → lista → 削除 (borrada); 店舗 詳細 → 修正する → 確認 → 書き直す; 基本情報 確認 → 書き直す; 権限項目 新規登録 en el iframe |

Cambios de aspecto que no cambian la función:
- 編集 y 戻る eran GIF y ahora son botones. El 編集 sin datos de `ng` sale desactivado, como el GIF sin enlace del legacy.
- El paginador de 勤怠一覧 usa el aspecto de `x-ui.pager`, pero con las mismas páginas que arma `WorkingController::pager()`.
- El calendario de 勤怠一覧 es una rejilla de 7 columnas que en el móvil pasa a lista de días (`.op-cal` en `resources/css/ui/operaciones.css`).
- La ventanita de `ng` se abre dentro de la celda: el legacy la ponía con `position: absolute` y el scroll de la tabla la recortaba.
- En `day` y `day2`, los hidden con las horas que lee `creatForm()` pasan a la celda del nombre: el legacy los dejaba sueltos dentro del `<tr>`.

Tanda 3 (シフト), decisiones:
- **Bootstrap 3 se queda en `shifts/day` y `shifts/month`**: `bootstrap.min.css`, `time_table.css` y `add.style.css`. `add.shift.js` mide en px con el `border-box` de BS3 (`INTERVAL` 34, bloques de 86 = 24 + 62, columna de nombres de 140), así que la cuadrícula conserva su geometría y solo cambian los colores (tokens, también en oscuro). Lo que BS3 pisa de los componentes (`button{color:inherit}`, `header/footer{display:block}`, h1/h2 de 36/30 px, `body`) se devuelve en `resources/css/ui/operaciones.css`. No son `/system/css/`, así que la regla de arquitectura no los afecta.
- **Fuera el plugin de modales de BS3** (`bootstrap.min.js`, `bootstrap-modalmanager.js`, `bootstrap-modal*.js/css`). Los modales son `x-ui.modal` y un shim de 6 líneas traduce `data-toggle` y `data-dismiss`. Dentro se conservan `.modal` (con el id), `.modal-body` seguido de `.modal-footer`, `*_select` y `[name=…]`. Los botones pasan a `type="button"`: el plugin sacaba el modal del `<form>` y ahora un submit guardaría el tablero. Los modales de cada empleado o día se pintan fuera de la tabla, porque la columna de nombres es `absolute` con `z-index` y los dejaba detrás.
- **Táctil** (`ShiftTouch`, al final de `add.shift.js`, que sigue cargándose con `?v=filemtime`):
  - Con Pointer Events, una pulsación larga (350 ms, menos de 8 px de movimiento) empieza el arrastre y lo traduce a los mismos eventos de ratón que ya escucha el legacy.
  - Si el dedo se mueve antes, la cuadrícula hace scroll normal. Durante el arrastre se anulan el scroll y el clic de compatibilidad.
  - En `pointer: coarse`, el asa `.resize` es más ancha (20 px).
  - Prueba: `ShiftTouchTest`, que ejecuta el `add.shift.js` real en Node.
- **Arreglado (fallo que ya existía):** 印刷 abría la ventana con `&amp;d=` en la URL (el `{{ }}` estaba dentro del JS) e imprimía el día de hoy, no el elegido. Ahora usa `@json`, con su prueba en `StaffShiftTest`.
- **Móvil:** la columna de nombres baja a 96 px y la cuadrícula hace scroll dentro de `#printArea` (70vh).
- **Regresión de S3, fallo 2 (2026-12-01):** a 390 px, 日別 y 月別 tenían scroll de página de 3022 px en :8081. Lo causaba un nombre de tienda de 255 caracteres en el selector, no la cuadrícula. El `select` ensanchaba sus contenedores flex, que tienen `min-width: auto`, y en 月別 pasaba también a 1440 px. Arreglo: `#calendarControl`, `#dateDispArea`, `.shop_select` y su `form` con `min-width: 0` y `max-width: 100%`, y el `select` limitado al ancho disponible con elipsis. Verificado inyectando la opción larga en el navegador: sin scroll a 390 y 1440 px, en claro y oscuro.

Tanda 4, decisiones:
- **Formulario de staff** (`staff/form`): cada par th/td del legacy es un `.ui-field` de una rejilla `ui-grid`. La marca de error de LegacyCheck (`ng()`, que devuelve ` class="Ng"`) va en un contenedor propio alrededor del control, porque un segundo atributo `class` se ignoraría. Se mantienen los ids, nombres, tooltips, AjaxUpload de la foto, `zip.php` y `deletePic()`.
- **Fichas de solo lectura** (`show` y `summary`): pasan a `.op-dl`, una lista de definición en 2 columnas que en el móvil queda en 1. `show` usa `x-ui.tabs` con una URL por pestaña, como el legacy.
- **Búsqueda de staff**: los campos de `tb_koumoku` van en una rejilla de `.ui-field` en lugar de la tabla de 3 columnas de `th`, con los mismos nombres y `_type`.

Tanda 6 (`admin/base`), decisiones:
- **Mismas URL del legacy** (`/system/category0/...`), formularios, `name`, `act` y textos. Los títulos ■ pasan a `x-ui.page-header` o a título de tarjeta; los `fieldset` son tarjetas.
- **Ajustes de una fila** (システム管理, 機能設定): `.op-row`/`.op-rows` (etiqueta | control, apiladas en el móvil). Los formularios th/td (基本情報, 店舗) usan la rejilla `.ui-field` de la tanda 4, con `.Ng` en su contenedor. Las fichas (確認, 詳細) usan `.op-dl`; las filas que `_display` oculta con `$hide` siguen ocultas.
- **エリア**: el árbol dTree (mismo `dtree.js` y `document.write`) va en una tarjeta a la izquierda (arriba en el móvil), con colores de tokens. La lista ya no va dentro de `.btnBox`: el puente pone en `inline-block` los `form` de `.btnBox`, y con filas la tabla ensanchaba la página a 688 px a 390 px. Era el fallo 2 de la regresión de S3; en la primera verificación no se vio porque no había filas.
- **権限**: el fragmento AJAX pinta las dos tablas en tarjetas, con la lista de スタッフ a la derecha desde 1024 px. El aviso `#mess` es un `ui-alert`. La ayuda de cada 機能 se abre hacia abajo, para que no la corte el scroll de la tabla.
- **El popup 権限項目** deja de cargar `import.css`: usa el layout moderno de popup.
- **Estado vacío**: solo se usa `x-ui.empty` donde el legacy ya tenía un texto.
- Reglas propias en `resources/css/ui/operaciones.css`, en la sección «admin/base (en préstamo de S1)». El reset del puente (`:where(div){margin:auto}`) centraría las celdas de las rejillas, así que se anula en esas rejillas.

Tanda 5, decisiones:
- **帳票**: sin Bootstrap 3 ni sus modales, que no se usaban. Queda bootstrap-datepicker con su CSS (`schedule/css/datepicker.css`, no `/system/css/`) en `#datetimepicker1`, con el mismo `ym` en formato `yyyy/mm`. Los 6 totales pasan a `x-ui.stat`. El color del día, que el servicio pone en `style`, se pasa a los tokens desde `operaciones.css`.
- **スタッフ検索項目設定**: una casilla por campo en rejilla. Los ■ verde y amarillo del legacy pasan a tokens (success-soft y warning-soft), con los mismos `name` y los casos 必須.
- **Listas con ▲▼**: `.op-sort`. Muestra de color: `.op-swatch`; el color es un dato del registro y va en `style`.
