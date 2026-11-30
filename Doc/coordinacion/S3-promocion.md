# S3 — Promoción (販売促進管理)

**Modelo:** Sonnet 5.5, esfuerzo medio · **Carpeta:** `CRMSystem-promocion/` · **Rama:** `l13/promocion`
**Módulos:** 販売促進管理 (`promocion`): mensajería y fidelización. **Es dueña de:** sus carpetas según `Doc/contratos/CONVENCIONES.md` (secciones 2 y 3).

## Modo autónomo

Trabajas sin pedir confirmación. Al terminar cada tarea: actualizar este archivo y seguir con la siguiente. Si falta un detalle menor, decide lo más simple que respete las convenciones, anótalo en "Decisiones" y sigue. Al terminar todo o bloquearte: `SendMessage` a "S0 Coordinador CRM" (una línea: qué hiciste, qué sigue, qué necesitas). Cada entregable terminado con pruebas en verde: `git add` de tus rutas, commit (mensaje en español) y `git push origin <tu rama>`; después avisa a S0, que integra en `laravel13`. No haces merge ni cambias de rama; nunca `--force`.

## Próximo paso — fase de pruebas con datos aleatorios (S0, 2026-11-30)

`Doc/planificacion/fase-pruebas-aleatorias.md`, fila S3: Tarea A (`database/seeders/Aleatorio/PromocionAleatorioSeeder.php`) → **hecha**; Tarea B (`tests/Feature/Recorrido/PromocionRecorridoTest.php`, 3 semillas en la BD del worktree) → **hecha**, también el recorrido en navegador sobre :8081 (B.3); Tarea C (`Doc/qa/verificacion-promocion.md`) → **hecha**, sin (f). Regresión final en :8081 → **hecha** (sexta pasada de `Doc/qa/regresion.md`). Esperar a S0.

### Antes: fase de endurecimiento (S0, 2026-11-30)

`Doc/planificacion/fase-endurecimiento.md`, fila S3, en orden: (1) Tarea A → **hecha** (`Doc/qa/seguridad-promocion.md`); (2) §13.10 → **hecho salvo la medición «después» con 50.000** (se detuvo por falta de memoria de la máquina; repetir con `storage/app/s3-bench.php`, ver `Doc/qa/rendimiento-promocion.md`); (3) Tarea B → **hecha** (`Doc/qa/rendimiento-promocion.md` §3). Medición «después» de 50.000 hecha (165 s, 76 MB, corte + reanudación sin repetidos). **Fase de endurecimiento terminada.** Después, regresión de la fase en :8081 (pedido S0) → hecha, `Doc/qa/regresion.md` «Cuarta pasada». Charset de los CSV arreglado (53db88e). Última pasada de regresión hecha (`Doc/qa/regresion.md` «Quinta pasada»). Esperar a S0.

### Antes: esperar a S0

Orden asignado terminado (reparto S0 2026-11-27: M1–M4, M6, F1, F1b, F2, F3). F4/F5 son de S2; M5/M7/F6/F7/M8 de S4; M10 descartado; M9 hecho (Antony: paridad); F8 espera a Antony.

M3 terminado (2026-11-27): 自動 y フォロー (`RuleController`: auto_new/confirm con meses+días o días de la semana; follow_new/confirm con 来店後, 会員登録後, 誕生日前, 来店周期 y campos 年月日/月日, armando el `振分配信` relativo a hoy como búsqueda guardada), flujo común de envío con `mail_type` follow|followdeco / auto|autodeco (rutas `follow.*`, `auto.*`), lista de programados con tienda destino, condiciones y 起動/停止 (`ajax_change_status`), edición (cupón en `get_coupon_cd`, «<tienda> 宛») y 例外顧客 por buscador (`ajax_search_kaiin`, `ajax_get_shop_data`). Pruebas `M3RulesTest` (4).

