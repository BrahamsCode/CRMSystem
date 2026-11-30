# Regresión de punta a punta (S1, 2026-11-27)

## Sexta pasada: final de la fase de datos aleatorios (S3, 2026-11-30)

**Dónde.** `:8081` con `laravel13` 23bf740, datos aleatorios de los cinco módulos (`CRM_SEED=20261130`), sin `route:cache` (S0 pasaba la suite en serie). Playwright con **master**, **tencho_umeda** (店長, 梅田店) y **qa_partial**. Foco en uso legítimo de los arreglos de la fase.

**Recorrido de menús** (`reg_*.js`): 135 pantallas como master y como 店長, 132 como qa_partial. Ningún 500, SQLSTATE, página en blanco ni error de JS. Los 403 y 404 son los mismos de la quinta pasada: category0 por IP o solo master, `point_setting`/`csv_import`, la matriz de qa_partial, スマトピ y ビーコン.

| Arreglo | Cómo | Resultado |
|---|---|---|
| ▼ en 顧客グループ, 来店動機 y レベル (S2) | master en 顧客グループ; 店長 en 来店動機 y レベル: alta de «QA-regresion A» y «B», ▼ en A, borrado de las dos | En las tres listas A pasa debajo de B y hay ▼ en cada fila. Las filas QA se borran desde la pantalla (`disp_flg` 9). qa_partial abre las tres (200) |
| popInline tras registrar (S1) | master y 店長: テンプレート管理 → 新規 (ventana popInline) → 登録; luego 削除 desde la lista | `popUpWinReloadClose` recarga la lista en `http://localhost:8081/admin/promocion/mail_mag/mail_template`, sin perder el puerto |
| ポイント集計 sin periodo (S2/S3) | los tres usuarios: クリア → 検索する | «集計期間： 未設定», sin `null` |
| 例外顧客 戻る/次へ (S3) | los tres usuarios: 発行条件選択 (master 670, 梅田店 90 socios) → この条件で配信する → 顧客選択 → 次へ → 戻る | Las imágenes `btn_next_off.gif` y `btn_back_off.gif` cargan, se pasa de la página 1 a la 2 y se vuelve, 15 filas en cada una. No se envió nada |
| Editar signage de otra tienda (S4) | 素材, プログラム y ディスプレイ: los de otra tienda y los propios, con los tres usuarios | Los de otra tienda vuelven a `/system/category7/index.php`, también para master. Los propios abren su formulario (200) |
| Importe enorme (S2) | master y 店長, 梅田店: メニュー管理 con 金額 `99999999999` y 割引管理 con 割引額 `99999999999` | POST 302 → «「金額」の値が大きすぎます。» y «「割引額」の値が大きすぎます。». No se graba nada (comprobado en la BD) |
| メモ de シフト al guardar dos veces (S5) | 店長, 日別シフト de 梅田店 el 15/12: turno con メモ `QA-regresion 夜勤 <b>&</b> 50% a/b+c`, 更新 tres veces recargando, luego × y 更新 | Con el `add.shift.js` nuevo la メモ vuelve exacta tras cada 更新. Con la copia vieja en caché se guardaba `<b>%26<%2Fb> … a%2Fb%2Bc` (ver fallo 1) |
| appview (S5) | `stamp.php` de dos socios con sellos, `coupon.php` y `used_coupon_list.php` | 200. `stamp_get.gif` carga. El único 404 es `/hp/uploads/c4/stamp/11.gif`, el diseño de sello de los datos de demostración sin archivo (conocido, no es código) |
| CTI `jGetCustomerData` (S1/S2/S5) | `tel=09043516163` y `09000000029` (móviles sin guiones de los datos), con guiones y uno inexistente | Los dos sin guiones devuelven su socio (`cd<>名前<>カナ<>id<><> `); con guiones y el inexistente, `NO_DATA`, como el legacy (busca el número exacto) |

**Fallos:**

| # | Dónde | Qué pasa | Riesgo | Dueño |
|---|---|---|---|---|
| 1 | `add.shift.js` en 日別シフト y 月別シフト (`day.blade.php:91`, `month.blade.php:50`) | El arreglo de la メモ depende de dos cambios juntos: `rawurlencode` en la vista y `decodeURIComponent` en el JS. El JS se incluye sin versión y el servidor no manda `Cache-Control`, solo `Last-Modified`/`ETag`, así que el navegador lo reusa de caché sin preguntar. En :8081 el navegador seguía con el JS viejo (`transferSize` 0, sin `decodeURIComponent`). Con la vista nueva y el JS viejo, `decodeURI` deja `%26`, `%2F` y `%2B`, y el **primer** 更新 ya guarda `<b>%26<%2Fb> a%2Fb%2Bc` en cualquier turno del día con `&`, `/` o `+` en la メモ. Tras vaciar la caché todo va bien | medio, solo tras desplegar | **S5**: versionar el script (`add.shift.js?v={{ filemtime(...) }}` o `asset()` con versión) en las dos vistas. Avisado a S0 |

Tras las pruebas no queda ninguna メモ de `tb_staff_shift` con `%26`, `%2F`, `%2B`, `%20` ni `%25`. Las guardadas con el JS viejo eran solo las de prueba y se quitaron.

**Datos QA-regresion:** borrados desde la pantalla (`disp_flg` 9): dos 顧客グループ, dos 来店動機, dos 顧客レベル y dos テンプレート. El turno de prueba del 15/12 se quitó con × y 更新; las filas mensuales 234 y 235 de `tb_staff_shift` quedan vacías, como las deja la pantalla. En メニュー y 割引 no se grabó nada.

**Nota para quien repita esto con Playwright:** en este navegador, `page.click` sobre el login y algunos botones jQuery no disparaba nada (sin error). `requestSubmit()` o `element.click()` dentro de la página sí funcionan. `confirm = () => false` de `reg_*.js` sigue activo en el contexto, así que se cierra el navegador o se reasigna `window.confirm` antes de dar de alta.

## Quinta pasada: última, con todos los arreglos (S3, 2026-12-01)

**Dónde.** `:8081` con `laravel13` 5dfd158, `route:cache` y la migración de índices. Playwright, master, **tencho_umeda** (店長, 梅田店) y **qa_partial**. Foco en uso legítimo de lo que entró al final (S1: /hp/uploads, 権限管理 solo por POST, límite de login, LegacyCsv; S5: スタッフ, turnos; S4/S2: throttle y token de r/, CSV).

| Qué | Cómo | Resultado |
|---|---|---|
| Login | 店長 con clave errónea (una sola vez, para no disparar el límite por usuario) y master correcto | «※パスワードが正しくありません。» y vuelta al login; master entra en `select.php` |
| 権限管理 | master, grupo QA部分権限: marcar 新規 de フォトギャラリー (1036) → 登録する; comprobar en la BD; desmarcar → 登録する | Guarda por POST (`ajax_group_authority_register.php`) y el GET al mismo endpoint da **405**. La BD pasó a `1`/`''` y volvió a `1` sin el 新規. Como el legacy (`ajax_group_authority_register.php`), los no marcados se guardan como `''`: las filas del grupo 4 que tenían `'0'` quedan en `''`, con el mismo significado (`Kengen` solo mira `'1'`). No se tocó la BD a mano |
| スタッフ検索 y alta/edición | 店長: lista (sin `login_pass` en el HTML), 新規登録 QA-S3 (confirmar → 登録), 修正 del 備考, detalle | Alta en **su tienda** (shop 2, grupo スタッフ); el 完了 enseña la contraseña al que la acaba de crear (como el legacy); 修正 guardado (BD) y detalle 200 |
| 日別シフト con comentario | 店長, 梅田店: modal del empleado QA-S3, 10:00–18:00, comentario `QA-S3 <b>コメント</b> & "テスト"` → 設定 → 更新 | Guardado y recargado; el comentario va escapado en `data-komment` y **no** entra como HTML en el cuadro (arreglo de XSS de S5) |
| Foto con `ajax_picupload` | 店長: マイアルバム de un cliente de 梅田店 (`category1/inc/ajax_picupload.php` → `photos`) | Temporal y miniatura 200; álbum 26 creado; `/hp/uploads/c1/photoalbum/26/0_moto|0_l|0_ss.jpg` 200 `image/jpeg` con `nosniff`, y visibles en la pestaña 7 |
| Foto en mypage | master: 求人情報新規登録 con imagen (AjaxUpload) | Temporal en `/hp/uploads/c6/recruit/temp/…` 200; 求人 17 creado con `/hp/uploads/c6/recruit/17/1.jpg` visible |
| CSV, uno por módulo (decodificado en Shift_JIS, sin caracteres inválidos) | clientes 顧客CSV, ポイント利用一覧; reservas 予約一覧出力 (`yoyaku.csv`, día con 2 reservas); operaciones 勤怠; promoción 配信先 y クリックカウンタ | Todos 200 y legibles en SJIS (0 `U+FFFD`), con cabecera japonesa correcta. `text/x-csv; charset=Shift_JIS` en todos salvo ポイント利用一覧 (`application/octet-stream`, como el legacy) |
| `r/` | Sin sesión, contexto limpio: `r/index.php?shop=1&token=<md5(cd:touroku_date)>` de un socio 本登録; luego token inválido en otro contexto limpio | Token válido: identifica al socio y muestra «登録済み予約があります»; inválido: formulario anónimo. Sin errores de JS |
| 予約一覧 | `category9/yoyaku/yoyaku_list_calendar.php` y 予約一覧出力 | 200 y con datos |
| qa_partial (las mismas pantallas) | 権限管理, スタッフ一覧 y 新規, 日別シフト, ficha pestaña 7, 予約一覧, 求人一覧, 過去配信, CSV de clientes | 403 en 権限管理 (solo master), スタッフ新規 (1024 = 1000) y CSV de clientes (1002 = 0): su matriz. El resto 200, sin errores |

