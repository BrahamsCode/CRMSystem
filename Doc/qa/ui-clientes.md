# Inventario de UI — S2 Clientes (admin/clientes, admin/reservas, admin/ventas, publico/reservas)

Fase de UI moderna, «Mientras tanto» de `Doc/planificacion/fase-ui-moderna.md`. Solo inventario: todavía no se ha cambiado ninguna vista ni CSS.

**Cómo se hizo:** un script recorrió las 174 vistas Blade de las cuatro carpetas: 124 pantallas y 50 parciales. Para cada vista sacó:
- los `<script src>`;
- los selectores `$('#…')`, `$('.…')`, `getElementById` y `document.formX`;
- los plugins (colorbox, datepicker, dialog, sortable) y las llamadas `jConfirm`/`jAlert`/`window.open`/`popInline`;
- el número máximo de columnas por `<tr>` y los `width` fijos de las tablas.

Los ids que usa cada JS externo del legacy se sacaron con grep sobre `public/legacy/**`. A mano se añadieron la pantalla (ja), el tipo y la prioridad.

## Leyenda

- **Prioridad**:
  - **P1**: uso diario (búsqueda y ficha de clientes, 来店処理, 予約表 y reservas, 売上).
  - **P2**: uso frecuente (listas e informes, カルテ, fotos, puntos).
  - **P3**: configuración y maestros.
  - **P4**: páginas públicas, que van en el paso 3.
  - **—**: fuera de la fase (correo).
- **Tipo**: lista, formulario, ficha, informe, popup o impresión. Además:
  - «(resultado)» es la página de 登録完了 / 削除 que muestra el mensaje y redirige;
  - «parcial (AJAX)» es el fragmento que devuelve un AJAX y que el JS inserta en la pantalla. Su marcado tiene que seguir encajando en el contenedor que lo recibe.
- **Popup**: la vista usa `layouts.legacy-popup`. El legacy la abre con `window.open`, colorbox o `popInline`, en un iframe.
- **Tablas anchas**: hay una fila con 7 o más columnas, un `width` fijo de 500 px o más, o una rejilla de ancho variable. Son las que pueden dar scroll horizontal a 390 px.

## Dependencias comunes (las cargan los layouts; no se repiten en cada fila)

- **`layouts/legacy/head`**:
  - JS: `default.js`, jQuery + jQuery UI, `jquery-ui-dialog-compat.js`, `crm2.js`, `vRippleEffect-min.js` y `jquery.alerts.js`. Este último define `jConfirm` y `jAlert`, y crea `#popup_container`, `#popup_ok` y `#popup_cancel`.
  - CSS: `mainStyle.css`, `import.css` y `jquery.alerts.css`.
- **Menú lateral** (`layouts.legacy`): `.acN` + `.leftNavi dl.accordionBlock` con `accordion()`. Las clases `.ac1`…`.ac111` que salen en las vistas son del menú, no de la pantalla; las cambia S1 en la base.
- **Plugins que se enganchan por clase**:
  - colorbox: los enlaces a los que el JS de la vista aplica `.colorbox()`;
  - datepicker: `.datepicker`, `#date1`, `#date2`;
  - maskedinput: los campos de 日付 y 電話;
  - YahhoCal (`YahhoCal.js` + YUI `calendar-min.js`): el botón junto a los campos de fecha.

  Si el marcado nuevo conserva esas clases e ids, siguen funcionando.
- **Pestañas de la ficha** (`admin/clientes/show`): `send_tab(n, cate)` envía `#send_tab_form` y la página se recarga con `?tab=N`. No son pestañas JS, así que el componente `tabs` tiene que generar enlaces o POST, no paneles ocultos.
- **Nada de esto es contrato con el servidor salvo los `name` de los campos**. Los ids de los que depende un JS solo se pueden cambiar si ese JS se reemplaza, y entonces con prueba (regla «Qué no cambia»).

## Puntos delicados para el paso 1

1. **`admin/reservas/timetable` (予約表)**: es la pantalla con más JS.
   - `partials/timetable_js` (unas 670 líneas) usa más de 40 ids: `#popFormWrap`, `#basicContainer`, `#iPadContext`, `#new_reserve_*`, `#free_koumoku_*`…
   - Le suman `popInline.js` y `toast.js`, el menú contextual (clic derecho) para mover reservas y la rejilla que devuelve `timetable/data` por AJAX.
   - El ancho de la rejilla depende del número de スタッフ/設備: a 390 px solo cabe con scroll horizontal dentro del contenedor (`overflow-x:auto`), no de la página.
   - Propuesta: estilo nuevo alrededor y la rejilla sin tocar en la primera tanda.
2. **`admin/ventas/sales/form` (売上データ作成)**:
   - unas 830 líneas, 10 tablas anidadas y un diálogo de búsqueda de 会員 (`#kaiinSearch*`, `#dialogEnter`/`#dialogCancel`);
   - cálculos en JS por id (`#kingaku_kihon`, `#kingaku_buai`…).
3. **`admin/clientes/visit-records/create` (来店処理)**: `raiten_list.js` y el cálculo de puntos por id (`#genzai_point`, `#jidou_point`, `#shouhi_point`, `#kaikei`, `#sashihiki_kaikei`).
4. **`admin/clientes/index` (顧客一覧・検索)**:
   - el formulario de búsqueda sale de `partials/search_set1`, que tiene unas 460 líneas y bloques `.searchDiv`/`.searchLegend` que se pliegan;
   - además lleva `smatopiLine.js` (envío LINE), que depende de `#smatopiLine*` y `#mDialog`.
5. **Tablas anchas que necesitan scroll propio o columnas apiladas a 390 px**:
   - `tabs/tab11` 購買履歴 (11 col);
   - `entries/index` 入退室一覧 (12 col);
   - `field-settings/index` (12 col);
   - `custom-fields/index` (10 col);
   - `reports/point2` (17 col, ancho 500 px);
   - `tabs/tab8` ポイント (9 col);
   - `point-history/index` (9 col);
   - `model_changes` (9 col);
   - `reports/period_data` (8 col);
   - `lists/print` (8 col; es de impresión, se deja en A4).
6. **Impresión** (`reservas/printer`, `lists/print`): se quedan con su CSS de impresión. `printer` carga su propio `jquery-1.3.2`.
7. **Públicas** (`publico/reservas/*`, paso 3):
   - tienen su propio Bootstrap 3 + jQuery 1.11 y `r/js/main.js`, que depende de `#reserve_form`, `#shop_choice`, `#menu_choice`, `#staff_choice`, `#scheduleResult`, `#customerForm` y `#confirmDialog`;
   - las mismas vistas sirven para `r/` y `reserve/`.

