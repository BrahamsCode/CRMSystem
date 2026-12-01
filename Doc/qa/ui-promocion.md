# Inventario de UI — `admin/promocion` (S3)

**Fase UI moderna, inventario previo al paso 1** (S0, 2026-11-30). Plan en [`Doc/planificacion/fase-ui-moderna.md`](../planificacion/fase-ui-moderna.md). El inventario se hizo en la rama `l13/promocion`, sobre `laravel13` 2717b7d, y no cambia ninguna vista ni CSS.

**90 Blade** en `resources/views/admin/promocion/`, una fila por vista (dos filas juntan pares: `mail/html`+`plain` y `push/_kensu`+`_pager`). Se reparten así:
- **73 pantallas completas**: 66 con `layouts.legacy` y 7 con `layouts.legacy-popup`. Diez son pantallas de fin (登録完了 y similares), marcadas con el tipo «fin».
- **9 fragmentos AJAX**, que se insertan en una pantalla.
- **5 parciales**.
- **1 hoja de impresión** sin layout (`mail_mag/qr_print_empty`).
- **2 plantillas de correo**, fuera de la fase.

## Leyenda

**Tipo.** Las categorías del plan son lista, formulario, ficha, informe, popup e impresión. Añado cuatro:
- «asistente»: formulario por pasos con `formToWizard.js`;
- «fin»: mensaje de registro, borrado o envío con un botón de vuelta;
- «fragmento»: HTML que devuelve un AJAX y se pinta dentro de otra pantalla;
- «parcial»: `@include`.

**JS.** Solo cuento lo que cargan la vista o sus funciones en línea. El layout ya trae jQuery, `jquery.alerts.js` (`jAlert`/`jConfirm`), `default.js`, `crm2.js`, `scrollsmoothly.js` y `jquery-ui-dialog-compat.js` (`.dialog()`). `kensuSet`, `submitChk` y `deleteRule` son funciones en línea de cada vista. Tras el «→» van los ids, clases y nombres de formulario que **hay que conservar**.

**Tablas anchas.** El número es el máximo de `<th>`/`<td>` por fila. «dinámica» significa que las columnas salen de un `@foreach` (horas, días, tiendas o periodos) y pueden pasar de 30. Por el plan, en móvil hacen scroll dentro de su contenedor.

**Prioridad.** Las tandas del paso 1 van en este orden:
- **1:** uso diario del 販促, que es el flujo de envío de メール/デコメ/お知らせ, la プッシュ通知 y el 来店履歴.
- **2:** campañas y seguimiento (過去配信, クーポン, ポイント集計, DM, テンプレート, reglas 自動/フォロー/リマインダー, respuestas de お客様アンケート).
- **3:** configuración ocasional (仕様管理, 発行ルール, デザイン, QR, テストアドレス, アンケート, カードリーダ, 新着情報).
- **—:** no se migra en esta fase.

Los fragmentos AJAX y los parciales van en la misma tanda que su pantalla madre.

**URL.** Todas cuelgan de `/admin/promocion/`. Las de mail van también bajo `decomail/` (デコメ, misma vista) y, según `application_use_flg`, el texto dice «お知らせ» en lugar de «メール».

## Inventario

### Flujo de envío de mail (`inc/`, compartido por mail_mag, decomail, auto, follow, reminder, mycoupon, anketo y anketo2)