**Fallos:** ninguno. Sin 500, páginas en blanco ni errores de JS.

**Para Antony, sin cambio de código:** guardar 権限管理 convierte los `'0'` de los datos de ejemplo en `''`, igual que el legacy. No cambia ningún permiso.

**Datos QA-S3:** borrados desde la aplicación con el mismo borrado lógico que la pantalla (`disp_flg` 9 en el personal, el álbum 26 y el 求人 17; el turno, quitado con × y 更新). 権限管理 revertido desde la pantalla.

## Cuarta pasada: tras el endurecimiento (S3, 2026-11-30)

**Dónde y cómo.** `:8081` (BD `crmsystem2`, `laravel13` f348617 con las Tareas A/B de S1–S5 y la revisión cruzada, `route:cache`), Playwright. Tres usuarios: **master**, **tencho_umeda** (店長, 梅田店, grupo 2) y **qa_partial** (QA部分権限, 梅田店, grupo 4: solo 閲覧 en casi todo, sin マイコレ). Para cada uno:

1. Recorrido completo de menús con `Doc/qa/scripts/regresion.js` (cabecera, menú lateral y la lista de `config/menu`): 133 pantallas como master y como 店長, 131 como qa_partial. Primero sin `working` ni `r/` (S5 y S2 aún subían arreglos) y esos dos al final.
2. Uso legítimo de lo que cerraron los informes `seguridad-*.md` y `revision-cruzada-promocion.md`, con registros de **su** tienda (梅田店): 予定配信 修正 (cd 114), 過去配信 詳細 y 配信先 (cd 77) con su CSV, クーポン 詳細/修正/利用数 (cd 16), ポイントルール 修正 (cd 8, 全店舗), テストメールアドレス, プッシュ 過去配信詳細 de una メルマガ (`data_type=mailmaga`) y フォロー通知一覧, スタンプルール 修正, スタンプ仕様, クーポンお知らせ, 求人 詳細, スタッフ詳細, インフォメーション, 日別シフト, ficha de cliente (`customer_detail.php?kaiin_cd=`), 店舗毎予約数 (`category9/yoyaku/view_shop.php`), 売上データ削除 y スタッフ別集計.
3. Alta → edición → borrado como 店長 de 梅田店, con prefijo QA-S3: una クーポン (alta 302 → 修正 302 → el detalle muestra el título nuevo → 削除) y una テストメールアドレス (alta 302 → sale en la lista de 梅田店 → 削除). Borrado lógico como la pantalla (`disp_flg` 9 en los dos, comprobado en la BD); nada más se escribió.
4. 勤怠 (`working/calendar`, `monthly`, `totals`, `report`, `entrance/working_calendar.php`) con los tres usuarios y la reserva web `/r/` sin sesión.

**Resultado.** Ningún 500, SQLSTATE, página en blanco ni error de JS en ninguna pantalla de los tres usuarios. Las pantallas tocadas por los arreglos abren y guardan con normalidad para el dueño legítimo (店長 de su tienda) y siguen abriendo en solo lectura para qa_partial.

**403 (todos coinciden con la matriz de permisos o con una condición de instalación):**

| Usuario | 403 | Por qué es correcto |
|---|---|---|
| master | 4 de category0 (権限項目管理, システム管理, CRM端末管理, 店舗新規登録) | IP de desarrollo, igual que el legacy (`regresion.md` de S1) |
| todos | `category1/customer/point_setting.php`, `csv_import.php` | modo ext-shop apagado y `nucleo.maintenance` (ya anotado por S2) |
| todos | `operaciones/working/report` (帳票管理) | `CRM_WORKING_REPORT` apagado: el legacy solo lo enseñaba en un servidor concreto (`config/working.php`) |
| 店長, qa_partial | category0 entero; `operaciones/staff-groups`, `kintai/password`, `kintai/config`, `shift-kinds` | solo master en el legacy (`permisos-operaciones.md`) |
| qa_partial | 顧客新規登録 (1001-2), 売上データ作成/メニュー/割引/経費 (1033-2), 売上データ削除 (1033-4), マイコレ (1035 = 0000), 求人新規 (1023-2), 求人職種 (1023-4), スタッフ新規 (1024-2), カードリーダ設定 (1012-2) | su grupo tiene esos contenidos en 1000 (solo 閲覧) o en 0000 |

**404 (conocidos, no son fallos nuevos):** `smatopi_message.php` y `smatopi_sent_history.php` (スマトピ, F8 espera a Antony; el enlace externo `smatopi.net` no se abre) y `category7/beacon/beacon_list.php` (ビーコン en pausa).

**Fallos encontrados:**

| # | Dónde | Qué pasa | Riesgo | Dueño |
|---|---|---|---|---|
| 1 | 配信先 CSV (`mail_mag/mail_sended_list?csvFlg=1`) y CSV de clics de 過去配信詳細 (`mail_mag/csv_shousai_download`) | (Comprobado en el navegador el de 配信先; el de clics usa el mismo `streamDownload`.) El cuerpo va en Shift_JIS (como el legacy) pero la cabecera dice `text/x-csv; charset=utf-8` (Laravel añade el charset de la respuesta). El archivo guardado es correcto; solo un cliente que se fíe de la cabecera lo leería mal. S2 ya corrigió lo mismo en sus CSV (`charset=Shift_JIS`) | bajo | **S3**: arreglado en 53db88e (`text/x-csv; charset=Shift_JIS` en 配信先, clics y クリックカウンタ; pruebas en `M2MailHistoryTest` y `M4ClickCounterTest`). El mismo `charset=utf-8` sale en los CSV hechos con `LegacyCsv::download` sin `content_type` (por defecto `text/x-csv`; dueño S1) y en `AnketoAnswerController` (S4) |

No se encontró ningún 403 o 404 nuevo donde el legacy dejaba entrar. Los scripts de esta pasada (`reg_*.js`, copia de `regresion.js` con el usuario y `working`/`r/` aparte) quedaron en `.playwright-mcp/` (ignorado por git).

## Tercera pasada: testeo real por módulo con datos (Antony, 2026-11-27)

Web `http://localhost:8081` (BD `crmsystem2` recargada con `migrate:fresh` + `bd-legacy.sh` + `db:seed`). Cada sesión recorre con Playwright todas sus pantallas como master y como usuario limitado: listar, buscar, alta, edición, borrado, CSV, PDF y paginación. Compara el HTML y el comportamiento con development.crm-s.net, en **solo lectura**.

Cada sesión escribe solo en su subsección. Formato de cada fallo: `| pantalla (URL) | fallo | corrección + prueba Pest | commit |`. Al final de cada subsección va una línea de resumen: pantallas probadas, fallos encontrados y corregidos, y pendientes.

### Núcleo / 基本情報 (S1)

Recorrido con Playwright en `:8081` (BD `crmsystem2`, datos de la ronda anterior) como master y como `qa_partial`. Las pantallas que exigen IP de desarrollo (店舗新規登録 y 削除, システム管理, 権限項目管理, CRM端末管理) dan 403 en `:8081`, como el legacy sin esa IP: se probaron en `:18081`, mi worktree con `STAGE=docker` sobre mi BD `crmsystem2_nucleo`, que ya tiene los datos nuevos de la fase A (tienda de baja, nombre de 255 caracteres, tienda sin opcionales). En `:8081` lo creado lleva el prefijo «QA-S1» y se borró al terminar. Lo cambiado en 機能設定, 権限管理, 基本情報確認・変更 y ショートカット se dejó como estaba, comprobado en la BD: admin_master y tb_office con el mismo md5 que antes y tb_bookmark sin marcas ni orden. La muestra solo se abrió para comparar. Cada prueba usa un contexto de navegador limpio.

| Pantalla | Probado | Resultado |
|---|---|---|
| Login / logout (`login.php`, `logout.php`) | Clave errónea, usuario inexistente, campos vacíos, 退職, 店長, `qa_partial`, master; entrar sin sesión | Mismos mensajes que el legacy; sin sesión manda al login |
| システム選択 y cabecera | Módulos de master (1,3,5,6,7,9,0) y de un no master (sin 基本情報管理); お問合せ | OK (お問合せ: fallo corregido abajo) |
| 店舗検索・一覧 (`shop_list.php`) | Búsqueda por nombre, 責任者, correo, sin resultados y por エリア (árbol: doble clic despliega, un clic marca las tiendas); 表示件数; paginación (`kensu=2`, página 2); 表示 activas, de baja y todas | OK, igual que la muestra; el nombre de 255 caracteres no rompe la tabla |
| 店舗詳細, 修正 y validación (`shop_detail.php`, `shop_new.php?shop_cd=`) | Edición de 京都店 guardada y revertida; nombre vacío, correo y código postal erróneos | OK (ver el fallo de g-api abajo) |
| 店舗新規登録 y 削除 / 削除を取り消す (`:18081`) | Alta «QA-S1 テスト店», baja (aviso de traspaso de staff y clientes), recuperación y baja otra vez | OK, sin llamadas externas |
| 店舗グループ (`shop_category.php`) | Alta (vacía: aviso), edición, ▲▼, borrado y renumeración | OK |
| エリア管理 (`area.php`, `area_edit.php`, `area_confirm.php`) | Alta bajo 関西 con confirmación, edición, ▲, 表示 (更新する), borrado | OK |
| 権限管理 (`authority.php`) | Matriz de スタッフ por AJAX; 新規 de スタッフ管理 guardado y revertido | OK |
| 機能設定 (`features_config.php`) | En `:8081`: 端末ログアウト時間, 店舗グループ, メールフッター y 配信フィルター cambiados y revertidos. En `:18081`: プライバシーポリシー, 予約メール, プッシュタイトル, 集計範囲 y 不達配信数リセット | OK; mismo formulario que la muestra |
| 基本情報確認・変更 (`config.php`) | ホームページ表示名称 guardado y revertido; validación (会社名 vacío, correo) | OK; la パスワード solo va a tb_office, no a la clave de master |
| ショートカット管理 (`bookmark.php`, `bookmark_list.php`) | Registrar 4, reordenar arrastrando, enlaces de la cabecera, desmarcar; 設定を初期化する en `:18081` | Fallo corregido abajo |
| システム管理, 権限項目管理, CRM端末管理 (`:18081`) | ビーコン使用 cambiado y revertido; alta y edición de un 権限項目 en su ventana; lista de CRM端末 | OK. CRM端末登録 no se pulsó: abre el servidor externo ac.crm-s.jp |
| Usuario limitado (`qa_partial`) | Todas las URL de category0 | 403, como debe ser (基本情報管理 es solo de master) |