F3 terminado (2026-11-27): ポイント発行ルール (`PointRuleController`: lista por tienda con 適用, alta/modificación con errchk del legacy, rangos de 顧客ランク, «登録中です» y borrado físico); `PointService`/`PointRuleResolver` ya existían (0.1). Pruebas `F3PointRulesTest` (4); suite 662 en verde.

F2 terminado (2026-11-27): ポイント仕様管理 (`PointConfigController`, un `act` por formulario: caducidad con aviso AJAX y renovación de saldos, 延長動作, 有効期間, hora de 失効, avisos previos 1〜10, reglas por tienda y por grupo, マイコレ serializada por tienda, 有料会員) y popups de plantillas de aviso (`PointTemplateController`: alert, shikkou —lo abre 機能設定 de category0—, shikkou_alert). Menú lateral reescrito al formato de NUCLEO §6 (todos los bloques de left_navi3, textos お知らせ/メール con `PromocionMenu`, Gates `promocion.*.enabled`). Pruebas `F2PointConfigTest` (7); suite 658 en verde.

F1 terminado (2026-11-27): マイクーポン 一覧/新規登録/修正/詳細+解析/削除 (0faf5f7), このクーポンを送る y 過去クーポン配信 con el flujo común (60ff225), 使用数ランキング, クーポン利用数確認 y 利用者照会. `mycoupon_issue/_hakkou/_create/_complete/_rireki` descartados (solo los enlazaba la versión antigua sin uso). Pruebas `F1CouponsTest` (7).

M2 terminado (2026-11-27): M2c con 予定配信 (lista, 修正 reutilizando `inc/mail_frm` con `registerType = update`, 確認/登録 de edición, 予定解除 con borrado físico) y 過去配信 (lista con búsqueda, tasa de clics y push, borrado lógico; 詳細 con クリックカウンタ por sexo/edad/ocupación y CSV de clics; 配信先 con apertura y CSV), para mail_mag y decomail; menú メルマガ管理 y デコメール管理 (`.ac9`). Pruebas `M2MailHistoryTest` (6); suite 315 en verde.

M2b terminado (2026-11-27, 651e247): 新規メール/デコメール配信 completo (`MailController`, `MailAjaxController`, `MailAudience`, `MailRegistrar`, `MailImageStore`, vistas `inc/mail_frm`, `mail_confirm_frm`, `mail_send_frm`); pruebas `M2MailFlowTest` (7). Pedido de S5 (b2ab4e3): `PointService::exchangeSalesItem`. Texto según CONVENCIONES §4 (`Form2Db` en M1, `LegacyText::form` en 確認).

M2a (motor) terminado (2026-11-26): `MailRenderer` (pie, etiquetas, enlace a Mi página, ajuste デコメール), `MailSender` (envío desde `mailmag_master` como `cMailsoushin`), `PromotionMail`, `SystemDomain`, `PushTrigger`/`GApiPushTrigger` (mismo GET a g-api que `Push.php::exec`) y `promocion:send-mail` (cada minuto, con `SendSchedulePlanner`; `promocion:send-mail <cd>` envía ya). Pruebas `MailSenderTest` (9); suite 199 en verde. Sigue M2b: pantallas 発行条件選択 → redacción → confirmación → registro.

M1 terminado (2026-11-26): `TemplateController`, `TemplateCategoryController`, `TestAddressController` (Admin/Promotions), Form Requests, servicios `RankOrder`, `StaffContext`, `MailReplaceTags`; rutas `routes/modulos/promocion.php` (pantallas `admin.promocion.*`) y `routes/legacy/promocion.php` (AJAX/registros con la URL del legacy, `legacy.promocion.*`); menú `config/menu/promocion.php` (bloque メルマガ管理). Pruebas `M1TemplatesTest` (11); suite completa 190 en verde. Las pruebas montan un layout mínimo y cargan `routes/legacy/promocion.php` mientras S1 no publique layout, login del personal y carga de `routes/legacy`.