| vista | pantalla (ja) | tipo | JS del legacy y de qué depende | tablas anchas | prioridad | migrada (commit) |
|---|---|---|---|---|---|---|
| `inc/mail_customer_select_frm` (`mail_mag/mail_customer_select`) | ■振分配信条件抽出 | formulario (búsqueda) | `jquery.colorbox.js`, `ui.datepicker-ja.js` + `gcalendar-holidays.js`, `myFlexSelect.js` (→ `#week`), `popupwindow-1.8.js` (`new $pop`) y las CSS `popupwindow`, `colorbox`, `ui.datepicker` y `myFlexSelect`. Incluye `inc/customer_search_form` | no | 1 | 6005d4e |
| `inc/customer_search_form` | (buscador de clientes) | parcial | Solo hace `@include` de `admin.clientes.partials.search_set1`, `search_custom_set1`, `search_rireki_set1` y `search_kaikei_set1`, **que son de S2**. Su JS (datepicker, myFlexSelect) lo carga la vista madre | no | 1 (con S2) | 21c881e (contenedor; el parcial es de S2) |
| `inc/mail_frm` (`mail_new`, `mail_future`) | ■{メール}内容設定 | formulario | Es el más cargado:<br>• `staff_entry.js` → `#mail_form`, `#title`, `#naiyou`, `#gazou`, `#pic_name`, `#bangou`, `#kigen`<br>• `ajaxupload-3.5.js` (imagen) → `#gazou`; borrado con `deletePic`/`document.delete_btn`<br>• `jquery.colorbox.js` (buscar クーポン) → `#btn_search`, `#cd_search`, `#coupon`, `#coupon_detail`, `#get_coupon_cd`, `#get_coupon_text`<br>• `reigai_kaiin.js` + `reigai_kaiin2.js` (例外顧客) → `#reigai_btn`, `#reigai_kaiin_dialog`, `#reigai_kaiin_disp`, `#reigai_kaiin_cds`, `#this_search_uniqid`, `#reigai_shop_list`, `#kanri_id`, `#member_id`, `#member_name`, `#btn_search_kaiin`, `#search_kaiin_result`<br>• `tiny_mce.js` (デコメ, `.mceEditor`)<br>• en línea: `getTemplateTitleData`/`getTemplateBodyData`/`insertMailBody` → `#mailTemplateSelect`, `#mailTemplateBody`; contador `#FORM_tlen`; `Check_form` en `document.mail_form` | 5 | 1 | 21c881e |
| `inc/ajax/reigai_kaiin` | (例外顧客 一覧) | fragmento en `#reigai_kaiin_dialog` | `fnc_SetCds`, `fnc_setKaiinKettei`; `input.reigai_kaiin`. La paginación son enlaces `javascript:fnc_SetKaiinReigaiDialog(n, …)` (el JS no mira las imágenes; quien las buscaba por `alt` era mi script de regresión) | 4 | 1 | 21c881e |
| `inc/ajax/search_kaiin` | (会員検索結果) | fragmento en `#search_kaiin_result` | `fnc_setMember` → `#member_id`, `#member_name` (`reigai_kaiin2.js`) | 4 | 1 | 21c881e |
| `inc/ajax/search_coupon` | (クーポン検索結果) | fragmento en colorbox | `setCoupon` → `#get_coupon_cd`, `#get_coupon_text`, `#coupon_detail` | 3 | 1 | 21c881e |
| `inc/mail_confirm_frm` (`mail_new_confirm`) | ■{メール}配信 (確認) | formulario (confirmación) | `jquery.colorbox.js` + `testMail.js` → `#testMail_btn`, `#testMail_dialog`, `#testMail_disp`, `#testMail_cds`, `#testMailMsg`, `#this_search_uniqid`, `.testMail`. Además `#testMailSendForm` (`$.ajax` de テスト送信) | 3 | 1 | 21c881e |
| `inc/ajax/test_mail_list` | (テストメール送信先) | fragmento en `#testMail_dialog` | `setCds`, `testMailKettei`; `.testMail` | 3 | 1 | 21c881e |
| `inc/mail_send_frm` (`mail_new_send`) | ■{メール}配信 (完了) | ficha (resultado) | ninguno | 8 (振分 por tienda) | 1 | 21c881e |
| `inc/mail_future_list_frm` (`mail_future_list`) | ■予約{メール}配信 / 自動メール配信 / リマインダーメール配信 | lista | `kensuSet`; `setMailStatus` (`$.ajax` a `inc/ajax_change_status`); `document.form_search` | 6 | 1 | 21c881e |
| `inc/mailmag_list` (`mail_past`) | ■{メール}配信検索 / 過去{メール}配信 | lista | `kensuSet`; borrado múltiple con `#checkAll`, `.delCheckbox`, `deleteChk`, `deleteMulti` (`$.ajax`); `document.last_search` | **10** | 2 | fe5b3a8 |
| `inc/mailmag_shousai2` (`mail_past_shousai`) | 過去{メール}配信詳細 | ficha + informe | `excanvas.js` + `circle.js` (`html5jp.graph.circle`) → `<canvas id=total / nendai_betsu / shokugyo_betsu>` | 3 | 2 | fe5b3a8 |
| `inc/mailmag_sended_list` (`mail_sended_list`) | 過去{メール}配信 (配信先一覧) | lista | ninguno | 6 | 3 | 6005d4e |
| `inc/mailmag_graph2` (`mailmag_analyze/*`) | クリック解析 | informe | `excanvas.js` + `circle.js` → canvas `#total`, `#nendai_betsu`, `#shokugyo_betsu` | no | 3 | 6005d4e |
| `mail_mag/mail_kaijo` | 予約配信メール 配信解除 | formulario (confirmación) + fin | ninguno | no | 2 | fe5b3a8 |
| `mail_mag/customer_list` | 顧客一覧 | popup lista | ninguno | 5 | 2 | fe5b3a8 |
| `mail/html`, `mail/plain` | (cuerpo del correo) | plantilla de correo | — | — | **—** (fuera de la fase) | — |

### Reglas de envío automático