El núcleo no tiene pantallas con CSV ni PDF (los helpers `LegacyCsv` y `LegacyPdf` los usan los módulos).

| Pantalla (URL) | Fallo | Corrección + prueba Pest | Commit |
|---|---|---|---|
| Cabecera y ショートカット管理 (`bookmark*.php`) | Los accesos directos enlazaban la URL legacy de `tb_bookmark`. Las pantallas movidas a `/admin/…` daban 404: スタッフ一覧, クーポン一覧, メルマガ y otras; 40 de los 63 accesos de fábrica no tenían ruta (12 de ellos son pantallas descartadas o de kiosk) | `Bookmark::targetUrl()`: usa la URL legacy si conserva su ruta, si no la de Laravel (`/admin/promocion/<dir>/<archivo>` en category3 y un mapa para スタッフ, マイページ y 求人). Los accesos a pantallas descartadas (携帯HP, トピックス, フォトギャラリー) y a kiosk no se ofrecen. `BookmarkTest`: la cabecera enlaza la ruta nueva y cada URL de `bookmark_reset.sql` resuelve a una ruta existente | 4cd2fa7 (verificado en `:8081` tras fusionar: los 5 accesos probados dan 200) |
| お問合せ de la cabecera (`/system/contact/?wintype=no_headers`), hallado por S2 | 404: 要望・お問い合わせ (`system/contact/index.php`, `contact_confirm.php`, `contact_complete.php`) no estaba migrada | Migrada en la ventana emergente: formulario, confirmación y envío con `ContactMail` en cola a `crm.notify.contact` (`crm@extlink.co.jp`, como el legacy). master elige tienda; los demás envían la suya. `verify` evita el doble envío. `ContactTest` | 4edb8f8 |
| `<head>` común (login y todas las pantallas), hallado por S2 | `/system/img/favicon.ico` y `favicon.png` daban 404. El legacy tampoco los tiene (la muestra también da 404) | Favicon nuevo con la marca «CRM» del logo de la cabecera, en `public/legacy/system/img/`. `ContactTest` comprueba que se sirven | 4edb8f8 |
| Guardar tienda (`shop_new_register.php`) y login de soporte | Con `application_use_flg = 1` y `push_api_host = 1` (así viene el backup) las llamadas a g-api iban a b.g-api.net de **producción** desde desarrollo: mis dos ediciones de 京都店 en `:8081` mandaron `setStoreTel` con `domain=localhost` | Interruptor común `App\Support\GApi` (`CRM_GAPI_ENABLED`, apagado fuera de producción: solo registra en el log) en ShopService y StaffLogin; el seeder pone `push_api_host = 0` y `system_mail` @example.com. `GApiTest`, `LoginTest`, `DemoSeederTest` | dc7f712 |

**Resumen S1:** 13 grupos de pantallas del núcleo probados en el navegador como master y como usuario limitado, con alta, edición, borrado, búsqueda y paginación donde existen. 4 fallos encontrados y corregidos, cada uno con su prueba: ショートカット a URL legacy (4cd2fa7), お問合せ sin migrar (4edb8f8), favicon (4edb8f8) y llamadas a g-api de producción (dc7f712). Pendientes:
- Que S3, S4 y S5 apliquen `GApi` a sus llamadas: GApiPushTrigger, QrBaseInfo, RecommendationPush, `Appview\GApi` y PhotoAlbumUploader.
- ~~Volver a pasar el recorrido en `:8081` con los datos de la fase A~~: hecho, ver la segunda pasada abajo.
- Observación sin corregir, porque el legacy hace lo mismo: el `<select>` de tiendas de お問い合わせ se ensancha con el nombre de 255 caracteres. Queda para el rediseño final.

**Segunda pasada S1** (`:8081` en 738907f, `crmsystem2` recargada con las fases A de los 5 módulos): sin fallos nuevos.
- Recorrido de todas las URL de category0: 200 como master, con 403 en las 4 de IP de desarrollo; 403 en todas como `qa_partial`.
- Datos de la fase A:
  - 6 tiendas activas, 1 de baja (心斎橋店) y 7 en total.
  - Paginación con `kensu=5`: 5 filas en la página 1 y 難波店 en la 2.
  - La tienda de 255 caracteres no ensancha la tabla (945 px en una ventana de 1280).
  - Los detalles de 天王寺店, que no tiene opcionales, y de 心斎橋店 abren sin errores. 削除を取り消す no aparece sin IP de desarrollo, como en el legacy.
- Usuarios demo: `taishoku01` (退職) no entra (※ご入力のユーザーIDは無効です); `long01` y `tencho_kyoto` entran.
- `qa_partial` con la matriz nueva (権限管理 de QA部分権限: 1002 = 0000, 1024 = 1000):
  - 顧客管理: sin 顧客新規登録.
  - 販売促進管理: sin クーポン (1009) ni 新規 de メルマガ. Le salen los 新規作成 de push y リマインダ porque el legacy tampoco los controla con permisos.
  - 業務支援管理: sin スタッフ新規登録.
  - マイページ管理: solo オススメ y 求人情報一覧.
- Edición de 京都店 guardada y revertida, ahora sin llamada externa: el log de `:8081` registra «g-api apagado» con `b-develop.g-api.net`, porque `push_api_host = 0`.
- admin_master: `push_api_host = 0` y `system_mail = crm-mail@example.com`.
- `:8081` queda limpio: sin ショートカット marcadas y sin filas QA-S1 activas.

### Clientes / ventas / reservas (S2)

| pantalla (URL) | fallo | corrección + prueba Pest | commit |
|---|---|---|---|
| ficha `/admin/clientes/{cd}`, 来店処理 `customer_search.php` y 7 vistas más de clientes (lookup, photos, point-history, custom-records, visit-records, processing) | `<title>` «顧客登録情報 - Laravel»: usaban `config('app.name')` en vez del nombre del sitio (`$site_name` del legacy) | `LegacyUi::siteName()` en las 9 vistas de `resources/views/admin/clientes`; `QaClientesTest` («titula la ficha y 来店処理…») | 4df0081 |
| ficha, pestaña 有料会員状況 (`?tab=14`) de un 無料会員 | Error de JS `Cannot read properties of null (reading 'addEventListener')`: sin botón 変更する el script lo usaba igual (bug heredado del legacy) | `tabs/tab14.blade.php` sale si no existe `#paidMemberSendBtn`; `QaClientesTest` («no lanza error de JS…») | 4df0081 |
| CSV `/admin/clientes/export?format=standard o ex02`, 来店履歴 CSV `/admin/clientes/reports/visit-csv/download` | Cuerpo en Shift_JIS pero cabecera `text/x-csv; charset=utf-8` (Laravel añade utf-8 si no hay charset) | `text/x-csv; charset=Shift_JIS` en `CustomerCsvExporter` y `Reports/VisitCsvService`; `QaClientesTest` («declara Shift_JIS…») | 4df0081 |
| 売上データ削除 `/system/category1/karute_menu/karute_delete_list.php` (`/admin/ventas/sales`) | El botón 削除 no borraba nada: `deleteHandler(1773810038002900241,11)` pasaba el `tb_customer_cd` de 19 cifras como número y JS lo redondea (…900200), así que el POST no casaba ninguna fila (bug heredado: el legacy hacía lo mismo) | `sales/index.blade.php`: cd y grupo como cadena con `Js::from((string) …)`; `QaVentasTest` («pasa el cd de 19 cifras como cadena…») | 65f178c |

Clientes (master y umeda01): lista y paginación (10/50 por página, primera/última), búsqueda con filtros combinados AND/OR/NOT (tienda + sexo + edad, 来店回数, 会計金額, 予測来店日, 削除済; recuentos cotejados con la BD), alta y edición (master y umeda01, con 住所検索), borrado y 削除済, ficha con todas sus pestañas, 来店処理 (ficha y `customer_search.php`, インターバル), puntos (añadir/restar), sellos, 集計 (`customer_sumup_list` 業種別/県別, point1/point2/stamp1, 来店履歴 CSV), CSV estándar y DM, configuración (form_config, グループ, 来店動機, ランク, 振り分け, 追加情報, 入退室, カード). umeda01: solo 梅田店 (76), sin 削除 ni CSV (403). Sin 500 ni SQLSTATE. 3 fallos corregidos. Para S0/S1: en `crmsystem2` la contraseña de master no es `master` como dice el brief (ver `tb_staff.login_pass`); お問合せ de la cabecera abre `/system/contact/?wintype=no_headers` (404); `favicon.png`/`favicon.ico` 404 en el login. Datos demo: ningún `tb_stamp_log` tiene `kaikei`, así que el 集計 stamp1 sale a 0 (correcto según el SQL legacy). CSVインポート y table-export dan 403 a master (`nucleo.maintenance`, ya anotado). Ventas y reservas: pendientes (otra ronda). Reverificado en :8081 tras 005d388: `<title>` «顧客登録情報 - shop» y «来店処理 - shop» (sin «Laravel»), `?tab=14` de un 無料会員 sin errores de consola, CSV estándar con `text/x-csv; charset=Shift_JIS`.

