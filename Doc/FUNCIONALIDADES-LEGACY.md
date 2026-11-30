# Funcionalidades del legacy en Laravel 13

**Para Antony.** Responde a esta pregunta: ¿tiene el CRM en Laravel todas las funciones del legacy (`crm2-php8`), salvo las que se dejaron fuera?

- **Mantiene:** S0, sobre `laravel13`.
- **Versión:** 2026-11-30, cierre de la fase de pruebas con datos aleatorios ([plan](planificacion/fase-pruebas-aleatorias.md)).
- **Cómo leer la columna «Verificado con datos aleatorios»:** «sí» = la función se usó con datos aleatorios (varias semillas, 3 perfiles de staff) en pruebas automáticas y en navegador sobre :8081, y dio el mismo resultado que el legacy. El detalle fila por fila está en `Doc/qa/verificacion-<grupo>.md`.

## 1. Respuesta corta

**Sí, salvo 7 funciones que esperan respuesta de Japón o una decisión tuya.**

| Qué | Cuántas | Detalle |
|---|---:|---|
| Pantallas, endpoints y scripts del legacy inventariados (dentro del alcance) | 624 | Una fila por pantalla, endpoint o script en las tablas de paridad de `Doc/diseno/*.md` |
| Migradas a Laravel | **475** | Sección 3 |
| Pendientes | **7** | Sección 4: スマトピ (2), ビーコン (4) y `get_shukei_data` (1) |
| Descartadas con motivo | 142 | Sección 5. La mayoría son copias, código roto o cosas que solo usaba algo fuera de alcance. **10 son decisiones técnicas** que conviene que confirmes (5.1) |
| Verificadas con datos aleatorios | **todas las migradas** | Sección 3b. Salieron 12 fallos, en 27 pantallas, y están todos arreglados con su prueba. Solo 2 tareas programadas de rango no se pudieron probar con estos datos; tienen su prueba Pest |

**Comprobación cruzada (S0, 2026-11-30).** Se recorrieron los 2441 archivos `.php` del legacy.

- Quitando lo que está fuera de alcance (sección 2) y las librerías, quedan **1372**.
- Los 1372 aparecen en alguna tabla de paridad. **Ningún archivo del legacy quedó sin revisar.**

**Pruebas actuales.**

- Suite Pest completa en serie (2026-11-30, `laravel13` 23bf740): **1213 en verde y 5 omitidas**, sin fallos. Antes de esta fase eran 1159; las 54 nuevas son los recorridos con datos aleatorios y las pruebas de los arreglos. De las 5 omitidas, 2 esperan una decisión: el grupo desactivado y el token de `r/` (contrato con la app). Las otras 3 comprueban la política de ImageMagick (`docker/policy.xml`), que no está montada en el contenedor de :8081; con la política montada pasan, y la imagen de producción ya la copia (DESPLIEGUE, punto 4).
- Revisión de seguridad hecha por cada sesión y repetida por otra sesión, en los cinco grupos.
- Rendimiento medido con 50.000 socios.
- Seis pasadas de regresión en navegador sobre :8081. La sexta, con los datos aleatorios, no dio errores 500 ni de JS. Solo encontró un fallo medio, ya arreglado: la caché del navegador de `add.shift.js` (S5).
- Detalle en [MIGRACION-LARAVEL13.md](MIGRACION-LARAVEL13.md) §7b.

## 2. Fuera de alcance (lo que dijiste no trabajar)

| Qué | Legacy | Decisión |
|---|---|---|
| Sitio web viejo | `hp/` (387 archivos) | Fuera de alcance |
| Panel `admin/` y su BD `admin` | `admin/` (160 archivos) | Fuera de alcance |
| 女の子管理 | `system/category8` | Fuera de alcance |
| POS | `system/category11`, terminales `CRMPOS-<id>` y la conexión con los servidores POS de las tiendas | Fuera por ahora (Antony, 2026-11-26) |
| SNS | `system/category12` | Fuera por ahora |
| touchcation (quiosco táctil) | `touchcation/` (305 archivos) y `system/category7/kiosk/` | Fuera por ahora |