| vista | pantalla (ja) | tipo | JS del legacy y de qué depende | tablas anchas | prioridad | migrada (commit) |
|---|---|---|---|---|---|---|
| `auto/auto_new` | 自動{メール}情報 | asistente | `formToWizard.js` → `#steps`, `#step`, `#stepDesc` (genera los pasos a partir de los `fieldset`); `auto_mail_select.js` → `#step1_1`, `#step1_2`, `#week_set`, `#month_set`; `.chkbox`; `submitChk` en `#form1` | no | 2 | fe5b3a8 |
| `auto/auto_new_confirm` | 自動{メール}配信条件確認 | asistente (confirmación) | `formToWizard.js`; `#form1` | no | 2 | fe5b3a8 |
| `follow/follow_new` | フォロー{メール}情報 修正 | asistente | `formToWizard.js`; en línea → `#step2_lb1`, `#step2_lb2`, `#step2_yoyakuflg`, `#step2_zengo`, `#yoyakuflgTr`, `.youto_radio`; `submitChk` en `document.form1` | no | 2 | fe5b3a8 |
| `follow/follow_new_confirm` | フォロー{メール}配信条件確認 | asistente (confirmación) | ninguno | no | 2 | fe5b3a8 |
| `reminder/reminder_new` | リマインダーメール新規作成 | asistente | `formToWizard.js`; `submitChk` en `document.form1` | no | 2 | fe5b3a8 |
| `reminder/reminder_new_confirm` | リマインダーメール配信条件確認 | asistente (confirmación) | ninguno | no | 2 | fe5b3a8 |

### テンプレート y テストアドレス (`mail_mag/`)

| vista | pantalla (ja) | tipo | JS del legacy y de qué depende | tablas anchas | prioridad | migrada (commit) |
|---|---|---|---|---|---|---|
| `mail_mag/mail_template` | テンプレート管理 | lista | `popInline.js` + `popInline.css` → `#popWindow`, `#popWinWrap`, `#popWinContents`, `#popWinContentsIframe`, `#basicContainer`, `#appendArea`, `.main1`; en línea: `#categorySelect`, `#categoryBtn`, `#newTemplateBtn`; la lista se carga con `.load()` en `.tableDisp` | no (el fragmento, 8) | 2 | 6005d4e |
| `mail_mag/ajax_mail_template` | (テンプレート一覧) | fragmento en `.tableDisp` | `statusControl` (編集/削除); los botones son `input[value=削除]` | **8** | 2 | fe5b3a8 |
| `mail_mag/mail_template_entry` | テンプレート登録 | popup formulario (en el iframe de popInline) | `tiny_mce.js` (デコメ), `scrollsmoothly.js`, `default.js` → `#title`, `#naiyou`, `#tb_mail_template_category_cd`, `.selectMailType`, `.normalMailArea`, `.decoMailArea`, `#popCloseBtn`. **Enlaza `import.css` del legacy** | 2 | 2 | fe5b3a8 |
| `mail_mag/mail_template_category` | テンプレートカテゴリ管理 | popup lista + formulario | `scrollsmoothly.js`, `default.js`; `#name`; `.tableDisp` con `.load()`. **Enlaza `import.css` y `popInline.css`** | 2 | 3 | 6005d4e |
| `mail_mag/ajax_mail_template_category` | (カテゴリ一覧) | fragmento | `statusControl`, `rHref` | 5 | 3 | 6005d4e |
| `mail_mag/test_mail_address` | テストメールアドレス管理 | lista + formulario | `ajaxupload-3.5.js`; `#shop` en `document.shop_select`; `document.form1`, `form_<n>`; el alta se carga con `.load()` | 2 | 3 | 6005d4e |
| `mail_mag/ajax_test_mail_address_new` | (テストアドレス 行) | fragmento | `statusControl`, `submitChk2` | 5 | 3 | 6005d4e |
| `mail_mag/base` | メールマガジン基本情報 / QRコード情報 | ficha + impresión (PDF) | `#print_button` y `#qr_print_pdf` (POST a `qr_print_pdf`) | 4 | 3 | 6005d4e |
| `mail_mag/qr_print_empty` | QR印刷 | impresión | ninguno (hoja de impresión) | no | 3 | — |

### プッシュ通知 (`push/`)

| vista | pantalla (ja) | tipo | JS del legacy y de qué depende | tablas anchas | prioridad | migrada (commit) |
|---|---|---|---|---|---|---|
| `push/push_new` | プッシュ通知 | formulario | Es el segundo más cargado:<br>• `push_new.js` → `#sendForm`, `#cd`, `#type_flg`, `#gazou`, `#imgAddButton`, `#textAddButton`, `#contents_img_path`, `#registered_flg`, `#pic_flg1_<n>`, `#pic_flg2_<n>`<br>• `jquery.colorbox.js`, `ui.datepicker-ja.js` + `gcalendar-holidays.js`, `myFlexSelect.js`, `popupwindow-1.8.js`, `ajaxupload-3.5.js`<br>• `.dialog()` → `#preview_dialog`, `#confirmChange`<br>• en línea → `#easySearchWord`, `#searchMemberWrapper`, `#result`, `#previewBtn`, `#testSendBtn`, `#sendBtn`, `#title`, `.post_type`, `.point_toggle_target`, `#point_expiration_days`<br>**Enlaza CSS y JS con la ruta literal `/system/…`**, sin `asset('legacy/…')` | 3 | 1 | 2e1fcfd |
| `push/push_complete` | プッシュ通知 (完了) | fin | ninguno | no | 1 | 2e1fcfd |
| `push/push_follow_list` | {フォロー}一覧 | lista | `kensuSet`; `setMailStatus` (`$.ajax`); `.dialog()` → `#confirmChange`; `jAlert`; `document.form_search` | 6 | 2 | fe5b3a8 |
| `push/push_past` | 過去配信検索 / 過去プッシュ配信 | lista | `kensuSet`; orden con `#sort_type`, `#sort_value`, `#kensu_act`; `document.last_search` | 6 | 2 | fe5b3a8 |
| `push/push_past_shousai` | 過去配信詳細 / ■集計グラフ | ficha + informe | `Chart.min.js` → `#pieArea_<n>`, `#pieLegend_<n>` | **8** | 2 | fe5b3a8 |
| `push/push_history` | プッシュ通知履歴 | lista | `kensuSet`; `document.form_search` | **11** | 2 | fe5b3a8 |
| `push/push_history_detail` | プッシュ通知履歴 詳細 | lista | `kensuSet`; `document.form_kensu` | **7** | 2 | fe5b3a8 |
| `push/_kensu`, `push/_pager` | (件数 / ページ送り) | parcial | `kensuSet`. Las imágenes de ページ送り pasan a `x-ui.pager` | — | 2 | fe5b3a8 |