Ventas (master, qa_partial y umeda01): 売上データ作成 (tienda, búsqueda de socio, スタッフ, メニュー, 割引, total 9.240円 cotejado; grabada y borrada la venta QA-S2), 売上データ削除 (búsqueda por fechas y スタッフ, paginación, borrado), メニュー管理 y 割引管理 (alta QA-S2 con ｶﾅ normalizada, edición, ▲▼, borrado), 経費管理 (alta, edición, borrado, paginación), スタッフ別集計 y 日報・週報・月報 (día, semana, mes, 全店舗, sin fechas; totales cotejados con la BD), 商品管理 category2 (validación AJAX, alta, edición, búsqueda, borrado). qa_partial: menú solo con 集計; los POST de alta y borrado dan 403. umeda01: siempre 梅田店, aunque se pase `?shop=3`. Sin 500, SQLSTATE ni errores de JS. 1 fallo corregido (pendiente de reverificar tras la fusión). Igual que el legacy, sin cambios: 売上データ削除 muestra la hora en 12 h sin AM/PM (`h:i`); la fecha por defecto del formulario es la del calendario, pero el 履歴 usa el día de negocio (corte a las 5:00), así que una venta hecha entre las 0:00 y las 5:00 no sale en el 履歴; los botones 削除 se ven aunque falte el permiso (el servidor da 403); CKEditor sale en el idioma del navegador. No hay PDF ni CSV en ventas.

| pantalla (URL) | fallo | corrección + prueba Pest | commit |
|---|---|---|---|
| 予約項目管理 `/admin/reservas/menus` y `/admin/reservas/menu-categories` (1027), スタッフ割当 `/admin/reservas/staff-works` (1028), 予約設定 `/admin/reservas/settings/*` (1029) | qa_partial (sin 1027 ni 1029) no ve los enlaces en `yoyaku_navi`, pero por URL directa abría y podía grabar 予約項目 y 予約設定 (el legacy solo ocultaba el enlace; en Laravel los permisos van en el servidor, como en clientes) | `routes/modulos/reservas.php`: middleware `can:kengen,'1027','1'` / `'1028'` / `'1029'` (con comillas: sin ellas `Authorize` toma los números como parámetros de ruta y pasa `null`); `QaReservasTest` («cierra por URL directa…», «master sigue entrando…») | 6d94ba3 |
| 予約一覧出力 CSV `/system/category9/yoyaku/print/csv_download.php` (`/admin/reservas/csv`) | Cuerpo en Shift_JIS pero cabecera `text/x-csv; charset=utf-8` (mismo fallo que en clientes) | `ReservationListController::csv` con `text/x-csv; charset=Shift_JIS`; `ReservationListTest` («csv_download… Content-Type con charset=Shift_JIS») | 6d94ba3 |

Reservas (master en :8081 y en un servidor propio de la rama sobre `crmsystem2_demo_s2`; qa_partial y umeda01 en :8081): 予約表 de las 4 tiendas con los casos límite (terminadas, en curso, por venir; la cancelada no sale; nombre de 50 caracteres sin socio en azul; ダブルブッキング apilada con `top` 24 px, 48 px si la de encima es de 2 personas como el legacy), 予約表 por スタッフ, alta desde el 予約表 (メニュー → calendario → 顧客情報, `register_verify` evita el doble alta), edición (コメント con `<i>`, `&` y comillas guardada tal cual), mover a otra スタッフ, cambio de día y hora, cancelación (`disp_flg` 9), 店舗毎予約数, 年間カレンダー, 予約一覧出力 e impresión, CSV, 予約設定 (4 pestañas, carga por tienda), 予約項目, カテゴリ, 設備, フリー予約, スタッフ割当, 簡易予約 de category3 (alta de 非会員, confirmación, edición, 来店処理; el nombre se guarda con entidades como `get_form2` y se ve bien) y la reserva web `r/` (tienda, メニュー, hueco, 顧客情報, alta con `entry_type` 101). Correos en Mailpit: 予約登録確認メール (alta con お知らせ y `r/`, más el aviso a master), 予約変更確認メール (edición con aviso, cambio de día y cancelación con aviso; el legacy también avisa la cancelación como cambio). El comentario «escapado dos veces» del 予約表 no es un fallo: el atributo `comment` va escapado dos veces a propósito (`customer_bar.blade.php`) y el globo muestra el texto tal cual (`<b>薬剤</b> & "…"`); el legacy y development.crm-s.net escapan una sola vez y `.html()` interpreta las etiquetas (negrita, XSS almacenado), así que se queda como está. umeda01: solo 梅田店, con todos los enlaces de `yoyaku_navi`. qa_partial: sin 予約項目管理 ni 予約設定 en el menú; por URL directa entraba (corregido arriba, pendiente de reverificar tras la fusión). Igual que el legacy, sin cambios: el calendario de alta pinta las horas desde `tb_shop.start_work_time`, no desde el 予約設定; abrir la página de alta fuera de la ventana emergente recarga sin fin (el legacy también); la categoría 1 de 簡易予約 sale dos veces en `tb_reserve_name` de los datos demo (dato, no código). Sin 500, SQLSTATE ni errores de JS. Reverificado en :8081 tras 738907f: 売上データ削除 borra la venta creada en 梅田店 (`disp_flg` 9 en las 3 filas del grupo); qa_partial ve clientes (búsqueda y ficha) y ventas con su matriz: sin enlaces de CSV (`csv_export.php` da 403) y sin マイクーポン管理 en el menú de 販売促進 (queda クーポン利用数確認, menú de S3; la pestaña マイクーポン de la ficha sigue, como en el legacy, que solo mira el módulo).

**Resumen S2:** clientes, ventas y reservas probados en el navegador con datos (master, qa_partial y umeda01); 6 fallos encontrados y corregidos con prueba (títulos «Laravel», JS de tab14, charset de 4 CSV, 削除 de ventas, permisos de configuración de reservas por URL); reverificados en :8081 todos, el último repaso en laravel 85a2f10 (ver abajo). ~~Pendiente: reverificar tras la fusión los permisos 1027/1028/1029 y el CSV de 予約一覧出力.~~ Igual que el legacy, para Antony: hora de 12 h sin AM/PM en 売上データ削除, ventas de 0:00–5:00 fuera del 履歴, botones 削除 visibles sin permiso. Para otras sesiones: お問合せ y favicon (S1), クーポン利用数確認 visible sin permiso de クーポン (S3), cd 1 duplicado en `tb_reserve_name`.

Reverificado en :8081 tras 003e7c0: qa_partial recibe 403 en 予約項目 (`/admin/reservas/menus`, `menu-categories`, 1027) y 予約設定 (`settings/shop`, 1029) y entra en `staff-works` (1028, que su matriz permite); master entra en las cuatro. El CSV de 予約一覧出力 sale `text/x-csv; charset=Shift_JIS`, adjunto `yoyaku.csv`. `tb_reserve_name` con el cd 1 duplicado (カット y 席のみご予約, tienda 1, del propio crm2019.backup): category_entry, reserve_new, reserve_list, reserve_calendar y ajax_category responden 200 sin errores y muestran las dos categorías con `value="1"`, igual que la consulta `ORDER BY cd` del legacy. Sin cambios.

Reverificado en :8081 tras la fusión (laravel13 85a2f10, solo navegador, sin Pest): (1) qa_partial: 403 en `/admin/reservas/menus`, `menu-categories` (1027) y `settings/shop` (1029); 200 en `staff-works` (1028, permitido en su matriz); master: 200 en las cuatro. (2) 予約一覧出力 de la tienda 1 del 28/11 (9 reservas en la BD): el botón 「CSV出力する」 descarga `yoyaku.csv` con `text/x-csv; charset=Shift_JIS`; descodificado en Shift_JIS: tabulador + `2026/11/28`, cabecera (名前, 電話番号, メールアドレス, 指名, 作業内容) y 9 filas, tel con tabulador como el legacy. (3) umeda01: 売上データ削除 solo con 梅田店 (スタッフ del select, todas de la tienda 2; `?shop=3` se ignora), alta de la venta QA-S2 (佐々木 亮, 田中 翔太, カット 4.950円) en 売上データ作成 y aparece en la lista con su 削除; el 削除 de umeda01 da 403, correcto porque su grupo tiene 1033 sin 削除 (`sakujo_flg` 0; el botón se ve, igual que el legacy, ya anotado); master la borra desde la lista de 梅田店 (`disp_flg` 9 en las 3 filas del grupo, la fila desaparece). Sin errores de JS. Fallos: ninguno.