**Lo que arrastra esa decisión.** Algunas pantallas que sí están dentro del CRM solo servían a algo de esta lista, así que también se quedaron fuera. Son las clases (a) y (b) de la sección 5.

## 3. Funciones migradas, por módulo

Cada línea agrupa las pantallas de un área del menú. El detalle por archivo (ruta Laravel, controlador, tablas y notas) está en el documento de diseño enlazado.

### 3.1 基本情報管理 (category0) y núcleo — S1 · [diseño](diseno/nucleo-base.md)

| Área | Funciones | Estado | Verificado con datos aleatorios |
|---|---|---|---|
| Núcleo | Login y logout del personal, cambio de tienda, layout y menú del legacy, permisos por grupo (`cKengen` → Gates), asistente de primer acceso, お問い合わせ | hecho | sí |
| 基本情報管理 | 基本情報管理トップ · 店舗検索・一覧 · 店舗・営業所詳細 · 店舗登録情報 · 店舗削除 / 取り消し · 店舗グループ · 基本情報確認・変更 · 基本情報登録 · 機能設定 · 権限管理 · ショートカット管理 · エリア管理 · 郵便番号 | hecho (16/16) | sí |
| Mantenimiento (solo master) | 権限項目管理 · システム管理 · CRM端末管理 | hecho | sí |

### 3.2 顧客管理, 売上 y 予約 (category1, category2, category9) — S2 · [diseño](diseno/clientes-ventas-reservas.md)

| Área | Funciones | Estado | Verificado con datos aleatorios |
|---|---|---|---|
| 顧客一覧・検索 | 顧客管理トップ · 顧客一覧・検索 · 来店処理 · 表示・検索・CSV項目設定 · 顧客追加情報設定 (categorías y campos) · 顧客グループ設定 · 顧客レベル · 初回来店動機項目設定 · ポイント管理 · ポイント利用一覧 · CSVインポート · CSV de clientes · 顧客情報集計 · UID関連付け解除 | hecho (20) | sí |
| Ficha del cliente | 顧客新規登録 · 確認 · 登録情報 · 復元 · 削除 · 追加情報; pestañas 顧客情報 · 個人情報/法人情報 · 販促用情報 · 来店履歴 · マイクーポン · ポイント · 関連情報 · スタンプ · 購買履歴 · 予約状況 · 紹介実績 · 有料会員状況; 来店履歴の追加・修正 · カルテ · マイアルバム (fotos) · 有料会員 | hecho (29) | sí |
| 美容 | 予約カテゴリー管理 · 施術カテゴリー登録・削除 · カルテ詳細 | hecho (4) | sí |
| 初期設定 | カードリーダーモード設定 · カード管理 · コメント設定 · 学年設定 · クラス設定 | hecho (5) | sí |
| 入退室 | 入退室一覧 (calendario y lista) | hecho (2) | sí |
| 顧客ランク | 顧客ランク設定 (金額 y 来店) · 顧客ランク振り分け設定 · tarea programada | hecho (7) | sí; las 2 tareas programadas de rango, solo con su prueba Pest |
| 集計 | 集計ツール · モデル集計 1 y 2 · 【会計金額】集計 · 【ポイント】集計 · 【会計金額】集計 (スタンプ) · csv出力管理画面 | hecho (7) | sí |
| 売上 (`karute_menu`) | 売上データ作成 · 売上追加・修正・削除 · メニュー管理 · 割引管理 · 経費管理 · スタッフ別集計 · 日報・週報・月報 | hecho (9) | sí (arreglado: importe enorme en メニュー y 割引 daba 500) |
| 販売管理 (category2) | 販売管理トップ · 商品検索・一覧 · 商品新規登録 / 編集 / borrado | hecho (5) | sí (arreglado: código fuera de rango daba 500) |
| 予約管理 (category9) | 予約表 · スタッフ別予約表 · 予約 (時間選択, 顧客情報入力, registro) · 受付日設定 / 予約受付削除 · 予約項目管理 · 予約項目カテゴリ管理 · 設備管理 · スタッフ施術管理 · フリー予約設定 · 予約設定 (店舗, フォーム, 機能, 注釈) · 予約一覧 (店舗毎予約数 y lista) · 年間カレンダー · 予約一覧出力 y CSV · 予約プリント · 顧客関連づけ | hecho (25) | sí |
| 予約管理 (category3/reservation) | 予約新規登録 (búsqueda, confirmación, final) · 予約・来店一覧 · 予約一覧 · 予約詳細 · cambio de estado · borrado · 予約カテゴリ · 予約項目設定 · 予約機種一覧 | hecho (11) | sí |
| Reserva web pública | `r/` y `reserve/` (formulario, confirmación y final, mismo contrato) | hecho (7) | sí |