### 来店履歴 (`visit/`)

| vista | pantalla (ja) | tipo | JS del legacy y de qué depende | tablas anchas | prioridad | migrada (commit) |
|---|---|---|---|---|---|---|
| `visit/visit_stats2` | 来店履歴抽出 / 解析 | informe | `popupwindow-1.8.js` + CSS; `circle.js` → canvas `#total`, `#nendai_betsu`, `#shokugyo_betsu`; `#graph`; `ChangePage` en `document.form_change_page`; `kensuSet`; `window.open` (ficha del cliente) | 6 | 1 | fe286cb |
| `visit/day_visit_list` | 来店履歴抽出 / 来客数一覧 | informe + CSV | ninguno. **Enlaza `import.css` del legacy** | **dinámica** (24 horas + 小計, o 28–31 días) | 1 | fe286cb |
| `visit/store_visit_list` | 個別来店履歴抽出 / 来客数一覧 | informe + CSV | ninguno | **dinámica** (periodos × tiendas) | 1 | fe286cb |
| `visit/touch_config` | カードリーダ設定 | formulario | en línea → `#zen_kankaku`, `.kankaku` | no | 3 | 6005d4e |
| `visit/touch_config_register` | カードリーダ設定 (完了) | fin | ninguno | no | 3 | 6005d4e |

### クーポン (`mycoupon/`)

| vista | pantalla (ja) | tipo | JS del legacy y de qué depende | tablas anchas | prioridad | migrada (commit) |
|---|---|---|---|---|---|---|
| `mycoupon/mycoupon_list` | クーポン 抽出 / クーポン 一覧 | lista | `kensuSet`; `document.form_search` | **8** | 2 | fe5b3a8 |
| `mycoupon/mycoupon_detail` | クーポン 詳細 / クーポン解析 | ficha + informe | `delChk`; `document.reserve_list` | 4 | 2 | fe5b3a8 |
| `mycoupon/mycoupon_frm` (`mycoupon_new`, `mycoupon_update`) | {クーポン} 新規登録 / 修正 | formulario | `myFlexSelect.js` → `#shouhi_point`; `ui.datepicker-ja.js` + `gcalendar-holidays.js` → `#time_limit`; en línea → `#form1`, `#coupon_kubun`, `#limit_flg`, `#time_limit_type1`, `#attention0`–`#attention3`, `#kujibiki_name_block`, `#saitouroku_flg_block`; `replace_value` | 2 | 2 | fe5b3a8 |
| `mycoupon/mycoupon_register` | {クーポン} 登録 (完了) | fin | ninguno | no | 2 | fe5b3a8 |
| `mycoupon/mycoupon_delete` | マイクーポン 削除 | fin | ninguno | no | 2 | fe5b3a8 |
| `mycoupon/mycoupon_stats` | クーポン 抽出 / 利用状況 | informe | `ui.datepicker-ja.js` + `gcalendar-holidays.js` → `#search_start` | 6 | 2 | fe5b3a8 |
| `mycoupon/mycoupon_stats_detail` | クーポン 利用状況 詳細 | informe | `window.open` (ficha del cliente) | 5 | 2 | fe5b3a8 |
| `mycoupon/mycoupon_ranking` | マイクーポン 使用数ランキング | informe | `changeShopSelect` → `#shopSelectForm` | 5 | 2 | fe5b3a8 |

### ポイント (`point/`)