Subidas (QA-S2, :8081 en 9cd5981, master y qa_partial; JPG 640×480, PNG, GIF, JPG de 5 MB y un .txt renombrado a .jpg; `storage/logs/laravel.log` revisado tras cada pantalla: sin líneas nuevas de S2, ni `Permission denied` ni `Unable to create`): マイアルバム (`ajax_picupload.php` + `photos/create` y `edit`): los 4 formatos válidos dan el temporal `<temp>.jpg` y su miniatura (200), el .txt da el alert del legacy, y el registro crea `hp/uploads/c1/photoalbum/<cd>/0_moto|_l|_m|_s|_ss.jpg` (200; `_l` 480 px, el PNG de 300 px no se amplía); la pestaña 7 muestra `0_l` y `0_ss`. 商品管理 category2: las 4 imágenes dan `<cd>.jpg`, `_big` y `_small` (200, la lista muestra `_small` de 320 px), el .txt crea el producto y avisa «アップロードに失敗しました。», 画像削除 borra la carpeta. 予約項目 `/admin/reservas/menus`: JPG, PNG y GIF dan `1_moto.<ext>`, `1_m` y `1_s` (200, `1_s` de 90 px en la lista), el .txt se ignora sin error (como el legacy), 画像を削除 quita las miniaturas. Descargas: CSV de clientes estándar y DM (`text/x-csv; charset=Shift_JIS`), 予約一覧出力 (impresión con 9 reservas del 28/11 y su CSV `yoyaku.csv` desde el botón, tel con tabulador como el legacy), 来店履歴 CSV `customerDataOutPut` (1.679 filas), ポイント利用一覧 y 予約機種一覧 CSV (`application/octet-stream` como el legacy; 予約機種一覧 vacío porque no hay datos), `yoyakuPrint.php` 200 (no se llamó a `ajaxYoyakuPrint.php`, que marca reservas como impresas). qa_partial (solo 閲覧): sube a マイアルバム y a 商品 (el legacy tampoco lo restringe), 403 en 予約項目 y en CSV de clientes (1002 = 0); los CSV de reservas, puntos y 予約機種 no miran permisos, igual que el legacy. Sin subida: カルテ (ni el legacy ni Laravel tienen imagen) y la foto de la ficha (solo existe la del álbum). No probado en el navegador, cubierto con Pest: CSVインポート y su plantilla (403 a master porque `nucleo.maintenance` pide `STAGE=docker`, IP de desarrollo o support_login, configuración global que no se toca; `CustomerImportTest`) y ポイント管理 (modo ext-shop apagado, 403; `PointSettingTest`). `--filter` de CustomerImport, CustomerPhoto, PointSetting, Product, ReservationMenu, ReservationList y CSV: 53 pruebas en verde. Fallos de código: ninguno. Datos QA-S2 borrados (álbum 24 `disp_flg` 9, producto 11 `disp_flg` 0, 予約項目 23 `disp_flg` 9); como en el legacy, el borrado lógico deja en disco `photoalbum/24/0_*.jpg` y `yoyaku_koumoku/23/1_moto.*`, y los temporales de `customer/uploads` se limpian solos al día. Para S0 (entorno, no código): en el worktree `storage/framework/testing/disks` estaba como root con 0700 (alguien corrió pruebas como root) y todas las pruebas con `Storage::fake` fallaban con `Unable to create a directory … Permission denied`; se le dio permiso de escritura en el worktree de S2.

### Promoción (S3)

Datos (fase A, `PromocionDemoSeeder`, marca `[demo-promocion-limites]`): 25 cupones más (caducado, 31/12, 29/02/2028, fin de mes, título de 100, oculto, 2 de baja, 0 y 999999 puntos) repartidos por tienda; 38 envíos más (fin de mes de 12 meses, 1/1 0:00, 29/02/2024, asunto de 100 y cuerpo largo, sin destinatarios, con 不達 —6 socios con `error_send_cnt`, 4 en `mailmaga_flg` 9—, 2 de baja, 16 デコメール, 3 de cupón) y 3 programados (fin de mes, 31/12, 29/02/2028), con 登録者 por tienda y 本部; 23 push (fin de mes, largo, 0 y 99999 puntos, sin destinatarios, de baja); 6 encuestas sin respuestas; rango oculto y rango de baja asignados a socios demo (los 4 niveles por tipo los crea S2); 新着情報 largo y de baja.

| pantalla (URL) | fallo | corrección + prueba Pest | commit |
|---|---|---|---|
| Datos demo: 過去配信 de メルマガ/デコメール como usuario de tienda (umeda01) | No ve ningún envío: los demo tenían `登録者` = cd del staff, y la lista de tienda filtra por 登録者 = tienda (フッター表記店舗) | `登録者` = cd de tienda (o -1) en `PromocionDemoSeeder` · `DemoSeederTest` (`登録者`, reparto por tienda) | ver abajo |
| テンプレート管理, テストメールアドレス, アンケートテスト, 過去配信詳細… (`/admin/promocion/*`) | 404 de los 絵文字: las plantillas del backup guardan `<img src="../decomail/js/tiny_mce/plugins/emoji…">`, relativo a `system/category3/<carpeta>/` | Ruta `admin/promocion/decomail/js/tiny_mce/…` → 301 a `legacy/system/category3/decomail/js/…` · `QaTerceraPasadaTest` | ver abajo |
| DM発行 (`/admin/promocion/dm/customer_list`) | Error de JS `myFlexSelect is not a function` (el buscador de S2 sin su plugin ni el datepicker) | La vista carga `myFlexSelect.js` y `ui.datepicker` · `QaTerceraPasadaTest` | ver abajo |
| クーポン一覧, 過去配信, 予定配信, クーポン利用数確認 (vuelta de 削除/修正 con `kensu=`) | 1 fila por página (`input('kensu', 20)` con '' → null → 1) | `(int) ($request->input('kensu') ?: 20)` · `QaTerceraPasadaTest` | ver abajo |
| Envíos de メルマガ en :8081 | Cada envío de texto avisaba a **b.g-api.net** real (BD con `push_api_host = 1`, `domain = localhost`) | `GApiPushTrigger` pasa por el interruptor común `App\Support\GApi` (CRM_GAPI_ENABLED, NUCLEO.md §9; apagado fuera de producción → solo log). Sustituye al `push_trigger` provisional · `QaTerceraPasadaTest` | ver abajo |
| 確認 de 新規メール/予約メール (`mail_mag/mail_new_confirm`) | El aviso azul 「＊＊＊＊ここに簡単ログインが入ります＊＊＊＊」 salía como texto escapado (`<span style=…>`); el legacy imprime `nl2br($message)` | Se escapa solo el cuerpo y el aviso va como HTML · `M2MailFlowTest` (confirma) | ver abajo |
| フォロー/自動 内容設定 (`follow/follow_mail_new`, `auto/auto_mail_new`), botón de imagen | La subida de staff_entry.js va a la ruta relativa `inc/upload.php`: **404** (solo existía `mail_mag/inc/upload.php`) | Rutas `follow/inc/upload.php`, `auto/inc/upload.php` y sus `inc/disp_pic.php` con su carpeta (`follow`/`auto`, como el legacy) · `QaSubidasTest` | ver abajo |
| 新着情報 (`digital_signage/digital_signage_entry`), enlace tras subir | El enlace a la subida temporal era `/system/category3/digital_signage/uploads/temp/…swf` (sin ruta en Laravel): 404 | URL del disco public, como MailImageStore · `QaSubidasTest` | ver abajo |

Probado en :8081 (tras la recarga con las 5 fases A, laravel13 738907f; push con GApi apagado, correo en Mailpit :8026):
- master: recorrido de 145 pantallas siguiendo enlaces (lista → detalle → edición), sin 500. メルマガ y デコメール inmediatos a demo7@example.com (llegan a Mailpit el correo, la copia a system_mail y el aviso 配信完了); 予約配信 31/12 23:55 alta → 修正 → 予定解除; push nuevo QA-S3 (guardado, 過去配信 y 詳細; vuelve a `../index.php` como el legacy); 起動/停止 de フォローメール y フォロー通知; cupón alta → 修正 → 削除 (梅田店, 29/02/2028); テンプレート alta → 修正 → 表示 → 削除; ポイントルール 京都店 alta → 削除; アンケート alta → 設問 → 削除 y お客様アンケート alta; 新着情報 修正 (y vuelta al título); CSV クリックカウンタ (SJIS, `"	"` como el legacy); PDF de DM (300 socios); paginación con los datos límite.
- umeda01 (スタッフ, 梅田店) 131 pantallas y qa_partial (QA部分権限) 151 pantallas: sin 500 ni 403. Con 1009 a 0 el menú oculta クーポン一覧/新規 y las pantallas ocultan 修正/削除; se abren por URL igual que el legacy (left_navi3 solo oculta el enlace; クーポン利用数確認 sale siempre). **Paridad comprobada (pregunta de S2):** en `system/inc/left_navi3.php` del legacy, dentro del bloque マイクーポン管理 (que solo depende de `tb_base_system_child`), únicamente クーポン新規登録 (`myKengen[1009][2]`), クーポン一覧 (`[1009][1]`) y 過去クーポン配信一覧 (`[1005][2]`) llevan condición; テンプレート管理, 使用ランキング, クリックカウンタ y クーポン利用数確認 salen sin condición. Por eso qa_partial, sin 1009, sigue viendo クーポン利用数確認: no se cambia. Sin 1002, sin botón CSV.