### 3.3 販売促進管理 (category3) — S3 · [diseño](diseno/promocion.md)

| Área | Funciones | Estado | Verificado con datos aleatorios |
|---|---|---|---|
| お知らせ配信 (`mail_mag`) | 発行条件選択 · 新規メール配信 (confirmación y registro) · 予定配信お知らせ一覧 · 予定配信メール編集 · 配信解除 · 過去配信お知らせ一覧 y 詳細 · 配信先一覧 · クリックカウンタ · テンプレート管理 y カテゴリ · テストお知らせアドレス管理 · メールマガジン基本情報 · マイコレ登録用QR / メルマガ用QR (impresión) | hecho (22) | sí |
| デコメール | 発行条件選択 · 新規デコメール · 予定配信一覧 · 過去配信一覧 · クリックカウンタ · 配信解除 | hecho (6) | sí |
| 自動お知らせ | 新規作成 · 確認 · 配信条件選択 · 設定一覧 · 編集 · 配信解除 | hecho (7) | sí |
| フォローお知らせ | 新規作成 · 確認 (clientes que encajan hoy) · 設定一覧 · 編集 · 配信解除 | hecho (6) | sí |
| リマインダ | 新規作成 · 確認 (reservas afectadas) · 設定一覧 / 編集 / 解除 | hecho (3) | sí |
| プッシュ通知 | 発行条件選択 · 新規作成 · guardar, pausar y anular · socio de prueba · 予定 / フォロー / 自動通知設定一覧 · 過去配信内容一覧 y 詳細 · プッシュ履歴 | hecho (10) | sí |
| DM発行 | DM発行 · 宛名ラベル A4×12 | hecho (2) | sí |
| 新着情報 | 新着情報管理 · 新着情報登録 | hecho (2) | sí |
| アンケート | 一覧 · 過去配信一覧 · 新規 · 修正 · 発行, borrado y copia · 詳細 y 部品 (必須, ▲▼, 発行条件) · 発行 (条件 → 内容 → 確認 → 登録) · アンケートテスト · 回答解析 · 回答一覧 · 回答CSV · クリックカウンタ | hecho (18) | sí |
| お客様アンケート | 新規 y 項目 · 一覧 · encuesta activa · 本登録 · 回答一覧 y 詳細 · 返信メール | hecho (8) | sí |
| マイクーポン | 新規 / 修正 · 一覧 · 詳細 · borrado · 使用ランキング · 利用数確認 y 詳細 · クリックカウンタ · 新規メール配信 · 過去クーポン配信一覧 / 詳細 | hecho (11) | sí |
| ポイント | ポイント仕様管理 · ポイントルール (一覧, 新規, 修正, borrado) · ポイント集計 · ポイント一括付与 · plantillas de aviso de caducidad (前通知, 失効通知 y múltiple) · tarea programada | hecho (11) | sí |
| スタンプ | スタンプデザイン管理 · スタンプ仕様管理 · スタンプルール (一覧, 新規, 修正, borrado) · クーポンお知らせ機能管理 · plantillas de aviso de caducidad · tarea programada | hecho (10) | sí |
| 来店履歴 | 来店履歴一覧 · 一覧 (日別) · 個別来店履歴 · CSV · カードリーダ設定 | hecho (5) | sí |
| Motor común | Envío por cola (`SendMailmagJob`), Scheduler (sustituye a los cron del legacy), CSV y fragmentos compartidos | hecho (11) | sí |

