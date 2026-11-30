# Verificación con datos aleatorios: 顧客管理, 売上, 販売管理 y 予約管理 (S2)

Fase de pruebas con datos aleatorios, tarea C ([fase-pruebas-aleatorias.md](../planificacion/fase-pruebas-aleatorias.md)). Hecho el 2026-11-30 sobre `laravel13` 8f6d5e9 con los commits de S2 635ae9e, 616edd2 y el de este informe.

## Cómo se probó

**Datos (tarea A).** `database/seeders/Aleatorio/ClientesAleatorioSeeder.php`. Lo llama `AleatorioSeeder` (S1) y toma su semilla con `AleatorioSeeder::ensureSeed()`.

- **Socios.** Por defecto 400 por ejecución, 個人 y 法人, en todas las tiendas activas. Cada caso límite sale al menos una vez:
  - estados: baja (`disp_flg 9`), 仮登録 (`touroku_kubun` 0 y 1), メルマガ 0, 1 y 9 con errores de envío, 有料会員;
  - textos: al largo máximo (255, y 1000 en 備考), kana de medio ancho, kanji fuera de JIS (𠮷, 髙, 﨑, 邉, 齋, 濵), emoji y ①㈱～ en 備考;
  - campos vacíos, con 生年月日 `//`;
  - fechas: 29/02, 31/12 y 01/01;
  - 指名 a un empleado de baja.
- **Historial de cada socio.**
  - Visitas de los últimos 3 años, incluidos 29/02/2024, fines de mes, 31/12 y 01/01.
  - Su venta, con el formato de `SaleService::store`, con 手動割引 y algunas en 0 円.
  - ポイント y スタンプ con sus saldos.
  - カルテ (algunas borradas, comentarios de 2000 caracteres), マイアルバム (algunas con imagen), 追加情報 y 経費 (con importes 0 y borrados).
- **商品.** Visibles, ocultos y borrados, con y sin canje de puntos, nombre de 100 caracteres.
- **Reservas `tb_yoyaku`.**
  - Franjas de -90 a +60 días, incluidos hoy, 31/12 y 01/01, en los 4 estados de franja, con y sin descanso.
  - Los 4 orígenes (管理, Web 100, Web フリー 101, クイック 201), socios y no socios, canceladas, 2 personas y una ダブルブッキング por tienda.
  - Nombres de 50 caracteres y kana de medio ancho.
- **Reservas simples `tb_reserve`.** En los 3 estados y con 来店.
- **Si la tienda no lo tiene, el seeder lo crea:** 設備, 予約項目, 各店舗設定 (con 店舗キャパ), los 施術 de los empleados con franja, 施術カテゴリー y メニュー管理.
- **Se puede repetir.** Cada ejecución añade filas: los cd salen de `hatuban` o de `createHatsuban` y no se repiten. Los inserts se trocean por parámetros.

**Recorrido (tarea B).** `tests/Feature/Recorrido/ClientesRecorridoTest.php`, 13 pruebas. Cada una siembra con `seedNucleoAleatorio()` (S1) y `ClientesAleatorioSeeder` con una semilla al azar, que imprime; `CRM_SEED` la repite. Se pasó muchas veces, más de 40 semillas en total.

| Prueba | Qué comprueba |
|---|---|
| Seeder | Salen todos los casos límite. Una segunda ejecución añade sin repetir ningún `cd`. Con 400 socios encima de `ClientesDemoSeeder` (el caso de :8081) no falla |
| GET ×3 roles | Las 225 rutas GET del grupo, sin datos y con datos reales en la consulta (`cd`, fecha, empleado, `page=2`), como master, 店長 de 梅田店 y `qa_partial` (solo 閲覧). Criterios: ningún 500, ningún error en el log, ningún streaming que reviente, nadie echado al login, y 403 exactamente donde el permiso lo pide (middleware `can:` y los permisos que comprueba el controlador) |
| ficha | Cada caso límite con las 14 pestañas, la edición, el popup y `customer_detail.php`; el nombre sale escapado y la ficha del 法人 enseña sus datos de empresa. Borrar y recuperar |
| POST | Datos aleatorios válidos e inválidos en: alta de socio (𠮷, kana de medio ancho, 255 caracteres, 29/02), カルテ, 売上データ作成 (el total sale del menú), 予約 del 予約表 y 予約管理 simple |
| POST vacío/aleatorio | Todas las rutas POST, PUT y DELETE del grupo, con cuerpo vacío y con campos aleatorios (textos de 300 caracteres, HTML, emoji, números negativos o enormes): ningún 500 ni error en el log |
| r/ y reserve/ | Mismo contrato JSON (claves de `ajax_getChoiceData` y `ajax_getScheduleData`). Alta válida (`entry_type` 100) e inválida. Socio por token (`md5(cd:touroku_date)`) y `check.php` |
| CSVインポート | Filas aleatorias válidas e inválidas: se importan exactamente las válidas, con los mensajes del legacy (「N件 追加しました。」, 「名前を入力してください。」) y la kana pasada a ancho completo |
| 日報 / スタッフ別集計 | 売上, 純利益 y 粗利益 del 日報 de una tienda y el total de un empleado, recalculados en la prueba con la fórmula de `ajax_report.php` y `ajax_staffTotal.php` sobre las filas sembradas |
| CSV SJIS | El CSV de clientes declara `Shift_JIS`, el contenido es SJIS-win válido y lleva las columnas de `tb_koumoku`. Incluye la dirección de 255 caracteres, la kana de medio ancho tal cual y el socio con kanji fuera de SJIS |
| menú | Cada entrada del menú lateral de 顧客管理 y 販売管理, las de 予約管理 de category3 y los enlaces de navegación del 予約表 abren una pantalla (ni 404, ni 403, ni 500). Las entradas que su `can` oculta no cuentan |