- **Subidas (repaso de S0, 2026-11-27), master y qa_partial, revisando `storage/logs/laravel.log` tras cada pantalla (sin líneas nuevas):** imagen de メルマガ (subida → vista previa → 確認 publica `_s.jpg`); 新着情報 png → 修正 publica `hp/uploads/c3/digital_signage/<cd>/<cd>.swf` (200); imagen de push por el núcleo (`/system/inc/ajax_picupload.php` → miniatura `/system/uploads/…th.jpg` 200); CSV SJIS de ポイント一括付与 (2 付与 + 1 ID inexistente en 付与できませんでした); PDF de DM (宛名) y de QR (`qr_print_pdf`, application/pdf). Sin subida en el legacy (no hay nada que probar): imagen de cupón (マイクーポン no sube imagen; `coupon/` viejo no está en el menú), diseños de スタンプ (archivos fijos `hp/uploads/c4/stamp/<cd>.gif`), plantillas/デコメール (TinyMCE inserta por URL; mail_frm solo sube en mail/follow/auto), CSV de selección de clientes (no existe). **Entorno :8081 (para S0):** falta `public/storage` (`storage:link`) y `APP_URL=http://localhost` no lleva el puerto: las URL `Storage::url` (vista previa y 確認 de メルマガ, etc.) dan 404 en :8081.
- **Recomprobación tras `storage:link` y `APP_URL=http://localhost:8081` (S0, laravel13 con 9f9304c), master y qa_partial:** vista previa y 確認 de メルマガ cargan la imagen (`/storage/…/temp/….jpg` y `…_s.jpg`, 201 px); subida de フォロー y 自動 → `success` y `disp_pic` con `/storage/system/category3/{follow,auto}/uploads/temp/….jpg` (200); 新着情報: enlace temporal `/storage/…/digital_signage/uploads/temp/….swf` (200) y プレビュー `hp/uploads/c3/digital_signage/7/7.swf` (200). Ningún 4xx/5xx en la red y `laravel.log` sin líneas nuevas.

**Resumen S3:** ~150 pantallas probadas con datos como master, スタッフ y usuario limitado; 9 fallos encontrados y corregidos (登録者 de los datos demo, 絵文字 de plantillas, DM myFlexSelect, `kensu` vacío, push a g-api real desde :8081 → GApi, aviso de 簡単ログイン escapado en 確認, subida de imagen en フォロー/自動, enlace temporal de 新着情報). Pendiente: imágenes de スタンプ (`hp/uploads/c4/stamp/*.gif`, archivos de producción que no están en el repo legacy) y スマトピ (F8).

### マイページ / 端末 / señalización (S4)

Datos (fase A): `ContenidoDemoSeeder` añade casos límite: bajas (`disp_flg`/`flg` 9), ガチャリン caducadas, ペーパーサイネージ 停止 y de baja, japonés al máximo (100/400/1000), opcionales vacíos, kana de ancho medio, 3 tiendas, 11–20 filas más por lista (paginan), 12 ICカード 端末, ICカード sin socio, perdidas y de tipo oculto, y en signage/ ciclos por periodo que acaban a fin de mes, a fin de año, el 29-02, uno caducado, dos solapados y uno diario. Prueba: `tests/Feature/Contenido/DemoSeederTest.php`.

| Pantalla (URL) | Fallo | Corrección + prueba Pest | Commit |
|---|---|---|---|
| 放映素材 `/admin/terminales/signage-materials` | Lista vacía: filtra por el primer display (como el legacy) y los 素材 de la demo no tenían `tb_display_cd` | El seeder los asigna al primer display; `DemoSeederTest` (assertSee ランチメニュー) | (este) |
| オススメ `/admin/mypage/recommendations` | La demo guardaba 全店舗 como `tb_shop_cd = 0` (tienda inexistente); el legacy usa vacío/NULL | Seeder con NULL; `DemoSeederTest` | (este) |
| signage/ reproductor `/signage/view?cd=` (también dentro de `/admin/senalizacion`, 端末一覧, パッケージ) | El sondeo `view/ajax.php` iba con `type: "GETT"` (errata del legacy, Apache lo aceptaba): **405** cada pocos segundos | `type: "GET"` en las 13 vistas `signage-view/*`; `SignagePlayerTest` (assertSee `type: "GET"`) | (este) |
| オススメ push (`RecommendationPush`) y appview フォトギャラリー/来店履歴 (`Appview\GApi`) | Llamaban a g-api.net sin el interruptor común: :8081 podía avisar al servidor real | Pasan por `App\Support\GApi` (apagado: no sale nada; appview muestra 「来店履歴はありません。」); `RecommendationsTest` y `AppviewMemberTest` con el interruptor apagado/encendido | (este) |
| `DemoSeederTest` (inestable junto con otras pruebas) | 求人 se ordena por `update_date` y la demo siembra todo en el mismo segundo: el empate decidía qué fila caía en la página 2 | La prueba pide la lista con `kensu=50`; 4/4 en verde con `--filter='Nucleo\|Base\|Demo'` | (este) |

Probado en :8081 como master: alta/edición/borrado con imagen de オススメ, 求人 y 求人職種 (全店舗 sale en todas las tiendas); ガチャリン (valor no numérico rechazado); 放映素材, 放映プログラム (selección de 素材 → XML) y ディスプレイ, y el reproductor `digitalsignage/index2.php` con telop e imagen; ペーパーサイネージ (alta, 停止, edición, borrado, QR, `/ptag/` 302, 集計, CSV SJIS); ICカード (búsqueda 全/未/済 = legacy); マイコレ カバーフロー (subida y borrado); signage/ 端末 (alta/edición/borrado) y GoTel (入力→確認→送信). Como `qa_partial` (matriz vieja): マイコレ, 求人新規, 求人職種 y signage/ dan 403; 端末管理 abre (sin kengen, como el legacy).

Ajenos a S4 (vistos en :8081): accesos directos de cabecera `tb_bookmark` a `/system/category3/mycoupon/mycoupon_list.php` y `/system/category5/staff/staff_list.php` dan 404, y お問合せ `/system/contact/` también (S1/S3/S5).

Tras la recarga (:8081 en 738907f): 40 URL de S4 como master en 200 con datos y página 2 (solo 404 esperados: `paper-cards/aggregate` sin `cd` y `pdf_icon.png`, que tampoco existe en el legacy), sin 405 del sondeo; `qa_partial` / qa12345: listas en solo lectura, 403 en マイコレ, 求人新規, 求人職種 y signage/, 求人 limitado a 梅田店.

Comparación con development.crm-s.net (solo lectura: login y GET; nada guardado) de 20 pantallas: ■títulos, cabeceras `th`, campos y botones. **Sin diferencias propias.** Lo distinto se explica así:
- Datos: la muestra tiene 1 tienda y listas vacías, así que no salen el select de tienda (オススメ, 求人新規, 職種: el legacy lo pinta solo con `$tb_shop_max > 1`), ni las tablas, ni 表示件数, ni 「画像を削除する」/enlace de huecos con imagen. En :8081 sí, con las mismas cabeceras del legacy.
- マイコレ (全体, バナー, メイン, サムネイル): el legacy repite en cada archivo los formularios de las otras secciones dentro de `<div class="contents" style="display:none">` (no se ven); aquí cada pantalla pinta solo la suya. Lo visible coincide.
- La muestra falla en 2 pantallas: `movie_program_new.php` corta el HTML tras 追加方法 (sin la lista de 放映ファイル ni los botones; error de PHP de la muestra) y `felica/card_list.php` da 500. Aquí salen completas según el código del legacy.

Subidas en :8081 tras effe1f7 (regla nueva: en-docker.sh como apache; revisando `storage/logs/laravel.log` después de cada una, 0 errores):
- master: マイコレ カバーフロー, バナー, メイン y サムネイル (temporal + 「アップロード」, se ven en la pantalla y en `api/mpa_getCoverFlow.php` / `mpa_getTopBanner.php`; borrado con 「画像を削除する」); オススメ con imagen (lista, 150 px); 求人 con las dos imágenes (detalle, 240 px); 放映素材 de imagen (0/0s/0_moto.jpg) y de vídeo FLV (10.flv), los dos servidos en `digitalsignage/index2.php` con su programa y display; signage/ コンテンツ (se ve en `/signage/view?cd=` del terminal, sondeo 200) y ファイル (`/signage/upload/…` 200); PDF de GoTel 請求書/領収書 por la URL admin y la legacy (`application/pdf`, fuente japonesa embebida). ガチャリン y ペーパーサイネージ no tienen subidas (tampoco en el legacy); vídeo de signage/: el legacy tiene comentado el alta de categorías de vídeo, así que no hay dónde subirlo.
- qa_partial: sube 放映素材 (端末管理 sin kengen, como el legacy); las subidas de マイコレ, オススメ y 求人 y el alta de オススメ dan 403.
- Sin fallos nuevos. Los registros QA-S4 se borraron.
- Recomprobación tras `storage:link` y `APP_URL` de S0 (laravel13 85a2f10, master): オススメ, 求人, マイコレ (カバー, バナー, メイン, サムネイル), ペーパーサイネージ y 放映素材 en 200 con todas sus imágenes en 200; S4 sirve sus imágenes desde `hp/uploads/` como el legacy, no desde `/storage`, así que el cambio no le afecta. Sin fallos.

**Resumen S4:** 41 pantallas probadas (master y qa_partial); 5 fallos encontrados y corregidos (放映素材 sin display, 全店舗 = NULL, `GETT` → 405, g-api sin interruptor, `DemoSeederTest` inestable); comparación con la muestra sin diferencias propias; pendiente solo las 4 filas de ビーコン, que esperan a Japón.

### Operaciones / 勤怠 / integraciones (S5)

Recorrido en :8081 con los datos de fe7296c (antes de la recarga) como `master`, `tencho_umeda` (店長), `umeda01` y `qa_partial` (matriz vieja). Lo creado lleva «QA-S5» y se borró al terminar, salvo el empleado `QA-S5 試験 太郎` (梅田店), que se queda para la segunda vuelta. Muestra consultada en solo lectura.

