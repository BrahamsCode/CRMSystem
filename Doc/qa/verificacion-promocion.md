# Verificación con datos aleatorios — S3 Promoción (販売促進管理)

S3, 2026-11-30, sobre `laravel13` 8f6d5e9. Fase de pruebas con datos aleatorios ([plan](../planificacion/fase-pruebas-aleatorias.md)), tareas A, B y C.

## Resumen

- **Datos (A):** `database/seeders/Aleatorio/PromocionAleatorioSeeder.php`. Lo llama `AleatorioSeeder` (S1) y también corre suelto con `AleatorioSeeder::ensureSeed()`. Cada ejecución añade un lote numerado con `hatuban`, sin tocar lo que ya hay. Cada lote trae:
  - **Cupones:** 30, con todos los 発行区分 y los 5 tipos de 期限; algunos de baja u ocultos; 消費ポイント de 0 a 999999.
  - **Envíos:** 70, de las 10 familias de `type_flg` (メール, デコ, cupón, アンケート, 自動 y 自動デコ, フォロー y フォローデコ, リマインダ y リマインダデコ), con estado 送信済, 予約 o reglas en `''`/7/9.
  - **Push:** 25 enviados (de texto, y de puntos con 0, 1, 50 o 99999) y 9 reglas (予定, フォロー y 自動, cada una en 1, 7 y 9).
  - **Encuestas:** 3 アンケート y 3 お客様アンケート, con ítems de 12 tipos (una puede quedar sin ítems).
  - **Reglas de puntos y sellos:** 12 de cada, de los 5 tipos, incluidos fin de mes (32) y ocultas.
  - **Configuración:** 2 rangos, avisos de caducidad, クーポンお知らせ, plantillas y sus categorías, direcciones de prueba y 新着情報.
  - **Por socio** (hasta 150 al azar): cupones entregados y usados, 配信先 con su 配信数 por operador, clics, entregas y aperturas de push, y respuestas.
  - **Textos:** hasta el largo máximo del formulario (100 en los títulos) o vacíos, con kana de ancho completo y medio, kanji poco comunes (𠮷, 髙, 﨑), emoji y `<b>&"'`.
  - **Fechas:** 29/02 de 2024 y 2028, fin de mes, 31/12 → 1/1 y hoy.
  - **Nada sale solo:** los programados no llevan `send_schedule`, el correo va a log o Mailpit y el push no sale con `CRM_GAPI_ENABLED=false`.
- **Carga en la BD del worktree** (`crmsystem2_promocion`, sobre `DemoSeeder` y `VolumenSeeder`): semilla 4242 suelta y `AleatorioSeeder` con las semillas 11, 22 y 33. Son 4 lotes (280 envíos), sin choques de `cd`, de 27 a 42 s cada uno.
- **Prueba automática (B):** `tests/Feature/Recorrido/PromocionRecorridoTest.php`. Usa la base común de S1 (`seedNucleoAleatorio()`), 40 socios y el lote de promoción. La semilla sale en cada mensaje de fallo y `CRM_SEED=<n>` la repite. Son 6 pruebas:
  1. **Todas las rutas GET** de promoción (las de `admin.`, `legacy.` y `publico.promocion.*`, más de 150) y 60 URL de detalle con registros del lote, como master, como 店長 de 梅田店 y como `qa_partial`.
     - Ningún 5xx ni error en el log.
     - Ningún 403 para master ni para el 店長.
     - Para `qa_partial`, 403 solo en カードリーダ設定 (kengen 1012 編集), como el legacy.
     - Las redirecciones son las del legacy: las URL `.php` van a la pantalla nueva, el detalle sin `cd` vuelve a su lista y un registro de otra tienda o sin permiso de edición manda a su lista o a `category3/index.php`.
     - Los 404 son detalles sin `cd`, o de otra tienda en el caso del 店長 y de `qa_partial`. Los 400 son `qr_img` y `base_download` sin parámetros.
  2. **Menú:** cada enlace a category3 o promoción de la portada de 販売促進管理 llega a una pantalla con 200 (ver «Menú»).
  3. **Altas, ediciones y borrados con datos válidos e inválidos:** cupón (borrado lógico) y reglas de puntos y sellos de un tipo al azar (borrado físico).
  4. **Envío** de un programado al azar del lote con `Mail::fake` y sin HTTP. Comprueba que cada socio recibe un solo correo, `配信状況 = 2`, el 配信先 según `admin_master.mailmag_sended_log` (activo o no, con tope al azar) y un cupón por destinatario si el envío es de cupón.
  5. **Cálculo por reglas:** puntos (con rangos 使用金額 y 来店回数 activos al azar) y sellos, comparados con `Point::getPointCount` y `cStamp::getStampCount` del legacy, reproducidos con sus mismas consultas.
     - Momentos probados: el inicio, el fin y el fin −1 s de cada regla de periodo y de fecha, 25 momentos al azar, el 29/02/2028 y el fin de mes.
  6. **ポイント集計**, comparado con la SQL y el reparto 取得 / 利用 / 調整 de `ajax_point_aggregate.php` sobre 300 movimientos al azar (cobros, ajustes ±, conceptos de アプリ y `push_master_cd = 0`), sin filtro, con periodo y solo con 開始, más el aviso de fecha inválida.
- **Semillas pasadas:** 11, 20261130, 987654321 y varias al azar, todas en verde. El envío se probó además con las semillas 5, 6, 7 y 8.
- **Fallos encontrados:** ninguno en el código de S3.
  - La semilla 20261130 hizo fallar una vez la prueba de altas: el título aleatorio llevaba `'`, y el alta lo guarda como `’`, igual que `get_form()` del legacy. Era un fallo de la prueba, que ahora compara con `LegacyText::form()`.
- **Diferencia documentada:** la regla 「毎月○○日指定」 con una fecha que no es hoy. El legacy usaba `date("j")` (hoy) y Laravel usa el día de la visita. Está en `para-japon.md` §1 Promoción. La prueba 5 viaja a cada momento para que «hoy» sea esa fecha, como en el legacy.
- **Sin (f):** ningún descartado quita una función visible.
- **En navegador sobre :8081:** hecho (sección 3b): un fallo mío arreglado y uno de S2 avisado a S0.

## 1. Tabla de verificación (filas «hecho» de `diseno/promocion.md`)

Pruebas en `tests/Feature/Promotions/` salvo «Recorrido» (`tests/Feature/Recorrido/PromocionRecorridoTest.php`). «Recorrido GET (3 perfiles)» = la ruta se abrió con datos aleatorios como master, 店長 y `qa_partial`, sin 5xx ni errores en el log.