### 3.4 マイページ管理 (category6), 端末管理 (category7) y reproductores — S4 · [diseño](diseno/contenido-terminales.md)

| Área | Funciones | Estado | Verificado con datos aleatorios |
|---|---|---|---|
| マイページ | マイページ管理 · マイコレ管理 · カバーフロー画像 · バナー画像 · HOMEメインイメージ · サムネイル画像 · マイページデザイン · オススメ管理 · 求人情報 (新規, 一覧, 詳細, 修正, 削除) · 求人職種管理 · ガチャリン管理 | hecho (15) | sí |
| 端末管理 | 端末管理 · ペーパーサイネージ (カード, 新規, 編集, 集計, 集計CSV) · 放映素材 (一覧, 新規, 詳細, 修正, 削除) · 放映プログラム (一覧, 新規, 詳細, 修正, 削除) · ディスプレイ (一覧, 新規, 詳細, 修正, 削除) · `floormap.xml` · 端末管理 (FeliCa) · カード管理 | hecho (25) | sí (465 pantallas en navegador con 3 perfiles; arreglado: editar de otra tienda daba 404 en vez de volver a la portada) |
| Reproductores (`signage/`, `digitalsignage/`) | ホーム · 端末一覧 · パッケージ一覧 · サイネージ管理 (ciclos, imagen, vídeo, archivo, 17 diseños de marco) · sondeo de cambios · vista previa · GoTel管理 · 請求書 · 領収書 · programa y sondeo XML · cupones impresos y táctiles (5 tipos) · ルーレット · スロット · mapa de planta + 求人 | hecho (30) | sí |

### 3.5 業務支援管理 (category5) e integraciones — S5 · [diseño](diseno/operaciones-integraciones.md)

| Área | Funciones | Estado | Verificado con datos aleatorios |
|---|---|---|---|
| スタッフ管理 | スタッフ新規登録 · 登録情報 · 一覧 · 削除 · 復活 · カード解除 · スタッフグループ設定 · 検索項目設定 · インフォメーション管理 · CSV · foto | hecho (16) | sí |
| 勤怠管理 (terminal) | 日付別勤怠データ一覧 · 新規追加 · 編集 · borrado de marca y de día · 端末パスワード変更 · 各種設定 · シフト区分管理 · CSV diario y mensual | hecho (12) | sí |
| 勤怠一覧 / 集計 | 勤怠一覧 (calendario, día, NG sin salida) · 勤怠情報 · スタッフ一覧 mensual · スタッフ勤怠集計一覧 · 日別シフト管理 (帳票) · CSV mensual | hecho (10). Los cálculos de 普通残業, 休日残業, 休日出勤 y 休出勤合計 reproducen el legacy, pero Japón tiene que confirmarlos | sí |
| スケジュール | 日別シフト管理 · 月別シフト管理 | hecho (2) | sí |
| 初期設定 | 営業日設定 · menú | hecho | sí |
| API JWT (tienda móvil) | `/api/auth` · `customer` · `shop` · `point` · `mobile_shop/*` (socios, pago, passcode, puntos, canje, artículos) | hecho (13), mismo contrato | sí |
| API de la app マイページ | `mpa_corresponding` · `mpa_getTopBanner` · `mpa_getCoverFlow` · `mpa_albumUpdate` · `mpa_setraiten` | hecho (5) | sí |
| `appview/` (WebView de la app) | クーポン (detalle, uso, usados) · スタンプ · 来店履歴 · QR · 会員ID · フォトギャラリー · 会員ページ · alta (formulario, confirmación, final) · vinculación · cambio de datos · 問診表 · プライバシーポリシー | hecho (20) | sí |
| `tool/api` y CTI | Búsqueda de cliente, ficha, 来店 (lista, detalle, alta, edición), staff; ventana CTI | hecho (12), mismo contrato (sin autenticación como el legacy; documentado en `para-japon.md`) | sí |
| Utilitarios | `/version/crm_version.php` · `/ptag/<ID>` · `/air/*.xml` · `air_info_out` | hecho (4) | sí |

## 3b. Resultado de la verificación con datos aleatorios

**Cómo se probó.**