| Pantalla (URL) | Fallo | Corrección + prueba Pest | Commit |
|---|---|---|---|
| スタッフ新規登録 / 修正 y su 確認 (`/admin/operaciones/staff/create`, `/staff/confirm`) | La fila ログインID salía vacía. En Blade, `管理者用ID@else` no compila el `@else` porque la `@` va pegada a una letra latina, así que la rama del empleado nunca se pintaba | `{{ '管理者用ID' }}@else` en `form` y `partials/summary`; aserciones en `StaffEntryTest` (formulario y 確認) | 90b1daa |
| 勤怠一覧 variante 2 (`/admin/operaciones/working/day2`) | Error de JS «Unexpected identifier 'selectBox'»: el `class="selectBox"` se insertaba sin escapar dentro de una cadena JS con comillas dobles, y se rompía todo el script de edición de la fila | Comillas escapadas en el `@include` de `edit-js`; aserción en `WorkingDayTest` | 90b1daa |
| 勤怠一覧 / 集計 con los datos demo | Las marcas del seeder (fase A anterior) calculaban 出勤/遅刻/早出 y 退社/残業/早退 respecto al turno, no a la jornada de la tienda. Las pantallas calculan con `start_work_time` + 8 h + 休憩, y salían horas incoherentes (salida 17:10 con 退社 → 19:00) | `AsistenciaDemoSeeder::standardDay()`: el 勤怠 usa la jornada estándar de la tienda; los turnos (シフト) mantienen su variedad. Cubierto en `DemoSeederTest` | 90b1daa |

Probado sin fallos:
- **スタッフ:** búsqueda, paginación (10 por página), CSV (`user.csv`), alta → 確認 → registro, edición, 削除, 復元 y ficha con tarjeta (pestaña 2).
- **グループ:** alta, 修正, ▲▼ y 削除.
- **検索項目設定:** guardado sin pérdidas.
- **インフォメーション:** alta con tienda y 役職, HTML escapado, 修正 y 削除.
- **勤怠データ (kintai):**
  - alta, edición y borrado (el borrado confirma con `jquery.alerts`);
  - CSV diario y mensual (este último desde 各種設定);
  - 端末パスワード: error y cambio, devuelto a 9999;
  - 各種設定: guardado.
- **勤怠一覧:** calendario → día, edición en la fila (cambio y vuelta atrás), CSV, スタッフ一覧 y 集計.
- **シフト:**
  - 日別: pintado y guardado de un turno, que luego se quitó;
  - 月別: carga;
  - シフト区分: alta, 修正, ▲ y 削除.
- **営業日設定:** marcar y desmarcar un 休日.
- **Usuario limitado:** el menú oculta alta, グループ, シフト区分, パスワード y 各種設定, y esas URL dan 403. La ficha solo ofrece 戻る y no hay botón CSV.
- **API con curl:**
  - CTI: `jGetCustomerData` (socio y `NO_DATA`), `customerDetailHtml` y `ctiWindow` (búsqueda, y agenda con `customerCd`);
  - `mpa_corresponding`, `mpa_getTopBanner` y `mpa_getCoverFlow`;
  - `appview`: `qr_code`, `memberId`, `coupon`, `used_coupon_list`, `stamp`, `visit_history`, `photo_gallery` y `member_kiyaku`, con un socio demo de S2.

Paridad comprobada con la muestra:
- スタッフ一覧 vacía hasta buscar.
- El ID del formulario usa la tienda de la sesión y el registro, la elegida.
- インフォメーション «No» = `cd`.
- `rank` de un grupo nuevo = n.º de grupos + 1. Sale 2.º porque los grupos sembrados tienen `rank` 99–101 (S1).

**Segunda vuelta** (:8081 en 738907f, con los datos de las 5 fases A; `master` y `qa_partial`/`qa12345`):

| Pantalla (URL) | Fallo | Corrección + prueba Pest | Commit |
|---|---|---|---|
| 日別 / 月別シフト管理 (`/admin/operaciones/shifts/day`, `/shifts/month`) en 難波店 y 京都店 | Las filas de `kintai_tb_config` de esas tiendas vienen del backup con el horario por defecto del legacy (08:00–10:00). Los turnos caen fuera del tablero y `add.shift.js` manda `sch[]` con `undefined`; al pulsar 更新 se guardaba `undefined` y el turno se perdía (también en el legacy) | `ShiftBoard::allComplete()`: un turno sin inicio o fin en epoch no se guarda y ese día de ese empleado queda como estaba. El seeder pone el horario de la demo a las tiendas que siguen con 08:00–10:00. Pruebas en `StaffShiftTest` y `DemoSeederTest` | 21b8635 |

Probado sin fallos:
- Las 20 pantallas de operaciones como master y como `qa_partial`: 0 errores 500 o de JS. `qa_partial` recibe 403 en alta, グループ, パスワード, 各種設定 y シフト区分, y solo ve su tienda en el calendario.
- Datos nuevos visibles:
  - ficha con 所属, 役職, dirección y 交通費;
  - tarjeta asignada;
  - 14 empleados en 2 páginas;
  - 12 インフォメーション (se muestran las 10 últimas, por tienda y por 役職);
  - 勤怠 coherente con la jornada de la tienda (09:37 con apertura a las 10:00 → 早出);
  - turnos 締め 17:00–01:00 y solapes (応援).
- **`tool/api`** con la clave local: `getStaffList`, `searchCustomerList` (`keyword`), `getCustomerDetail`, `getRaitenList`, y `getSearchCateFormData` (`NO_DATA`). Con una clave errónea la respuesta sale vacía.
- **API JWT de la tienda móvil:**
  - `/api/auth`: credenciales erróneas → `Invalid User.`, y con las buenas emite el JWT;
  - `shop`, `point`, `mobile_shop/customer/<id>`, `mobile_shop/point`, `mobile_shop/sales_items`;
  - `passcode` por tienda: `04321` acepta `4321`, como el `==` del legacy;
  - sin token: 500 sin cuerpo, como el legacy.
- **g-api:** `appview/photo_gallery` y `visit_history` pasan por el interruptor común `App\Support\GApi`; con `CRM_GAPI_ENABLED=false` no sale ninguna petición. `PhotoAlbumUploader` no llama a g-api: solo devuelve a la app la URL `myAlbumPage`.

Pendiente: las columnas 普通残業/休日残業/休日出勤 de 集計 siguen vacías (pregunta de S2 en `para-japon.md` §3).

**Subidas de archivos** (:8081 en 9cd5981, `master` y `qa_partial`; `laravel.log` revisado tras cada una: solo líneas DEBUG/INFO):

- **Foto del staff:**
  - AjaxUpload: JPG y PNG (se guarda en JPG);
  - un `.txt` lo frena el JS, como el legacy;
  - alta → 確認 → registro con la foto servida en `hp/uploads/c5/staff/<cd>/`;
  - cambio de foto, 画像解除 y baja del empleado QA-S5.
- **各種設定 imagen de fondo:** `thum`, `0` y `moto` se generan y se sirven. Un PDF da el mensaje del legacy (※jpg,bmp,gif,png以外…).
- **`mpa_albumUpdate` (curl):**
  - OK, `err2` (no imagen) y `err1` (sin cd);
  - `tb_photo_album` y las 5 imágenes (`moto`, `l`, `m`, `s`, `ss`), con propietario apache;
  - el comentario japonés llega bien si curl lo manda en UTF-8: el `????` de una prueba era de la consola de Windows;
  - las 2 filas QA-S5 y sus carpetas se borraron al terminar.
- **CSV como `qa_partial`:** 勤怠 diario y CSV de 勤怠一覧, 200 (SJIS). CSV mensual y CSV de staff, 403 (solo master).
- **Fuera de mi alcance:** la インフォメーション no admite imágenes. 帳票 no genera PDF (ni en el legacy: tabla HTML). `apli_temp` es de S4 (`Mypage/AppImageFiles`).
- **Sin fallos nuevos.**

**Resumen S5:** 25 pantallas de operaciones y 4 grupos de API probados con datos. 4 fallos encontrados y corregidos, con prueba: ログインID vacía, JS de day2, datos de 勤怠 incoherentes y turnos `undefined`. Pendiente solo la pregunta de 集計 para Japón.

Web local `http://localhost:8081` (checkout principal en `laravel13`, BD `crmsystem2` con el esquema `signage`). La muestra no se tocó.

## Regresión global sobre `laravel13` 738907f con los datos de las fases A (S1, 2026-11-28)

`Doc/qa/scripts/regresion.js` recorrió `:8081` después de la recarga de S0 (`migrate:fresh` + `bd-legacy.sh` + `db:seed` con los DemoSeeder de los 5 módulos, 05:07 JST). Se abrieron todos los menús, de la cabecera, del lateral y de 予約管理, más las 128 URL de `config/menu`, que coinciden con la lista anterior. Hubo una pasada como master y otra como `qa_partial`. Los diálogos no se aceptan y los enlaces de borrar, reiniciar y logout se saltan.

| Usuario | Pantallas | 500 | En blanco | Error de JS | 404 | 403 |
|---|---:|---:|---:|---:|---:|---:|
| master | 135 | 0 | 0 | 0 | 3 | 7: condiciones que el menú también oculta: `nucleo.maintenance`/`nucleo.shop-create` (4, sin IP de desarrollo), `clientes.ext-shop.enabled` (ポイント管理), `nucleo.maintenance` (CSVインポート) y `operaciones.working-report.enabled` (帳票管理) |
| qa_partial | 133 | 0 | 0 | 0 | 3 | 28: las 7 de master más las que no tiene permitidas: category0 entera (solo master), 顧客新規登録 (1001-2), マイコレ y las imágenes de la app (1035), 求人新規 y 職種 (1023-2), スタッフ新規 y グループ, シフト区分, y 勤怠 パスワード y 各種設定 (solo master) |