Además, las pruebas del grupo (`tests/Feature/Customers`, `Sales` y `Reservations`) siguen en verde: 315.

## Qué salió

- **Fallaba el propio seeder sobre :8081** (S0): «number of parameters must be between 0 and 65535». Arreglado en 616edd2: cada insert se trocea por la unión de columnas.
- **El 店舗キャパ vacío deja la reserva web sin huecos.** Es el comportamiento del legacy (`r/class/Timetable.php`), así que no es un fallo. `ReservasDemoSeeder` creaba 各店舗設定 con `setsubi_capacity` NULL, y por eso en la demo `r/` no ofrecía ninguna hora. Ahora pone 5 y el aleatorio entre 1 y 5. Anotado en `para-japon.md` §5.
- **El 予約 del 予約表 y el registro del 予約管理 simple no validan nombre ni teléfono en el servidor**, igual que el legacy. Anotado en `para-japon.md` §5.
- **Ningún 500 ni error de log en las rutas GET**, en ninguno de los 3 roles y con ninguna semilla. Lo mismo en los POST: ver «Recorrido POST» abajo.
- **Ninguna diferencia en los cálculos comparados** (日報, スタッフ別集計, total de la venta) ni en el CSV.

**Recorrido POST (fallos encontrados y arreglados):**

- **Borrar o editar un producto con un `cd` que no cabe en `integer` daba 500.** Pasaba en `ajax_list_delete.php`, `admin.ventas.products.delete` y `edit.php?cd=`: PostgreSQL respondía «value out of range for type integer», porque `sales_items.cd` es `integer` y el resto de `cd` del CRM son `bigint`. Ahora responde como un `cd` que no existe: `{"status":"error"}` o 404. Va con `SalesItem::findByCd` y su prueba en `ProductTest`.
- **`reserve_new_register.php` con un correo mal formado intentaba enviar y dejaba un error en el log.** Pasaba al llamar al registro final del 予約管理 simple sin pasar por el 確認. Ahora no se envía, como el `mb_send_mail` del legacy, que fallaba en silencio. La reserva se guarda igual. La dirección se comprueba con la misma regla que Symfony Mailer (`SimpleReservationMailer`), y hay prueba en `SimpleReservationTest`.
- **Prueba «r/ y reserve/» intermitente (S0, en CRMSystem/; semilla 100303551).** El fallo estaba en el seeder, no en `r/`.
  - Una tienda aleatoria de S1 sin personal propio recibía al master como personal (respaldo de `staffByShop`).
  - El seeder le abría franjas y le daba los 施術 de los menús de esa tienda.
  - `r/` ignora, con razón, los 施術 de menús de otra tienda (`tb_shop_cd IN (tienda, -1)`, como `getStaffMenu` del legacy), así que no salía ningún hueco.
  - Arreglo: en el seeder, las franjas y los 施術 son solo para el personal de la propia tienda. En la prueba, el 施術 se elige con la misma condición que `r/` y con `mt_rand` (antes `random()` de PostgreSQL, que `CRM_SEED` no repetía), en un día fuera del rango sembrado, y los asserts llevan el contexto.
  - Prueba de regresión con la semilla fija.
- **Teléfonos del socio con guiones en los seeders (aviso de S5: el CTI daba NO_DATA).**
  - El alta y la edición de Laravel ya quitaban `-`, `ー`, `*` y `/` como `replace_tel` del legacy (`CustomerFormService`). Ahora la prueba de edición también lo comprueba.
  - La CSVインポート vacía, como el legacy, un teléfono que no sea solo cifras.
  - Lo que estaba mal eran `SociosDemoSeeder`, `ClientesAleatorioSeeder` y `VolumenSeeder`: guardaban `090-0000-xxxx`. Ahora guardan sin guiones, y la prueba del seeder lo comprueba.
  - Los teléfonos de las reservas (`tb_yoyaku`, `tb_reserve`) siguen como se escriben, igual que el legacy.
- **メニュー管理 / 割引管理 con un importe fuera de `integer` daba 500 (recorrido POST, semilla 479887579).** Afectaba a `tb_karute_menu.kingaku` y `tb_karute_waribiki.value`.
  - Ahora se valida el rango y se vuelve a la pantalla sin grabar, que es el resultado del legacy: su UPDATE fallaba, la transacción se deshacía y no había aviso.
  - Lo que no es número sigue contando como 0.
  - 経費 y 売上 graban en `float_data` (doble precisión) y no desbordan.
  - Pruebas en `KaruteMenuTest` y regresión con la semilla en el recorrido.
- **`model1_select.php` sin `f` tardaba 30 s en las pruebas.** No es un fallo de la aplicación: con `APP_DEBUG` encendido, Laravel tarda en pintar la página de error de un 400 de depuración. Sin depuración, como en producción, responde en 0,2 s. El recorrido POST corre con `app.debug = false`.


## 1. Tabla de verificación

Una fila por cada fila «hecho» de la tabla de paridad ([clientes-ventas-reservas.md](../diseno/clientes-ventas-reservas.md) §1), 150 en total. La columna «Prueba» usa los nombres de la tabla de arriba.
#### Inicio

| Archivo legacy | Función (ja) | Ruta Laravel | Resultado | Prueba |
|---|---|---|---|---|
| `index.php` | 顧客管理トップ | `admin.clientes.home` | verificado (servicio o tarea programada) | su prueba Pest del módulo |

#### `customer/` — listas, búsqueda y configuración

