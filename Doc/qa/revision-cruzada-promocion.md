# Revisión cruzada de seguridad — 販売促進管理 (promoción)

**Quién y cuándo:** S5, 2026-11-30, sobre `laravel13` b6f0b5e. **Solo lectura:** no se arregla nada; cada hallazgo es de su dueño.

**Encargo de S0:** buscar lo que no cubre `Doc/qa/seguridad-promocion.md` (S3), con los 8 puntos de `Doc/planificacion/fase-endurecimiento.md`.

**Alcance:** todo `app/Http/Controllers/Admin/Promotions`, `app/Services/Promotions`, `routes/{modulos,legacy,publico}/promocion.php` y `resources/views/admin/promocion`.

El informe de S3 cubre sus 14 controladores. Los demás viven en la misma carpeta, pero son de otros grupos:
- **S2 (F4/F5):** ポイント集計, ポイント一括付与 y スタンプ (`Stamp*`).
- **S4 (F6, F7, M5, M7, M8):** アンケート (`Anketo*`), 来店履歴 (`Visit*`), DM, プッシュ通知 (`Push*`) y QR (`QrBase`).

La mayoría de los hallazgos está ahí. Del código de S3 solo hice una pasada de control (plantillas, AJAX de メール): no encontré nada que su informe no recoja.