| Archivo legacy | Función (ja) | Ruta Laravel | Resultado | Prueba |
|---|---|---|---|---|
| `mail_customer_select.php` | 発行条件選択 (メール) | `mail.select` | verificado | M2MailFlowTest, M2MailHistoryTest, M1TemplatesTest, M4ClickCounterTest, QrBaseTest, Recorrido GET (3 perfiles) |
| `mail_new.php` | 新規メール配信 | `mail.create` | verificado | M2MailFlowTest, M2MailHistoryTest, M1TemplatesTest, M4ClickCounterTest, QrBaseTest, Recorrido GET (3 perfiles) |
| `mail_new_confirm.php` | (確認) | `mail.confirm` (POST) | verificado | M2MailFlowTest, M2MailHistoryTest, M1TemplatesTest, M4ClickCounterTest, QrBaseTest, Recorrido GET (3 perfiles) |
| `mail_new_send.php` | (登録) | `mail.store` | verificado | M2MailFlowTest, M2MailHistoryTest, M1TemplatesTest, M4ClickCounterTest, QrBaseTest, Recorrido GET (3 perfiles), Recorrido «envía un programado…» |
| `mail_future_list.php` | 予定配信お知らせ一覧 | `mail.future` | verificado | M2MailFlowTest, M2MailHistoryTest, M1TemplatesTest, M4ClickCounterTest, QrBaseTest, Recorrido GET (3 perfiles) |
| `mail_future.php` | 予定配信メール編集 | `mail.edit` | verificado | M2MailFlowTest, M2MailHistoryTest, M1TemplatesTest, M4ClickCounterTest, QrBaseTest, Recorrido GET (3 perfiles) |
| `mail_future_confirm.php` | (確認) | `mail.edit.confirm` | verificado | M2MailFlowTest, M2MailHistoryTest, M1TemplatesTest, M4ClickCounterTest, QrBaseTest, Recorrido GET (3 perfiles) |
| `mail_future_send.php` | (登録) | `mail.update` | verificado | M2MailFlowTest, M2MailHistoryTest, M1TemplatesTest, M4ClickCounterTest, QrBaseTest, Recorrido GET (3 perfiles) |
| `mail_kaijo.php` | 予約配信メール 配信解除 | `mail.cancel` | verificado | M2MailFlowTest, M2MailHistoryTest, M1TemplatesTest, M4ClickCounterTest, QrBaseTest, Recorrido GET (3 perfiles) |
| `mail_past.php` | 過去配信お知らせ一覧 | `mail.past` | verificado | M2MailFlowTest, M2MailHistoryTest, M1TemplatesTest, M4ClickCounterTest, QrBaseTest, Recorrido GET (3 perfiles) |
| `mail_past_shousai.php` | 過去配信詳細 | `mail.show` | verificado | M2MailFlowTest, M2MailHistoryTest, M1TemplatesTest, M4ClickCounterTest, QrBaseTest, Recorrido GET (3 perfiles) |
| `mail_sended_list.php` (+ CSV) | 配信先一覧 | `mail.recipients`, `mail.recipients.csv` | verificado | M2MailFlowTest, M2MailHistoryTest, M1TemplatesTest, M4ClickCounterTest, QrBaseTest, Recorrido GET (3 perfiles) |
| `mailmag_analyze.php` | クリックカウンタ | `mail.analyze` | verificado | M2MailFlowTest, M2MailHistoryTest, M1TemplatesTest, M4ClickCounterTest, QrBaseTest, Recorrido GET (3 perfiles) |
| `mail_template.php` | テンプレート管理 | `templates.index` | verificado | M2MailFlowTest, M2MailHistoryTest, M1TemplatesTest, M4ClickCounterTest, QrBaseTest, Recorrido GET (3 perfiles) |
| `mail_template_entry.php`, `mail_template_register.php` | テンプレート登録 | `templates.create/store/edit/update/destroy` | verificado | M2MailFlowTest, M2MailHistoryTest, M1TemplatesTest, M4ClickCounterTest, QrBaseTest, Recorrido GET (3 perfiles) |
| `mail_template_category.php`, `_category_register.php` | テンプレートカテゴリ管理 | `template-categories.*` | verificado | M2MailFlowTest, M2MailHistoryTest, M1TemplatesTest, M4ClickCounterTest, QrBaseTest, Recorrido GET (3 perfiles) |
| `ajax_mail_template.php`, `ajax_mail_template_category.php` | (AJAX) | `templates.ajax`, `template-categories.ajax` | verificado | M2MailFlowTest, M2MailHistoryTest, M1TemplatesTest, M4ClickCounterTest, QrBaseTest, Recorrido GET (3 perfiles) |
| `test_mail_address.php`, `test_mail_address_register.php` | テストお知らせアドレス管理 | `test-addresses.*` | verificado | M2MailFlowTest, M2MailHistoryTest, M1TemplatesTest, M4ClickCounterTest, QrBaseTest, Recorrido GET (3 perfiles) |
| `ajax_test_mail_address_new.php`, `ajax_test_mail_address_staff.php` | (AJAX) | `test-addresses.ajax-new`, `test-addresses.ajax-staff` | verificado | M2MailFlowTest, M2MailHistoryTest, M1TemplatesTest, M4ClickCounterTest, QrBaseTest, Recorrido GET (3 perfiles) |
| `base.php`, `base_mailmaga.php`, `base_mycolle.php`, `base_point.php` | メールマガジン基本情報 / マイコレ登録用QR / メルマガ用QR | `base.show?type=` | verificado | M2MailFlowTest, M2MailHistoryTest, M1TemplatesTest, M4ClickCounterTest, QrBaseTest, Recorrido GET (3 perfiles) |
| `qr_img.php`, `qr_print_pdf.php` | QR / QR印刷 | `base.qr` (PNG), `base.qr-print` (PDF) | verificado | M2MailFlowTest, M2MailHistoryTest, M1TemplatesTest, M4ClickCounterTest, QrBaseTest, Recorrido GET (3 perfiles) |
| `inc/disp_pic.php`, `inc/upload.php`, `inc/furiwake_disp.php` | (fragmentos) | `mail.upload` | verificado | M2MailFlowTest, M2MailHistoryTest, M1TemplatesTest, M4ClickCounterTest, QrBaseTest, Recorrido GET (3 perfiles) |
| `mail_customer_select.php` | 新規デコメール配信 (発行条件選択) | `deco.select` | verificado | M2MailFlowTest, M2MailHistoryTest, M4ClickCounterTest, Recorrido GET (3 perfiles) |
| `mail_new.php`, `mail_new_confirm.php`, `mail_new_send.php` | 新規デコメール | `deco.create/confirm/store` | verificado | M2MailFlowTest, M2MailHistoryTest, M4ClickCounterTest, Recorrido GET (3 perfiles), Recorrido «envía un programado…» |
| `mail_future_list.php`, `mail_future.php`, `mail_future_confirm.php`, `mail_future_send.php` | 予定配信デコメール一覧 | `deco.future/edit/edit.confirm/update` | verificado | M2MailFlowTest, M2MailHistoryTest, M4ClickCounterTest, Recorrido GET (3 perfiles) |
| `mail_past.php`, `mail_past_shousai.php`, `mail_sended_list.php` | 過去配信メール一覧 | `deco.past/show/recipients` | verificado | M2MailFlowTest, M2MailHistoryTest, M4ClickCounterTest, Recorrido GET (3 perfiles) |
| `mailmag_analyze.php` | クリックカウンタ | `deco.analyze` | verificado | M2MailFlowTest, M2MailHistoryTest, M4ClickCounterTest, Recorrido GET (3 perfiles) |
| `mail_kaijo.php` | 配信解除 | `deco.cancel` | verificado | M2MailFlowTest, M2MailHistoryTest, M4ClickCounterTest, Recorrido GET (3 perfiles) |
| `auto_new.php` | 自動お知らせ新規作成 | `auto.create` | verificado | M3RulesTest, Recorrido GET (3 perfiles) |
| `auto_new_confirm.php` | (確認) | `auto.confirm` | verificado | M3RulesTest, Recorrido GET (3 perfiles) |
| `auto_mail_customer_select.php`, `auto_mail_new.php`, `auto_mail_new_confirm.php`, `auto_mail_new_send.php` | 自動 / 配信条件選択 | `auto.mail.select/create/confirm/store` | verificado | M3RulesTest, Recorrido GET (3 perfiles), Recorrido «envía un programado…» |
| `auto_mail_future_list.php` | 自動お知らせ設定一覧 | `auto.future` | verificado | M3RulesTest, Recorrido GET (3 perfiles) |
| `auto_mail_future.php`, `_confirm.php`, `_send.php` | (編集) | `auto.edit/edit.confirm/update` | verificado | M3RulesTest, Recorrido GET (3 perfiles) |
| `mail_kaijo.php` | 配信解除 | `auto.cancel` | verificado | M3RulesTest, Recorrido GET (3 perfiles) |
| `inc/disp_pic.php`, `upload.php` | — | `mail.upload` | verificado | M3RulesTest, Recorrido GET (3 perfiles) |
| `follow_new.php` | フォローお知らせ新規作成 | `follow.create` | verificado | M3RulesTest, Recorrido GET (3 perfiles) |
| `follow_new_confirm.php` | (確認: clientes que encajan hoy) | `follow.confirm` | verificado | M3RulesTest, Recorrido GET (3 perfiles) |
| `follow_mail_*` (select, new, confirm, send) | フォロー | `follow.mail.*` | verificado | M3RulesTest, Recorrido GET (3 perfiles) |
| `follow_mail_future_list.php` | フォローお知らせ設定一覧 | `follow.future` | verificado | M3RulesTest, Recorrido GET (3 perfiles) |
| `follow_mail_future*.php` (3) | (編集) | `follow.edit/edit.confirm/update` | verificado | M3RulesTest, Recorrido GET (3 perfiles) |
| `mail_kaijo.php`, `inc/*` | 配信解除 | `follow.cancel` | verificado | M3RulesTest, Recorrido GET (3 perfiles) |
| `reminder_new.php` | リマインダーメール新規作成 | `reminder.create` | verificado | M3RulesTest, Recorrido GET (3 perfiles) |
| `reminder_new_confirm.php` | (確認: reservas afectadas) | `reminder.confirm` | verificado | M3RulesTest, Recorrido GET (3 perfiles) |
| `reminder_mail_new*.php` (3), `reminder_mail_future*.php` (4), `mail_kaijo.php` | リマインダお知らせ設定一覧 / 編集 / 解除 | `reminder.mail.*`, `reminder.future/edit/update/cancel` | verificado | M3RulesTest, Recorrido GET (3 perfiles) |
| `push_customer_select.php` | プッシュ通知 / 発行条件選択 | `push.select` | verificado | PushNewTest, PushReportsTest, PushFollowCommandTest, Recorrido GET (3 perfiles) |
| `push_new.php` + `push_new.js` | プッシュ通知新規作成 | `push.create` | verificado | PushNewTest, PushReportsTest, PushFollowCommandTest, Recorrido GET (3 perfiles) |
| `ajaxSavePush.php` | (AJAX guardar) | `push.ajax-save` | verificado | PushNewTest, PushReportsTest, PushFollowCommandTest, Recorrido GET (3 perfiles) |
| `ajaxChangeStatus.php` | (AJAX pausar/anular) | `push.ajax-status` | verificado | PushNewTest, PushReportsTest, PushFollowCommandTest, Recorrido GET (3 perfiles) |
| `ajaxSearchMember.php` | (AJAX socio de prueba) | `push.ajax-member` | verificado | PushNewTest, PushReportsTest, PushFollowCommandTest, Recorrido GET (3 perfiles) |
| `push_complete.php` | プッシュ通知 (完了) | `push.complete` | verificado | PushNewTest, PushReportsTest, PushFollowCommandTest, Recorrido GET (3 perfiles) |
| `push_follow_list.php?type_flg=scheduled/follow/auto` | 予定 / フォロー / 自動通知設定一覧 | `push.follow-list?type_flg=` | verificado | PushNewTest, PushReportsTest, PushFollowCommandTest, Recorrido GET (3 perfiles) |
| `push_past.php` | 過去配信内容一覧 | `push.past` | verificado | PushNewTest, PushReportsTest, PushFollowCommandTest, Recorrido GET (3 perfiles) |
| `push_past_shousai.php` | 過去配信詳細 | `push.show` | verificado | PushNewTest, PushReportsTest, PushFollowCommandTest, Recorrido GET (3 perfiles) |
| `push_history.php`, `push_history_detail.php` | プッシュ履歴 | `push.history`, `push.history.show` | verificado | PushNewTest, PushReportsTest, PushFollowCommandTest, Recorrido GET (3 perfiles) |
| `customer_list.php` | DM発行 | `dm.index` (`/admin/promocion/dm/customer_list`; GET `system/category3/dm/customer_list.php` redirige) | verificado | DmLabelsTest, Recorrido GET (3 perfiles) |
| `aterna_a4_12.php` | (宛名ラベル A4×12) | `dm.labels` (POST, PDF en línea) | verificado | DmLabelsTest, Recorrido GET (3 perfiles) |
| `digital_signage_entry.php` | 新着情報管理 | `news.index` | verificado | M9NewsTest, Recorrido GET (3 perfiles) |
| `digital_signage_register.php` | 新着情報登録 | `news.store` | verificado | M9NewsTest, Recorrido GET (3 perfiles) |
| `inc/ajax_get_template_titles.php`, `ajax_get_template_body.php` | ajax | — | verificado | M2MailFlowTest, MailSenderTest, EnvioMasivoTest, ScheduleSinDuplicadosTest, Recorrido GET (3 perfiles) |
| `inc/ajax_search_kaiin.php`, `ajax_reigai_kaiin.php` | ajax | — | verificado | M2MailFlowTest, MailSenderTest, EnvioMasivoTest, ScheduleSinDuplicadosTest, Recorrido GET (3 perfiles) |
| `inc/ajax_search_coupon.php` | ajax | — | verificado | M2MailFlowTest, MailSenderTest, EnvioMasivoTest, ScheduleSinDuplicadosTest, Recorrido GET (3 perfiles) |
| `inc/ajax_sendTestMail.php`, `ajax_testMailList.php` | ajax | — | verificado | M2MailFlowTest, MailSenderTest, EnvioMasivoTest, ScheduleSinDuplicadosTest, Recorrido GET (3 perfiles) |
| `inc/ajax_mail_delete.php`, `ajax_change_status.php`, `ajax_get_shop_data.php` | ajax | — | verificado | M2MailFlowTest, MailSenderTest, EnvioMasivoTest, ScheduleSinDuplicadosTest, Recorrido GET (3 perfiles) |
| `inc/csv_download.php`, `csv_shousai_download.php`, `csv_download/csv_*.php` (+ SWF) | csv | — | verificado | M2MailFlowTest, MailSenderTest, EnvioMasivoTest, ScheduleSinDuplicadosTest, Recorrido GET (3 perfiles) |
| `inc/customer_list.php`, `inc/customer_detail.php` | popup | — | verificado | M2MailFlowTest, MailSenderTest, EnvioMasivoTest, ScheduleSinDuplicadosTest, Recorrido GET (3 perfiles) |
| `inc/mail_customer_select_frm.php`, `mail_frm.php`, `mail_confirm_frm.php`, `mail_send_frm.php`, `mail_future_frm.php` (+ `_confirm_frm`, `_send_frm`), `mail_future_list_frm.php`, `mailmag_list.php`, `mailmag_shousai(2).php`, `mailmag_sended_list.php`, `mailmag_graph(2).php`, `push_list.php`, `push_shousai.php`; `/system/inc/ajax_picupload.php`; envoltorios `anketo_mail_*`, `anketo_reply_*`, `mycoupon_mail_*` | fragmentos | — | verificado | M2MailFlowTest, MailSenderTest, EnvioMasivoTest, ScheduleSinDuplicadosTest, Recorrido GET (3 perfiles) |
| `inc/mailWordsReplace.php`, `decomailTagReplace.php`, `regextest.php` | fragmento | — | verificado | M2MailFlowTest, MailSenderTest, EnvioMasivoTest, ScheduleSinDuplicadosTest, Recorrido GET (3 perfiles) |
| `class/cSendSchedule.php` | cron | — | verificado | M2MailFlowTest, MailSenderTest, EnvioMasivoTest, ScheduleSinDuplicadosTest, Recorrido GET (3 perfiles), Recorrido «envía un programado…» |
| `index.php` | portada | — | verificado | M2MailFlowTest, MailSenderTest, EnvioMasivoTest, ScheduleSinDuplicadosTest, Recorrido GET (3 perfiles) |
| `anketo_cate_list.php` | アンケート一覧 | `anketo.index` (GET/POST) | verificado | AnketoSurveyTest, AnketoAnswerTest, AnketoMailTest, Recorrido GET (3 perfiles) |
| `anketo_cate_list.php?which=sended` | 過去アンケート配信一覧 | `anketo.index?which=sended` | verificado | AnketoSurveyTest, AnketoAnswerTest, AnketoMailTest, Recorrido GET (3 perfiles) |
| `anketo_cate_new.php`, `_frm`, `_errchk`, `_register` | アンケート新規登録 | `anketo.create` (GET/POST, `act=up`) | verificado | AnketoSurveyTest, AnketoAnswerTest, AnketoMailTest, Recorrido GET (3 perfiles) |
| `anketo_cate_update.php` | アンケート修正 | `anketo.edit` (GET/POST) | verificado | AnketoSurveyTest, AnketoAnswerTest, AnketoMailTest, Recorrido GET (3 perfiles) |
| `anketo_cate_action.php` | (発行・削除・複製) | `anketo.action` (POST) | verificado | AnketoSurveyTest, AnketoAnswerTest, AnketoMailTest, Recorrido GET (3 perfiles) |
| `anketo_cate_detail.php` | アンケート詳細 | `anketo.show` | verificado | AnketoSurveyTest, AnketoAnswerTest, AnketoMailTest, Recorrido GET (3 perfiles) |
| `anketo_form_list.php` | アンケート詳細 + 部品一覧 (必須, ▲▼, 発行条件, クリックカウンタ) | `anketo.forms.index` (GET/POST `act=update`), `anketo.forms.move` (POST) | verificado | AnketoSurveyTest, AnketoAnswerTest, AnketoMailTest, Recorrido GET (3 perfiles) |
| `anketo_form_new.php`, `anketo_form_update.php`, `_frm`, `_errchk`, `_register` | 部品 新規 / 修正 | `anketo.forms.create`, `anketo.forms.edit` (GET/POST) | verificado | AnketoSurveyTest, AnketoAnswerTest, AnketoMailTest, Recorrido GET (3 perfiles) |
| `anketo_form_delete.php` | (削除) | `anketo.forms.destroy` (POST) | verificado | AnketoSurveyTest, AnketoAnswerTest, AnketoMailTest, Recorrido GET (3 perfiles) |
| `anketo_form_detail.php` | 部品詳細 | `anketo.forms.show` | verificado | AnketoSurveyTest, AnketoAnswerTest, AnketoMailTest, Recorrido GET (3 perfiles) |
| `anketo_mail_customer_select.php`, `anketo_mail_new.php`, `anketo_mail_new_confirm.php`, `anketo_mail_new_send.php` | 発行条件選択 → 内容設定 → 確認 → 登録 | `anketo.mail.select/create/confirm/store` | verificado | AnketoSurveyTest, AnketoAnswerTest, AnketoMailTest, Recorrido GET (3 perfiles), Recorrido «envía un programado…» |
| `anketo_test.php`, `anketo_test_register.php` | アンケートテスト | `anketo.test` (GET), `anketo.test.store` (POST) | verificado | AnketoSurveyTest, AnketoAnswerTest, AnketoMailTest, Recorrido GET (3 perfiles) |
| `anketo_answer_analyze.php` | 回答解析 | `anketo.analyze` | verificado | AnketoSurveyTest, AnketoAnswerTest, AnketoMailTest, Recorrido GET (3 perfiles) |
| `anketo_answer_shousai.php` | 回答一覧 (texto, popup) | `anketo.answer` | verificado | AnketoSurveyTest, AnketoAnswerTest, AnketoMailTest, Recorrido GET (3 perfiles) |
| `csv_answer_download.php` | 回答CSV | `anketo.csv` (POST) | verificado | AnketoSurveyTest, AnketoAnswerTest, AnketoMailTest, Recorrido GET (3 perfiles) |
| `anketo_analyze.php` | クリックカウンタ (menú) | — | verificado | AnketoSurveyTest, AnketoAnswerTest, AnketoMailTest, Recorrido GET (3 perfiles) |
| GET `system/category3/anketo/anketo_cate_list.php` | (menú) | `legacy.promocion.anketo.anketo_cate_list` | verificado | AnketoSurveyTest, AnketoAnswerTest, AnketoMailTest, Recorrido GET (3 perfiles) |
| `inc/anketo_function.php` | (tamaño de ítem) | — | verificado | AnketoSurveyTest, AnketoAnswerTest, AnketoMailTest, Recorrido GET (3 perfiles) |
| Vistas comunes (`anketo_cate_*`, `anketo_form_*`, `anketo_test*`, `anketo_answer_shousai`, `csv_answer_download`, `anketo_answer_analyze`) | お客様アンケート新規登録 / 項目… | `anketo2.*` | verificado | AnketoSurveyTest, AnketoAnswerTest, AnketoMailTest, Recorrido GET (3 perfiles) |
| `anketo_cate_list.php` (casilla 選択) | お客様アンケート一覧 | `anketo2.index` | verificado | AnketoSurveyTest, AnketoAnswerTest, AnketoMailTest, Recorrido GET (3 perfiles) |
| `ajax_set_anketo.php` | (AJAX encuesta activa) | `legacy.promocion.anketo2.ajax_set_anketo` (POST `system/category3/anketo2/ajax_set_anketo.php`) | verificado | AnketoSurveyTest, AnketoAnswerTest, AnketoMailTest, Recorrido GET (3 perfiles) |
| `anketo_cate_action.php?act=登録` | (本登録) | `anketo2.action` | verificado | AnketoSurveyTest, AnketoAnswerTest, AnketoMailTest, Recorrido GET (3 perfiles) |
| `anketo_answer_list.php` | お客様アンケート回答一覧 | `anketo2.answers` (GET/POST) | verificado | AnketoSurveyTest, AnketoAnswerTest, AnketoMailTest, Recorrido GET (3 perfiles) |
| `anketo_answer_detail.php` | 回答内容詳細 (popup) | `anketo2.answers.show` | verificado | AnketoSurveyTest, AnketoAnswerTest, AnketoMailTest, Recorrido GET (3 perfiles) |
| `anketo_reply_customer_select.php`, `anketo_reply_new.php`, `_confirm.php`, `_send.php` | 返信メール | `anketo2.reply.select/create/confirm/store` | verificado | AnketoSurveyTest, AnketoAnswerTest, AnketoMailTest, Recorrido GET (3 perfiles) |
| GET `system/category3/anketo2/anketo_cate_list.php`, `anketo_cate_new.php` | (menú) | `legacy.promocion.anketo2.*` | verificado | AnketoSurveyTest, AnketoAnswerTest, AnketoMailTest, Recorrido GET (3 perfiles) |
| `mycoupon_new.php`, `mycoupon_update.php`, `_frm`, `_errchk` | クーポン新規登録 / 修正 | `coupons.create/edit` | verificado | F1CouponsTest, Recorrido GET (3 perfiles), Recorrido «da de alta, modifica y borra…» |
| `mycoupon_register.php` | (登録) | `coupons.store/update` | verificado | F1CouponsTest, Recorrido GET (3 perfiles), Recorrido «da de alta, modifica y borra…» |
| `mycoupon_list.php` | クーポン一覧 | `coupons.index` | verificado | F1CouponsTest, Recorrido GET (3 perfiles) |
| `mycoupon_detail.php` | クーポン詳細 | `coupons.show` | verificado | F1CouponsTest, Recorrido GET (3 perfiles) |
| `mycoupon_delete.php` | (削除) | `coupons.destroy` | verificado | F1CouponsTest, Recorrido GET (3 perfiles), Recorrido «da de alta, modifica y borra…» |
| `mycoupon_ranking.php` | 使用ランキング | `coupons.ranking` | verificado | F1CouponsTest, Recorrido GET (3 perfiles) |
| `mycoupon_stats.php` | クーポン利用数確認 | `coupons.stats` | verificado | F1CouponsTest, Recorrido GET (3 perfiles) |
| `mycoupon_stats_detail.php` | クーポン利用詳細 | `coupons.stats.show` | verificado | F1CouponsTest, Recorrido GET (3 perfiles) |
| `mycoupon_analyze.php` | クリックカウンタ | `coupons.click` | verificado | F1CouponsTest, Recorrido GET (3 perfiles) |
| `mycoupon_mail*.php` (7) | 新規メール配信 (cupón) | `coupons.mail.*` | verificado | F1CouponsTest, Recorrido GET (3 perfiles) |
| `mail_past.php`, `mail_past_shousai.php`, `mail_sended_list.php` | 過去クーポン配信一覧 / 詳細 | `coupons.mail.past/show/recipients` | verificado | F1CouponsTest, Recorrido GET (3 perfiles) |
| `point_config.php` (8 formularios) | ポイント仕様管理 | `points.config`, `points.config.update?form=` | verificado | F2PointConfigTest, F3PointRulesTest, F4PointsTest, PointExpiryTest, Recorrido GET (3 perfiles) |
| `ajax_point_yukoukigen_kakunin.php` | (AJAX afectados) | `points.ajax-expiry` | verificado | F2PointConfigTest, F3PointRulesTest, F4PointsTest, PointExpiryTest, Recorrido GET (3 perfiles) |
| `point_rules_list.php` | ポイントルール一覧 | `point-rules.index` | verificado | F2PointConfigTest, F3PointRulesTest, F4PointsTest, PointExpiryTest, Recorrido GET (3 perfiles), Recorrido «calcula puntos y sellos…» (fórmula legacy) |
| `point_rules_new.php`, `point_rules_update.php`, `_frm`, `_errchk`, `_register` | ポイントルール新規 / 修正 | `point-rules.create/store/edit/update` | verificado | F2PointConfigTest, F3PointRulesTest, F4PointsTest, PointExpiryTest, Recorrido GET (3 perfiles), Recorrido «da de alta, modifica y borra…» |
| `point_rules_delete.php` | (削除) | `point-rules.destroy` | verificado | F2PointConfigTest, F3PointRulesTest, F4PointsTest, PointExpiryTest, Recorrido GET (3 perfiles), Recorrido «da de alta, modifica y borra…» |
| `point_aggregate.php`, `ajax_point_aggregate.php` | ポイント集計 | `points.aggregate`, `points.aggregate.ajax` | verificado | F2PointConfigTest, F3PointRulesTest, F4PointsTest, PointExpiryTest, Recorrido GET (3 perfiles), Recorrido «suma la ポイント集計…» (fórmula legacy) |
| `csv_grant_points.php` | ポイント一括付与 | `points.grant-csv` (GET; `?mode=base_csv` = ひな形), `points.grant-csv.store` | verificado | F2PointConfigTest, F3PointRulesTest, F4PointsTest, PointExpiryTest, Recorrido GET (3 perfiles) |
| `point_alert_mail_template_entry.php`, `_register.php` | ポイント有効期限切れ前通知 テンプレート | `points.alert-template` | verificado | F2PointConfigTest, F3PointRulesTest, F4PointsTest, PointExpiryTest, Recorrido GET (3 perfiles) |
| `point_shikkou_mail_template_entry.php`, `_register.php` | ポイント失効通知 テンプレート | `points.shikkou-template` | verificado | F2PointConfigTest, F3PointRulesTest, F4PointsTest, PointExpiryTest, Recorrido GET (3 perfiles) |
| `point_shikkou_alert_mail_template_entry.php`, `_register.php` | 失効前通知 テンプレート (múltiple) | `points.shikkou-alert-template` | verificado | F2PointConfigTest, F3PointRulesTest, F4PointsTest, PointExpiryTest, Recorrido GET (3 perfiles) |
| `setRegisterPoint.php`, `setPaidMemberPoint.php` | (cron) | — | verificado | F2PointConfigTest, F3PointRulesTest, F4PointsTest, PointExpiryTest, Recorrido GET (3 perfiles) |
| `stamp_pattern.php`, `stamp_pattern_register.php` | スタンプデザイン管理 | `stamps.pattern`, `stamps.pattern.update` | verificado | F5StampsTest, StampServiceConfigTest, StampSeguridadTest, Recorrido GET (3 perfiles) |
| `stamp_config.php`, `stamp_config_register.php` | スタンプ仕様管理 | `stamps.config`, `stamps.config.update` | verificado | F5StampsTest, StampServiceConfigTest, StampSeguridadTest, Recorrido GET (3 perfiles) |
| `ajax_stamp_shikkou_kakunin.php` | (AJAX afectados) | `stamps.ajax-expiry` | verificado | F5StampsTest, StampServiceConfigTest, StampSeguridadTest, Recorrido GET (3 perfiles) |
| `stamp_rules_list.php` | スタンプルール一覧 | `stamp-rules.index` | verificado | F5StampsTest, StampServiceConfigTest, StampSeguridadTest, Recorrido GET (3 perfiles), Recorrido «calcula puntos y sellos…» (fórmula legacy) |
| `stamp_rules_new.php`, `stamp_rules_update.php`, `_frm`, `_errchk`, `_register` | スタンプルール新規 / 修正 | `stamp-rules.create/store/edit/update` | verificado | F5StampsTest, StampServiceConfigTest, StampSeguridadTest, Recorrido GET (3 perfiles), Recorrido «da de alta, modifica y borra…» |
| `stamp_rules_delete.php` | (削除) | `stamp-rules.destroy` | verificado | F5StampsTest, StampServiceConfigTest, StampSeguridadTest, Recorrido GET (3 perfiles), Recorrido «da de alta, modifica y borra…» |
| `oshirase_coupon.php`, `ajax_oshirase_coupon.php`, `oshirase_coupon_register.php` | クーポンお知らせ機能管理 | `stamps.oshirase`, `stamps.oshirase.ajax`, `stamps.oshirase.store` | verificado | F5StampsTest, StampServiceConfigTest, StampSeguridadTest, Recorrido GET (3 perfiles) |
| `stamp_alert_mail_template_entry/_register.php` | スタンプ失効前通知 テンプレート | `stamps.alert-template` | verificado | F5StampsTest, StampServiceConfigTest, StampSeguridadTest, Recorrido GET (3 perfiles) |
| `stamp_shikkou_mail_template_entry/_register.php` | スタンプ失効通知 テンプレート | `stamps.shikkou-template` | verificado | F5StampsTest, StampServiceConfigTest, StampSeguridadTest, Recorrido GET (3 perfiles) |
| `sendStampShikkouMail.php`, `sendStampShikkouAlertMail.php` | (cron) | — | verificado | F5StampsTest, StampServiceConfigTest, StampSeguridadTest, Recorrido GET (3 perfiles) |
| `visit_stats2.php` | 来店履歴一覧 | `visit.stats` (`/admin/promocion/visit/visit_stats2`; GET del `.php` del menú redirige con su query) | verificado | VisitStatsTest, VisitCsvTest, VisitTouchConfigTest, Recorrido GET (3 perfiles) |
| `day_visit_list.php` | 来店履歴一覧 (日別) | `visit.day` | verificado | VisitStatsTest, VisitCsvTest, VisitTouchConfigTest, Recorrido GET (3 perfiles) |
| `store_visit_list.php` | 個別来店履歴 | `visit.store-list` | verificado | VisitStatsTest, VisitCsvTest, VisitTouchConfigTest, Recorrido GET (3 perfiles) |
| `csv_download.php`, `storecsv_download.php`, `daycsv_download.php` | CSV de visitas | `visit.csv`, `visit.store-csv`, `visit.day-csv` (POST) | verificado | VisitStatsTest, VisitCsvTest, VisitTouchConfigTest, Recorrido GET (3 perfiles) |
| `touch_config.php`, `touch_config_register.php` | カードリーダ設定 | `visit.touch-config` (GET), `visit.touch-config.update` (POST → «登録中です» y vuelta) | verificado | VisitStatsTest, VisitCsvTest, VisitTouchConfigTest, Recorrido GET (3 perfiles) |
| `reserve_customer_search.php` | 予約新規登録 / 顧客一覧・検索 | — | no se pudo probar aquí (código de S2: lo verifica S2 en su recorrido) | — |
| `reserve_new.php`, `reserve_new_confirm.php`, `reserve_new_register.php`, `reserve_new_complete.php` | 予約新規登録 / 確認 / 完了 | — | no se pudo probar aquí (código de S2: lo verifica S2 en su recorrido) | — |
| `reserve_calendar.php` | 予約・来店一覧 | — | no se pudo probar aquí (código de S2: lo verifica S2 en su recorrido) | — |
| `reserve_list.php` | 予約一覧 | — | no se pudo probar aquí (código de S2: lo verifica S2 en su recorrido) | — |
| `reserve_detail.php`, `reserve_change_status.php`, `reserve_delete.php` | 予約詳細 / 予約情報 | — | no se pudo probar aquí (código de S2: lo verifica S2 en su recorrido) | — |
| `category_entry.php`, `category_register.php`, `category_delete.php` | 予約カテゴリ登録・変更 | — | no se pudo probar aquí (código de S2: lo verifica S2 en su recorrido) | — |
| `config.php`, `config_register.php` | 予約項目設定 | — | no se pudo probar aquí (código de S2: lo verifica S2 en su recorrido) | — |
| `ajax_category.php`, `ajax_staff.php`, `inc/check_select.php` | (AJAX) | — | no se pudo probar aquí (código de S2: lo verifica S2 en su recorrido) | — |
| `model_reservation.php` | 予約機種一覧 | — | no se pudo probar aquí (código de S2: lo verifica S2 en su recorrido) | — |