| Archivo legacy | Función (ja) | Ruta Laravel | Resultado | Prueba |
|---|---|---|---|---|
| `customer_list.php` | 顧客一覧・検索 | `admin.clientes.index`, `.search` | verificado | GET ×3 roles |
| `customer_search.php` | 来店処理 | `admin.clientes.visits`, `.visits.store` | verificado | GET ×3 roles |
| `form_config.php`, `form_config_register.php` | 表示・検索・CSV項目設定 | `admin.clientes.field-settings`, `.field-settings.update` | verificado | GET ×3 roles |
| `search_cate_list.php` | 顧客追加情報設定 | `admin.clientes.custom-categories` (+`.sort`, `.flags`) | verificado | GET ×3 roles |
| `search_cate_new.php`, `_new_check.php`, `_new_up.php` | 顧客追加情報 (categoría) | `.custom-categories.create/.store` (+`.check` JSON) | verificado | GET ×3 roles |
| `search_cate_update.php`, `_update_up.php` | 〃 | `.custom-categories.edit/.update` | verificado | POST vacío/aleatorio, su prueba Pest del módulo |
| `search_cate_delete_up.php` | 〃 | `.custom-categories.destroy` | verificado | POST vacío/aleatorio, su prueba Pest del módulo |
| `search_form_list.php` | 顧客追加情報 (campos) | `admin.clientes.custom-fields` | verificado | GET ×3 roles |
| `search_form_new.php`, `_new_check.php`, `_new_up.php` | 〃 | `.custom-fields.create/.store` (+`.check`) | verificado | GET ×3 roles |
| `search_form_update.php`, `_update_up.php` | 〃 | `.custom-fields.edit/.update` | verificado | POST vacío/aleatorio, su prueba Pest del módulo |
| `search_form_delete_up.php` | 〃 | `.custom-fields.destroy` | verificado | POST vacío/aleatorio, su prueba Pest del módulo |
| `customer_group_category_new.php`, `_frm.php`, `_register.php` | 顧客グループ設定 | `admin.clientes.groups` (+`.store/.update/.sort/.destroy`) | verificado | GET ×3 roles |
| `customer_level_category_new.php`, `_frm.php`, `_register.php` | 顧客レベル | `admin.clientes.levels` (sin entrada de menú, como el legacy) | verificado | GET ×3 roles |
| `raiten_douki.php`, `_frm.php`, `_register.php` | 初回来店動機項目設定 | `admin.clientes.visit-motives` (+`.store/.update/.sort/.destroy`) | verificado | GET ×3 roles |
| `point_setting.php`, `_frm.php`, `_register.php` | ポイント管理 | `admin.clientes.point-settings` (+`.store/.update/.destroy/.sort`); legacy `point_setting.php` GET/POST (`act`) | verificado | GET ×3 roles |
| `ajax_apliFileUpload.php` | (imágenes 『ポイントについて』) | legacy `system/category1/customer/ajax_apliFileUpload.php` y `.../uploads/temp/{file}` | verificado | POST vacío/aleatorio, su prueba Pest del módulo |
| `point_history.php` | ポイント利用一覧 | `admin.clientes.point-history`, `.point-history.csv` | verificado | GET ×3 roles |
| `csv_import.php` | CSVインポート | `admin.clientes.import`, `.import.store` | verificado | GET ×3 roles, CSVインポート |
| `csv_export.php`, `csv_from_js.php`, `user_csv.php` | CSV de clientes | `admin.clientes.export` | verificado | GET ×3 roles, CSV SJIS |
| `csv_download.php` (+carpeta), `csv_download_ex02.php` (+), `csv_download_template.php` (+) | CSV (Flash) | `admin.clientes.export?format=` (`standard`, `ex02`, `template`) | verificado | GET ×3 roles, CSV SJIS |
| `customer_sumup_list.php`, `customer_sumup_list2.php` | 顧客情報集計 | `admin.clientes.statistics` | verificado | GET ×3 roles |
| `customer_card_delete.php` | UID関連付け解除 | `admin.clientes.felica.destroy` | verificado | POST vacío/aleatorio, su prueba Pest del módulo |
| `karute_customer_search.php` | 顧客一覧・検索 (selector) | `admin.clientes.lookup` | verificado | GET ×3 roles |
| `ajax_category.php`, `ajax_staff.php`, `zip.php` | (utilidades) | `admin.clientes.options.categories/.staff`, `admin.clientes.zip` | verificado | GET ×3 roles |

#### `inc/` — ficha, alta, edición, pestañas, visitas, puntos y sellos