- **Datos:** cada sesión escribió un generador (`database/seeders/Aleatorio/`) con todos los estados y banderas, las 4 tiendas y la master, textos al largo máximo, kana de medio ancho, kanji poco comunes, emoji, fechas límite (29/02, fin de mes, cambio de año) e importes 0. `AleatorioSeeder` (S1) los llama en orden e imprime la semilla; con `CRM_SEED=<n>` se repite exactamente el mismo caso.
- **Pruebas automáticas:** cinco `tests/Feature/Recorrido/*RecorridoTest.php`. Recorren **todas las rutas** de cada módulo como master, como 店長 de una tienda y como staff con permisos limitados, y además los POST principales con datos válidos e inválidos y los cálculos comparados con la fórmula del legacy (puntos, sellos, ポイント集計, 日報, スタッフ別集計, 勤怠, CSV en Shift_JIS). Cada sesión las pasó con entre 3 y más de 40 semillas distintas.
- **Navegador:** en :8081 con los datos de los 5 módulos (`CRM_SEED=20261130`: 711 clientes, 29 staff, 9 tiendas, envíos, cupones, encuestas, señalización y 勤怠). Cada sesión recorrió sus pantallas con JS (calendarios, AJAX, ▲▼, subidas, editores) y los tres perfiles. Después S3 hizo una regresión final.

| Módulo | Filas comprobadas | Verificadas | Fallaban → arregladas | Diferencia documentada | Sin probar con datos aleatorios | Informe |
|---|---:|---:|---:|---:|---:|---|
| Núcleo (S1) | 25 | 25 | 0 | 0 | 0 | [verificacion-nucleo](qa/verificacion-nucleo.md) |
| Clientes, ventas y reservas (S2) | 150 | 146 | 2 | 0 | 2 (tareas de rango, con su prueba Pest) | [verificacion-clientes](qa/verificacion-clientes.md) |
| Promoción (S3) | 141 | 132 | 0 | 0 | 9 (son de S2 y S2 las verificó en su informe) | [verificacion-promocion](qa/verificacion-promocion.md) |
| Contenido y terminales (S4) | 70 | 70 | 0 | 0 | 0 | [verificacion-contenido](qa/verificacion-contenido.md) |
| Operaciones e integraciones (S5) | 98 | 83 | 12 | 1 (JSON de `tool/api` sin escapar, contrato) | 2 (`zip.php`, verificado por S1; `get_shukei_data`, pendiente de Japón) | [verificacion-operaciones](qa/verificacion-operaciones.md) |

**Fallos encontrados en la fase (todos arreglados, cada uno con su prueba):**

1. 顧客グループ, 来店動機 y 顧客レベル: faltaba la flecha ▼ para ordenar (S2).
2. Ventana emergente de registro (`popInline.js`): al cerrar perdía el puerto y saltaba a otra dirección (S1). En producción, con el puerto 80, no se notaba.
3. ポイント集計 sin periodo: mostraba «null ～ null» en lugar de 「未設定」 (S2).
4. Diálogo 例外顧客: 戻る y 次へ daban 404 (S3).
5. Editar un 素材, una プログラム o una ディスプレイ de otra tienda daba 404 en lugar de volver a la portada de 端末管理 como el legacy (S4).
6. 商品管理: borrar o editar con un código fuera de rango daba error 500 (S2).
7. メニュー管理 y 割引管理: un importe enorme daba error 500; ahora vuelve sin grabar, como el legacy (S2).
8. 予約管理 simple: intentaba enviar el correo a direcciones mal formadas (S2).
9. 勤怠 y シフト (12 pantallas): los nombres de staff y tienda salían escapados dos veces, por ejemplo `&amp;` (S5).
10. メモ de シフト: se estropeaba al guardar dos veces (S5).
11. appview: dos imágenes del legacy daban 404 (S5).
12. シフト: el navegador seguía usando la copia vieja de `add.shift.js` y el primer 更新 guardaba `%26` y `%2F` en la メモ; ahora el script lleva versión (S5, en la regresión final).