Las 9 filas de 予約管理 (category3/reservation) son código de S2 (decisión de S0); las verifica S2 en su recorrido.

## 2. Descartados

Clases del plan: (a) fuera de alcance por Antony, (b) solo lo usaba algo de (a), (c) copia o duplicado, (d) roto o sin enlace en el legacy, (e) no es pantalla, (f) decisión técnica que quita una función visible.

**Ninguna (f).** Se comprobó en el legacy lo dudoso:
- `fix_visit_stats.php` no lo enlaza ningún archivo, así que es (d).
- `mag_customer_config.php` solo se nombra en el buscador de category1 (`search_set1.php`), sin menú, así que es (c).
- Los `cron`/CLI (`mailsoushin`, `mail_sche_send`, `sendFollowPush`, `sendPoint*`) siguen funcionando como servicio y Scheduler, así que son (e).

| Archivo legacy | Área | Clase | Motivo |
|---|---|---|---|
| `mail_future_test.php` | お知らせ配信管理 | (c) copia o duplicado | duplicado de `mail_future.php` |
| `form_config.php`, `form_config_register.php` | お知らせ配信管理 | (c) copia o duplicado | configuración de clientes (category1), la cubre S2 |
| `mag_customer_config.php` | お知らせ配信管理 | (c) copia o duplicado | resto solo referenciado desde category1, sin menú |
| `mailsoushin.php` | お知らせ配信管理 | (e) no es pantalla | no es vista; lo reemplaza el servicio |
| `mail_sche_send.php` | お知らせ配信管理 | (e) no es pantalla | no es vista; lo reemplaza el Scheduler |
| `send_schedule.php` | お知らせ配信管理 | (d) roto o sin enlace en el legacy | versión antigua sin uso |
| `mail_new1/2`, `mail_future1/2/3`, `mail_past1`, `mail_list`, `mail_detail`, `mail_revise`, `mail_schedule`, `send`, `mm_add*`, `base2`, `aterna_a4_12` (mail_mag) | お知らせ配信管理 | (d) roto o sin enlace en el legacy | muertos/rotos según el análisis |
| `mailsoushin.php`, `mail_sche_send.php` | デコメール管理 | (c) copia o duplicado | copia del motor; un solo `MailSender` |
| `inc/qdmail.php` | デコメール管理 | (e) no es pantalla | librería sin uso |
| `js/tiny_mce/` | デコメール管理 | (e) no es pantalla | no es vista; se copia tal cual a `public/legacy/` (§2b) |
| `mail_future_list.php` (follow) | フォローお知らせ管理 | (c) copia o duplicado | duplicado |
| Variantes `posyoyaku`/`posremdeco` | リマインダお知らせ管理 | (a) POS fuera de alcance | POS fuera de alcance |
| `sendFollowPush.php` | プッシュ通知 | (e) no es pantalla | no es vista; Scheduler |
| `japanese.php` | DM発行 | (e) no es pantalla | utilidades de texto, no vista |
| `inc/page_control.php`, `page_ctl.php`, `graph_sql.php`, `accordion_c3.php` | Motor compartido | (e) no es pantalla | no son vistas |
| `process-sortable.php` | Motor compartido | (d) roto o sin enlace en el legacy | solo ordena `tb_coupon`/`tb_haikei` (cupón-imagen, descartado) |
| `anketo_form_issue.php`, `anketo_mail.php`, `anketo_mail_confirm.php`, `anketo_mail_send.php`, `ajax_search_coupon.php` | アンケート管理 | (d) roto o sin enlace en el legacy | nadie enlaza `anketo_form_issue.php`; el 発行 va por los envoltorios `anketo_mail_*` y el motor común (`inc/ajax_search_coupon.php` de S3) |
| `inc/page.php`, css, colorbox, `cron_schedule/cronfile` | アンケート管理 | (e) no es pantalla | no son vistas |
| `anketo_mail_*` (envoltorios copiados de anketo) | お客様アンケート管理 | (d) roto o sin enlace en el legacy | el legacy quitó el botón 発行 de お客様アンケート (2012) y su envoltorio escribía en `tb_c3_anketo_cate`; la encuesta se reparte con `{アンケートURL[cd]}` (S3) |
| `coupon_list.php` | クーポン | (d) roto o sin enlace en el legacy | sin enlace en el menú, reemplazado por マイクーポン |
| `coupon_new.php` + `coupon_newup.php` | クーポン | (d) roto o sin enlace en el legacy | idem |
| `coupon_revise.php` + `coupon_reviseup.php` | クーポン | (d) roto o sin enlace en el legacy | idem |
| `coupon_detail.php` | クーポン | (d) roto o sin enlace en el legacy | idem |
| `coupon_deleteup.php` | クーポン | (d) roto o sin enlace en el legacy | idem |
| `coupon_send.php` | クーポン | (d) roto o sin enlace en el legacy | idem |
| `coupon_bg_list.php`, `coupon_bg_new(up).php`, `coupon_bg_revise(up).php`, `coupon_bg_detail.php`, `coupon_bg_deleteup.php` | クーポン | (d) roto o sin enlace en el legacy | idem |
| `pit_coupon.php`, `pit_coupon1.php`, `pit_coupon2.php` | クーポン | (d) roto o sin enlace en el legacy | rotos (`shop_master`), sin enlaces |
| `mycoupon_issue.php` | マイクーポン管理 | (d) roto o sin enlace en el legacy | solo lo enlazaba la versión antigua de mycoupon_mail.php |
| `mycoupon_issue_detail.php` | マイクーポン管理 | (d) roto o sin enlace en el legacy | ídem |
| `customer_list.php` | マイクーポン管理 | (d) roto o sin enlace en el legacy | solo lo abría mycoupon_issue.php, descartado |
| `mycoupon_hakkou.php` | マイクーポン管理 | (d) roto o sin enlace en el legacy | ídem |
| `mycoupon_create.php`, `mycoupon_complete.php` | マイクーポン管理 | (d) roto o sin enlace en el legacy | ídem |
| `mycoupon_rireki.php` | マイクーポン管理 | (d) roto o sin enlace en el legacy | ídem |
| `inc/page_control.php`, `js/user.js`, `cron_schedule/cronfile` | マイクーポン管理 | (e) no es pantalla | no son vistas |
| `sendPointShikkouMail.php`, `sendPointShikkouAlertMail.php`, `sendPointShikkouAlertMailMultiple.php` | ポイント管理 | (e) no es pantalla | no son vistas; Scheduler |
| `mailCommon.php`, `inc/page.php` | ポイント管理 | (e) no es pantalla | no son vistas |
| `inc/page.php` | スタンプ管理 | (e) no es pantalla | no es vista |
| `customer_detail.php` | 来店履歴管理 | (c) copia o duplicado | es la ficha de cliente de S2 |
| `visit_stats.php`, `new_visit_stats.php`, `stats_test*.php`, `csv_test*.php` | 来店履歴管理 | (c) copia o duplicado | duplicados/pruebas |
| `fix_visit_stats.php` | 来店履歴管理 | (d) roto o sin enlace en el legacy | script peligroso, bloqueado a 403 |