| Archivo legacy | Función (ja) | Ruta Laravel | Resultado | Prueba |
|---|---|---|---|---|
| `customer_new.php` | 顧客新規登録 | `admin.clientes.create`, `.edit` | verificado | GET ×3 roles, POST |
| `customer_new_confirm.php` | 顧客登録情報 (確認) | `admin.clientes.confirm` (POST) | verificado | POST |
| `customer_new_register.php` | 顧客登録情報 | `.store`, `.update` | verificado | POST |
| `customer_detail.php` | 顧客登録情報 | `admin.clientes.show` (`?tab=N`) | verificado | GET ×3 roles, ficha |
| `customer_recover_confirm.php` | 顧客登録情報 (復元) | `admin.clientes.restore` | verificado | ficha |
| `customer_delete_register.php` | 顧客登録情報 (削除) | `admin.clientes.destroy` | verificado | ficha |
| `customer_card_delete.php` | UID関連付け解除 | `admin.clientes.felica.destroy` | verificado | POST vacío/aleatorio, su prueba Pest del módulo |
| `add_record_new.php`, `add_record_confirm.php`, `add_record_register.php` | 顧客登録情報 (追加情報) | `admin.clientes.custom-records.create/.confirm/.store` | verificado | POST vacío/aleatorio, su prueba Pest del módulo |
| `del_record.php` | 顧客登録情報 | `.custom-records.destroy` | verificado | GET ×3 roles |
| `kanren_record_new.php`, `kanren_record_register.php`, `kanren_del_record.php` | 来店履歴の追加・修正 | `admin.clientes.visit-records.create/.store/.destroy` | verificado | GET ×3 roles |
| `raiten_register.php`, `raiten_function.php` | (registrar visita) | `admin.clientes.visits.store` | verificado | GET ×3 roles |
| `point_register.php`, `ajax_point_register.php` | (ポイント) | `admin.clientes.points.store` | verificado | GET ×3 roles |
| `stamp_register.php`, `stamp_use_register.php` | (スタンプ) | `admin.clientes.stamps.store/.use` | verificado | GET ×3 roles |
| `karute_frm.php`, `karute_new.php`, `karute_register.php`, `karute_update.php` | カルテ | `admin.clientes.kartes.create/.store/.edit/.update` | verificado | GET ×3 roles, POST |
| `photoalbum_new.php`, `_frm.php`, `_register.php`, `_update.php`, `_delete.php` | マイアルバム | `admin.clientes.photos.*` | verificado | GET ×3 roles |
| `ajax_picupload.php` | (subida de foto) | `admin.clientes.photos.upload` | verificado | GET ×3 roles |
| `ajax_changePaidMemberFlg.php` | (有料会員) | `admin.clientes.paid-member.update` | verificado | POST vacío/aleatorio, su prueba Pest del módulo |
| `ajax_search_kaiin.php`, `ajax_category.php`, `ajax_raiten_list.php`, `ajax_raiten_time_select.php`, `ajax_shop_point_config.php`, `ajax_shop_stamp_config.php` | (utilidades) | `admin.clientes.lookup`, `admin.clientes.options.*` | verificado | GET ×3 roles |
| `detail_tab.php` | 顧客情報 | `.show?tab=1` | verificado | ficha |
| `detail_tab2.php` | 個人情報/法人情報 | `.show?tab=2` | verificado | ficha |
| `detail_tab3.php` | 販促用情報 | `.show?tab=3` | verificado | ficha |
| `detail_tab4.php` | 来店履歴 | `.show?tab=4` | verificado | ficha |
| `detail_tab5.php` | カルテ | `.show?tab=5` | verificado | ficha |
| `detail_tab6.php` | マイクーポン | `.show?tab=6` | verificado | ficha |
| `detail_tab7.php` | マイアルバム | `.show?tab=7` | verificado | ficha |
| `detail_tab8.php` | ポイント | `.show?tab=8` | verificado | ficha |
| `detail_tab9.php` | 関連情報 | `.show?tab=9` | verificado | ficha |
| `detail_tab10.php` | スタンプ | `.show?tab=10` | verificado | ficha |
| `detail_tab11.php` | 購買履歴 | `.show?tab=11` | verificado | ficha |
| `detail_tab12.php` | 予約状況 | `.show?tab=12` | verificado | ficha |
| `detail_tab13.php` | 紹介実績 | `.show?tab=13` | verificado | ficha |
| `detail_tab14.php` | 有料会員状況 | `.show?tab=14` | verificado | ficha |
| `detail_tabcustom.php` | (categoría adicional) | `.show?tab=custom-{cd}` | verificado | ficha |

#### `biyou/` — ficha 美容 (sin enlace en el menú; tiene pantalla porque el legacy la tenía)

| Archivo legacy | Función (ja) | Ruta Laravel | Resultado | Prueba |
|---|---|---|---|---|
| `sejutsu_cate.php` | 予約カテゴリー管理 | `admin.clientes.service-categories.index` | verificado | GET ×3 roles |
| `sejutsu_cate_register.php` | 施術カテゴリー登録 | `.service-categories.store/.update` | verificado | POST vacío/aleatorio, su prueba Pest del módulo |
| `sejutsu_cate_delete.php` | 施術カテゴリー削除 | `.service-categories.destroy` | verificado | POST vacío/aleatorio, su prueba Pest del módulo |
| `karute_detail.php` | カルテ詳細 | `admin.clientes.kartes.show` | verificado | GET ×3 roles, POST |

#### `config/` — configuración inicial

| Archivo legacy | Función (ja) | Ruta Laravel | Resultado | Prueba |
|---|---|---|---|---|
| `felica_mode.php` | カードリーダーモード設定 | `admin.clientes.reader-mode` (+`.update`) | verificado | GET ×3 roles |
| `card_new.php` | カード管理 | `admin.clientes.cards` (+`.select/.store/.mode`) | verificado | GET ×3 roles |
| `mail_comment.php`, `mail_comment_register.php` | (コメント設定) | `admin.clientes.mail-comment` (+`.update`) | verificado | GET ×3 roles |
| `schoolyear_config.php`, `schoolyear_register.php`, `schoolyear_delete.php` | 学年設定 | `admin.clientes.school-years.*` | verificado | GET ×3 roles |
| `schoolclass_config.php`, `schoolclass_register.php`, `schoolclass_delete.php` | クラス設定 | `admin.clientes.school-classes.*` | verificado | GET ×3 roles |

#### `entrance/` — entrada y salida

| Archivo legacy | Función (ja) | Ruta Laravel | Resultado | Prueba |
|---|---|---|---|---|
| `working_calendar.php` | 入退室一覧 (calendario) | `admin.clientes.entries.calendar` | verificado | GET ×3 roles |
| `work_list.php` | 入退室一覧 | `admin.clientes.entries.index?dd=` (+`.update`) | verificado | GET ×3 roles |

#### `rank/` — rangos (modelos de S3, pantallas de S2)

