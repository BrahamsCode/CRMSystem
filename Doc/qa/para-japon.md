# Para Antony y Japón: informe consolidado de la migración

S5, 2026-11-27, sobre `laravel13` (8e0f4e2, 931 pruebas en verde); §3 y §5 al día con las respuestas de Antony (05cca12). Fuentes: secciones «Decisiones» y «Pedidos» de `Doc/coordinacion/S0…S5-*.md`, los diseños de `Doc/diseno/` y `Doc/qa/`. Una línea por punto: **qué** — sesión, archivo de origen.

Base común (Antony, 2026-11-26): misma BD (`crm2019`) y misma UI que el legacy; `hp/`, `admin/`, POS (category11), SNS (category12) y touchcation quedan fuera.

## 1. Cambios de comportamiento: fallos del legacy que Laravel corrige

### Núcleo y configuración (S1)
- CRM端末管理 「設定する」 no guardaba nada (comillas en la clave `tb_access_mapping[0]['cd']`, UPDATE a `cd = 0`); ahora guarda tienda y On/Off y da de baja las シリアル marcadas — S1, `diseno/nucleo-base.md`.
- `redirectToSslPage` ya no baja de HTTPS a HTTP — S0, `coordinacion/S0-coordinador.md`.
- `select.php` sin efectos secundarios en cada carga (sync POS, normalizar fechas, insertar `tb_koumoku`/`tb_kengen_contents`, お知らせ de `b.g-api.net`) — S1, `coordinacion/S1-nucleo.md`.
- La sesión guarda una huella HMAC de `login_pass`, no la clave en claro; login con límite de 20 intentos/min — S1, `coordinacion/S1-nucleo.md`.
- El asistente de primer acceso (`system/config.php` → `config_register.php`) solo funciona mientras la empresa no tiene nombre. En el legacy seguía abierto y cualquier staff con sesión podía cambiar la clave del master. Ya registrada la empresa, el GET manda a システム選択 y los POST dan 403 — S1, `qa/seguridad-nucleo.md` #1.
- El login de soporte (`extsupport`/`Relation`) valida la clave con el dominio de `APP_URL`, no con la cabecera Host (en el legacy, un Host falso dejaba entrar como master con una clave de soporte de otro cliente). Además, límite de 100 intentos/hora por usuario y 権限管理 solo guarda por POST — S1, `qa/revision-cruzada-nucleo.md` #2, #4 y #6.
- `/hp/uploads/` sirve cada archivo con el tipo de su extensión y pone `Content-Security-Policy: sandbox` a lo que no sea imagen, vídeo, audio, PDF, CSS o JS, o no cuadre con su extensión (no ejecutan scripts en el dominio del CRM), y `ajax_picupload.php` rechaza imágenes de más de 40 MP — S1, `qa/seguridad-nucleo.md` #2 y #3.
- El calendario de fecha de カルテ, フォトアルバム y 予約管理 (simple) ya no usa YUI 2 (YahhoCal): era la causa del aviso «Permissions policy violation: unload» y del CSS que chocaba con la UI moderna. Mismo campo y mismo formato (`2009/12/01`). **Los festivos en el calendario no se muestran**: `GCalHolidays.js` los pedía a la Calendar Data API v2 de Google, cerrada en 2014, así que en el legacy tampoco salían desde entonces — S1, `contratos/UI-MODERNA.md` §4.