## 3. Menú

La prueba «lleva cada entrada del menú…» abre la portada de 販売促進管理 (`/system/category3/index.php`) como master con los módulos y opciones de menú de `NucleoDemoSeeder`. Sigue cada uno de los **50 enlaces** a category3 o a promoción, con sus redirecciones, y todos llegan a una pantalla con 200 y sin errores en el log:

- メルマガ管理: 発行条件選択, 予定配信一覧, 過去配信一覧, クリックカウンタ, テンプレート, テストアドレス, 基本情報, マイコレ用QR y メルマガ用QR.
- デコメール: 発行条件選択, 予定一覧, 過去一覧 y クリックカウンタ.
- プッシュ通知: 発行条件選択, 予定, フォロー y 自動, 過去配信.
- フォロー y 自動 (メール y プッシュ), con sus 新規 y 設定一覧.
- リマインダ: 新規 y 設定一覧.
- マイクーポン: 新規, 一覧, ランキング, 利用数確認, クリックカウンタ y 過去配信.
- スタンプ: デザイン, 仕様, ルール y クーポンお知らせ.
- ポイント: 仕様, ルール y 集計.
- アンケート: 一覧, 過去配信 y クリックカウンタ.
- 来店履歴: 一覧 y カードリーダ設定.
- 予約管理 de category3 (de S2): 予約・来店一覧, 新規, カテゴリ y 項目設定.