| Archivo legacy | Función (ja) | Ruta Laravel | Resultado | Prueba |
|---|---|---|---|---|
| `customer_rank_list.php` | 顧客ランク設定 | `admin.clientes.ranks` (+`.status`) | verificado | GET ×3 roles |
| `kingaku_rank_new.php`, `kingaku_rank_update.php` | 顧客ランク設定 (金額) | `.ranks.create/.store/.edit/.update/.destroy/.sort?type=kingaku` | verificado | POST vacío/aleatorio, su prueba Pest del módulo |
| `raiten_rank_new.php`, `raiten_rank_update.php` | 顧客ランク設定 (来店) | ídem `?type=raiten` | verificado | POST vacío/aleatorio, su prueba Pest del módulo |
| `customer_rank_frm.php`, `customer_rank_frm_register.php` | (formulario de rango) | (ídem) | verificado | POST vacío/aleatorio, su prueba Pest del módulo |
| `ajax_customer_rank_list.php` | (lista AJAX) | `admin.clientes.ranks.list` | verificado | POST vacío/aleatorio, su prueba Pest del módulo |
| `customer_rank_schedule.php`, `_register.php` | 顧客ランク振り分け設定 | `admin.clientes.rank-schedules` | verificado | GET ×3 roles |
| `setCustomerKingakuRank.php` | (tarea) | — | no se pudo probar con datos aleatorios (el núcleo aleatorio no siembra maestras de rango ni su programación; la fórmula la cubre su prueba Pest) | su prueba Pest del módulo |
| `setCustomerRaitenRank.php` | (tarea) | — | no se pudo probar con datos aleatorios (el núcleo aleatorio no siembra maestras de rango ni su programación; la fórmula la cubre su prueba Pest) | su prueba Pest del módulo |

#### `shukei/` — agregaciones

| Archivo legacy | Función (ja) | Ruta Laravel | Resultado | Prueba |
|---|---|---|---|---|
| `shukei_list.php` | 集計ツール | `admin.clientes.reports.index` | verificado | GET ×3 roles |
| `model1.php`, `model1_search.php`, `model1_select.php` | モデル集計 1 | `admin.clientes.reports.model1` (+`.select`) | verificado | GET ×3 roles |
| `model2.php`, `model2_search.php` | モデル集計 2 | `admin.clientes.reports.model2` | verificado | GET ×3 roles |
| `point1.php`, `point1_search.php` | 【会計金額】集計 | `admin.clientes.reports.point1` | verificado | GET ×3 roles |
| `point2.php`, `point2_search.php` | 【ポイント】集計 | `admin.clientes.reports.point2` | verificado | GET ×3 roles |
| `stamp1.php`, `stamp1_search.php` | 【会計金額】集計 (スタンプ) | `admin.clientes.reports.stamp1` | verificado | GET ×3 roles |
| `customerDataOutPut.php` | csv出力管理画面 | `admin.clientes.reports.visit-csv` (+`.download`) | verificado | GET ×3 roles |

#### Ventas internas — `category1/karute_menu/` (módulo `ventas`)

| Archivo legacy | Función (ja) | Ruta Laravel | Resultado | Prueba |
|---|---|---|---|---|
| `karute_new.php` | 売上データ作成 | `admin.ventas.sales.create` | verificado | GET ×3 roles, POST |
| `karute_new_frm.php` | 売上データ作成 (formulario) | `admin.ventas.sales.form` | verificado | GET ×3 roles, POST |
| `karute_new_register.php` | 売上データ作成 | `admin.ventas.sales.store` | verificado | POST |
| `karute_delete_list.php` | 売上追加・修正・削除 | `admin.ventas.sales.index` | verificado | GET ×3 roles |
| `karute_delete_register.php` | 売上追加・修正・削除 | `admin.ventas.sales.destroy` | verificado | POST vacío/aleatorio, su prueba Pest del módulo |
| `karute_menu.php`, `karute_menu_register.php` | メニュー管理 | `admin.ventas.menus.*` | verificado | GET ×3 roles |
| `karute_waribiki.php`, `karute_waribiki_register.php` | 割引管理 | `admin.ventas.discounts.*` | verificado | GET ×3 roles |
| `keihi.php`, `keihi_register.php`, `keihi_delete.php` | 経費管理 | `admin.ventas.expenses.*` | verificado | GET ×3 roles |
| `staff_total.php`, `ajax_staffTotal.php` | スタッフ別集計 | `admin.ventas.reports.staff` (+`.data`) | verificado | GET ×3 roles, 日報 |
| `report.php`, `ajax_report.php` | 日報・週報・月報 | `admin.ventas.reports.period` (+`.data`) | verificado | GET ×3 roles, 日報 |
| `ajax_karute_menu_list.php`, `ajax_karute_waribiki_list.php`, `ajax_search_kaiin.php`, `ajax_staff.php` | (utilidades) | `admin.ventas.options.*`, `admin.clientes.lookup` | verificado | GET ×3 roles |

#### 1.2 販売管理 — `category2/` (módulo `ventas`)

| Archivo legacy | Función (ja) | Ruta Laravel | Resultado | Prueba |
|---|---|---|---|---|
| `index.php` | 販売管理トップ | `admin.ventas.home` | verificado | GET ×3 roles |
| `item/list.php` | 商品管理 (商品検索・一覧) | `admin.ventas.products.index` | verificado | GET ×3 roles |
| `item/edit.php` | 商品新規登録 / 編集 | `.products.create/.store/.edit/.update` | verificado | GET ×3 roles |
| `item/ajax_edit.php` | (validación) | `admin.ventas.products.validate` (JSON) | verificado | GET ×3 roles |
| `item/ajax_list_delete.php` | (borrado) | `.products.destroy` | fallaba → arreglado (`cd` fuera de `integer`; commit de esta entrega) | POST vacío/aleatorio, su prueba Pest del módulo |

#### 1.3 予約管理 — `category9/yoyaku/` (módulo `reservas`)