También se corrigieron los generadores de datos de prueba, que guardaban los teléfonos con guiones. El legacy, y Laravel, los guardan sin guiones, y así es como los busca el CTI de la centralita.

## 4. Pendientes (7)

Ninguna depende de trabajo nuestro. Esperan un dato.

| Función | Legacy | Espera a | Qué falta |
|---|---|---|---|
| スマトピ連携: メッセージ作成 | `category3/smatopi/smatopi_message.php` y sus AJAX | Antony | Saber si se usa スマトピ. Si se usa, hay que migrarla |
| スマトピ連携: メッセージ送信履歴 | `smatopi_sent_history.php` y su AJAX | Antony | Ídem |
| ビーコン管理 | `category7/beacon/beacon_list.php` | Japón | Si las ビーコン siguen activas. Los modelos sobre la conexión `beacon` ya existen; faltan las pantallas |
| ビーコン詳細 | `beacon_detail.php`, `ajax_beaconSave.php` | Japón | Ídem |
| ビーコン端末一覧 | `beacon/terminal_list.php` | Japón | Ídem |
| ビーコン端末詳細 | `terminal_detail.php`, `ajax_terminalSave.php` | Japón | Ídem |
| Exportación de 集計 al servidor POS | `exp_cmd/cron/get_shukei_data.php`, `get_shukei_data2.php` | Japón | Escribe en otro servidor (203.183.91.218) con la clave del POS y no se sabe quién lo llama |

## 5. Descartadas (142) y por qué

| Clase | Qué significa | Ejemplos |
|---|---|---|
| (a) Fuera de alcance por Antony | POS, SNS, touchcation | `ajax_connectPos*`, `mpa_customerSync`, `setPosdomain`, `pos_session`, `kiosk/*`, recordatorios `posyoyaku`, `version/*` y las 6 APK del quiosco |
| (b) Solo lo usaba algo fuera de alcance | Pantallas del CRM cuyo único consumidor era `hp/`, la BD `admin` o touchcation | Todo **ホームページ管理** (category4, 20 filas) y en マイページ管理 `user_hp/*`, `shop_hp/*`, `digital_catalog/*` (15), que solo alimentaban `hp/` · `appview/introduction`, `detail_view`, `reservation` (leen la BD `admin`) · `quick_reservation` y la カード/FeliCa de category5 (fichaje en touchcation) |
| (c) Copias y duplicados | El mismo código en dos sitios; se migró una vez | `category1/customer/karute_*` y `biyou/karute_*` (copias de `inc/`) · `category4/stamp/*` · `mail_future_test` · `schedule.php` |
| (d) Roto o sin enlace en el legacy | Nadie podía llegar a ello o daba error | `yoyaku_new*` (columna inexistente) · cupón-imagen antiguo `coupon/*` (sustituido por マイクーポン) · `pit_coupon*` · `contents_recover_confirm` · archivos vacíos · micro-sitio `immovables` (otro sistema) · `instagram/` (API retirada) · guía de web-app para iPad |
| (e) No es pantalla | Lo hace ahora un servicio, el Scheduler, una cola o un parcial Blade | `mailsoushin.php` → `MailSender` · `mail_sche_send.php` y `cron/regenerateCronJob.php` → Scheduler · paginadores e `inc/page.php` → parciales · `csv_file_del.php` → `StreamedResponse` sin archivo temporal · `exp_cmd/verUp/*` (actualizadores viejos de esquema) |
| (f) Decisión técnica que quita algo visible | Se quitó por seguridad o porque hay una herramienta mejor | Ver 5.1 |

### 5.1 Para que confirmes (clase f)

Son funciones que tenía el legacy y que se quitaron por seguridad o porque ya no sirven. Las 6 primeras solo las veía el personal de desarrollo o soporte (`$is_develop` o `support_login`), nunca el cliente.