Los menús de 店長 y `qa_partial` salen de los mismos Gates; sus pantallas las recorre la prueba de GET con los 3 perfiles.

## 3b. Recorrido en navegador sobre :8081 (Tarea B.3)

Datos: `crmsystem2` con `DemoSeeder` y `AleatorioSeeder` con `CRM_SEED=20261130`, cargados por S0. Playwright, como master.

| Qué | Cómo | Resultado |
|---|---|---|
| Todas las pantallas de promoción | Rastreador que sigue todos los enlaces de las listas a los detalles y las ediciones, sin enviar formularios: 157 pantallas | Sin 500, sin errores de JS y sin textos de error. Lo único fuera de 200 es lo esperado: スマトピ 404 (oculta hasta F8), detalles sin `cd` 404 y las imágenes de スタンプデザイン, que no existen en este entorno (`/hp/uploads/c4/stamp/<n>.gif`; el legacy tampoco las sube) |
| 発行条件選択 (デコメール) | Búsqueda sin condiciones → 「この条件で配信する」 | «671件見つかりました» y paso a お知らせ内容設定 con el `search_uniqid` |
| Editor de デコメール | TinyMCE: 2 editores con barra; título y cuerpo HTML (color, negrita, emoji, kana de medio ancho) → 「お知らせ配信確認へ」 | 確認 enseña el HTML con su formato y los botones テストメール, 書き直す y 配信する. No se registró nada |
| ▲▼ de ítems de encuesta | Encuesta `QA-promocion ▲▼確認` con 2 ítems: ▼ y ▲ | El orden cambia y vuelve (POST `anketo_form_move`). Después, 削除 de los ítems (borrado físico) y de la encuesta (`disp_flg = 9`, como el legacy) |
| Gráficas de 解析 | 回答解析 de アンケート y お客様アンケート; 来店履歴 (`circle.js`); 過去配信詳細; クリックカウンタ | 来店履歴, 過去配信詳細 y クリックカウンタ: 3 de 3 `canvas` pintados en cada una. 回答解析: una tarta o barra por ítem con opciones, en su `iframe` (`graph_pie.php`/`graph_bar.php`), como el legacy; los ítems de texto o fecha no tienen gráfica (por eso お客様アンケート 13 sale sin ninguna) |
| ポイント集計 (AJAX) | 検索する sin periodo y con 2026/01/01–2026/11/30 | Tablas 付与 / 利用 por tienda; los totales siguen la fórmula comprobada en la prueba 6 |
| Textos con `<b>&"'` | Título de encuesta y respuestas con HTML | Escapados en `<title>` y en el cuerpo, sin elementos inyectados |