| vista | pantalla (ja) | tipo | JS del legacy y de qué depende | tablas anchas | prioridad | migrada (commit) |
|---|---|---|---|---|---|---|
| `point/point_aggregate` | ポイント集計 | informe | `ui.datepicker-ja.js` → `#startDate`, `#endDate`; en línea → `#form1`, `#clearBtn`, `#enter`; `$.ajax` a `ajax_point_aggregate` pinta en `#result` | **12** | 2 | fe5b3a8 |
| `point/csv_grant_points` | ポイント一括付与 | formulario (subida CSV) | en línea → `#form1`, `#csvFile`, `#sendBtn`; `jAlert`/`jConfirm`; `$.get` | 2 | 2 | fe5b3a8 |
| `point/point_config` | ポイント仕様管理 / マイコレ設定 | formulario (largo, 15 tablas) | `jquery.alerts.js` (`jConfirm`) + CSS; `popInline.js` + CSS (abre `point/mail_template/*`) → ids de popInline; en línea → `#point_yukoukigen_form`, `#pointAlertMail`, `.point_shikkou_alert_dialog`, `replace_value`; `$.ajax` a `ajax_point_yukoukigen_kakunin` | **7** | 3 | 6005d4e |
| `point/mail_template` (`mail_template/{alert,shikkou,shikkou_alert}`) | ■ポイント有効期限切れ事前通知 / 失効通知メール内容登録 | popup formulario | `submitChk`; `#title`, `#naiyou`, `#popCloseBtn` (`popUpWinReloadClose`/`popUpWinClose` del padre) | 2 | 3 | 6005d4e |
| `point/point_rules_list` | ポイント発行ルール一覧 | lista | `kensuSet`; `deleteRule` → `#delete_form` | **7** | 3 | 6005d4e |
| `point/point_rules_frm` | ポイント発行ルール 新規登録 / 修正 | formulario | en línea → `#type_flg`, `#type_flg_span` | 2 | 3 | 6005d4e |
| `point/point_rules_done` | ポイント発行ルール 登録 / 削除 (完了) | fin | ninguno | no | 3 | 6005d4e |
| `point/inc/point_rules_help` | (ルールの説明) | parcial | ninguno | — | 3 | 6005d4e |

### スタンプ (`stamp/`)

| vista | pantalla (ja) | tipo | JS del legacy y de qué depende | tablas anchas | prioridad | migrada (commit) |
|---|---|---|---|---|---|---|
| `stamp/stamp_config` | スタンプ仕様管理 / スタンプ有効期限設定 | formulario (largo, 11 tablas) | `jquery.alerts.js` + CSS; `popInline.js` + CSS (abre `stamp/mail_template/*`); en línea → `#zen_kankaku`, `.kankaku`, `.submitForm`, `#stampAlertMail`, `#stampShikkouMail`, `replace_value`; `$.ajax` a `ajax_stamp_shikkou_kakunin` | 5 | 3 | 6005d4e |
| `stamp/mail_template` (`mail_template/{alert,shikkou}`) | ■スタンプ有効期限切れ事前通知 / 失効通知メール内容登録 | popup formulario | `submitChk`; `#title`, `#naiyou`, `#popCloseBtn` | 2 | 3 | 6005d4e |
| `stamp/stamp_pattern` | スタンプデザイン管理 | formulario (elección de imagen) | `validate_form`; `.default`, `.sentaku`, `#default_<n>`. Las imágenes de sello son contenido, no botones: se quedan | 3 | 3 | 6005d4e |
| `stamp/stamp_done` | スタンプデザイン管理 (完了) | fin | ninguno | no | 3 | 6005d4e |
| `stamp/stamp_rules_list` | スタンプ発行ルール一覧 | lista | `kensuSet`; `deleteRule` → `#delete_form` | **7** | 3 | 6005d4e |
| `stamp/stamp_rules_frm` | スタンプ発行ルール 新規登録 / 修正 | formulario | en línea → `#type_flg`, `#type_flg_span` | 2 | 3 | 6005d4e |
| `stamp/stamp_rules_done` | スタンプ発行ルール 登録 / 削除 (完了) | fin | ninguno | no | 3 | 6005d4e |
| `stamp/inc/stamp_rules_help` | (ルールの説明) | parcial | ninguno | — | 3 | 6005d4e |
| `stamp/oshirase_coupon` | クーポンお知らせ機能管理 / クーポンお知らせ設定登録 | formulario | `popInline.js` + CSS; en línea → `#tb_shop_cd`, `#stampSelect`, `#changeStampSelectBtn`, `#stamp_count`, `#hyouji_flg`, `#naiyou`, `#couponArea`, `.couponMasterCheck`, `#popCloseBtn`; `$.ajax`/`.load()` a `ajax_oshirase_coupon` | 2 | 3 | 6005d4e |
| `stamp/ajax_oshirase_coupon_form` | (お知らせクーポン 設定) | fragmento en `#couponArea` | `sendFunc` | 5 | 3 | 6005d4e |
| `stamp/ajax_oshirase_coupon_list` | (お知らせクーポン 一覧) | fragmento en `#couponArea` | ninguno | 4 | 3 | 6005d4e |

### DM (`dm/`)

| vista | pantalla (ja) | tipo | JS del legacy y de qué depende | tablas anchas | prioridad | migrada (commit) |
|---|---|---|---|---|---|---|
| `dm/customer_list` | DM発行顧客検索条件 / 顧客一覧 | lista (búsqueda) + impresión (ラベル PDF `aterna_a4_12`) | `ui.datepicker-ja.js` + `gcalendar-holidays.js`, `myFlexSelect.js` y sus CSS para el `search_set1` de clientes (S2); `kensuSet`; `document.form_search` | 6 | 2 | fe5b3a8 |