| # | Legacy | Qué hacía | Qué se decidió | Si lo quieres de vuelta |
|---|---|---|---|---|
| 1 | `category0/config/db_config.php`, `ajax_tb_config.php` (データベース管理) | Editor de tablas de la BD en crudo, en el menú lateral | Quitado: permite cambiar cualquier dato sin control. Se usa una herramienta de BD | No se recomienda |
| 2 | `config/system.php` → 初期化 (`act=init_all`) | Botón de システム管理 que reinicializaba la BD | Quitado por peligroso | No se recomienda |
| 3 | `config/system.php` → `db_export*.php`, `system_file_export.php` (エクスポート/同期) | Copiaba la BD y los archivos a otro servidor `*.crm-s.net` | Lo sustituyen la copia programada con `pg_dump` y el despliegue ([DESPLIEGUE.md](contratos/DESPLIEGUE.md)) | Se puede rehacer como descarga solo para master |
| 4 | `config/system.php` → `upfile_fix.php` (アップロードファイル初期化) | Borraba todas las subidas (`hp/uploads`) | Quitado por peligroso | No se recomienda |
| 5 | `config/backup.php`, `export_all.php`, `db_fix*.php`, `dbphp_fix.php`, `change_html_*` | Copias manuales y scripts de arreglo de una sola vez | Quitados (copia con `pg_dump`) | — |
| 6 | `category3/visit/fix_visit_stats.php` | Script que recalculaba estadísticas | Bloqueado con 403: es peligroso | — |
| 7 | `category1/customer/customer_export.php` | Volcado de cualquier tabla a CSV | Quitado por riesgo. Las 5 tablas maestras sí se exportan (`admin.clientes.table-export`, solo con el permiso de mantenimiento) | Ampliar la lista de tablas permitidas |
| 8 | 放映素材 (`screen_saver_*`) y el reproductor `digitalsignage` | Vista previa y reproducción de 素材 Flash (SWF/FLV) | Sin vista previa; el reproductor HTML5 los salta y no se aceptan subidas `.swf`. Flash ya no existe en los navegadores. La ルーレット y la スロット se rehicieron en HTML5 | Habría que convertir los SWF a vídeo o HTML5 |
| 9 | `signage/` サイネージ管理 (ファイル) | Subir archivos `.swf` | Fuera de la lista blanca de subida, por el mismo motivo y por seguridad | Ídem |
| 10 | `ipad/index.php`, `downLoadInfo.php`, `otherBrowser.php` | Guía estática «ホームへダウンロードしてください» para añadir el CRM a la pantalla de inicio del iPad | No se migró: obsoleta y sin enlaces desde el CRM | Se copian las 3 páginas tal cual, sin lógica |

**Dudosas, clasificadas como código sin uso (d):**

- `digitalsignage/html/recipe/*`: una página de recetas de demostración sin datos. Se rehace si el cliente la usa.
- El enlace 不動産管理: lleva a otro sistema.

**Otro punto a vigilar.** Las páginas `appview/introduction.php` y `detail_view.php` las abre la app desde la BD `admin`. Si la app de producción todavía enlaza a ellas, darán 404. Se aclara con el volcado de la BD `admin` que se pidió a Japón.

## 6. Diferencias con el legacy que sí se hicieron

Los cambios de comportamiento frente al legacy (arreglos de seguridad que se notan, fallos del legacy corregidos y contratos que se dejaron igual aunque tengan agujeros) están en [qa/para-japon.md](qa/para-japon.md). Los más visibles:

- Escapar HTML que el legacy imprimía tal cual.
- Bloquear el acceso entre tiendas cambiando el `cd` en la URL.
- `/api/auth` ya no acepta `true` como contraseña.

## 7. Qué falta para dar esto por cerrado

1. **Fase de pruebas con datos aleatorios: cerrada** (sección 3b). Para repetirla, `CRM_SEED=<n> php artisan db:seed --class=AleatorioSeeder` sobre una BD con `DemoSeeder`, y los `tests/Feature/Recorrido/*`.
2. **Respuestas de Japón:** ビーコン, `get_shukei_data`, volcado de la BD `admin`, cálculos de 勤怠 y si sigue activo `b.g-api.net`.
3. **Respuestas tuyas:** スマトピ, la tabla 5.1 y el grupo desactivado (hoy, como en el legacy, un empleado con el grupo desactivado recibe todos los permisos).
4. **Despliegue:** aplazado por decisión tuya (2026-11-30).