Fallos:

- **Mío, arreglado:** el diálogo 例外顧客 (顧客選択 en お知らせ内容設定) pedía `/legacy/system/imgbtn_next_off.gif` (404). `asset('legacy/system/img/')` quita la `/` final y el nombre del archivo quedaba pegado. Arreglado en `inc/ajax/reigai_kaiin.blade.php` (戻る y 次へ). Prueba: Recorrido «pinta los botones 戻る/次へ del diálogo de 例外顧客…».
- **De S2 (F4), avisado a S0:** en ポイント集計 sin fechas, la cabecera dice «集計期間： null ～ null». El legacy devuelve `''` y el JS pinta «未設定»; Laravel convierte el `''` en `null` (`ConvertEmptyStringsToNull`), y el JS compara con `== ''`.

## 4. Estado en el diseño

`Doc/diseno/promocion.md`: el «Estado» de la cabecera decía que todas las filas estaban `pendiente` (de antes de la migración). Ahora da el recuento real: 141 `hecho`, 2 `pendiente` (スマトピ) y 40 `descartado`, con enlace a este informe. No había filas con «falta verlo en navegador».

## 5. Pruebas del grupo

- `tests/Feature/Promotions`: 297 en verde.
- `tests/Feature/Recorrido/PromocionRecorridoTest.php`: 6 en verde con las semillas 11, 20261130 y 987654321, y con varias al azar.
- La suite completa no se pasó en el worktree (regla de la fase).