### Clientes, ventas y reservas (S2)
- Permisos comprobados en el servidor (alta, edición, borrado, CSV); el legacy solo ocultaba botones — S2, `coordinacion/S2-clientes.md`.
- `r/ajax_reserveDelete.php` solo anula reservas del socio de la sesión (el legacy anulaba cualquier `cd`) — S2, `diseno/clientes-ventas-reservas.md`.
- 予約一覧 con varias tiendas muestra 「全N件」 (vacío en el legacy por una variable sin definir) — S2, `diseno/clientes-ventas-reservas.md`.
- 売上データ作成 lista el personal de la tienda elegida (el legacy fijaba `shop_cd = 1`) — S2, `coordinacion/S2-clientes.md`.
- Categoría de menú vacía = NULL (el legacy guardaba 0 y ocultaba los menús) — S2, `coordinacion/S2-clientes.md`.
- Si falta `tb_felica_mode cd=2`, se crea al guardar (el legacy no guardaba, sin aviso) — S2, `coordinacion/S2-clientes.md`.
- El filtro de メール desde informes lo arma el servidor (el legacy aceptaba SQL del navegador) — S2, `coordinacion/S2-clientes.md`.
- 売上管理 (作成, 削除, メニュー/割引/経費, 集計) exige por URL el permiso que pide el menú (`[1033]`); el legacy solo ocultaba el enlace — S2, `qa/seguridad-clientes.md`.
- Un empleado no master ya no puede, cambiando el `cd` de la URL o del AJAX, borrar ventas, ver la スタッフ別集計 de personal ni los 予約数 de otra tienda, ni abrir, cambiar, mover o cancelar reservas (予約表 y 予約管理 simple) o categorías de otra tienda. El legacy solo limitaba la pantalla — S2, `qa/seguridad-clientes.md`.
- `promocion:paid-member-point` ya no escribe en el log el nombre ni el 会員番号 del socio (solo el `cd`) — S2, `qa/seguridad-clientes.md`.
- スタンプ仕様: guardar el 間隔 siendo no master ya no pone a 0 el máximo de sellos de la マイページ ni el bonus de registro, ni vuelve la visualización a 店舗別表示 (el legacy escribía esos campos aunque el formulario no los enviara). Los ajustes que solo ve el master (還元, caducidad, horas, aviso) solo los guarda el master, y las reglas y la クーポンお知らせ de otra tienda ya no se tocan por `cd`/`tb_shop_cd` — S2, `qa/revision-cruzada-promocion.md` #3–#6.

### Promoción (S3)
- Detalle y ranking de cupones: `kaiseki_disp()` y `couponKubunDisp()` fallaban (`pg_query(['connect'], …)`) con usos o cupones de メルマガ — S3, `diseno/promocion.md`.
- フォロー: los días se validan en el servidor (el legacy los validaba en JS y los metía en el SQL) — S3, `diseno/promocion.md`.
- Push 停止/起動/修正 solo para master (en el legacy `$kengenNo` no estaba definido) — S4/S3, `coordinacion/S4-contenido.md`.
- `aterna_a4_12.php` (`kaiin_master` → `tb_customer`), `daycsv_download.php` vacío, consultas de `anketo2` y gráficas de Google retiradas (→ `Chart.min.js`) — S3, `diseno/promocion.md`.
- Endurecimiento (2026-11-30): el personal que no es master ya no abre, edita, anula, borra ni descarga envíos, cupones, reglas de puntos ni direcciones de prueba de otra tienda escribiendo el `cd` en la URL (el legacy solo filtraba las listas); 予定解除 exige el permiso de borrado (n-4) también en el servidor; las subidas de imagen de お知らせメール y 新着情報 solo aceptan imágenes reales (JPEG/GIF/PNG, y SWF en 新着情報) de hasta 10 MB — S3, `qa/seguridad-promocion.md`.
- Reglas de puntos y sellos 「毎月○○日指定」 (tipo 4) con una fecha que no es hoy: `Point::getPointCount` y `cStamp::getStampCount` comparaban con `date("j")` (el día de hoy) aunque recibieran otra fecha, así que un 来店履歴 registrado a posteriori (`kanren_record_register.php`) tomaba la regla del día en que se registraba; ahora se usa el día de la visita (`PointRuleResolver`). El resto de la fórmula coincide con el legacy en el recorrido con datos aleatorios — S3, `qa/verificacion-promocion.md`.