### アンケート / お客様アンケート (`anketo/`, `anketo2/`)

Las vistas de `anketo/` sirven a las dos familias (`/anketo/…`, ac8, y `/anketo2/…`, ac109). El título cambia con `AnketoFamily::title()`.

| vista | pantalla (ja) | tipo | JS del legacy y de qué depende | tablas anchas | prioridad | migrada (commit) |
|---|---|---|---|---|---|---|
| `anketo2/anketo_answer_list` | お客様アンケート回答検索 / 回答一覧 | lista | `kensuSet`; `#check_all`, `.reply_mail_check` y `#mail_send_form` para 返信メール; `jAlert`; `window.open` (popup de detalle); `#yoyakuCustomerPopCloseBtn` | **10** | 2 | fe5b3a8 |
| `anketo2/anketo_answer_detail` | 回答内容詳細 | popup ficha | ninguno | 2 | 2 | fe5b3a8 |
| `anketo/anketo_cate_list` | {アンケート}一覧 / 過去アンケート配信 | lista | `kensuSet`; `$.ajax` | **11** | 3 | 6005d4e |
| `anketo/anketo_cate_frm` | {アンケート} 新規登録 / 修正 | formulario | ninguno | no | 3 | 6005d4e |
| `anketo/anketo_cate_detail` | {アンケート} 詳細 | ficha | ninguno | 2 | 3 | 6005d4e |
| `anketo/anketo_form_list` | アンケート詳細 / 設問一覧 | lista + informe | `circle.js` → canvas `#total`, `#nendai_betsu`, `#shokugyo_betsu`; `moveRow` (orden ↑↓), `submitChk`, `submitChk2` → `document.form_action`, `form_delete`, `form_move`, `#update_row`. Incluye `admin.clientes.partials.custom_field` (**S2**) | **11** | 3 | 6005d4e |
| `anketo/anketo_form_frm` | 設問 新規登録 / 修正 | formulario | `jquery.maskedinput-1.2.2.js` (ruta literal `/system/js/…`); en línea → `#flds_row`, `#optionDisp`, `#eachform`, `#eachformData`, `#eachsend` | 2 | 3 | 6005d4e |
| `anketo/anketo_form_detail` | 設問 詳細 | ficha | ninguno | 2 | 3 | 6005d4e |
| `anketo/anketo_done` | {アンケート} 登録 / 削除 (完了) | fin | ninguno | no | 3 | 6005d4e |
| `anketo/anketo_test` | アンケートテスト | formulario | ninguno. Incluye `custom_field` (S2) | 2 | 3 | 6005d4e |
| `anketo/anketo_test_register` | アンケートテスト 送信 | fin | ninguno | no | 3 | 6005d4e |
| `anketo/anketo_answer_analyze` | {アンケート} 回答解析 | informe | `popupwindow-1.8.js` (`new $pop`, `viewAnswerDetail`). **Enlaza `/system/css/popupwindow.css` con la ruta literal** | 4 | 3 | 6005d4e |
| `anketo/anketo_answer_shousai` | 回答一覧 | popup lista | `kensuSet`; `parent.viewAnswerDetail` (llama a la madre); `document.form_search` | 3 | 3 | 6005d4e |

### 新着情報 (`digital_signage/`, gestión; no el reproductor)

| vista | pantalla (ja) | tipo | JS del legacy y de qué depende | tablas anchas | prioridad | migrada (commit) |
|---|---|---|---|---|---|---|
| `digital_signage/digital_signage_entry` | 新着情報管理 / 新着情報一覧 | lista + formulario | `ajaxupload-3.5.js` → `#gazou`, `#pic_name`; vista previa con `.load()` en `#photo`; `submitChk`/`submitChk2` → `document.form1`, `form_<cd>`; `#title` | 4 | 3 | 6005d4e |
| `digital_signage/digital_signage_register` | 新着情報登録 (完了) | fin | ninguno | no | 3 | 6005d4e |

## Resumen para el paso 1

**Tandas propuestas:**
1. **Envío y 来店:** el flujo `inc/` (select → frm → confirm → send, con sus 4 fragmentos), `mail_future_list_frm`, `push_new` y `push_complete`, y los 3 de `visit/`. Son 14 vistas.
2. **Campañas y seguimiento:** pasado (mail y push), クーポン, ポイント集計 y 一括付与, DM, テンプレート, reglas 自動/フォロー/リマインダー, y respuestas de お客様アンケート. Son unas 37 vistas.
3. **Configuración:** 仕様管理, 発行ルール, スタンプデザイン, お知らせクーポン, QR, テストアドレス, アンケート, カードリーダ y 新着情報. Son las demás, sin contar las 2 plantillas de correo.

**JS que hay que conservar.** Son 14 archivos:
- los más delicados: `staff_entry.js`, `reigai_kaiin.js`/`reigai_kaiin2.js`, `testMail.js`, `push_new.js` y `popInline.js`;
- los genéricos: `formToWizard.js`, `circle.js`, `Chart.min.js`, `ajaxupload-3.5.js`, `popupwindow-1.8.js`, `myFlexSelect.js`, `jquery.colorbox.js` y el datepicker.