| Archivo legacy | Función (ja) | Ruta Laravel | Resultado | Prueba |
|---|---|---|---|---|
| `time_table.php` | 予約表 | `admin.reservas.timetable` (parámetros del legacy: `d`, `ichiran=1` o `2` + `date`, `isCti`…) | verificado | GET ×3 roles, ficha |
| `time_table_staff.php` | スタッフ別予約表 | `admin.reservas.timetable.staff` | verificado | GET ×3 roles, ficha |
| `ajax_time_table.php` | — | `admin.reservas.timetable.data` | verificado | GET ×3 roles, ficha |
| `ajax_move_objs.php` | — | `admin.reservas.move` | verificado | POST vacío/aleatorio, su prueba Pest del módulo |
| `ajax_uketsuke_status.php` | — | `admin.reservas.slots.status` | verificado | GET ×3 roles |
| `ajax_loadNewYoyakuList.php`, `ajax_loadNewRaitenList.php` | — | `admin.reservas.timetable.recent`, `admin.reservas.timetable.visits` | verificado | GET ×3 roles, ficha |
| `ajax_getYoyakuDatetimeForm.php` | — | `admin.reservas.datetime-form` | verificado | GET ×3 roles |
| `yoyaku.php` | 予約 | `admin.reservas.create` | verificado | GET ×3 roles, POST |
| `yoyaku_calendar.php` | 時間選択 | `admin.reservas.calendar-select` | verificado | GET ×3 roles |
| `yoyaku_customer_select.php` | 顧客情報入力 | `admin.reservas.customer-select` | verificado | GET ×3 roles |
| `yoyaku_register.php` | (registro de reserva) | `admin.reservas.store/.update` | verificado | POST |
| `ajax_yoyaku_register.php` | — | `admin.reservas.store/.update` (JSON) | verificado | POST |
| `ajax_yoyaku_menu.php`, `ajax_menu.php`, `ajax_staff.php`, `ajax_search_kaiin.php`, `ajax_yoyaku_koumoku_category.php` | — | `admin.reservas.options.*`, `admin.clientes.lookup` | verificado | GET ×3 roles |
| `ajax_free_yoyaku_rank.php` | — | `admin.reservas.free.ranks` | verificado | GET ×3 roles |
| `yoyaku_uketsuke_day.php`, `yoyaku_uketsuke_register.php`, `yoyaku_uketsuke_delete.php` | 受付日設定 / 予約受付削除 | `admin.reservas.slots.*` | verificado | GET ×3 roles |
| `yoyaku_multi_uketsuke_day.php`, `yoyaku_multi_uketsuke_register.php` | 受付日設定 (varios días) | `admin.reservas.slots.bulk` (+`.store`) | verificado | GET ×3 roles |
| `yoyaku_koumoku_new.php`, `yoyaku_koumoku_register.php`, `ajax_yoyaku_koumoku_new.php` | 予約項目管理 | `admin.reservas.menus.index/.store/.update/.destroy/.sort/.list` | verificado | GET ×3 roles |
| `yoyaku_koumoku_category.php`, `_register.php` | 予約項目カテゴリ管理 | `admin.reservas.menu-categories.*` (+`.list/.sort/.toggle`) | verificado | GET ×3 roles |
| `setsubi_new.php`, `setsubi_register.php` | 設備管理 | `admin.reservas.facilities.*` | verificado | GET ×3 roles |
| `staff_works.php` | スタッフ施術管理 | `admin.reservas.staff-works` (+`.update`, `.menu`) | verificado | GET ×3 roles |
| `free_yoyaku.php`, `free_yoyaku_register.php` | フリー予約設定 | `admin.reservas.free` (+`.update`) | verificado | GET ×3 roles, POST |
| `yoyaku_config.php`, `ajax_yoyaku_config.php` | 予約設定 (各店舗設定) | `admin.reservas.settings.shop` (+`.update`, `.data`) | verificado | GET ×3 roles |
| `yoyaku_form_config.php` | 予約設定 (フォーム) | `admin.reservas.settings.form` | verificado | GET ×3 roles |
| `yoyaku_kinou_config.php` | 予約設定 (機能) | `admin.reservas.settings.features` | verificado | GET ×3 roles |
| `yoyaku_comment_config.php` | 予約設定 (注釈) | `admin.reservas.settings.comment` | verificado | GET ×3 roles |
| `view_shop.php` | 予約一覧 (店舗毎予約数) | `admin.reservas.by-shop` | verificado | GET ×3 roles |
| `yoyaku_list_calendar.php` | 予約一覧 | `admin.reservas.list-calendar` | verificado | GET ×3 roles |
| `pop_calendar.php` | 年間カレンダー | `admin.reservas.pop-calendar` | verificado | GET ×3 roles |
| `print/yoyaku_list_print.php` | 予約一覧出力 | `admin.reservas.print` | verificado | GET ×3 roles |
| `print/csv_download.php`, `csv_file_out.php`, `csv_file_del.php` | (CSV 予約) | `admin.reservas.csv` | verificado | GET ×3 roles, CSV SJIS |
| `yoyakuPrint.php`, `ajaxYoyakuPrint.php` | 予約プリント | `admin.reservas.printer` (+`.poll`) | verificado | GET ×3 roles |
| `related_customer.php`, `ajax_related_customer.php` | 顧客関連づけ | `admin.reservas.related-customer` (+`.store`) | verificado | GET ×3 roles |

#### 1.3 bis 予約管理 — `category3/reservation/` (cedido por S3)