### Contenido y terminales (S4)
- 電子看板: 最後に追加 usaba una columna inexistente; `movie_contents_category` borraba de `contents_category`; franja `hh24:mm` (mes en lugar de minutos) — S4, `diseno/contenido-terminales.md`.
- ICカード管理: OFFSET negativo, paginación que perdía la búsqueda, OR ignorado, «フェリカ未登録» enviado siempre, 削除 que enviaba otro formulario, fechas vacías como 1970 — S4, `diseno/contenido-terminales.md`.
- 職種 vacío con una sola tienda; borrado de imagen que dejaba derivados; 【応募資格】 del XML — S4, `diseno/contenido-terminales.md`.
- Endurecimiento (2026-11-30), `qa/seguridad-contenido.md` — S4:
  - アンケート管理 y 来店履歴管理 exigen su permiso (1011 / 1012) en el servidor; el legacy solo ocultaba el menú.
  - 求人: quien no es master ya no abre, edita ni borra los de otra tienda cambiando el `cd`.
  - Los nombres de contenido, terminal y paquete de `signage/` y la URL de ペーパーサイネージ ya no ejecutan HTML.
  - Un texto de プッシュ通知 que acaba en `.jpg` ya no se trata como imagen (solo nombres de archivo `[A-Za-z0-9_.-]`).
  - Las subidas de S4 se cortan a 64 MB (el límite del servidor legacy); `signage/upload` comprueba que el contenido sea imagen o vídeo.
  - プッシュ通知: 停止/起動/解除 y 修正 de las reglas programadas/フォロー/自動 son solo del master también en el servidor (el legacy solo ocultaba los botones); el detalle de un envío de メール desde プッシュ配信履歴 pide lo mismo que 過去配信 (revisión cruzada de S5, #1 y #2).

### Operaciones e integraciones (S5)
- Calendarios que saltaban a **enero de 1970** (営業日設定, 勤怠): no se reproduce — S5, `qa/diferencias-operaciones.md`.
- 勤怠管理: editar/borrar marcas y los ajustes del terminal ya exigen master (el legacy solo ocultaba los botones); la edición actualizaba cualquier marca por `cd`; la ステータス mostraba marcas borradas; en la UI clásica 削除 fallaba (sin jquery.alerts); el CSV sumaba 24 h a 外出/戻り según otra marca — S5, `coordinacion/S5-operaciones.md`.
- `appview/coupon_control.php act=use` daba **500** (constante `N` sin definir) y no usaba el cupón; aquí lo usa — S5, `tests/Fixtures/integraciones/README.md`.
- `appview/member_complete.php`: el INSERT nombra 8 columnas que no existen en la BD y **no guardaba nada**, pero mostraba 登録完了; aquí guarda — S5, `coordinacion/S5-operaciones.md`.
- `appview/member_regist.php` con sellos de bienvenida (`touroku_bonus` > 0) daba un **fatal** (`new Hatuban`) y no daba de alta; aquí sí — S5, `coordinacion/S5-operaciones.md`.
- Push «ご登録ありがとうございます» filtrado por `cd = <login_id>` (**no llegaba a nadie**); `appview/pushMessage.php` no existe (**ningún push salía**); aquí salen con `CustomerPushService` — S5, `coordinacion/S5-operaciones.md`.
- `mpa_setraiten` con socio válido registraba la visita y daba 500; aquí responde `ok` — S5, `coordinacion/S5-operaciones.md`.
- `setRaitenDetail` JSONP de error roto por precedencia de operadores; se emite el formato correcto — S5, `coordinacion/S5-operaciones.md`.
- `/api/<desconocido>` daba 500 sin cuerpo; ahora 404 JSON — S5, `coordinacion/S5-operaciones.md`.
- 日別/月別シフト: la メモ con espacios, `&` o `/` se estropeaba al volver a guardar el día. Llegaba al JS con `urlencode` y se decodificaba con `decodeURI`, así que se guardaba como `+`, `%26` y `%2F`. Ahora vuelve exacta — S5, `qa/verificacion-operaciones.md` §6.
- 日別/月別シフト: el master puede elegir otra tienda (el legacy volvía a la primera); 月別 pinta solo los días del mes (el legacy, siempre 31 filas) — S5, `coordinacion/S5-operaciones.md`.
- スタッフ: el 所属部署 libre ya no se duplica ni se vacía; los teléfonos se guardan sin guiones (el legacy validaba una versión y guardaba otra); el ID y el correo se revalidan al recuperar — S5, `coordinacion/S5-operaciones.md`.
- Baja de un empleado: libera su tarjeta (`tb_card`, `felica_no`) sin borrar su asistencia — S5, `diseno/operaciones-integraciones.md` §7.
- Sin inyección SQL en `change_syukkin2.php` (columnas por día con lista blanca) — S5, `coordinacion/S5-operaciones.md`.
- XSS: los valores del formulario de registro y el `domain` de appview salen escapados — S5, `coordinacion/S5-operaciones.md`.
- Endurecimiento (2026-11-30), `qa/seguridad-operaciones.md` — S5:
  - El 完了 de スタッフ登録 mostraba la **ログインパスワード** de cualquier empleado a cualquier staff con sesión, solo cambiando el `cd`: ahora pide 新規 o 修正 de スタッフ管理.
  - スタッフ登録情報 pide 閲覧, como el botón 詳細 del legacy.
  - インフォメーション: quien no es master ya no edita ni borra las de otra tienda o de 全店舗 cambiando el `cd`.
  - 日別シフト solo guarda empleados de la tienda.
  - El nombre de シフト区分 ya no ejecuta HTML en el tablero de turnos.
  - Las imágenes enormes (en píxeles) se rechazan antes de agotar la memoria.
- 勤怠一覧 (lista del día, su CSV y la edición de horas): quien no es master solo ve, descarga y edita el personal de su tienda. El legacy solo limitaba el selector del calendario y aceptaba cualquier `shop_cd`; el CSV sin tienda exportaba todas — S5 (código de S2), `qa/revision-cruzada-clientes.md` #2-#4.
- `mpa_albumUpdate.php` (público): el legacy guardaba el archivo tal cual como `0_moto.<extensión del cliente>`, así que un HTML llamado `foto.jpg` quedaba servido en el dominio del CRM. Ahora:
  - comprueba que es una imagen real (tipo por los bytes, no por el nombre);
  - la recodifica sin metadatos (EXIF, GPS) y guarda `0_moto` con la extensión del tipo detectado (jpg, png o gif);
  - si no es imagen, o es enorme en píxeles, responde el mismo `status=err2` que una subida inválida;
  - la URL, los parámetros y las respuestas no cambian.

  Los formatos de móvil que el legacy aceptaba (webp, heic, tiff, bmp) siguen entrando: de ellos queda solo `0_moto.jpg`, que es el que se lee — S5, `qa/revision-cruzada-nucleo.md` #1.
- Revisión cruzada de S4 (`qa/revision-cruzada-operaciones.md`), altos:
  - **#1, スタッフ検索:** ya no acepta `login_pass` ni `rank_pass` como condición. Con «LIKE '%trozo%'», cualquier empleado con sesión reconstruía la contraseña de otro (en claro en `tb_staff`), incluida la del master. El legacy lo permitía (`search_set2.php` metía cualquier campo en el WHERE). Ahora solo buscan los campos marcados en スタッフ検索項目設定.
  - **#2, 日別/月別シフト:** un comentario de turno con `'` rompía el campo oculto y permitía inyectar HTML. El JS del legacy concatenaba el comentario en `value='…'`; ahora se crea con jQuery. Se ve igual.
  - **#3, API de la tienda móvil:** `/api/auth` comparaba con `==`, así que un JSON `{"user_id":true,"password":true}` recibía un JWT de 30 días. Ahora solo acepta texto o entero y compara como texto exacto. Para la app no cambia nada.
- Revisión cruzada de S4, medios y bajos (`qa/revision-cruzada-operaciones.md` #5-#16). Las URL, parámetros y respuestas de la app no cambian para un cliente normal:
  - El passcode de la tienda móvil ya no acepta booleanos; `04321` sigue valiendo por `4321`.
  - `coupon_control.php` solo usa cupones del socio que lo pide (el legacy usaba cualquier `my_coupon_cd`).
  - La ficha CTI y dos pantallas de appview escapan lo que el legacy pintaba tal cual. Con datos normales la salida es idéntica.
  - `/api/customer` ya no filtra por `login_pass` (oráculo de la clave).
  - **Límites de peticiones** (429 por encima). Por clave + IP, no por IP sola, porque los móviles comparten IP:
    - login de appview: 10/min por socio;
    - passcode: 10/min por tienda;
    - `/api/auth`: 20/min;
    - `ptag` y las altas o visitas públicas (`mpa_setraiten`, `member_regist`, `member_complete`): 60/min.
  - En スタッフ管理:
    - no se puede borrar la cuenta master ni a uno mismo;
    - quien no es master solo edita a empleados de su tienda (antes, al guardar, se los llevaba a la suya y les podía cambiar la clave);
    - 表示件数 tiene un tope de 200.


## 2. Riesgos de seguridad que se mantienen por contrato (con propuesta)

- `login_pass` en texto plano en `tb_staff`, `tb_customer`, `kintai_tb_config.password` y el passcode de la tienda móvil — S0/S1/S2/S5, `coordinacion/S0-coordinador.md` · **Propuesta:** pasar a hash cuando el legacy deje de compartir la BD, junto con `appview`, `ptag` y `mpa_*`.
- `tool/api getStaffList` devuelve `tb_staff.*` con `login_pass` — S5, `coordinacion/S5-operaciones.md` · **Propuesta:** quitar la columna de la respuesta si la app de escritorio no la usa.
- CTI (`ctiWindow`, `customerDetailHtml`, `jGetCustomerData`) sin autenticación — S5, `diseno/operaciones-integraciones.md` §7 · **Propuesta:** token firmado por terminal y throttle.
- `mpa_*` y `appview/*` sin autenticación: **IDOR por `customer_cd`** (cupones, sellos, QR, ID de socio, edición de datos) — S5, `diseno/operaciones-integraciones.md` §7 · **Propuesta:** token firmado emitido en el login de la app y throttle.
- `md5(login_pass)` en URL (`mpa_getTopBanner`) y en la cookie `UID` de `ptag`; token de reserva `md5(cd:touroku_date)` — S5/S2, `diseno/operaciones-integraciones.md` §7 · **Propuesta:** enlaces firmados con caducidad.
- **El token de マイコレ para la reserva web (`r/`, `reserve/`) se calcula a partir del `cd` del socio.** Es `md5(cd:touroku_date)`, y `touroku_date` coincide con los 10 primeros dígitos del `cd` (`time()` + tienda + 6 cifras aleatorias, del mismo alta). El `cd` viaja en claro en appview (`?customer_cd=`), `mpa_albumUpdate` y el QR. Con el token: nombre, correo y teléfono del socio, sus reservas activas y su anulación; no caduca ni se puede revocar — S2/S5, `qa/revision-cruzada-clientes.md` #1 · **Propuesta:** token firmado (HMAC con clave del servidor) y con caducidad, emitido en el login de la app; mientras tanto, límite de peticiones en `r/index.php` (S2).
- `member_complete.php` acepta el alta sin token si no hay sesión (`null == null`) — S5, `tests/Fixtures/integraciones/README.md` · **Propuesta:** exigir el token siempre.
- El QR de socio solo está ofuscado (`LegacyPassword`, clave fija «わたしのかぎ»), no cifrado — S5, `app/Services/Integraciones/Appview/LegacyPassword.php` · **Propuesta:** firma HMAC si se cambian los lectores.
- `tool/api` autentica con una clave fija (`CRM_API_KEY`) por parámetro — S5, `diseno/operaciones-integraciones.md` §6.4 · **Propuesta:** rotarla y pasarla por cabecera.
- La API extlink de la tienda móvil (有料会員) se llama sin verificar el certificado TLS (`withoutVerifying()`, como `CURLOPT_SSL_VERIFYPEER false` del legacy). Fuera de producción no sale ninguna petición (interruptor `MOBILESHOP_EXTLINK_ENABLED`) — S5, `app/Services/Integraciones/MobileShop/HttpMobileShopClient.php` · **Propuesta:** verificar el certificado en cuanto se confirme que el servidor de extlink tiene uno válido.
- `mpa_albumUpdate.php` sube fotos al álbum de cualquier socio solo con su `id`, sin autenticación. `mpa_*` registra además `paid_member` (user_id y estado de 有料会員) en el log, como el legacy. Desde el 2026-11-30 el contenido sí se comprueba: solo entran imágenes reales, recodificadas y sin metadatos (§1) — S5, `qa/seguridad-operaciones.md` · **Propuesta:** el token firmado de la app (como el resto de `mpa_*`) y quitar el log cuando nadie lo use.
- Login y cabeceras del panel, como el legacy: mensajes distintos para usuario inexistente y clave incorrecta (enumeración de usuarios, mitigada con el throttle), `logout.php` por GET (una página ajena puede cerrar la sesión) y sin `X-Frame-Options` — S1, `qa/seguridad-nucleo.md` #6, #7 y #10 · **Propuesta:** un único mensaje de error y `X-Frame-Options: SAMEORIGIN` si nadie enmarca el CRM desde otro dominio.
- **Grupo de staff desactivado = todos los permisos**: si la matriz de `tb_kengen` sale vacía (staff sin grupo, grupo con `disp_flg <> '1'` o contenidos ocultos), `cKengen` da todo, y Laravel igual. Desactivar un grupo para quitar acceso hace justo lo contrario — S1, `qa/revision-cruzada-nucleo.md` #3 · **Propuesta:** dar todo solo al staff sin grupo asignado y nada si el grupo está desactivado. **Decide Japón**: cambiarlo puede dejar sin acceso a usuarios reales.
- Las claves de soporte (`extsupport` y `Relation`) viajan por **HTTP** a g-api (`http://b.g-api.net/api/support/…`), como en el legacy — S1, `qa/revision-cruzada-nucleo.md` #8 · **Propuesta:** `https` si el servidor de soporte lo admite.
- `mpa_*` y las URL de imágenes de appview se arman con la cabecera `Host` de la petición: con una caché o CDN delante, alguien podría guardar URL a otro dominio — S5/S1, `qa/revision-cruzada-operaciones.md` #17 · **Propuesta:** `TrustHosts` con los dominios del cliente (S1, `revision-cruzada-nucleo.md` #4).
- `tool/api` (`getCustomerDetail`, `searchCustomerList`…) arma el JSON concatenando sin escapar, como el legacy: unas comillas `"` o una barra `\` en un campo que no pasó por `get_form` (alta desde la app, importación) dejan una respuesta que no es JSON válido. Lo que entra por las pantallas se guarda como `&quot;` y no lo rompe — S5, `qa/verificacion-operaciones.md` · **Propuesta:** `json_encode` si la app de escritorio acepta el mismo JSON con escapes.
- `air/air_info_out.php` (cliente Adobe AIR) devuelve la última インフォメーション sin autenticación, y con `login_id=master` todas — S5, `qa/revision-cruzada-operaciones.md` #18 · **Propuesta:** retirarlo si Japón confirma que el cliente AIR ya no se usa (ya estaba en «Pendientes de Japón» con `air/`).
- `signage/view` (reproductor) es público — S4, `diseno/contenido-terminales.md` · **Propuesta:** limitar por terminal registrado.
- `digitalsignage/ajax_kaiin_mycoupon_print_crawl.php` (sondeo público del reproductor) **consume** los cupones que el socio mandó imprimir desde マイページ (los marca como usados), igual que el legacy. Desde el endurecimiento exige el `display_cd` de un display que imprime マイページ, pero quien lo conozca aún puede vaciar la cola — S4, `qa/seguridad-contenido.md` #14 · **Propuesta:** token del reproductor por display (el mismo que para `signage/view`).
- Al borrar un display de 電子看板 sus materiales quedan huérfanos (como el legacy) — S4/S0, `coordinacion/S4-contenido.md`.
- 電子看板: un staff puede **borrar** el display, material o programa de otra tienda (el filtro `tb_shop_cd in (coalesce(tb_shop_cd,0), -1, <tienda>)` del legacy no filtra y el botón 削除 sale en todas las filas); 修正 sí exige que sea de su tienda — S4, `qa/seguridad-contenido.md` #11 · **Propuesta:** que 削除 pida lo mismo que 修正 (su tienda, o master) si Japón confirma que cada tienda gestiona solo lo suyo.

## 3. Decisiones de Antony

Respuestas del 2026-11-27 (`coordinacion/S0-coordinador.md` y `MIGRACION-LARAVEL13.md` §8b).

### Firmes

- **新着情報 (M9)** se migra por paridad; **DM発行** ya está; **スマトピ (F8)** sigue oculto — S3, `coordinacion/S3-promocion.md`.
- **勤怠**: se migra la gestión, que es local y sin dependencias externas: `category5/kintai` (S5) y `category5/working` (S2), sobre los modelos de S5. El fichaje desde el quiosco queda fuera, con touchcation — S5/S2, `coordinacion/S5-operaciones.md`.
- **Login de `hp/user`**: fuera (`hp/` completo). La reserva web entra con el token desde la app; el enlace de `mpa_getTopBanner` queda como deuda (§5) — S0/S5, `coordinacion/S0-coordinador.md`.

### Provisionales (hasta que conteste Japón)

- **BD `admin` de `signage/`**: se sigue con el esquema mínimo `signage-admin.sql` y se reemplaza cuando llegue el volcado real — S4/S0, `diseno/contenido-terminales.md`.
- **GoTel (`signage/mail`) y PDF (`signage/pdf`)**: en pausa porque dependen de esa BD; rutas preparadas con la URL legacy — S4, `diseno/contenido-terminales.md`.
- **ビーコン**: en pausa (que no responda en desarrollo no prueba que esté muerto en producción); solo modelo y conexión `beacon`, sin pantallas — S1/S4, `diseno/contenido-terminales.md`.
- **Push**: se mantiene el GET a `b.g-api.net` como el legacy; FCM se decide después — S3, `diseno/promocion.md`.

### Pendientes de Japón

- **Volcado de la BD `admin`** de `signage/` (producción) — S4/S0.
- **¿`b.g-api.net` sigue activo en producción?** De eso dependen el push (S3) y las llamadas de `appview` a g-api (S5).
- **¿Qué módulos usan los clientes reales?** Decide lo que se prueba primero y lo que queda oculto.
- **勤怠 集計: ¿qué deben mostrar 普通残業, 休日残業 y 休日出勤?** El legacy nunca los calculó — S2, `coordinacion/S2-clientes.md`.
- **勤怠 集計 (スタッフ勤怠集計一覧): ¿cómo se cuentan 出勤日数 y 欠勤日数?** Como el legacy, 出勤日数 solo cuenta los días con 出勤状況 «出勤» (no 遅刻 ni 早出) y 欠勤日数 = días del mes − 休日 del 営業日設定 − 出勤日数, que sale negativo si se trabaja en 休日 y cuenta como 欠勤 los días de 遅刻/早出. Con datos aleatorios Laravel da lo mismo que la fórmula del legacy — S5, `qa/verificacion-operaciones.md`.
- **勤怠 帳票: ¿休出勤合計 sigue siendo 外出×休憩?** (fórmula del legacy). Mientras tanto, 帳票 queda apagado por defecto (`CRM_WORKING_REPORT`) — S2, `coordinacion/S2-clientes.md`.

### Siguen pendientes

- **`exp_cmd/cron/get_shukei_data*.php`**: escribe `tb_crm_check_operation` en la BD de VIZAN (203.183.91.218) con la clave del POS; no se sabe quién lo llama — S5, `diseno/operaciones-integraciones.md`.
- **Cliente Adobe AIR** (`air/`): ¿sigue en uso? (hecho igual por contrato) — S5, `diseno/operaciones-integraciones.md`.
- **`DOMAIN_LIST` y credenciales** de las BD que consulta `mobile_shop/customer` — S5, `diseno/operaciones-integraciones.md` §7.
- **Pantallas sin enlace** (`customer_level`, `school*`, `mail_comment`, `customer_new_complete`): se reabren si Japón las usa — S2, `coordinacion/S2-clientes.md`.
- **Worktree `CRMSystem-quiosco` y rama `l13/quiosco`** sin uso: ¿se borran? — S0, `coordinacion/S0-coordinador.md`.
- **Hash de contraseñas** (ver §2): decisión conjunta con Japón — S1/S5, `diseno/operaciones-integraciones.md` §7.

## 4. Descartados con motivo

- touchcation, `category7/kiosk/` y クイック予約 (`numbered_ticket`, no está en el backup): no se usan — S0, `coordinacion/S0-coordinador.md`.
- POS (`category11`, terminales `CRMPOS-*`, `reserve/` rama `tb_c2_*`, sync `mpa_customerSync`/`db_sync_all2`): fuera de alcance, interfaz `PosGateway` nula — S0/S2/S5, `coordinacion/S0-coordinador.md`.
- SNS (`category12`) — S0, `coordinacion/S0-coordinador.md`.
- `hp/` y `admin/`; category4 entero y lo de category6 que solo leía `hp/` (topics, header, freepage, 新着情報 de tienda, フォトギャラリー de catálogo): sin consumidor — S4, `diseno/contenido-terminales.md`.
- `appview/introduction.php`, `detail_view.php`, `reservation.php`: leen la BD `admin` (y la reserva rápida) — S5, `diseno/operaciones-integraciones.md`.
- `appview/anketo2_register.php` (include; directo da fatal) y `ms_paid_member_*` (pruebas con cliente fijo) — S5, `diseno/operaciones-integraciones.md`.
- `version/<canal>/v.php` y las 6 APK (`jp.CrmShWeb`): touchcation — S0/S5, `diseno/operaciones-integraciones.md`.
- `mpa_registCustomer.php`: archivo vacío — S5, `diseno/operaciones-integraciones.md`.
- category5: `change_syukkin2.php`, `schedule.php`, `shift.php` y CSV temporales (duplicados, sin enlace o reemplazados) — S5, `coordinacion/S5-operaciones.md`.
- category5 カードリーダーモード設定 y 新規カード管理 (`config/felica_mode.php`, `card_new.php`, `card_staff_select.php`): solo sirven para fichar con FeliCa en touchcation, fuera de alcance (Antony, 2026-11-27: el fichaje desde el quiosco queda fuera). **Reversible** si Japón vuelve a traer touchcation: el diseño (rutas, tablas `tb_felica_mode`/`tb_card`) y el modelo `FelicaMode` siguen en el repositorio — S5, `diseno/operaciones-integraciones.md` §1.5.
- category0: editor de BD crudo, backup/export (→ `pg_dump`), scripts de arreglo e inicialización, plantillas de caducidad (ninguna pantalla las abre) — S1, `diseno/nucleo-base.md`.
- Clientes: `customer_export.php` (volcado arbitrario de tablas: riesgo), copias de `karute_*`/`stamp_use_register`, flujo `yoyaku_new_*` (roto), `model_reservation.php` (sin escritor), `csv_from_js`/`user_csv` (Flash/huérfano) — S2, `diseno/clientes-ventas-reservas.md`.
- Promoción: sistema de cupón-imagen (`coupon_*`, `coupon_bg_*`, `pit_coupon*`, sin enlace), flujo antiguo `mycoupon_issue`/`_hakkou`/`_rireki`, variantes muertas de mail_mag, `fix_visit_stats.php` (script peligroso), M10 (ya no hay importador) — S3/S0, `diseno/promocion.md`.
- Señalización: `signage/_tool.php` (chmod 777), `sample*.php`, micrositios de inmuebles y recetas — S4, `diseno/contenido-terminales.md`.
- Scripts de cron y CLI (envíos, caducidades, puntos): no son vistas; los reemplazan comandos del Scheduler — S3, `diseno/promocion.md`.

## 5. Deuda conocida

- **予約: con el 店舗キャパ (`tb_yoyaku_config.setsubi_capacity`) vacío, la reserva web (`r/`, `reserve/`) no ofrece ningún hueco.** Es lo que hace el legacy (`r/class/Timetable.php`: `maxPeople >= (int) setsubi_capacity` con 0). Al configurar una tienda nueva hay que rellenar el aforo en 各店舗設定. Los datos de demostración y aleatorios ya lo rellenan — S2, `qa/verificacion-clientes.md`.
- **El 予約 desde el 予約表 (`yoyaku_register.php`) y el registro final del 予約管理 simple no validan nombre ni teléfono en el servidor**, como el legacy: el 予約表 solo lo comprueba en JS y el simple en su 確認. Una petición directa guarda la reserva sin nombre — S2, `qa/verificacion-clientes.md`.
- **`mpa_getTopBanner` enlaza la banda マイページ (`mypage.png`, `mypage02.png`) a `hp/user/control.php`** con `md5` de usuario y contraseña. `hp/` queda fuera (Antony, 2026-11-27), así que en Laravel ese enlace apunta a una página que no se migra: o la sirve el legacy mientras conviva, o queda roto. Se mantiene por contrato con la app. **Propuesta:** cuando haya una マイページ en Laravel (o se decida quitarla), cambiar el destino del enlace y, de paso, pasar a un enlace firmado (§2) — S5, `public_html/app/Http/Controllers/Publico/Integraciones/MpaController.php`.
- **`/api/mobile_shop/customer` (lista) devuelve todos los socios que cumplen el filtro, sin `LIMIT`**, como el legacy (`page` no se usa): con 50.000 socios son 18,9 MB y 92 MB de memoria (≈ 1,9 KB por socio; el `memory_limit` de 512 MB llegaría hacia los 250.000 socios). Se mantiene por contrato. **Propuesta:** paginar (`page`/`limit`, como `/api/point`) si la app de la tienda móvil lo admite — S5, `qa/rendimiento-operaciones.md`.