## Pantallas (124), por prioridad

| vista | pantalla (ja) | tipo | JS del legacy y de qué ids/clases depende | tablas anchas | prioridad | migrada (commit) |
|---|---|---|---|---|---|---|
| `admin/clientes/confirm` | 顧客新規登録 確認 | formulario | `jquery.colorbox.js`; `search_kaiin.js` → #easySearchWord #result #searchKaiin_btn/_cd/_name/_nameDisp #pTop; `jquery.maskedinput-1.2.2.js`; inline: #add #add_kana #ageDisplay #kojin_birth_y #pref #zip #zip_search; colorbox | no | P1 | c59254a |
| `admin/clientes/form` | 顧客新規登録 / 顧客登録情報 修正 | formulario | `jquery.colorbox.js`; `search_kaiin.js` → #easySearchWord #result #searchKaiin_btn/_cd/_name/_nameDisp #pTop; `user.js` → #type1 #type2 #kojinOption #houjinOption; `jquery.maskedinput-1.2.2.js`; inline: #add #add_kana #ageDisplay #kojin_birth_y #pref #zip #zip_search; colorbox | no | P1 | c59254a |
| `admin/clientes/index` | 顧客一覧・検索 | lista | `jquery.colorbox.js`; `ui.datepicker-ja.js`; `myFlexSelect.js` → #week, select con clase flexselect; `smatopiCommon.js` → #mDialog; `smatopiLine.js` → #smatopiLineDialog #smatopiLineBtn #smatopiLineForm #smatopiLineShopCd; document.form_search; colorbox, datepicker, window.open | no | P1 | c59254a |
| `admin/clientes/lookup/index` | 顧客検索 (カルテ用) | lista | `myFlexSelect.js` → #week, select con clase flexselect; document.form_search | sí: 7 col | P1 | c59254a |
| `admin/clientes/show` | 顧客登録情報 (ficha con pestañas) | ficha | `myFlexSelect.js` → #week, select con clase flexselect; `jquery.maskedinput-1.2.2.js`; inline: #oshirase_mail #point_action_type #point_kaiin_cd #point_qty #raiten_action #raiten_count #raiten_d #raiten_h #raiten_i #raiten_kaiin_cd (+8); document.form2; jConfirm, tabs | no | P1 | c59254a |
| `admin/clientes/tabs/tab1` | ficha: 顧客情報 | ficha (pestaña) | tabs | no | P1 | c59254a |
| `admin/clientes/tabs/tab12` | ficha: 予約状況 | ficha (pestaña) | — | no | P1 | c59254a |
| `admin/clientes/tabs/tab2` | ficha: 個人情報 / 法人情報 | ficha (pestaña) | — | no | P1 | c59254a |
| `admin/clientes/tabs/tab3` | ficha: 販促用情報 | ficha (pestaña) | — | no | P1 | c59254a |
| `admin/clientes/tabs/tab4` | ficha: 来店履歴 | ficha (pestaña) | — | no | P1 | c59254a |
| `admin/clientes/tabs/tab8` | ficha: ポイント | ficha (pestaña) | inline: #point_qty | sí: 9 col | P1 | c59254a |
| `admin/clientes/visit-records/create` | 来店処理: 来店履歴登録 (顧客登録情報) | formulario | `jquery.colorbox.js`; `raiten_list.js` → #mainForm #kaiin_cd #raiten_btn #raiten_cd #raiten_dialog #raiten_timestamp #related_features_cd #selected_shop_cd; inline: #genzai_point #jidou_point #kaikei #now_btn #raiten_cd #raiten_d #raiten_h #raiten_i #raiten_m #raiten_timestamp (+6); .numbersonly .raitenTimeSelect; colorbox, jConfirm | sí: 8 col | P1 | c59254a |
| `admin/clientes/visit-records/processing` | 来店処理 (resultado) | formulario (resultado) | — | no | P1 | c59254a |
| `admin/clientes/visits/index` | 来店処理 | formulario | — | no | P1 | c59254a |
| `admin/clientes/visits/raiten-list` | 来店処理: 来店一覧 (AJAX) | parcial (AJAX) | — | no | P1 | c59254a |
| `admin/clientes/visits/time-select` | 来店処理: 来店時刻選択 (AJAX) | parcial (AJAX) | — | no | P1 | sin cambios (solo selects; c59254a) |
| `admin/reservas/calendar` | 予約カレンダー | popup / lista | inline: #ninzu #popWindow; .popCloseBtn .yoyakuObj | no | P1 | b9305b3 (+5080fe2) |
| `admin/reservas/create` | 予約登録 (予約表から) | popup / formulario | `jquery.colorbox.js`; `search_kaiin.js` → #easySearchWord #result #searchKaiin_btn/_cd/_name/_nameDisp #pTop; inline: #btnBox1 #easySearchWord #menu #result #shop #staff; .base_menu_cd .menuBtn .popCloseBtn; document.form1; colorbox, window.open | no | P1 | b9305b3 (+5080fe2) |
| `admin/reservas/customer_select` | 顧客情報入力 (予約) | popup / formulario | `jquery.colorbox.js`; `search_kaiin.js` → #easySearchWord #result #searchKaiin_btn/_cd/_name/_nameDisp #pTop; inline: #easySearchWord #errMessArea #people-input #result; .free_req .popCloseBtn; document.form1; colorbox | no | P1 | b9305b3 (+5080fe2) |
| `admin/reservas/registered` | 予約登録 完了 | popup (resultado) | window.open | no | P1 | b9305b3 (+5080fe2) |
| `admin/reservas/simple/calendar` | 予約・来店一覧 (簡易予約カレンダー) | lista | — | sí: 7 col | P1 | b9305b3 (+5080fe2) |
| `admin/reservas/simple/complete` | 予約新規登録 完了 | formulario (resultado) | — | no | P1 | b9305b3 (+5080fe2) |
| `admin/reservas/simple/confirm` | 予約新規登録 確認 | formulario | — | no | P1 | b9305b3 (+5080fe2) |
| `admin/reservas/simple/customer_search` | 顧客検索 (簡易予約) | lista | `myFlexSelect.js` → #week, select con clase flexselect; document.form_search | no | P1 | b9305b3 (+5080fe2) |
| `admin/reservas/simple/detail` | 予約詳細 | ficha | — | no | P1 | b9305b3 (+5080fe2) |
| `admin/reservas/simple/form` | 予約新規登録 / 予約登録情報 修正 | formulario | `YahhoCal.js`; `calendar-min.js`; inline: #category_cd #category_disp #form1 #staff_cd #tb_shop_cd; document.forms | no | P1 | b9305b3 (+5080fe2) |
| `admin/reservas/simple/list` | 予約一覧 (簡易予約) | lista | `popupwindow-1.8.js`; document.form_search; window.open | no | P1 | b9305b3 (+5080fe2) |
| `admin/reservas/simple/options/categories` | <option> de カテゴリー (AJAX) | parcial (AJAX) | — | no | P1 | sin cambios (solo option) |
| `admin/reservas/simple/options/staff` | <option> de スタッフ (AJAX) | parcial (AJAX) | — | no | P1 | sin cambios (solo option) |
| `admin/reservas/simple/processing` | 予約 削除 / 更新 (resultado) | formulario (resultado) | — | no | P1 | b9305b3 (+5080fe2) |
| `admin/reservas/simple/register_error` | 予約新規登録 確認 (error) | formulario (resultado) | — | no | P1 | b9305b3 (+5080fe2) |
| `admin/reservas/timetable` | 予約表 (タイムテーブル) | lista (rejilla horaria) | `popInline.js` → #popWinWrap #popWinContents #popWinContentsIframe #appendArea #popWindow #basicContainer #iPadOptionContainer .main1; `toast.js` → #toast; inline: #calAreaControl_calendar #calAreaControl_ichiran #calAreaControl_raitenList #calAreaControl_yoyakuList #calendarControl #clearCtiMode #ichiranButtons #ichiranCalendar #ichiranControl #ichiranMonth (+8); .contents .date-header .timeZone; popInline, window.open | sí: rejilla horas × スタッフ/設備 (ancho variable) | P1 | tanda 2c (reservas.css importado por S1; comprobado en 1440/390, claro y oscuro, tras f6ced44e) |
| `admin/reservas/timetable/data` | 予約表: rejilla (AJAX) | parcial (AJAX) | inline: #popFormWrap #yoyakuCustomerPopCloseBtn; .reserveStaffEditArea; window.open | sí: rejilla horas × スタッフ/設備 (ancho variable) | P1 |  |
| `admin/reservas/timetable/datetime_form` | 予約表: 日時変更フォーム (AJAX) | parcial (AJAX) | — | no | P1 |  |
| `admin/reservas/timetable/recent` | 予約表: 新着予約一覧 (AJAX) | parcial (AJAX) | window.open | no | P1 |  |
| `admin/reservas/timetable/visits` | 予約表: 新着来店一覧 (AJAX) | parcial (AJAX) | window.open | no | P1 |  |
| `admin/reservas/timetable_staff` | 予約表 スタッフ別 | lista (rejilla horaria) | `popInline.js` → #popWinWrap #popWinContents #popWinContentsIframe #appendArea #popWindow #basicContainer #iPadOptionContainer .main1; inline: #shop #status_flg_; .contents .day .day_check; popInline | sí: rejilla horas × スタッフ/設備 (ancho variable) | P1 | tanda 2c (reservas.css importado por S1; comprobado en 1440/390, claro y oscuro, tras f6ced44e) |
| `admin/ventas/options/customers` | <option> de 会員 (AJAX) | parcial (AJAX) | window.open | no | P1 | 064c8ca |
| `admin/ventas/options/staff` | <option> de スタッフ (AJAX) | parcial (AJAX) | — | no | P1 | sin cambios (solo option) |
| `admin/ventas/reports/period` | 日報・週報・月報 | informe | `ui.datepicker-ja.js`; `jquery.alerts.js`; inline: #date1 #date2 #enter #result #shop; datepicker | no | P1 | b9305b3 (+5080fe2) |
| `admin/ventas/reports/period_data` | 日報・週報・月報: 集計 (AJAX) | parcial (AJAX) / informe | — | sí: 8 col | P1 | b9305b3 (+5080fe2) |
| `admin/ventas/sales/create` | 売上データ作成 (店舗選択) | formulario | `jquery.alerts.js`; `jquery.colorbox.js`; `ajaxupload-3.5.js`; inline: #shop; colorbox, window.open | no | P1 | b9305b3 (+5080fe2) |
| `admin/ventas/sales/form` | 売上データ作成 (売上データ内容) | popup / formulario | `ui.datepicker-ja.js`; `myFlexSelect.js` → #week, select con clase flexselect; `jquery.alerts.js`; `jquery.colorbox.js`; `ajaxupload-3.5.js`; inline: #dialogCancel #dialogEnter #kaiinAdd #kaiinBtn #kaiinData_ #kaiinDisp #kaiinKarte #kaiinRemove #kaiinSearchKeyWord #kaiinSearchResult (+32); .addKaiin .addMenu .addStaff .addWaribiki .selectedMenu .selectedMenuKingaku; document.form1; colorbox, datepicker, jAlert, jConfirm, window.open | no | P1 | 064c8ca (ventas.css) |
| `admin/ventas/sales/index` | 売上追加・修正・削除 | lista | `ui.datepicker-ja.js`; `jquery.alerts.js`; inline: #date1 #date2 #shop; document.form_delete; datepicker, jConfirm | no | P1 | b9305b3 (+5080fe2) |
| `admin/clientes/custom-records/form` | 顧客登録情報 (追加情報レコード登録) | formulario | `jquery.maskedinput-1.2.2.js` | no | P2 | S3 (préstamo): 3564cdf |
| `admin/clientes/entries/index` | 入退室一覧 | lista | inline: #btnArea #close #kettei #staffID #syukkin_flg #syukkin_hour #syukkin_kubun #syukkin_min #syukkin_time #taikin_hour (+8); .img_btn; document.form_search | sí: 12 col | P2 | S3 (préstamo): 3564cdf |
| `admin/clientes/kartes/form` | カルテ 新規登録 / 修正 | formulario | `YahhoCal.js`; `calendar-min.js`; inline: #tb_sejutsu_cate_cd #tb_shop_cd | no | P2 | S4 (préstamo): 8f38869 |
| `admin/clientes/kartes/processing` | カルテ 新規登録 (resultado) | formulario (resultado) | — | no | P2 | S4 (préstamo): 8f38869 |
| `admin/clientes/kartes/show` | カルテ 詳細 | ficha | `ajaxupload-3.5.js`; `jquery.maskedinput-1.2.2.js` | no | P2 | S4 (préstamo): 8f38869 |
| `admin/clientes/photos/form` | フォトアルバム 登録 / 修正 | formulario | `YahhoCal.js`; `calendar-min.js`; `ajaxupload-3.5.js`; `pic_upload.js` → #form1 #pic_name #gazou #photo #pic_flg1_* #pic_flg2_* | no | P2 | S4 (préstamo): d5b047d |
| `admin/clientes/photos/processing` | フォトアルバム (resultado) | formulario (resultado) | — | no | P2 | S4 (préstamo): d5b047d |
| `admin/clientes/point-history/index` | ポイント利用一覧 | lista | inline: #checkAll #clearForm #form_search; .delCheckbox .tr_point_ .tr_point_1 | sí: 9 col | P2 | S4 (préstamo): 1c8d445 |
| `admin/clientes/processing` | 顧客情報 削除 / 復元 / UID関連付け解除 | formulario (resultado) | window.open | no | P2 | c59254a |
| `admin/clientes/reports/index` | 集計ツール | formulario | `formToWizard.js` → #steps #step #stepDesc; window.open | no | P2 || tanda 3d |
| `admin/clientes/reports/kaikei` | 【会計金額】集計 | popup / informe | — | no | P2 || tanda 3d |
| `admin/clientes/reports/model1` | 【項目】集計 (model1) | popup / informe | inline: #mailForm #mail_cond #mail_where; window.open | no | P2 || tanda 3d |
| `admin/clientes/reports/model2` | 【項目】集計 (model2) | popup / informe | — | no | P2 || tanda 3d |
| `admin/clientes/reports/point2` | 【ポイント】集計結果 | popup / informe | `ui.datepicker-ja.js`; inline: #kikan_type_input #kikan_type_input1; datepicker | sí: width 500px fijo, 17 col | P2 || tanda 3d |
| `admin/clientes/reports/visit-csv` | csv出力管理画面 (来店履歴抽出) | popup / informe | `jquery.colorbox.js`; `ui.datepicker-ja.js`; `myFlexSelect.js` → #week, select con clase flexselect; colorbox, datepicker | no | P2 || tanda 3d |
| `admin/clientes/statistics/index` | 顧客情報集計 | popup / informe | document.form_search | no | P2 || tanda 3d |
| `admin/clientes/tabs/custom` | ficha: pestaña de 顧客追加情報カテゴリ | ficha (pestaña) | tabs | no | P2 || tanda 3b |
| `admin/clientes/tabs/tab10` | ficha: スタンプ | ficha (pestaña) | inline: #stamp_qty | no | P2 || tanda 3a |
| `admin/clientes/tabs/tab11` | ficha: 購買履歴 | ficha (pestaña) | inline: #koubaiKekkaResult #memo_value #nextRireki #popUpDialog #pos_tenpo #sendDataForm #tb_customer_sub_cd; .item_memo .ui-dialog-titlebar-close; dialog, jAlert | sí: 11 col | P2 || tanda 3c |
| `admin/clientes/tabs/tab13` | ficha: 紹介実績 | ficha (pestaña) | window.open | no | P2 || tanda 3a |
| `admin/clientes/tabs/tab14` | ficha: 有料会員状況 | ficha (pestaña) | jAlert, jConfirm | no | P2 || tanda 3a |
| `admin/clientes/tabs/tab5` | ficha: カルテ一覧 | ficha (pestaña) | — | no | P2 || tanda 3a |
| `admin/clientes/tabs/tab6` | ficha: マイクーポン | ficha (pestaña) | jConfirm | no | P2 || tanda 3a |
| `admin/clientes/tabs/tab7` | ficha: マイアルバム | ficha (pestaña) | — | no | P2 || tanda 3a |
| `admin/clientes/tabs/tab9` | ficha: カルテ (related_features) | ficha (pestaña) | tabs | no | P2 || tanda 3b |
| `admin/reservas/lists/by_shop` | 予約一覧 (店舗別) | popup / lista | `popInline.js` → #popWinWrap #popWinContents #popWinContentsIframe #appendArea #popWindow #basicContainer #iPadOptionContainer .main1; popInline | no | P2 | tanda 3e |
| `admin/reservas/lists/calendar` | 予約・来店一覧 (カレンダー) | lista | — | sí: 7 col | P2 | S3 (préstamo): ef2bd40 |
| `admin/reservas/lists/pop_calendar` | 年間カレンダー | popup | window.open | no | P2 | S3 (préstamo): ef2bd40 |
| `admin/reservas/lists/print` | 予約一覧 印刷 | impresión | — | sí: 8 col | P2 | comprobado (página suelta, sin cambios) |
| `admin/reservas/printer` | 予約印刷 (impresora de tienda) | impresión | inline: #result #tb_shop_cd | no | P2 | comprobado (página suelta, sin cambios) |
| `admin/reservas/related_customer` | 顧客関連づけ | popup / formulario | `jquery.alerts.js`; `ajaxupload-3.5.js`; inline: #easySearchWord #result; jConfirm | no | P2 | S3 (préstamo): ef2bd40 |
| `admin/reservas/slots/edit` | 受付日設定 / 予約者一覧 | popup / formulario | inline: #mess; document.form2; jConfirm, window.open | no | P2 | S4 (préstamo): b88a0b3 |
| `admin/ventas/expenses` | 経費管理 | lista | `ui.datepicker-ja.js`; `jquery.alerts.js`; inline: #date1 #price #shop; document.form1 document.form_delete; datepicker, jAlert, jConfirm | no | P2 | S4 (préstamo): 87041d7 |
| `admin/ventas/home` | 売上管理 トップ | lista (portada) | — | no | P2 || tanda 3e |
| `admin/ventas/products/edit` | 商品管理: 登録 / 修正 | formulario | `ckeditor.js` → textarea .discription / .discription_detail; inline: #clear #edit #form_editor #myImage #preview; .discription .discription_detail .error | no | P2 | S4 (préstamo): ef5cf76 |
| `admin/ventas/products/index` | 商品管理: 商品検索 / 商品一覧 | lista | inline: #cd; .delete .error | no | P2 | S4 (préstamo): ef5cf76 |
| `admin/ventas/reports/staff` | スタッフ別集計 | informe | `ui.datepicker-ja.js`; `jquery.alerts.js`; inline: #date1 #date2 #enter #result #shop #staff; datepicker | no | P2 | S3 (préstamo): 3564cdf |
| `admin/ventas/reports/staff_data` | スタッフ別集計: 集計 (AJAX) | parcial (AJAX) / informe | — | no | P2 | S3 (préstamo): 3564cdf |
| `admin/clientes/config/cards` | カード管理 | lista | — | sí: 7 col | P3 | S1 (préstamo): 3d67c93 |
| `admin/clientes/config/mail-comment` | メールコメント管理 | formulario | document.form1 | no | P3 | S1 (préstamo): 3d67c93 |
| `admin/clientes/config/reader-mode` | カードリーダーモード設定 | formulario | — | no | P3 | S1 (préstamo): 3d67c93 |
| `admin/clientes/config/school` | 学年 / 学校設定 (schoolyear_config) | lista | document.form1 document.form_ | no | P3 | S1 (préstamo): 3d67c93 |
| `admin/clientes/custom-categories/create` | 顧客追加情報カテゴリ設定 新規登録 | formulario | — | no | P3 | S1 (préstamo): 3d67c93 |
| `admin/clientes/custom-categories/edit` | 顧客追加情報カテゴリ設定 登録更新 | formulario | — | no | P3 | S1 (préstamo): 3d67c93 |
| `admin/clientes/custom-categories/index` | 顧客追加情報カテゴリ設定一覧 | lista | inline: #sort_row | sí: 7 col | P3 | S1 (préstamo): 3d67c93 |
| `admin/clientes/custom-fields/create` | 顧客追加情報項目 新規登録 | formulario | — | no | P3 | S1 (préstamo): 3d67c93 |
| `admin/clientes/custom-fields/edit` | 顧客追加情報項目 登録更新 | formulario | — | no | P3 | S1 (préstamo): 3d67c93 |
| `admin/clientes/custom-fields/index` | 顧客追加情報項目一覧 | lista | inline: #sort_row | sí: 10 col | P3 | S1 (préstamo): 3d67c93 |
| `admin/clientes/entries/calendar` | 営業日設定 | formulario | — | sí: 7 col | P3 | S4 (préstamo): 9e83336 |
| `admin/clientes/field-settings/index` | 表示・検索・CSV項目設定 | formulario | — | sí: 12 col | P3 | S4 (préstamo): f0435f4 |
| `admin/clientes/import/create` | CSVインポート | formulario | — | no | P3 | S4 (préstamo): 7435133 |
| `admin/clientes/masters/index` | 顧客グループ / 来店動機 / 顧客レベル管理 | lista | inline: #sort_form; document.form1 document.form_ | no | P3 | S1 (préstamo): 89e85dc |
| `admin/clientes/point-settings/index` | ポイント設定管理 | formulario | inline: #picMainUploadBtn #sort_form #uploadDialog; .addMainImage .deleteMainPic .ui-dialog-titlebar-close; document.form1 document.form_; dialog | no | P3 | S4 (préstamo): b481426 + bd09e3f |
| `admin/clientes/ranks/form` | 顧客ランク 登録 / 修正 | formulario | document.form1 | no | P3 | S1 (préstamo): 89e85dc |
| `admin/clientes/ranks/index` | 顧客ランク設定 | lista | inline: #dispFlgResult #rank_delete_form; .tsuchiArea; jConfirm, sortable | no | P3 | S1 (préstamo): 89e85dc |
| `admin/clientes/ranks/schedule` | 顧客ランク振り分け設定 | formulario | inline: #kingaku_typeFlgTbl #raiten_typeFlgTbl; jAlert, jConfirm | no | P3 | S1 (préstamo): 89e85dc |
| `admin/clientes/service-categories/index` | 施術カテゴリー管理 | lista | document.form1 document.form_ | no | P3 | S1 (préstamo): 89e85dc |
| `admin/clientes/settings/processing` | 表示・検索・CSV項目設定 (resultado) | formulario (resultado) | — | no | P3 | S4 (préstamo): f0435f4 |
| `admin/clientes/table-export/index` | CSVエクスポート | formulario | — | no | P3 | S4 (préstamo): f432c5c |
| `admin/reservas/facilities` | 設備管理 | popup / lista | `jquery.alerts.js`; `ajaxupload-3.5.js`; inline: #shop; .popCloseBtn; document.form1; jAlert, jConfirm | no | P3 | S3 (préstamo): 8584f38 |
| `admin/reservas/free_yoyaku` | フリー予約設定 | popup / formulario | `ajaxupload-3.5.js`; inline: #shop; .popCloseBtn .tableDisp; document.form1; jConfirm | no | P3 | S3 (préstamo): 8584f38 |
| `admin/reservas/menu_categories` | 予約項目カテゴリ管理 | popup / lista | inline: #name; .tableDisp; popInline | no | P3 | S3 (préstamo): 8584f38 |
| `admin/reservas/menus` | 予約項目管理 (メニュー) | popup / lista | `ajaxupload-3.5.js`; inline: #alertDialog #confirmDialog #koumokuDeleteDialog #menu_end_time_column #menu_end_time_flg1 #menu_end_time_select #revise #shop; .popCloseBtn .tableDisp .ui-dialog .ui-dialog-buttonpane .ui-dialog-titlebar-close; document.form1 document.form_; dialog, jAlert | no | P3 | S3 (préstamo): 8584f38 |
| `admin/reservas/model_changes` | 予約機種一覧 | lista | inline: #checkAll; .delCheckbox | sí: 9 col | P3 | S4 (préstamo): d2806b8 |
| `admin/reservas/settings/comment` | 予約設定: 注釈設定 | popup / formulario | `ajaxupload-3.5.js`; inline: #mess; window.open | no | P3 | S3 (préstamo): 8584f38 |
| `admin/reservas/settings/features` | 予約設定: 機能設定 | popup / formulario | `ajaxupload-3.5.js`; inline: #mess; .tsuchiArea | no | P3 | S3 (préstamo): 8584f38 |
| `admin/reservas/settings/form` | 予約設定: 予約フォーム設定 | popup / formulario | `ajaxupload-3.5.js`; inline: #mess; window.open | no | P3 | S3 (préstamo): 8584f38 |
| `admin/reservas/settings/shop` | 予約設定: 各店舗設定 | popup / formulario | `ajaxupload-3.5.js`; inline: #automail #automail_time1 #automail_time2 #end_time #end_time1 #end_time2 #mess #setsubi_capacity #shimekiri #shimekiri_time (+3); .hideSection; window.open | no | P3 | S3 (préstamo): 8584f38 |
| `admin/reservas/simple/categories` | 予約カテゴリー管理 | lista | document.form1 document.form_ | no | P3 | S4 (préstamo): 997756c |
| `admin/reservas/simple/config` | 予約項目設定 | formulario | — | no | P3 | S4 (préstamo): d329e98 |
| `admin/reservas/slots/bulk` | 受付日設定 (一括) | popup / formulario | — | no | P3 | S4 (préstamo): af8c868 |
| `admin/reservas/slots/deleted` | 予約受付削除 (resultado) | popup (resultado) | inline: #mess; window.open | no | P3 | S4 (préstamo): 2cfbf02 |
| `admin/reservas/staff_works` | スタッフ施術管理 | popup / formulario | `ajaxupload-3.5.js`; inline: #menu #mess #shop #staff; window.open | no | P3 | S3 (préstamo): 8584f38 |
| `admin/ventas/discounts` | 割引管理 | lista | `ajaxupload-3.5.js`; inline: #shop; .tableDisp; document.form1 document.form_ | no | P3 | S4 (préstamo): 3d16350 |
| `admin/ventas/discounts_list` | 割引管理: 一覧 (AJAX) | parcial (AJAX) | — | no | P3 | S4 (préstamo): 3d16350 |
| `admin/ventas/menus` | メニュー管理 | lista | `ajaxupload-3.5.js`; inline: #shop; .tableDisp; document.form1 document.form_ | no | P3 | S4 (préstamo): 4d0ea65 |
| `admin/ventas/menus_list` | メニュー管理: 一覧 (AJAX) | parcial (AJAX) | — | no | P3 | S4 (préstamo): 4d0ea65 |
| `publico/reservas/check` | 予約確認・キャンセル (r/check.php) | lista (público) | `bootstrap-dialog.min.js`; `common.js` → .container .loading_frame; `check.js` → #sess .btnCancelReserve | no | P4 |  |
| `publico/reservas/index` | Web予約 (r/ y reserve/) | formulario (público) | `bootstrap-dialog.min.js`; `icheck.min.js`; `common.js` → .container .loading_frame; `main.js` → #reserve_form #shop_choice #menu_choice #staff_choice #menuArea #staffArea #scheduleResult #customerForm #confirmDialog #reserveBtn #errorMsgArea .container | no | P4 |  |
| `admin/reservas/mail/plain` | (correo de reserva, texto plano) | correo (fuera de la fase) | — | no | — |  |