| Archivo legacy | Función (ja) | Ruta Laravel | Resultado | Prueba |
|---|---|---|---|---|
| `reserve_customer_search.php` | 予約新規登録 / 顧客一覧・検索 | `admin.reservas.simple.customer-search` | verificado | GET ×3 roles |
| `reserve_new.php`, `reserve_new_confirm.php`, `reserve_new_register.php`, `reserve_new_complete.php` | 予約新規登録 / 確認 / 完了 | `admin.reservas.simple.create/.confirm/.store/.complete` | fallaba → arreglado (correo mal formado en el registro final; commit de esta entrega) | GET ×3 roles, POST |
| `reserve_calendar.php` | 予約・来店一覧 | `admin.reservas.simple.calendar` | verificado | GET ×3 roles |
| `reserve_list.php` | 予約一覧 | `admin.reservas.simple.index` | verificado | GET ×3 roles |
| `reserve_detail.php` | 予約詳細 | `admin.reservas.simple.show` | verificado | GET ×3 roles |
| `reserve_change_status.php` | 予約情報 (状態変更) | `admin.reservas.simple.status` | verificado | GET ×3 roles |
| `reserve_delete.php` | 予約情報 (削除) | `admin.reservas.simple.destroy` | verificado | POST vacío/aleatorio, su prueba Pest del módulo |
| `category_entry.php`, `category_register.php`, `category_delete.php` | 予約カテゴリ登録・変更 | `admin.reservas.simple-categories.*` | verificado | GET ×3 roles |
| `config.php`, `config_register.php` | 予約項目設定 | `admin.reservas.simple.config` | verificado | GET ×3 roles |
| `ajax_category.php`, `ajax_staff.php`, `inc/check_select.php` | (AJAX) | `admin.reservas.simple.options.*` | verificado | GET ×3 roles |
| `model_reservation.php` | 予約機種一覧 | `admin.reservas.model-changes` | verificado | GET ×3 roles |

#### 1.4 Reserva web pública `r/` y `reserve/` (`routes/publico/reservas.php`)

| Archivo legacy | Función (ja) | Ruta Laravel | Resultado | Prueba |
|---|---|---|---|---|
| `r/index.php` (+ `reserve/`) | Reserve | `GET /r/index.php` · `publico.reservas.r.index` (y `.reserve.*`) | verificado | GET ×3 roles, r/ y reserve/ |
| `r/check.php` (+ `reserve/`) | Reserve (確認) | `POST /r/check.php` | verificado | r/ y reserve/ |
| `r/ajax_getScheduleData.php` (+ `reserve/`) | — | `GET /r/ajax_getScheduleData.php` | verificado | r/ y reserve/ |
| `r/ajax_getChoiceData.php` (+ `reserve/`) | — | `GET /r/ajax_getChoiceData.php` | verificado | r/ y reserve/ |
| `r/ajax_reserveRegister.php` (+ `reserve/`) | — | `POST /r/ajax_reserveRegister.php` | verificado | r/ y reserve/ |
| `r/ajax_reserveDelete.php` (+ `reserve/`) | — | `POST /r/ajax_reserveDelete.php` | verificado | r/ y reserve/ |
| `r/getReservationWaitTime.php` | — | `GET /r/getReservationWaitTime.php` | verificado | r/ y reserve/ |

## 2. Descartados

Clases del plan:

- (a) fuera de alcance por Antony;
- (b) solo lo usaba algo de (a);
- (c) copia o duplicado;
- (d) roto o sin enlace en el legacy;
- (e) no es pantalla;
- (f) decisión técnica que quita una función visible.

| Archivo legacy | Clase | Motivo |
|---|---|---|
| wrappers `customer/customer_new*.php`, `customer_detail.php`, `customer_recover_confirm.php`, `customer_delete_register.php`, `del_record.php`, `kanren_*`, `add_record_*`, `photoalbum_*` | (c) | Envoltorios de 3 líneas de `inc/`; las URL del legacy siguen respondiendo con la pantalla de `inc/` |
| `customer/customer_new_complete.php` | (c) | Versión paralela del alta, sin enlace; la cubre el alta de `inc/` |
| `customer/customer_export.php` | **(f)** | Volcado de cualquier tabla a CSV, quitado por riesgo. Las 5 maestras sí se exportan (`csv_export.php`, solo mantenimiento) |
| `customer/karute_frm.php`, `karute_new.php`, `karute_register.php`, `karute_update.php` | (c) | Copia de `inc/karute_*` |
| `customer/stamp_use_register.php` | (c) | Copia de `inc/stamp_use_register.php` |
| `inc/page.php`, `inc/raiten_rireki.php`, `inc/search_set1*.php`, `inc/search_set2_sumup.php`, `js/*`, `uploads/` | (e) | Parciales Blade, paginador y `CustomerSearch` |
| `inc/customer_window_close.php` | (d) | El legacy ya no llegaba a ella (el Refresh está comentado) |
| `inc/ajax_connectPosData.php`, `ajax_connectPosKoubaiData.php`, `ajax_sendPosKoubaiMemoData.php` | (a) | 購買履歴 del POS. Queda `PosGateway` sin implementar; las rutas responden vacío, sin error (lo comprueba el recorrido GET) |
| `inc/search_set2.php`, `page_control.php` | (d) | Leen `tb_c2_*`, borradas en 2020 |
| `biyou/karute_*`, `karute_customer_search.php`, `ajax_category.php` | (c) | Copias de `inc/` y `customer/` |
| `config/card_staff_select.php` | (c) | Copia de category5 sin enlace; la asignación de tarjetas a socios es `admin.clientes.cards.select` |
| `config/shop_work_calendar.php` | (c) | La misma pantalla y tabla la hace S5 (営業日設定) |
| `shukei/shukei_mail_new.php`, `_confirm.php`, `_send.php` | (c) | El envío lo hace la pantalla de S3; el informe le pasa el filtro |
| `shukei/customer_sumup_list*.php` | (c) | Fila en `customer/` |
| `karute_menu/css/*` | (e) | Estáticos en `public/legacy/` |
| `category9/yoyaku/new_time_table.php` | (d) | Sin enlace, solo cargaba |
| `time_table_function.php`, `sample_array.php` | (e) | Funciones (`TimetableService`) y datos de ejemplo |
| `ajax_getReservationData.php` | (a) | Datos para el POS |
| `yoyaku_new*.php` (7) | (d) | Rotos en el legacy (columna y archivo inexistentes) |
| `inc/yoyaku_control.php`, `inc/yoyaku_navi.php` | (e) | Parcial Blade de navegación |
| `yoyaku_list_shop.php`, `yoyaku_list_time_table.php`, `yoyaku_revice.php` | (d) | Variantes sin enlace que solo leen `tb_base_system` |
| `r/class/*`, `reserve/class/Util.php`, `reserve/memo.md`, estáticos | (e) | Servicios (`ReservationService`, `AvailabilityService`, `TimetableService`) y estáticos en `public/legacy/` |