Si alguno se sustituye por Alpine, `x-ui.modal` o `<input type=date>`, necesita su prueba (plan, «Qué no cambia»). Me inclino por **conservarlos todos en la tanda 1 y vestir solo el marcado**, porque el flujo de envío es el de más riesgo. En la tanda 3 se podrían cambiar `popInline` por `x-ui.modal` (las plantillas de ポイント/スタンプ) y `circle.js` por `Chart.js`, que ya se usa en `push_past_shousai`.

**Puntos con riesgo concreto:**
- ~~**Imágenes clicables que el JS busca por `alt`.**~~ Corregido en la tanda 1: `reigai_kaiin.js` no mira las imágenes (la paginación son enlaces `javascript:`); solo mi script de regresión las buscaba por `alt`. Pasó a `x-ui.pager` sin tocar el JS.
- **CSS y JS enlazados con la ruta literal `/system/…`** en lugar de `asset('legacy/…')`: `push/push_new` (CSS y JS), `anketo/anketo_answer_analyze` (CSS) y `anketo/anketo_form_frm` (JS). Funcionan por el alias de `routes/legacy`, pero **la prueba de arquitectura del paso 0 («ninguna vista de admin/ enlaza /system/css/») fallará en los dos primeros**. Los paso a `asset()` cuando se active la regla en promocion.
- **`import.css` del legacy enlazado en la vista**: `mail_mag/mail_template_entry`, `mail_mag/mail_template_category` y `visit/day_visit_list`. Hay que quitarlo en el paso 1. Si no, el CSS viejo se mezcla con el puente.
- **Dependencias de S2.** `inc/customer_search_form`, `dm/customer_list` y `anketo_form_list`/`anketo_test` incluyen parciales de `admin/clientes`. Su aspecto lo decide la migración de S2 y yo solo visto el contenedor.
- **Popups dentro de iframes.** `popInline` carga `mail_template_entry`, `mail_template_category` y las `mail_template` de ポイント/スタンプ en `#popWinContentsIframe`, con `layouts.legacy-popup`. El layout popup moderno tiene que verse bien a 390 px dentro del iframe.
- **Tablas dinámicas muy anchas.** `day_visit_list`, `store_visit_list` y `point_aggregate` (12) necesitan scroll horizontal dentro del contenedor y la primera columna fija.

## Paso 1 — tanda 1 (hecha, 2026-12-01)

**14 vistas migradas:** 来店履歴 (fe286cb), プッシュ通知 (2e1fcfd) y el flujo de envío de mail con sus 4 fragmentos (21c881e). La columna «migrada (commit)» de las tablas lo indica por vista.

**Comprobación en el navegador** (`s3-ui` en :18083 sobre la BD `crmsystem2`; master; 1440 y 390 px; claro y oscuro):
- ninguna vista tiene scroll horizontal ni errores de JS;
- 来店履歴: 年別 → 月別 → 日別 → 時間別 con las barras, 表示件数, 詳細 (ventana del cliente), 戻る y CSV;
- プッシュ通知: validación, 通知タイプ, imagen subida, プレビュー, buscador de テスト配信 y un 時間指定 QA-ui guardado, editado y 解除;
- mail: 発行条件 → 会員一覧 (modal) → 内容設定 (テンプレート, クーポン, 例外顧客 con página 2, imagen) → 確認 (テストメール) → 予約, y los dos QA-ui 解除 desde 予定配信一覧 → 修正 → 予定解除 → はい;
- no queda ningún QA-ui en las listas.

**Arreglos hechos por el camino** (no son solo de aspecto):
- **`jquery.colorbox.js` de category3 con jQuery 3**, en tres partes:
  - `isIE` salía `true` y lanzaba un TypeError al abrir;
  - `#colorbox` se quedaba oculto, porque jQuery 3 ya no muestra el elemento al animarlo;
  - Esc no cerraba (`$()` → `$(document)`).

  Además, el cuadro no pasa del ancho de la ventana en móvil. Las vistas lo cargan con `?v=filemtime`. Las copias de `/system/js/` y de felica tienen el mismo fallo y se avisó a S0, que lo repartió a S1, S2 y S4.
- **Botón 画像選択 de AjaxUpload invisible** en el layout moderno: lo dibujaba `mainStyle.css`. Ahora lo dibuja `inc/_estilos_envio` en estas vistas; S1 hará la regla del puente para las demás.
- **会員一覧**: pasa de la ventana `$pop` de `popupwindow-1.8.js` (cuya hoja está en `/system/css/`) a un `x-ui.modal` con iframe a la misma URL.

**Pendiente de otras sesiones:**
- ~~El buscador de clientes de S2 ensanchaba la página.~~ S2 lo migró (c59254a) y en la tanda 2 se quitó el contenedor provisional; ver abajo lo que queda.
- En :18083 las imágenes de `storage/` salen con `APP_URL` sin puerto. Es del entorno, no del código.

## Paso 1 — tanda 2 (hecha, 2026-12-01, fe5b3a8)