## Parciales (50)

Se migran junto con la vista que los incluye; el estilo lo hereda el contenedor.

| parcial | incluido en / devuelto por | JS e ids/clases | tablas anchas | migrada (commit) |
|---|---|---|---|---|
| `admin/clientes/config/partials/page-control` | admin/clientes/config/cards, admin/clientes/entries/index | — | no |  |
| `admin/clientes/custom-fields/_form-js` | admin/clientes/custom-fields/create, admin/clientes/custom-fields/edit | inline: #eachform #eachformData #eachsend #optionDisp #unit | no |  |
| `admin/clientes/custom-fields/_options` | admin/clientes/custom-fields/create, admin/clientes/custom-fields/edit | inline: #eachsend #flds_row | no |  |
| `admin/clientes/partials/ac` | admin/clientes/confirm, admin/clientes/form, admin/clientes/kartes/form, admin/clientes/kartes/processing, admin/clientes/photos/form | — | no |  |
| `admin/clientes/partials/custom_field` | admin/clientes/custom-fields/index, admin/clientes/custom-records/form, admin/clientes/partials/custom_fields, admin/clientes/visit-records/create | — | no | c59254a |
| `admin/clientes/partials/custom_fields` | admin/clientes/confirm, admin/clientes/form | — | no | c59254a |
| `admin/clientes/partials/hidden_fields` | admin/clientes/confirm, admin/clientes/custom-records/form | — | no |  |
| `admin/clientes/partials/kaiin_field` | admin/clientes/form | — | no || tanda 3c |
| `admin/clientes/partials/menu_table` | admin/clientes/partials/custom_field | — | no |  |
| `admin/clientes/partials/page-control` | admin/clientes/tabs/custom, admin/clientes/tabs/tab10, admin/clientes/tabs/tab4, admin/clientes/tabs/tab5, admin/clientes/tabs/tab6, admin/clientes/tabs/tab7, admin/clientes/tabs/tab8, admin/clientes/tabs/tab9 | — | no | c59254a |
| `admin/clientes/partials/page_control` | admin/clientes/index | — | no | c59254a (borrado: x-ui.pager) |
| `admin/clientes/partials/search_custom_set1` | admin/clientes/index, admin/clientes/reports/visit-csv, admin/reservas/simple/customer_search | — | no | c59254a |
| `admin/clientes/partials/search_form_field` | admin/clientes/partials/search_custom_set1 | — | no | c59254a |
| `admin/clientes/partials/search_kaiin` | AJAX de search_kaiin.js en admin/clientes/form (紹介者) | window.open | no |  |
| `admin/clientes/partials/search_kaikei_set1` | admin/clientes/index | — | no | c59254a |
| `admin/clientes/partials/search_method_set1` | admin/clientes/index | — | no | c59254a |
| `admin/clientes/partials/search_rireki_set1` | admin/clientes/index, admin/reservas/simple/customer_search | inline: #search_rireki_span #search_rireki_type_flg | no | c59254a |
| `admin/clientes/partials/search_set1` | admin/clientes/index, admin/clientes/lookup/index, admin/clientes/reports/visit-csv, admin/reservas/simple/customer_search | inline: #age_1 #error_send_cnt_1 #search_raiten_yosoku_1 #service_point_1 #stamp_count_1; .searchDiv .searchLegend; datepicker | no | c59254a |
| `admin/clientes/partials/tooltip` | admin/clientes/form | — | no | c59254a |
| `admin/clientes/ranks/partials/schedule_fields` | admin/clientes/ranks/schedule | — | sí: 7 col |  |
| `admin/clientes/reports/partials/head` | admin/clientes/reports/kaikei, admin/clientes/reports/model1, admin/clientes/reports/model2, admin/clientes/reports/point2 | — | no || tanda 3d |
| `admin/clientes/reports/partials/mail-form` | admin/clientes/reports/kaikei, admin/clientes/reports/model1, admin/clientes/reports/model2 | — | no || tanda 3d |
| `admin/clientes/reports/partials/type-links` | admin/clientes/reports/kaikei, admin/clientes/reports/model1, admin/clientes/reports/model2 | — | no || tanda 3d |
| `admin/clientes/reports/partials/visit-search-form` | admin/clientes/reports/kaikei, admin/clientes/reports/model1, admin/clientes/reports/model2 | — | sí: width 500px fijo || tanda 3d |
| `admin/clientes/settings/pager` | admin/clientes/custom-categories/index, admin/clientes/custom-fields/index | — | no |  |
| `admin/clientes/statistics/partials/age-bar` | admin/clientes/statistics/index | — | no || tanda 3d |
| `admin/clientes/statistics/partials/age-list-small` | admin/clientes/statistics/partials/cell | — | no || tanda 3d |
| `admin/clientes/statistics/partials/cell` | admin/clientes/statistics/index | — | no || tanda 3d |
| `admin/clientes/statistics/partials/sex-bar` | admin/clientes/statistics/index, admin/clientes/statistics/partials/cell | — | no || tanda 3d |
| `admin/clientes/tabs/_custom-fields` | admin/clientes/tabs/custom, admin/clientes/tabs/tab9 | — | no || tanda 3b |
| `admin/reservas/partials/customer_bar` | admin/reservas/timetable, admin/reservas/timetable_staff | — | no | tanda 2c (reservas.css importado por S1; comprobado en 1440/390, claro y oscuro, tras f6ced44e) |
| `admin/reservas/partials/free_yoyaku_rank` | AJAX en admin/reservas/free_yoyaku | — | no | S3 (préstamo): 8584f38 |
| `admin/reservas/partials/menu_category_list` | AJAX (.load) en admin/reservas/menu_categories | — | no | S3 (préstamo): 8584f38 |
| `admin/reservas/partials/menu_list` | AJAX (.load) en admin/reservas/menus | — | no | S3 (préstamo): 8584f38 |
| `admin/reservas/partials/menu_list_table` | admin/reservas/partials/menu_list | — | sí: 7 col |  |
| `admin/reservas/partials/search_kaiin` | AJAX de search_kaiin.js en admin/reservas/create, customer_select | window.open | no | b9305b3 (+5080fe2) |
| `admin/reservas/partials/small_calendar` | admin/reservas/partials/yoyaku_control | — | no | tanda 2c (reservas.css importado por S1; comprobado en 1440/390, claro y oscuro, tras f6ced44e) |
| `admin/reservas/partials/staff_options` | AJAX en admin/reservas/create | — | no | sin cambios (solo option) |
| `admin/reservas/partials/staff_works_menu` | AJAX en admin/reservas/staff_works | — | no | S3 (préstamo): 8584f38 |
| `admin/reservas/partials/timetable_ipad_css` | admin/reservas/timetable | — | no |  |
| `admin/reservas/partials/timetable_js` | admin/reservas/timetable, admin/reservas/timetable_staff | inline: #basicContainer #comment #container #customerCd #edit_moushikomi_date #endTime #end_hour #end_min #free_koumoku_ #iPadContext (+30); .base_menu_cd .customerInfo .free_field .main1 .option_menu_cd .reserveStaffEditArea; jConfirm, window.open | no |  |
| `admin/reservas/partials/yoyaku_control` | admin/reservas/timetable | window.open | no | tanda 2c (reservas.css importado por S1; comprobado en 1440/390, claro y oscuro, tras f6ced44e) |
| `admin/reservas/partials/yoyaku_menu` | AJAX en admin/reservas/create | — | no | b9305b3 (+5080fe2) |
| `admin/reservas/partials/yoyaku_navi` | admin/reservas/lists/by_shop, admin/reservas/timetable, admin/reservas/timetable_staff | — | no | tanda 2c (reservas.css importado por S1; comprobado en 1440/390, claro y oscuro, tras f6ced44e) |
| `admin/reservas/slots/partials/form_js` | admin/reservas/slots/bulk, admin/reservas/slots/edit | inline: #selectBreakTime #shop_end_time #shop_start_time; .timeSelect; document.form1; jAlert, jConfirm | no | S4 (préstamo): b88a0b3 |
| `admin/reservas/slots/partials/page_control` | admin/reservas/slots/edit | — | no | S4 (préstamo): b88a0b3 |
| `admin/reservas/slots/partials/time_rows` | admin/reservas/slots/bulk, admin/reservas/slots/edit | — | no | S4 (préstamo): b88a0b3 |
| `admin/ventas/partials/numbersonly` | admin/ventas/discounts, admin/ventas/expenses, admin/ventas/menus | — | no |  |
| `admin/ventas/partials/page_control` | admin/ventas/expenses, admin/ventas/sales/index | — | no | b9305b3 (+5080fe2) |
| `admin/ventas/partials/shop_options` | admin/ventas/discounts, admin/ventas/expenses, admin/ventas/menus, admin/ventas/reports/period, admin/ventas/reports/staff, admin/ventas/sales/create, admin/ventas/sales/index | — | no |  |