**Clase (f): solo `customer_export.php`.** Ya está en `FUNCIONALIDADES-LEGACY.md` §5.1. No hay ninguna (f) nueva.

## 3. Menú

La prueba «menú» recorre cada entrada del menú lateral:

- 顧客管理: `config/menu/clientes.php`, copia de `left_navi1.php`. Incluye 入退室管理, 美容, 初期設定, 顧客ランク, 集計 y 売上管理.
- 販売管理: `config/menu/ventas.php`.
- Las entradas de 予約管理 que cuelgan de category3: `config/menu/promocion.php`.
- Los enlaces de navegación del 予約表 (`yoyaku_navi`) hacia category9.

**Resultado:** todas abren una pantalla que funciona como master, con los datos aleatorios. Las entradas condicionadas (`can`: CSVインポート solo en mantenimiento, ポイント管理/履歴 solo con 外部店舗ドメイン) salen solo cuando el permiso lo deja, como en el legacy. El recorrido GET como 店長 y como `qa_partial` cubre los mismos destinos.

## 4. Estado en el diseño

Las 150 filas «hecho» de `Doc/diseno/clientes-ventas-reservas.md` quedan verificadas; no se cambia ningún estado. S2 no tenía filas «falta verlo en navegador». El recorrido en navegador sobre :8081 está en la sección 5.

## 5. Recorrido en navegador sobre :8081 (tarea B.3)

**Condiciones.**

- 2026-12-01, `crmsystem2` con DemoSeeder y los datos aleatorios de `CRM_SEED=20261130` (711 clientes), cargados por S0.
- Playwright (Chromium), con la sesión de `tencho_honten` (店長 del 本店, todos los permisos). La clave de master del backup no se usa.
- Solo se crearon registros `QA-clientes`, y se borraron todos al final.
- En cada pantalla se vigilaron los errores de JS (`pageerror`, `console.error`) y las respuestas ≥ 400.

| Qué | Resultado |
|---|---|
| **56 pantallas** de 顧客管理, 集計, 売上, 販売管理 y 予約管理 (las dos), cargadas una a una | Sin errores de JS ni respuestas fallidas |
| **予約表** (`time_table.php`): franjas, reservas, pestañas カレンダー / 新規予約リスト / 来店リスト / 一覧表示, 31/12 y 01/01 | Bien. Las pestañas llaman a `ajax_loadNewYoyakuList` y `ajax_loadNewRaitenList` (200) |
| **Alta desde [予約]** (ventana emergente en iframe), a nombre de `QA-clientes 太郎`: menú → hora (`calendar-select`, con 休憩 y aforo) → datos → 登録 | Se guarda bien, con el comentario con emoji. **Fallo ajeno**, ver abajo |
| **Edición** desde la ficha emergente de la reserva (更新) | Bien; la kana de medio ancho se guarda en ancho completo, como el legacy |
| **Mover** (menú del botón derecho → この一件を移動する → otro empleado, `ajax_move_objs`) | Bien |
| **Borrar** (削除 con confirmación) | Bien |
| **顧客新規登録** `QA-clientes 花子` (確認 → 登録) y **sus 9 pestañas** (`send_tab`) | Bien |
| **マイアルバム**: subida AjaxUpload (`ajax_picupload.php?up=true`, vista previa), registro, imagen en la pestaña (`/hp/uploads/c1/photoalbum/<cd>/0_ss.jpg`) y borrado con jConfirm | Bien |
| **▲▼** en 来店動機: alta `QA-clientes 動機`, ▲, orden devuelto como estaba y borrado | ▲ bien. **Faltaba ▼**: arreglado, ver abajo |
| **CSVインポート** | 403 para el 店長: es solo de mantenimiento (IP de desarrollo o login de soporte), como debe. No se pudo probar en navegador; la importación la cubre el recorrido Pest |
| **`r/index.php`**: tienda → empleado → menú → tabla de horas (`ajax_getChoiceData`, `ajax_getScheduleData`) → 予約内容の確認 → 予約する (modal) | Bien (`{"status":"ok"}`, entry_type 100); la reserva `QA-clientes ｳｪﾌﾞ` se borró después desde el 予約表. La tienda de 255 caracteres sale en varias líneas sin romper la página; la fila de menús se sale por la derecha (mismo CSS del legacy) |
| **Borrado del socio** QA-clientes (顧客情報を削除する) | Bien: la ficha solo ofrece 復元 (borrado lógico, como el legacy) |

**Arreglado (S2).** 顧客グループ, 来店動機 y 顧客レベル (`masters/index.blade.php`) solo pintaban ▲. El legacy (`raiten_douki_frm.php`, comprobado en development.crm-s.net) pinta ▲ y ▼ en todas las filas, y el controlador ya aceptaba `kind=down`. Ahora sale ▼, con su prueba en `CustomerMasterTest`.

**Fallo ajeno (S1, `public/legacy/system/js/popInline.js`).** Tras registrar desde la ventana emergente, `popUpWinReloadClose('', true)` rehace la URL del 予約表 con `location.hostname`, que pierde el puerto. En :8081 salta a `http://localhost/...` y el navegador da error de conexión. La reserva queda guardada. En producción (puerto por defecto) no se nota. El arreglo es usar `location.host`. Avisado a S0.