- **404**: las mismas tres de siempre, que esperan una decisión y no son fallos nuevos: `smatopi_message.php` y `smatopi_sent_history.php` (スマトピ, F8) y `category7/beacon/beacon_list.php` (ビーコン, en pausa). El enlace externo `https://smatopi.net/login` no se abre (es externo).
- **Log** (`storage/logs/laravel.log` de `:8081`, desde la recarga, solo las entradas `local.*`; las `testing.*` son de la suite que S0 pasa en el checkout principal y comparte el archivo):
  - Ningún error ni excepción. Los dos recorridos (268 pantallas) no dejaron ninguna línea.
  - Intentos de salir: 2 «g-api apagado» de ShopService `setStoreTel` (mi edición de 京都店 en la segunda pasada S1, bloqueada) y 1 «PushTrigger (log)» (`push` cd 9513, a las 05:23: un envío de push de prueba de S3, que no sale porque en local el trigger es el de log).
- **Antes de la recarga** (04:16 y 04:50, en `:8081`), dos errores de permisos de archivos del entorno. Se pasan a S0:
  - `Unable to create a directory at /var/www/storage/app/public/hp/uploads/c6/apli_temp. mkdir(): Permission denied`: subida de imágenes de la app (S4, `app-images`).
  - `file_get_contents(/var/www/storage/app/keys/private.pem): Failed to open stream: Permission denied`: `MobileShopJwt` (S5), que no puede leer la clave privada.
- Auditoría de llamadas externas del código: [llamadas-externas.md](llamadas-externas.md).

## Segunda pasada: `laravel13` 1c56ac2 (2026-11-27)

El mismo script, sobre `:8081` con `laravel13` en 1c56ac2 (más a7d724b, que solo toca documentación). Se hizo `composer install` y no había migraciones pendientes. La lista de URL de `config/menu` se regeneró: ahora son 128 e incluyen 勤怠 (`/admin/operaciones/kintai*`, `working/calendar`, `working/report`).

| Usuario | Pantallas abiertas | 500 | En blanco | 404 | Error de JS | 403 |
|---|---:|---:|---:|---:|---:|---:|
| master | 134 | 0 | 0 | 3 | 0 | 7: condiciones que el menú oculta, `nucleo.maintenance` (5, entre ellas CSVインポート), `clientes.ext-shop.enabled` (ポイント管理) y `operaciones.working-report.enabled` (帳票管理, apagado por defecto) |
| qa_partial | 131 | 0 | 0 | 3 | 0 | 28: las 7 de master más las de sin permiso (category0, 顧客新規, マイコレ, 求人新規/職種, スタッフ新規/グループ, シフト区分, 勤怠 パスワード/各種設定) |

`storage/logs/laravel.log` no registró ninguna línea durante las dos pasadas.

Estado de los hallazgos de la primera pasada:

| Hallazgo | Estado |
|---|---|
| ホームページ管理 y データベース管理 (núcleo) | Corregidos |
| プッシュ通知 フォロー/自動通知新規作成 (404) | Corregidos: el menú apunta a `/admin/promocion/{follow,auto}/…_new?kind=…` (200) |
| 顧客ランク設定, error de JS de `@json` | Corregido: 0 errores de JS |
| ポイント管理 `point_setting.php` (404) | Tiene ruta. Da 403 aquí porque esta BD no tiene `clientes.ext-shop.enabled`, la misma condición que oculta la entrada del menú |
| スマトピ連携 `smatopi_message.php`, `smatopi_sent_history.php` (404) | Siguen en 404: pendientes de la decisión F8 (¿se usa スマトピ?) |
| ビーコン管理 `beacon_list.php` (404) | Sigue en 404: ビーコン en pausa, solo modelos, sin pantallas (provisional) |

Las tres 404 que quedan son las dos pantallas de スマトピ y la de ビーコン, las mismas que figuran como pendientes en [paridad.md](paridad.md). Mientras esperan una decisión, siguen en el menú. El enlace externo `https://smatopi.net/login` no se abre.

## Primera pasada (`laravel13` anterior a la integración de la regresión)

**Método** (`Doc/qa/scripts/regresion.js` con Playwright: plantilla con `__USER__`/`__PASS__`):

1. Se entra como `master` y como `qa_partial`. Para `qa_partial` se copiaron a `crmsystem2` el staff 900, el grupo 900 y sus 9 filas de `tb_kengen` desde `crmsystem2_nucleo` (ver [permisos.md](permisos.md)).
2. Se recorren por anchura todos los enlaces de la cabecera, de システム選択, del menú lateral (con submenús) y de la navegación propia de 予約管理 (`#yoyakuNavi` y sus ventanas `openPopWindow`), empezando por las portadas `system/category0|1|3|5|6|7|9`.
3. Después se abren directamente las 125 URL de `config/menu/*.php`, incluidas las que el menú oculta por permiso o por bandera de módulo.
4. En cada pantalla se anota el estado HTTP, el texto visible (página en blanco si tiene menos de 30 caracteres), los textos de error (`Server Error`, `SQLSTATE`, `Undefined`…), las peticiones XHR, JS o CSS que fallan y los errores de JS.
5. Para no escribir nada se saltan los enlaces de borrar, reiniciar y logout, y `alert`/`confirm` no se ejecutan (`confirm` responde «no»).

**Resultado:**

| Usuario | Pantallas abiertas | 500 | En blanco | 404 | Error de JS | 403 |
|---|---:|---:|---:|---:|---:|---:|
| master | 132 | 0 | 0 | 8 | 1 | 5 (condiciones `nucleo.maintenance` / `nucleo.shop-create`: sin IP de desarrollo, como el legacy) |
| qa_partial | 129 | 0 | 0 | 8 | 1 | 24 (sin permiso: category0, 顧客新規, マイコレ, 求人新規/職種, スタッフ新規/グループ, シフト区分) |

`storage/logs/laravel.log` no registró ningún error durante las dos pasadas: los 404 son URL sin ruta y no se registran.

## Núcleo: corregido en `l13/nucleo`

| URL | Qué pasaba | Arreglo |
|---|---|---|
| `/system/category4/` (pestaña y tarjeta de システム選択 ホームページ管理) | **404**. La pestaña sale porque `tb_base_system` cd 4 está activo, pero category4 se descartó entera (S4: sin consumidor) | `LegacyUi::visibleModules()` oculta el cd 4 igual que el 8 (`BaseSystem::DISCARDED_CD`); NUCLEO.md §2 y `LayoutTest` |
| `/system/category0/config/db_config.php` (menú データベース管理, con `nucleo.maintenance`) | **404** con IP de desarrollo o login de soporte. La pantalla está descartada (editor de BD crudo) pero seguía en el menú | Se quita la entrada de `config/menu/base.php` |

## Módulos: para S0

| Módulo | URL / menú | Qué pasa | Arreglo propuesto |
|---|---|---|---|
| promocion (S3/S4) | `/system/category3/follow/follow_new.php?kind=followPush` (プッシュ通知 › フォロー通知新規作成) | **404**: la URL del legacy no tiene ruta | En `config/menu/promocion.php` usar `/admin/promocion/follow/follow_new?kind=followPush`, que ya responde 200 («フォロー通知登録情報»), o redirigir la URL legacy |
| promocion (S3/S4) | `/system/category3/auto/auto_new.php?kind=autoPush` (自動通知新規作成) | **404**, mismo motivo | `/admin/promocion/auto/auto_new?kind=autoPush` (200, «自動通知登録情報») |
| promocion (S3) | `/system/category3/smatopi/smatopi_message.php`, `smatopi_sent_history.php` (スマトピ連携) | **404**: pendientes en la paridad, «uso por confirmar», pero visibles en el menú en esta BD | Migrarlas o quitarlas del menú hasta decidir |
| clientes (S2) | `/system/category1/rank/customer_rank_list.php` (顧客ランク設定) | **Error de JS** `Syntax error, unrecognized expression: # raitenRankList`: no se puede ordenar la lista de 来店ランク. `ranks/index.blade.php:152` `@json(implode(',', $types))` se compila como `json_encode(implode(', ', $types))`, porque Blade parte los argumentos de `@json` por las comas, así que sale `"kingaku, raiten"` | `{{ Js::from(implode(',', $types)) }}` o `{!! json_encode(implode(',', $types)) !!}`. Es la única `@json` con una coma dentro de una cadena |
| clientes (S2) | `/system/category1/customer/point_setting.php` (ポイント管理, solo con `clientes.ext-shop.enabled`) | **404**: sin ruta | Migrarla o confirmar que es descartada y quitarla del menú |
| terminales (S4) | `/system/category7/beacon/beacon_list.php` (ビーコン管理) | **404**: pendiente (el menú lo avisa: «aún no migradas») | Pendiente de S4 |

Fuera de esta lista: el enlace externo `https://smatopi.net/login` (スマトピ管理画面), que no se abrió.

## Notas

- En esta BD los menús de 端末管理 y 予約管理 salen vacíos para master por las banderas de módulo (igual que en la muestra, ver [diferencias-terminales.md](diferencias-terminales.md)). Por eso se abrieron también las URL de `config/menu` directamente: todas responden 200 salvo las de las tablas anteriores.
- Con `qa_partial` se abren con 200 pantallas cuyo menú se oculta, por ejemplo `karute_new.php` sin permiso de alta. Eso es de permisos, no de esta regresión: ver [permisos.md](permisos.md) y `permisos-*.md`.