## Diseño v2 (aprobado)

2026-11-26: diseño rehecho sobre la BD y la UI del legacy: paridad con tablas `tb_*` por vista, un modelo por tabla en `App\Models\Promotions\`, §2b UI (CSS/JS por submódulo), §3 servicios reaprovechando el stash, orden (≈ 83 pts) y pedidos. Al implementar, recuperar la lógica con `git stash show -p` del stash `obsoleto: tablas nuevas`.

### Antes (histórico)

2026-11-26: S0 detuvo la capa de datos (Antony: misma BD y misma UI que el legacy, `database/schema/pgsql-schema.sql`; modelos Eloquent sobre las `tb_*`, sin tablas nuevas). El trabajo sin commit (migraciones `promocion_*`, modelos y factories nuevos, `PointRuleResolver`, `LotteryService`, `CouponIssuer::markPrinted`, conversores `Legacy/`, `PromocionServiceProvider`, `PosGateway`, `ReservationReminders` y sus pruebas) quedó en `git stash` con el mensaje `obsoleto: tablas nuevas`. La lógica de servicios y el Scheduler siguen valiendo: recuperarlos de ahí al rehacer sobre las tablas legacy. No se llegó a correr la suite completa con ese código (`migrate:fresh --seed` sí pasó).

## (Hecho) Diseño (sin código)

Escribir `Doc/diseno/promocion.md`:
1. **Tabla de paridad:** una fila por cada vista del análisis (`Doc/analisis-legacy/03a-promocion-mensajeria.md` y `03b-promocion-fidelizacion.md`): archivo legacy, título (ja), ruta Laravel (`admin.<modulo>.*`), controlador@método, tablas nuevas, estado (`pendiente` / `descartado: motivo`).
2. **Modelos sobre la BD del legacy** (`CONVENCIONES.md`, sección 0): qué `tb_*` usa cada vista, un modelo Eloquent por tabla (`$table`, `$primaryKey = 'cd'`, columnas tal cual, `disp_flg = 9`, `hatuban`) y sus relaciones. Sin tablas nuevas salvo que sea imprescindible (y compatible con el legacy).
2b. **UI:** cada pantalla reproduce el HTML y los CSS del legacy (mismas clases, mismos textos); anota qué JS del legacy necesita.
3. **Servicios viejos → Laravel 13:** cada uno con su reemplazo (Mail + cola, Scheduler, StreamedResponse, Storage, Policies…).
4. **Orden de implementación** por submódulo, con dependencias de otros grupos y estimación en puntos (1 punto ≈ media jornada).
5. **Pedidos** a S1 (núcleo) y a otros grupos.
Criterio de terminado: todas las vistas del análisis tienen fila; avisar a S0 y esperar su revisión. Mientras esperas, puedes preparar factories y seeders de tu grupo (en tus carpetas).

## Después (cuando S0 apruebe el diseño y el núcleo esté integrado)

Implementar submódulo por submódulo en el orden del diseño: migraciones, modelos, Form Requests, controladores, vistas Blade (textos en `lang/ja/<modulo>.php`), rutas en `routes/modulos/<modulo>.php`, menú en `config/menu/<modulo>.php`, pruebas Pest. Cada submódulo terminado: pruebas en verde (`bash scripts/en-docker.sh php artisan test`), filas en `hecho`, commit y push de tu rama, y aviso a S0.

**Lo anterior de CRMSystem (promociones sobre tablas nuevas, UI Tailwind) se borró:** se rehace sobre `mailmag_master`, `tb_mycoupon*`, `tb_point_*`, `tb_stamp_*`… con la UI del legacy. El código viejo está en git (`git show 8d84c98:public_html/app/...`) solo como referencia de lógica. **El crontab del legacy (`cSendSchedule`) se reemplaza por el Scheduler**, registrado en `app/Providers/PromocionServiceProvider.php`; las tareas de puntos, sellos y rangos también son tuyas. Es el grupo más grande: si S0 lo decide, se parte en dos sesiones (mensajería / fidelización).

## Lee solo

- `CLAUDE.md`, `Doc/contratos/CONVENCIONES.md` (sección 0 primero), `Doc/analisis-legacy/README.md` (hallazgos transversales)
- Del análisis, por secciones (grep del título): `Doc/analisis-legacy/03a-promocion-mensajeria.md` y `03b-promocion-fidelizacion.md`
- Para dudas de comportamiento: el código en `C:\Users\User\VivaTech\crm2-php8\public_html` (solo lectura) y `Doc/legacy-crm2/MANUAL-TESTS.md` (tu módulo)

## Pedidos

Detalle en `Doc/diseno/promocion.md` §5. Resumen:
- **S1:** cargar `routes/modulos/promocion.php` y `routes/publico/promocion.php`; registrar `PromocionServiceProvider`; niveles de permiso; módulos activables (プッシュ通知, ガチャリン, スマトピ, ポイント交換クーポン, 印刷…); config global (`system_mail`, `mail_footer`…); paquete PDF y editor HTML (npm); staff; importador con el mapeo §2.3.
- **S2:** modelo `Reservation` (recordatorio); que las pantallas de `category3/reservation/` pasen a S2 (decide S0); `CustomerSearch` y `admin.customers.show`; `customer_devices`; perfil (edad/sexo/ocupación) en `visits`.
- **S5:** `appview`/`mpa_*` llaman a `LoyaltyService`/`PushSender` en vez de escribir tablas.
- **S0/Antony:** push (el servidor `b.g-api.net` lee `push_master`/`mailmag_master` del CRM → propuesta `FcmPushSender` con credenciales FCM); uso real de 新着情報, DM発行 y スマトピ; importe de descuento de los cupones migrados; CSV SJIS-win o UTF-8.
- **S4 (aceptados):** sorteo con `LotterySetting`/`LotteryPrize` + `lottery_draws`; `CouponIssuer::markPrinted/markUsed`; pivotes `coupon_signage_*`.

## Decisiones

Ver `Doc/diseno/promocion.md` §6. Las principales: controladores en `Admin/Promotions` (existente) con rutas/vistas/lang/menú `promocion`; ninguna pantalla en `hecho` porque la base existente no cumple aún la paridad (textos fuera de `lang/ja`, sin Form Requests ni Policies, faltan campos); `anketo`+`anketo2` → `surveys.type`; `hyouji_flg` → `status`; históricos de envío como solo lectura (la SQL `振分配信` no se migra); saldos de puntos/sellos como movimiento inicial.

## Hecho

- 2026-11-30 — Regresión final de la fase aleatoria en :8081 (laravel13 23bf740), sexta pasada de `regresion.md`: menús con 3 usuarios sin 500 ni errores de JS; ▼, popInline, ポイント集計 未設定, 例外顧客, signage ajeno, importe enorme, メモ de シフト, appview y CTI bien. Un fallo medio de S5: `add.shift.js` sin versión, la caché del navegador mantiene el JS viejo y guarda `%26`/`%2F`/`%2B` en la メモ. Datos QA-regresion borrados.

- 2026-11-30 — Tarea B.3 en :8081 (CRM_SEED=20261130): 157 pantallas rastreadas sin 500 ni errores de JS; 発行条件選択 → TinyMCE → 確認 (sin registrar), ▲▼ de encuesta con datos QA-promocion (borrados), gráficas de 解析/来店履歴/過去配信 y ポイント集計. Arreglado el 404 `imgbtn_next_off.gif` del diálogo 例外顧客; avisado a S0 el «null ～ null» de ポイント集計 (S2).

- 2026-11-30 — Fase de pruebas aleatorias, tareas A–C: `PromocionAleatorioSeeder` (lote repetible: 30 cupones, 70 envíos de las 10 familias, 34 push y reglas, 6 encuestas con respuestas, 24 reglas de puntos/sellos, rangos y listas; textos al máximo, kana 半角/全角, emoji, 29/02, fin de mes y de año), `PromocionRecorridoTest` (6 pruebas: >150 GET + 60 detalles con 3 perfiles, menú, altas/ediciones/borrados, envío a Mail::fake, puntos/sellos y ポイント集計 contra la fórmula del legacy) en verde con varias semillas, e informe `Doc/qa/verificacion-promocion.md`. Sin fallos en el código de S3; una diferencia del legacy («毎月○○日» con `date("j")`) anotada en `para-japon.md`.

- 2026-12-01 — Quinta pasada de regresión (:8081, laravel13 5dfd158): login, 権限管理 guardado y revertido (POST; GET 405), スタッフ alta/edición por 店長, 日別シフト con comentario, fotos por ajax_picupload y mypage vistas en /hp/uploads, CSV de cada módulo en SJIS, r/ con token válido e inválido, 予約一覧; qa_partial según su matriz. Sin fallos. Datos QA-S3 borrados desde la app.

- 2026-11-30 — CSV de promoción con la cabecera del cuerpo (pedido S0): el legacy mandaba `text/x-csv` sin charset y Symfony añade utf-8; ahora `text/x-csv; charset=Shift_JIS` (`MailPastController::CSV_TYPE`) en 配信先, clics de 過去配信 y クリックカウンタ. El resto de CSV de category3 son de S2/S4 (anketo, visit, push, point, reservation); `LegacyCsv` (S1) tiene utf-8 por defecto: avisado a S0.

- 2026-11-30 — Regresión tras el endurecimiento (:8081, laravel13 f348617): master, 店長 (tencho_umeda) y qa_partial, 131–133 pantallas cada uno + uso legítimo de lo que cerraron los informes de seguridad (detalle/edición de 梅田店, CSV, alta→edición→borrado QA-S3 de cupón y dirección de prueba, borrados) + 勤怠 y `r/`. Sin 500, páginas en blanco ni errores de JS; todos los 403 cuadran con la matriz. Un fallo bajo, mío: CSV de 配信先 y de clics con `charset=utf-8` en la cabecera y cuerpo Shift_JIS (pendiente; la entrega era solo `Doc/`).

- 2026-11-30 — §13.10, medición «después» con 50.000 (hueco de S0): 365 s → 165 s, 585 MB → 76 MB, 151.514 → 6.634 consultas; corte a 20.000 + reanudación = 50.000 únicos.

- 2026-11-30 — Tarea B: 21 pantallas/CSV medidas con volumen (3.000 envíos, 50.000 配信先, 120.000 clics, 200.000 cupones sobre el VolumenSeeder; script `storage/app/s3-pantallas.php` fuera de git); todas < 0,4 s. Arreglado el N+1 de 過去クーポン配信 (57 → 38 consultas). `RendimientoPantallasTest`; `tests/Feature/Promotions` 285 en verde. Revisión cruzada de S5: nada de S3.

- 2026-11-30 — §13.10: medido el envío a 50.000 (antes: 365 s, 585 MB, 3 lecturas de admin_master por correo, corte = resto perdido). Arreglado: destinatarios por lotes de 500, sin N+1 (`SystemDomain` memorizado), candado por cd, reanudación con punto de control cada 10 correos (envíos únicos) y latido de 5 min, `SendMailmagJob` con timeout 3600/tries 3 y `dispatchForSend()` (sync → afterResponse; cola real → worker). CSV de 配信先 y de clics con `cursor()`. Recomendación: cola `database` con worker y `DB_QUEUE_RETRY_AFTER=3900`. `EnvioMasivoTest` (5). Decisión: la reanudación no aplica a フォロー/自動/リマインダ (se recalculan cada día).

- 2026-11-30 — Endurecimiento, Tarea A (b/ commit «Tarea A de promoción»): `Doc/qa/seguridad-promocion.md` (21 filas). Arreglado: IDOR entre tiendas en envíos (予定/過去配信, CSV, 予定解除, borrado, 起動/停止, «このメールを使う»), cupones, reglas de puntos y direcciones de prueba (`StaffContext::canSeeMail/canUseShop`); 予定解除 con permiso n-4 en el servidor; XSS de la hora de フォロー en «登録»; `JSON_HEX_TAG`; `UploadGuard` (imagen real/SWF, 10 MB). `SeguridadPromocionTest` (5); `tests/Feature/Promotions` 277 en verde. Para S0: dos puntos de S2 (log con nombre en paid-member-point, `model1Select`).

- 2026-11-28 — Pedido S0 (hallazgo S1): `promocion:stamp-shikkou` estaba programado dos veces. Queda solo el de `PromocionFidelizacionServiceProvider` (hora de admin_master y condición, como el crontab de cSendSchedule); `TASKS` sin las entradas de puntos/sellos (StampShikkou cada minuto sin condición, y RegisterPoint/PaidMemberPoint/PointShikkou, que no existían). `ScheduleSinDuplicadosTest`. Ampliado: tabla de las tareas de cron del legacy en `Doc/qa/cron-legacy.md` (ninguna de promoción en «falta») y caducidad de puntos implementada (`PointExpiryMailer`; `promocion:point-shikkou`, `promocion:point-shikkou-alert` [--cd | --due] para el aviso de admin_master y los de point_shikkou_alert, con push a g-api), programada en `PromocionFidelizacionServiceProvider`. Pruebas `PointExpiryTest` (6). Decisión: los avisos múltiples, que en el legacy eran una línea de crontab por fila, son una sola tarea `--due` cada minuto.
- 2026-11-28 — Pedido S0 (route:cache): `tests/Feature/Promotions` 264 en verde con y sin `route:cache`; `route:list` con y sin caché da la misma acción por método+URI (sin duplicadas de promoción). Sin cambios de código.
- 2026-11-27 — Repaso de subidas en :8081 (master y qa_partial, log limpio): 2 fallos corregidos (imagen en フォロー/自動 404, enlace temporal de 新着情報) con `QaSubidasTest`; avisado a S0 de `storage:link` y `APP_URL` en :8081.
- 2026-11-28 — Tercera pasada, fase B terminada: pantallas de promoción probadas en :8081 como master, umeda01 y qa_partial (resumen en `Doc/qa/regresion.md` «Promoción (S3)»).

- 2026-11-28 — Push a g-api con el interruptor común `GApi` (CRM_GAPI_ENABLED) de S1; fuera el `config/promocion.php` provisional. `QrBaseInfo` no hace peticiones (solo arma la URL del QR): sin cambios.

- 2026-11-27 — Tercera pasada: fase A (casos límite en `PromocionDemoSeeder`, 登録者 = tienda) y arreglos de la fase B (絵文字 de plantillas, DM myFlexSelect, `kensu` vacío, push a g-api solo log en local). Detalle en `Doc/qa/regresion.md` «Promoción (S3)». La fase B sigue tras la recarga.

- 2026-11-27 — Regresión S1: `follow_new.php` / `auto_new.php` legacy redirigen (con la query) a las pantallas migradas y el menú プッシュ通知 apunta a ellas; bloque スマトピ連携 oculto (`promocion.smatopi-f8.enabled` = false, espera a Antony F8). 新着情報 no está en el menú de category3.

- 2026-11-27 — Ajustes S0: `StampService::config()` lee la fila de `tb_shop_cd = 1` (como guarda スタンプ仕様管理; respaldo cd = 1); フォロー/自動 de push (kind followPush/autoPush) siguen en `push.create` (S4) con type_flg; 過去配信 enlaza la クリック詳細 del push (`push.show?data_type=mailmaga`).

- 2026-11-27 — M6: リマインダ (condiciones, envío, programados con 起動/停止, edición) sin POS.

- 2026-11-27 — F1b: `LotteryService` completo para Mi página (S4): además de `draw()` (0.1), `customerCount()`, `countData()` y `couponCount()` (getCustomerCount, getKujibikiCountData, getKujibikiCouponCount de cKujibiki).

- 2026-11-27 — M4: クリックカウンタ de メルマガ, デコメール, マイクーポン y アンケート + CSV (master). Estado de promocion.md al día. Reparto S0: F4/F5 → S2, M5/M7 → S4, M10 descartado, M9/F8 esperan a Antony; quedan F1b y M6.

- 2026-11-27 — Datos de demo: `database/seeders/Demo/PromocionDemoSeeder.php` (8 cupones, entregados/usados, 15 envíos enviados + 3 programados, フォロー/自動 de correo y push en 停止, historial de push, puntos/sellos, 2 encuestas con respuestas, クリックカウンター, 5 新着情報). Idempotente (備考 `[demo-promocion]`); sin socios solo configuración. DM発行 y QR no guardan datos. `DemoSeederTest` (Promotions).

- 2026-11-27 — M9: 新着情報 (listado, 修正, 削除, subida del archivo; URL legacy redirigida). Sin lectores externos de `tb_digital_signage`.

- 2026-11-27 — M3 compatible con F6 de S4: `carry` acepta escalares (AnketoMailTest); pedidos S4: `family()`/`activeAc()` con `anketo` (`anketo.mail`, .ac8) y prefijo por ruta `->defaults('mailFamily', 'anketo2.reply')` (.ac109); `MailRegistrar` marca la encuesta 発行済 (alta y edición, cupón en attached_cd); la edición/actualización de un programado toma el tipo de su fila y una アンケート ya no pierde su encuesta al quitar el cupón (bug del legacy).

- 2026-11-27 — M3: 自動 / フォロー (condiciones, envío, programados con 起動/停止, edición, 例外顧客).

- 2026-11-27 — Pedidos S0: rama de tablet de ポイント仕様管理 (`roid.popUp` a las plantillas de category3 y `roid.windowClose`); `CustomerPushService::send()` (push a un cliente: push_master + push_notifications opcional + aviso g-api) para S5.

- 2026-11-27 — QA de S1 (promoción): rutas legacy con nombre doble `legacy.legacy.promocion.*` (mail_past daba 500 tras 35 s) corregidas; `<title>` con ` - <site_name>` como el legacy; selector de tienda de クーポン一覧 oculto (`displayNone`) y no desactivado; menú ya en formato NUCLEO (F2). Prueba de humo `PromocionScreensTest` (12 pantallas con login real). Reparto S0: F6, F7 y M8 pasan a S4.

- 2026-11-27 — F3: ポイント発行ルール (lista, alta/modificación, borrado).

- 2026-11-27 — F2: ポイント仕様管理 + plantillas de aviso de puntos; menú de category3 en formato NUCLEO.

- 2026-11-27 — F1: マイクーポン completo (CRUD, envío por correo, ranking, estadísticas).

- 2026-11-27 — M2c: 予定配信 y 過去配信 de メルマガ/デコメール (M2 completo).

- 2026-11-27 — M2b: 新規メール/デコメール配信; S5: `exchangeSalesItem`; M1/M2 con la convención de texto.

- 2026-11-26 — M2a: motor de envío (`MailSender`, `MailRenderer`, `promocion:send-mail`, push g-api).

- 2026-11-26 — M1: plantillas, categorías y direcciones de prueba (controladores, rutas, menú, 11 pruebas).

- 2026-11-26 — Diseño `Doc/diseno/promocion.md`: paridad (todas las vistas de 03a y 03b), esquema y mapeo `tb_*`, servicios viejos → Laravel, orden (bloque 0: 3 pts, mensajería: ≈ 33, fidelización: ≈ 35,5) y pedidos. Esperando revisión de S0.