**Cómo verlos fallar:** `tests/Feature/Operaciones/RevisionCruzada/PromocionTest.php` tiene una prueba por hallazgo (#1-#6). Cada una describe el comportamiento correcto y hoy **falla**: verificado las 7 con `REVISION_CRUZADA_PENDIENTE = false`. Van saltadas (`skip`) para no romper la suite. El dueño quita el `skip` de la suya al arreglarla.

## Resumen

| Riesgo | Hallazgos |
|---|---|
| alto | 1 (#1) |
| medio | 4 (#2, #3, #4, #5) |
| bajo | 3 (#6, #7, #8) |
| falso positivo / sin riesgo | 9 (#9-#17) |

## Hallazgos

Patrón común: el legacy limita la **lista** por tienda o enseña el botón solo al master, y Laravel no lo comprueba en la **acción**. Es el mismo caso que S3 arregló en su fila 3 (envíos de メール) y en su fila 6 (reglas de puntos).

| # | archivo:línea | tipo | riesgo | cómo reproducirlo |
|---|---|---|---|---|
| 1 | `app/Http/Controllers/Admin/Promotions/PushAjaxController.php:41` (`status`), `:30` + `app/Services/Promotions/PushRegistrar.php:151` (`save` con `cd`), `PushController.php:51` (formulario `push_new?type_flg=…&cd=`) — **S4** | Permisos / IDOR | **alto** | Las reglas de push (programado/フォロー/自動) solo las para, arranca o edita el master: `PushController::followList` le da `canEdit` solo a él, y en el legacy nadie más veía los botones. Pero el servidor no lo comprueba. Con sesión de un empleado no master de la tienda 1:<br>• `POST /system/category3/push/ajaxChangeStatus.php` con `cd=<regla del master>&st=解除` anula la regla (`disp_flg = 9`). `停止` la para.<br>• `POST ajaxSavePush.php` con `cd=<regla>` reescribe título, mensaje y **puntos** (`post_point`) de un push que va a todos los socios (`tb_shop_cd = -1`).<br>Pruebas #1 (dos). **Propuesta:** `abort_unless($staff->isMaster())`, o al menos que la regla sea de su tienda, en `status`, en `save` con `cd` y en el formulario con `cd`.<br>**Arreglado (S4, 2026-11-30):** `status` y `save` con `cd` dan 403 si no es master; el formulario `push_new?type_flg=…&cd=` vuelve a la lista. Pruebas en `Promotions/PushReportsTest` («revisión cruzada #1»). |
| 2 | `app/Http/Controllers/Admin/Promotions/PushPastController.php:85-89` (`show` → `mail()` `:154`) — **S4** | IDOR | medio | `GET /admin/promocion/push/push_past_shousai?pushcd=<mailmagcd>&data_type=mailmaga` abre cualquier `mailmag_master`: título, cuerpo y, con `PushReport::detail`, los socios que lo recibieron y lo abrieron (nombre, tienda, edad, oficio). No pasa por `StaffContext::canSeeMail()`, el control que S3 añadió a 過去配信 (su fila 3): es un camino lateral que lo salta. Prueba #2 (un envío de la tienda 2 abierto por la tienda 1 → 200). **Propuesta:** con `data_type=mailmaga`, el mismo `canSeeMail()` y 404.<br>**Arreglado (S4, 2026-11-30):** con `data_type=mailmaga`, `StaffContext::canSeeMail()` o 404. Prueba en `Promotions/PushReportsTest` («revisión cruzada #2»). |
| 3 | `app/Http/Controllers/Admin/Promotions/StampRuleController.php:35` (表示 masivo), `:71` (abrir), `:112` (borrar), `:178` (`tb_shop_cd` del POST) — **S2** | IDOR entre tiendas | medio | `stamp_rules_list.php` del legacy limita a quien no es master a `tb_shop_cd IN (-1, <su tienda>)`, y Laravel también lo hace en la lista. Pero la edición (`stamp_rules_update` con `cd`), el borrado (`stamp_rules_delete` con `cd`) y 表示情報を更新 (`update_cd[]`) aceptan reglas de **otra tienda**, y el alta o edición acepta cualquier `tb_shop_cd`. Prueba #3: la tienda 1 cambia `stamp_count` y luego borra la regla de la tienda 2. **Propuesta:** como S3 en `PointRuleController` (su fila 6): solo las de su lista, y la tienda guardada, la suya. **Arreglado por S2 (2026-11-30):** `StampRuleController::ownRules()` en lista, 表示更新, edición y borrado; el no master guarda siempre en su tienda. Prueba en `tests/Feature/Promotions/StampSeguridadTest.php`. |
| 4 | `app/Http/Controllers/Admin/Promotions/StampConfigController.php:76` (`update`), `:126` (`kankaku` de cualquier tienda), `:153` (`updateRates`) — **S2** | Permisos | medio | La vista solo enseña al master el bloque de máximo/bonus (`stamp_config.blade.php:185`) y todos los ajustes de `admin_master` (`:298`): caducidad, horas, aviso, 来店時のスタンプ y 還元 por tienda. `update()` aplica cualquier `act` sin mirar quién es. Quien no es master puede, por POST:<br>• cambiar el 還元 de **todas** las tiendas (`act=change_stamp_settings`);<br>• el 間隔 de otra tienda (`kankaku[2]`);<br>• activar la caducidad, que **renueva el `stamp_yukoukigen` de todos los socios** (`act=change_stamp_shikkou_sousa`).<br>Prueba #4. **Propuesta:** solo master para todo salvo el 間隔 de su tienda. **Arreglado por S2 (2026-11-30):** el no master solo aplica `act=up`, y el 間隔 solo de su tienda (`StaffContext::shops()`). Prueba en `StampSeguridadTest.php`. |
| 5 | `app/Http/Controllers/Admin/Promotions/StampConfigController.php:132-136` (`updateBehaviour`) — **S2** | Integridad (fallo heredado) | medio | Quien no es master guarda el 間隔 de su tienda con el formulario normal. El formulario no lleva `stamp_max`, `touroku_bonus` ni `mypage_stamp_hyouji_flg` (están en el bloque `@if ($isMaster)`), pero el servidor los escribe igual: `(int) null = 0`. Resultado: la マイページ muestra **0 sellos** a todos los socios, el bonus de registro queda en 0 y la visualización vuelve a 店舗別表示. El legacy hace lo mismo (`stamp_config_register.php:34`). Prueba #5. **Propuesta:** escribirlos solo si es master (y llegan); anotarlo en `para-japon.md` §1 como fallo del legacy corregido. **Arreglado por S2 (2026-11-30):** máximo, bonus y 表示 solo los escribe el master, y solo si llegan; anotado en `para-japon.md` §1. Prueba en `StampSeguridadTest.php`. |
| 6 | `app/Http/Controllers/Admin/Promotions/StampOshiraseController.php:31` (`ajax`), `:66` (`store`) — **S2** | IDOR entre tiendas | bajo | En el legacy (`make_shop_options`), quien no es master solo tiene su tienda en el selector. Laravel lee y guarda la クーポンお知らせ de cualquier `tb_shop_cd` del POST, también la de otra tienda. Prueba #6. **Propuesta:** `tb_shop_cd` dentro de `StaffContext::shops()`. **Arreglado por S2 (2026-11-30):** `StampOshiraseController::allowedShop()` en `ajax` y `store`. Prueba en `StampSeguridadTest.php`. |
| 7 | `PushPastController.php:85` (`push`), `PushHistoryController.php:60` (detalle y CSV con nombre y teléfono), `PushReport::past/history` — **S4** | Exposición de datos entre tiendas | bajo | Las listas, detalles y CSV de プッシュ (no los de mailmaga, que son el #2) no filtran por tienda: cualquier empleado ve los push y los socios de todas las tiendas. **Paridad:** el legacy (`category3/push/*.php`) no filtra en ninguna. **Documentado.** Si Japón quiere limitarlo, el mismo criterio que メール.<br>**S4:** conforme; se mantiene por paridad. |
| 8 | `routes/modulos/promocion.php:231-253` (スタンプ) y `:267-276` (プッシュ) — **S2/S4** | Permisos por pantalla | bajo | El menú pide `kengen.1010.1/2/4` para スタンプデザイン, 仕様 y お知らせ, pero las rutas no tienen `can:`: quien conoce la URL entra sin el permiso. **Paridad:** el legacy tampoco lo comprobaba (fila 2 de S3). **Documentado.**<br>**S4 (プッシュ):** conforme. El menú de プッシュ del legacy no pide permiso (`left_navi3` no consulta `myKengen` en ese bloque), así que no hay permiso que trasladar. |
| 9 | `app/Services/Promotions/QrPrintPdf.php:39` (`QrBaseController::print`) | SSRF / lectura de archivos | — | **Falso positivo.** Las URL de `qr_code[]` no se piden: `QrImage::queryFromUrl` saca la query y el QR se genera en local (`var:qrN`); el nombre va con `e()`. |
| 10 | `routes/publico/promocion.php` (`qr_img.php`, público) | DoS | — | **Falso positivo.** `s` (tamaño de módulo) no tiene tope en `optionsFromQuery`, pero `QrImage::MAX_SIZE = 1480` px corta la imagen antes de crearla. |
| 11 | `app/Services/Promotions/PushImageStore.php` (`promote`) | Path traversal | — | **Falso positivo.** No aplica `basename()`, pero `TempUploads::path()` (S1) solo acepta `^[A-Za-z0-9_-]+\.(jpg|gif)$` y exige que el temporal exista. |
| 12 | `QrBaseController::download` | Descarga arbitraria | — | **Falso positivo.** El legacy servía cualquier `file_path`; aquí el QR se genera al vuelo y el nombre se limpia (`HeaderUtils::makeDisposition`). |
| 13 | `PushReport.php:123` (`orderByRaw`), `PushMemberSearch`, `VisitStatsService`, `PushReport::audienceCount` | SQL | — | **Falso positivo.** El orden sale de un `match` fijo (`SORTS`); los LIKE, con bindings; el `wherestr` lo arma el servidor (como el `振分配信` de S3, su fila 9). |
| 14 | vistas `stamp/*`, `push/*`, `visit/*`, `anketo/*` | XSS | — | **Falso positivo.** Los `{!! !!}` pintan HTML generado por el código (selectores con `e()`, cuerpos de push con `e()`, títulos fijos). Los textos de アンケート se guardan en crudo pero se pintan con `{{ }}`. `MailAjaxController::templateBody` devuelve el HTML de デコメール tal cual, por diseño (fila 13 de S3). |
| 15 | `AnketoItemService::save/updateFlags`, `AnketoSurveyService::save`, `PushRegistrar::save($request->all())`, `StampRuleController::register` | Asignación masiva | — | **Falso positivo.** Todos arman las columnas una a una; `$request->all()` solo se lee campo a campo. |
| 16 | `Anketo*Controller` | IDOR entre tiendas | — | **Sin riesgo nuevo.** La アンケート del legacy no filtra por tienda en ninguna pantalla (`category3/anketo/*.php`): paridad. |
| 17 | `PointGrantController` (一括付与 CSV), `VisitStatsController::shop` y `VisitCsvController::shops` (todas las tiendas) | Permisos | — | **Paridad.** El legacy hace lo mismo (`csv_grant_points.php`, `store_visit_list.php`, `storecsv_download.php` sin `rank`). La subida del CSV solo se lee (no se guarda) y valida el tamaño. |

## Para S0

- **S4:** #1 (alto), #2, #7 y #8. **Hecho (2026-11-30):** #1 y #2 arreglados con prueba; #7 y #8 conformes por paridad.
- **S2:** #3, #4, #5 y #6 (arreglados, 2026-11-30) y #8 (documentado, paridad).
- **S3:** nada nuevo en su código.
- El #5 es un fallo funcional heredado: un uso normal de quien no es master borra un ajuste global. Conviene arreglarlo aunque no sea de seguridad.