## Tandas propuestas para el paso 1

1. **P1, clientes**: `index`, `lookup`, `show` + `tabs/tab1–4, 8, 12`, `form`/`confirm`, `visits/*`, `visit-records/*`.
2. **P1, reservas y ventas**:
   - simple reservations (`simple/*`);
   - popups de alta del 予約表 (`create`, `customer_select`, `calendar`, `registered`);
   - `ventas/sales/*`, `reports/period*` y `options/*`;
   - el 予約表 (`timetable*`) al final de la tanda, por el punto delicado 1.
3. **P2**: resto de pestañas, カルテ, フォトアルバム, ポイント利用一覧, 集計ツール y sus popups, listas de reservas, 経費 y 商品.
4. **P3**: configuración y maestros: ランク, 追加情報, 項目設定, 予約設定, メニュー, 割引, 設備…
5. **P4** (paso 3): `publico/reservas/*`.

Columna «migrada (commit)»: se rellena por tanda. Las P3 (tanda 4) las migra S1 en préstamo, y kartes, photos, point-history, ventas/expenses y ventas/products, S4 en préstamo (S0, 2026-12-01). Sus commits se apuntan cuando lleguen.

Parciales nuevos de la tanda 1: `partials/search_legend` (título plegable del buscador, sustituye a icon_plus/minus.gif) y `partials/processing-card` (pantalla 登録中/削除中).