**35 vistas migradas:**
- listas e historiales de mail: `mailmag_list`, `mailmag_shousai2`, `mail_kaijo`, `customer_list`;
- asistentes de フォロー / 自動 / リマインド y sus confirmaciones, con estilos comunes en `inc/_estilos_asistente`;
- historiales de プッシュ, con `push/_pager` sobre `x-ui.pager`;
- テンプレート管理: `popInline.css` de `/system/css/` sustituido por `inc/_estilos_popinline`;
- クーポン: lista, detalle con クーポン解析, alta y modificación, 登録中 / 削除中, 統計, 利用者照会 y ランキング;
- ポイント集計, ポイント一括付与, DM発行 y アンケート回答一覧 / 詳細.

**Comprobación en el navegador** (master; 1440 y 390 px; claro y oscuro): ninguna vista tiene scroll horizontal ni errores de JS. Flujos usados:
- asistente 自動 (pasos, 確認, 書き直す);
- ポイント集計 por AJAX: dos tablas, cada una con su propio scroll;
- 統計 con 期間指定;
- ranking al cambiar el 使用区分;
- 戻る del detalle de cupón;
- DM発行 con búsqueda;
- アンケート回答一覧 con 20 filas.

**Arreglos hechos por el camino:**
- `x-ui.button href="{{ }}"` escapa dos veces: en estas vistas se usa `:href`.
- El buscador de S2 ya no necesita el contenedor provisional. Aun así, sus `<select>` de tienda sin `max-width` ensanchan la página con el nombre de 255 caracteres de `crmsystem2` (también en `/admin/clientes`). En DM発行 y en el 発行条件 de mail se limitan con `#form_search select { max-width: 100% }`. Se avisó a S0 para S2.

## Paso 1 — tanda 3 (hecha, 2026-12-01, 6005d4e)

**Ya no queda ninguna vista de `admin/promocion` con CSS del legacy.** `promocion` entra en `MODULOS_MIGRADOS` de `tests/Feature/Nucleo/UiModernaArquitecturaTest.php`.

**Vistas migradas (las de configuración):**
- 配信先一覧 y クリックカウンタ (`inc/mailmag_sended_list`, `inc/mailmag_graph2`);
- テンプレートカテゴリ, テストメールアドレス, QRコード情報 (`mail_mag/base`) y カードリーダ設定;
- ポイント y スタンプ: 仕様管理, plantillas de aviso, 発行ルール (lista, formulario y 登録中), スタンプデザイン y クーポンお知らせ (con sus dos fragmentos AJAX);
- 新着情報管理 (`digital_signage`);
- アンケート y お客様アンケート: lista, alta / 修正, 詳細, 部品一覧, 部品の詳細 y formulario, テスト, 回答解析 y 回答一覧, y las pantallas de 登録中.

**Piezas comunes nuevas:**
- `inc/_estilos_form`: tabla th/td de configuración (`fm-table`), barra de botones y ayuda;
- `inc/_estilos_rank`: botones ▲▼ de 順番.

**Sin cambio:**
- `mail_mag/qr_print_empty` (hoja de impresión sin layout);
- `mail/html` y `mail/plain` (cuerpo del correo);
- `push/_kensu` (solo `<option>`);
- las dos ayudas `*_rules_help`, que ahora usan los tokens.

**Comprobación en el navegador** (master; 1440 y 390 px; claro y oscuro; 29 pantallas): ninguna vista tiene scroll horizontal ni errores de JS. Flujos usados:
- テストメールアドレス: alta y baja de una QA-ui;
- QR: marcar un QR y 印刷 genera el PDF;
- 回答解析: 詳細 abre el modal con 回答一覧;
- クーポンお知らせ: 店舗 → スタンプ数 → 表示 carga el formulario y los cupones.

**Arreglos hechos por el camino:**
- ~~QR印刷 nunca imprimía nada~~ **Corrección (auditoría jQuery 3):** no era un fallo. El jQuery compuesto trae una capa que devuelve el estado real con `attr('checked')`, y QR印刷 imprimía bien. El cambio a `prop('checked')` es inocuo y se mantiene. Ver `Doc/qa/jquery3-legacy.md`.
- **回答解析:** el 詳細 usaba `$pop` de `popupwindow-1.8.js` con su hoja del legacy. Ahora usa un `x-ui.modal` con el mismo iframe, y `viewAnswerDetail` se conserva porque el iframe la llama.
- **ポイント / スタンプ仕様管理:** se quitan `jquery.alerts.css` (el puente ya pinta jAlert) y `popInline.css` (ahora `inc/_estilos_popinline`). En móvil la tabla se apila y las tablas anidadas tienen scroll propio.

**Pendiente de otras sesiones:**
- En el topbar del layout (núcleo), el título de la página sale con doble escape cuando el nombre trae `<b>&"'` (p. ej. 部品一覧 de una encuesta con ese nombre). El `<title>` y la tarjeta están bien. Se avisó a S0.
- `/hp/uploads/c4/stamp/<cd>.gif` da 404 en local porque faltan los archivos de producción. No es del código.