Tanda 3a (P2, pestañas de la ficha): `tabs/tab5` (カルテ), `tab6` (マイクーポン), `tab7` (マイアルバム), `tab10` (スタンプ), `tab13` (紹介実績) y `tab14` (有料会員状況) con x-ui.card/table/button/badge/empty; mismos name/id/onclick (`#stamp_qty`, `#stamp_action`, `#paidMemberSendBtn`, `add_record_form`…). Sin `tabBody` ni `innerTabLeft/Right` en el marcado nuevo: el puente los pinta como tarjeta o les da float y 50 % de ancho. Pruebas: solo asserts de marcado (■ de los títulos y la clase de `genzaiStamp`). Incluye la prueba de 日報 (`■全店舗`), rota desde la tanda 2a.

Arreglo P1 (aviso de S1): `customer_new.php` medía 3953 px a 1440 con un campo personalizado 「テーブル」 (una celda input por columna y fila). `partials/custom_field` mete la tabla en `max-w-full overflow-x-auto` (alta y 確認), y `custom_fields` la extiende a las dos columnas (también メニュー項目 y テキストエリア). Comprobado con un campo de 8×6 (tabla de 1504 px): la página mide 1425 px a 1440 y 375 px a 390, y la tabla se desplaza dentro de su caja.

Tanda 3b (P2, pestañas de la ficha):
- Pestañas `tabs/tab9` (カルテ / 関連情報) y `tabs/custom` (categorías personalizadas).
- `tabs/_custom-fields` deja las filas th/td con colspan y pasa a una rejilla `<dl>` de `disp_column` columnas (máx. 3; una en el móvil); el campo テーブル ocupa la fila entera y se desplaza dentro de su caja.
- Las rejillas de dos columnas (tab7, tab9, custom) usan `grid-cols-1` y `minmax(0,…)`: si no, la pista implícita toma el ancho de la tabla y a 390 px sobra 1 px.
- Flujos usados en :8082, con la configuración de mi BD cambiada solo durante la prueba:
  - sampleform: 追加 → 確認 → 登録 → 選択中 → 削除;
  - カルテ: 詳細 de la タイムライン, «ポイントのみを表示» y «sampleformのみを表示» con 戻る.

Préstamos cerrados (S0, 2026-12-01):
- S4: kartes 8f38869, photos d5b047d, point-history 1c8d445, ventas/expenses 87041d7, ventas/products ef5cf76.
- Reservas: S3 hizo lists/calendar, lists/pop_calendar y related_customer (ef2bd40) y ahora hace los popups P3 de reservas (settings/*, menus, menu_categories, facilities, free_yoyaku, staff_works); S4, clientes P3, reservas simple y slots/*. Quedan para S2 lists/by_shop, lists/print y printer.
- S4: ventas/discounts (+_list) 3d16350 y ventas/menus (+_list) 4d0ea65.


Tanda 3c:
- `tabs/tab11` (購買履歴): POS fuera de alcance. Solo se migra el marco: tarjeta y selectores 店舗 / campo enlazado con su etiqueta, `#koubaiKekkaResult` con su propio scroll, y 「購買履歴はありません。」 si no hay tienda POS. El HTML que genera el JS no se toca.
- Arreglo P1 (aviso de S1): `reservas/simple/create` medía 3590 px a 1440 por un select con una opción larguísima (datos demo).
  - Los select de los formularios en rejilla llevan `max-w-full`: alta de cliente y `kaiin_field`, 来店履歴の追加, スタンプ, 予約登録 y simple/form.
  - Las rejillas `gap-x-6` (formularios, fichas y buscadores) llevan `grid-cols-1`, porque la pista implícita del móvil crecía con el contenido.
  - Comprobado con una opción de 300 caracteres en cada select: 1440/375 sin scroll horizontal.
- Bug de S4: `PointSettingImageStore::files()` perdía la imagen del hueco 0 (全店舗用), porque `strstr('0.jpg', '.', true)` es '0', que es falsy. Ahora compara con `false`; nueva prueba en PointSettingTest.
- S3 8584f38 (popups P3 de reservas). S4: table-export f432c5c, import 7435133, field-settings + settings/processing f0435f4, entries/calendar 9e83336, point-settings b481426.


Tanda 3d (P2, 集計ツール):
- `reports/index`: los enlaces pasan a una rejilla de tarjetas, con el mismo onclick window.open / roid.popUp.
- Ventanas `model1`, `model2`, `kaikei` (point1/stamp1) y `point2`:
  - formulario de búsqueda en rejilla (`partials/visit-search-form`), con los mismos name/id;
  - una tarjeta por bloque, con 男女別 / 年代別 / 職業別 y メール送信 en la cabecera;
  - cifras en recuadros `dl`; model1 con tabla de respuestas, el enlace de mail por opción y el gráfico iframe con `max-w-full`;
  - point2 con `x-ui.table` y las filas `<th>N月</th>` igual que antes.
- Fuera: el `import.css` legacy de stamp1 y el `<style>` de `.main1`.
- Los formularios llevan `[&_div]:m-0`: el puente centra los div con `margin:auto`, y la capa utilities va detrás de la del puente.
- Flujos usados en :8082:
  - point2 月別 → 日別 (2026/03, 31 filas);
  - point1 年代別 → 男女別 de 年齢不明;
  - sin scroll horizontal a 1440/390 y sin errores de consola.
- `reports/visit-csv` (csv出力管理画面): la búsqueda y 件づつ van en una tarjeta, y los botones de bloque en rejilla, con los mismos value. Usado: 検索 de 269.126 visitas en bloques de 5000 (54 botones), descarga del bloque 1, 検索条件クリア.
- S4 (préstamo cerrado): simple/config d329e98, model_changes d2806b8, simple/categories 997756c, slots/edit (+ slots/partials) b88a0b3, slots/bulk af8c868, slots/deleted 2cfbf02, point-settings (retoque) bd09e3f; category_register también es de S4.
- S3 (préstamo): entries (入退室一覧), custom-records (顧客登録情報) y ventas/reports/staff (スタッフ別集計) 3564cdf; ya no cargan stafftotal.css ni jquery.alerts.css.

Corrida de grupo (turno de S0, 2026-12-01, sobre 968e726): Customers + Reservations + Sales + ClientesRecorridoTest + UiModernaArquitecturaTest, 337 en verde (9514 aserciones, 554 s).
- `statistics/index` (顧客情報集計) y sus parciales: barras flex sin el `<style>` legacy (en línea solo el ancho % y el color de la paleta), tarjetas por año o grupo en rejilla, y buscador en rejilla. Usado: 県別 (47 grupos), 1440/390 sin scroll horizontal.

Tanda 3e:
- `lists/by_shop` (店舗毎予約数):
  - sin time_table.css ni el `<style>` legacy;
  - 前月/次月 con x-ui.button (mismo `span.hyoujiDate`);
  - tabla en tarjeta con scroll propio y columna de tienda fija (sticky);
  - colores del día 日/土 con tokens (`text-danger`/`text-info`) y número en rojo con clases;
  - estilos de `.yoyakuShopTable` en `reservas.css` (llega con el import de S1). Se quita `.yoyakuField` porque su min-height de 300 px es del 予約表.
- `lists/print` y `printer` (páginas sueltas, sin layout): comprobado que imprimen.
  - El listado del 2027/01/01, 12 filas, sale a PDF A4 sin errores.
  - 予約プリント consulta `printer/poll` cada 3 s (200).
- ClientesRecorridoTest: las 8 elecciones con `inRandomOrder()` pasan a `recorridoAzar()`, ordenadas y con mt_rand sembrado (d2038d4).
  - Con eso se reprodujo el fallo intermitente del CSV SJIS: el seeder daba de baja al azar a socios de casos límite.
- `ventas/home` (販売管理トップ): con CRM_UI=moderna usa la portada común de S1 (`admin.nucleo.partials.portada`: cabecera y menú en tarjetas), en vez del cover2.gif de 595 px. Con legacy, el cover como antes (ProductTest comprueba los dos).
