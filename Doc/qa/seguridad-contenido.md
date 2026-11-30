# Auditoría de seguridad: contenido, terminales y señalización (S4)

**Fase de endurecimiento, tarea A** (`Doc/planificacion/fase-endurecimiento.md`). Revisión del 2026-11-30 sobre `laravel13` adf4d97.

## Alcance

Todo el código de S4 según `CONVENCIONES.md`:
- **マイページ:** `routes/{modulos,legacy}/mypage.php`.
- **端末管理:** `routes/{modulos,legacy}/terminales.php` (電子看板, ペーパーサイネージ, ICカード).
- **Señalización:** `routes/{modulos,legacy}/senalizacion.php`, que incluye `signage/` y GoTel (provisional).
- **Reproductores y GoTel:** `routes/publico/senalizacion.php`, que cubre `digitalsignage/`, `signage/view` y `upload` y los XML de `hp/uploads/c7/display/`.
- **Lo que S4 tomó de promoción:** F6 アンケート/お客様アンケート, F7 来店履歴, M5 プッシュ通知, M7 QR/基本情報 (incluido `qr_img.php` público) y M8 DM.

En cada caso, con sus controladores, servicios, modelos y vistas.

## Pruebas

- **Nueva:** `tests/Feature/Contenido/SeguridadRutasTest.php`. Recorre las 172 rutas del panel de S4 sin sesión (todas responden 302 al login) y comprueba el 403 de アンケート/来店履歴 sin permiso.
- **Ampliadas:**
  - `Mypage/PermissionsTest` (IDOR de 求人).
  - `Senalizacion/SignageCmsTest` (subidas y XSS).
  - `Terminales/SignageMaterialScreensTest` (tamaño de 素材).
  - `Promotions/PushNewTest` (bloques de imagen).

## Regla aplicada

- **Panel:** se arregla con prueba.
- **Contrato de dispositivos o URL públicas:** solo se documenta, en `Doc/qa/para-japon.md` §2.
- **Cambios de comportamiento:** se anotan en `para-japon.md` §1.

## Resumen

| Punto | Resultado |
|---|---|
| 1. Autenticación y permisos | Todo el panel va bajo `auth:admin` + `ValidateStaffSession` (lo hace `routes/web.php`). La prueba confirma que sin sesión ninguna ruta responde. Arreglados los permisos en servidor de アンケート管理 (1011) y 来店履歴管理 (1012) (#1). マイページ ya los tenía. Señalización `signage/`: Gate `senalizacion.manage` (master). 端末管理 no tiene permisos en el legacy (#10). |
| 2. Acceso entre tiendas | Arreglado 求人 (#2). 電子看板 y ICカード siguen al legacy (#11, #12). 来店履歴, DM y プッシュ ya limitaban por tienda. |
| 3. SQL | Sin entrada interpolada. Las columnas de la petición pasan por lista blanca: el orden de プッシュ集計 por `match` y `ASC/DESC`, la búsqueda de ICカード por columnas fijas. Lo único que no es binding es `wherestr` (#13). |
| 4. XSS | Arreglados 4 casos (#3–#6). El resto de los `{!! !!}` (≈ 120 revisados) pinta texto guardado con `LegacyText`, `nl2br(e())` o HTML del propio código. |
| 5. Asignación masiva | Ningún `create`/`fill`/`update` con la petición entera. `$request->all()` solo llega a servicios que leen claves concretas. |
| 6. Archivos | Arreglados el tamaño máximo en todas las subidas de S4 y la comprobación del contenido en `signage/upload` (#7, #8). Nombres generados por el servidor, salvo `signage/upload/<nombre original>` (#9). Sin path traversal. |
| 7. Redirecciones y CSRF | Sin open redirect: ningún `redirect()` con URL de la petición. CSRF en todo el panel. Solo `routes/publico/senalizacion.php` (reproductores) y `qr_img.php` van sin él, por contrato. |
| 8. Secretos y registros | Un único `Log::warning` (push de オススメ), con tipo, `cd` y el mensaje de la excepción. Sin claves ni datos personales. |

## Hallazgos

| # | archivo:línea | tipo | riesgo | qué se hizo |
|---|---|---|---|---|
| 1 | `routes/modulos/promocion.php` (bloques visit, anketo y anketo.mail) | Permiso solo en el menú | medio | **Arreglado con prueba.** アンケート管理 y su envío piden `kengen.1011.1`. 来店履歴 (lista, día, tienda, CSV) pide `kengen.1012.1` y カードリーダ設定 además `kengen.1012.2`. Es lo que mira `left_navi3` del legacy, que solo ocultaba el menú. お客様アンケート, プッシュ, DM y QR no tienen permiso en el legacy: quedan con login. |
| 2 | `app/Services/Mypage/RecruitService.php:59` (`find`, `delete`) | IDOR | medio | **Arreglado con prueba.** La lista ya filtraba la tienda si no es master, pero 詳細/修正/更新/削除 abrían cualquier `cd`. Ahora usan la misma condición: un `cd` de otra tienda da 404 al editar y pinta vacío en 詳細/完了. |
| 3 | `resources/views/admin/senalizacion/screens/contents.php:88`, `movie-contents.php:89` | XSS almacenado | alto | **Arreglado con prueba.** El nombre del contenido (sin `LegacyText`, igual que en el legacy) salía sin escapar en la lista y en `alt=""`. Ahora pasa por `LegacyHtml::h`. |
| 4 | `screens/packages.php:444`, `screens/terminal.php:456` | XSS almacenado | medio | **Arreglado con prueba.** Nombre de terminal y de paquete con `LegacyHtml::h`. |
| 5 | `resources/views/admin/terminales/paper-cards/index.blade.php:285` | XSS de DOM | medio | **Arreglado.** `uri="{!! url !!}"`: `attr()` devolvía la URL decodificada y `dialogOpen()` la metía en `.html()`. Ahora `{{ }}`: el diálogo muestra el mismo texto. El `id` ya se valida con `[a-zA-Z0-9_-]`. |
| 6 | `app/Services/Promotions/PushImageStore.php:17` (`IMAGE_PATTERN`) | XSS almacenado | medio | **Arreglado con prueba.** Un bloque de texto que acababa en `.jpg` se trataba como imagen y llegaba a `setImgTag()` de `push_new.js` sin escapar, y también a las rutas de `promote()`/`copyRegistered()`. Ahora solo es imagen un nombre `[A-Za-z0-9_.-]+.(gif\|png\|jpe?g\|bmp)`. |
| 7 | `SignageContentService.php` (`extension`, `storeFile`), `SignageMaterialUploader.php:110`, `AppImageUploader.php:67`, `LegacyTempImages.php:40` | Subida sin tamaño máximo | medio | **Arreglado con prueba.** La producción de Laravel admite 256 MB (`docker/produccion/php.ini`) y el legacy, 64 MB. Las subidas de S4 se cortan a 64 MB con el mensaje de error de cada pantalla. Las imágenes de マイページ y 素材 ya se recodifican con GD; las enormes en píxeles quedan acotadas por esos 64 MB. |
| 8 | `SignageContentService::storeFile` | Contenido no comprobado | medio | **Arreglado con prueba.** `list/signage.php` solo miraba la extensión del nombre. Ahora el MIME real (finfo) debe ser `image/*` o `video/*` según la extensión: un `.jpg` con HTML ya no se guarda en `/signage/upload/`. Los contenidos de `contents*` ya usaban el MIME real. |
| 9 | `SignageContentService::storeFile` | Nombre del cliente | bajo | **Documentado.** Se guarda con su nombre original, como el legacy: el reproductor lo referencia así en `color`. Usa `basename()`, una extensión en lista blanca y el contenido comprobado (#8). Solo master. Si hay dos con el mismo nombre, el segundo reemplaza al primero, como en el legacy. |
| 10 | `routes/modulos/terminales.php` | Sin permiso por función | bajo | **Documentado.** category7 (電子看板, ペーパーサイネージ, ICカード) no consulta `cKengen` en el legacy: basta el login, y la sección depende de `tb_base_system`. Se mantiene. |
| 11 | `SignageDisplayController::destroy`, `SignageMaterialController::destroy`, `SignageProgramController::destroy` | Acceso entre tiendas | medio | **Documentado (para Japón).** El filtro del legacy `tb_shop_cd in (coalesce(tb_shop_cd,0), -1, <tienda>)` no filtra nada y el botón 削除 sale en cualquier fila. Por eso un staff puede borrar el display, material o programa de otra tienda, como en el legacy. 修正 sí exige que sea de su tienda (`findOwned`). Cerrar el borrado cambiaría el uso normal. |
| 12 | `FelicaCardController::destroy` (`ajax_del.php/card`) | Acceso entre tiendas | bajo | **Documentado.** Borra la tarjeta por `cd` sin mirar la tienda, igual que el legacy. La asignación ya solo acepta tiendas del `<select>`. |
| 13 | `app/Services/Promotions/PushReport.php:239` (`audienceCount`) | SQL guardado | bajo | **Falso positivo.** `whereRaw` con `push_master.wherestr`, que es SQL generado por el motor de búsqueda de S3 (`whereSql`) al registrar, nunca texto de la petición. Va en transacción, una sola sentencia (PDO pgsql) y con `catch` → 0. |
| 14 | `routes/publico/senalizacion.php` (`digitalsignage/*`, `signage/view*`) | Sin autenticación | medio | **Documentado (contrato) y acotado.** Los reproductores leen por `shop_cd`/`display_cd`/`cd` sin login, y los sondeos de cupones devuelven el HTML del cupón para imprimir. **Corrección (revisión cruzada de S5, #1):** no todos solo leen. `ajax_kaiin_mycoupon_print_crawl.php` **marca como usados** (`CouponService::markUsed`) los cupones que el socio mandó imprimir desde マイページ, igual que el legacy. **Arreglado con prueba** sin tocar el contrato: solo responde si llega el `display_cd` de un display cuyo programa imprime マイページ (`mypage_act_flg = 1`). Es la misma condición con la que el reproductor lanza el sondeo, y el reproductor ya manda ese dato. Una petición con solo `shop_cd` ya no consume nada. Sigue en `para-japon.md` §2 (token del reproductor). |
| 15 | `routes/publico/senalizacion.php` (`signage/upload/{path}`, `hp/uploads/c7/display/{file}`) | Descarga pública | bajo | **Correcto.** `upload` rechaza `..` y sirve solo del disco `public` bajo `signage/upload/`. Los XML, con un `where` estricto (`[0-9]+.xml\|floormap.xml`). |
| 16 | `routes/publico/promocion.php` (`qr_img.php`) | Sin autenticación | bajo | **Documentado (contrato).** Genera un PNG de QR del texto recibido, como el legacy: lo usa appview. No lee datos. |
| 17 | `routes/legacy/senalizacion.php` (GoTel: `signage/mail`, `signage/pdf/*`) | Contrato provisional | bajo | **Correcto.** Van con el login del personal y CSRF. Pendientes de que Japón confirme su uso. |
| 18 | `app/Services/Mypage/RecommendationPush.php:41` | Registro | bajo | **Correcto.** Registra el tipo, el `cd` y el mensaje del error de g-api. Sin datos personales ni la clave. |
| 19 | `app/Http/Requests/Promotions/{DmLabelRequest,VisitCsvRequest,VisitTouchConfigRequest}.php` | `authorize(): true` | — | **Correcto.** El permiso lo pone la ruta (#1). DM y 来店履歴 limitan además la tienda en el servicio (`isMaster`/`shopCd`). |
| 20 | `routes/modulos/terminales.php` (▲▼ `sort` de 素材, ディスプレイ e ICカード端末) | CSRF en GET | bajo | **Documentado** (revisión cruzada de S5, #2; decisión de S0). Los ▲▼ reordenan con un GET, igual que los enlaces del legacy. Solo cambian el `rank`. Se mantienen por paridad; la propuesta es pasarlos a POST cuando se rehaga la UI. |
| 21 | `app/Services/Mypage/RecommendationService.php:51` (`find`) + `RecommendationRequest` | Acceso entre tiendas | bajo | **Documentado, paridad** (revisión cruzada de S5, #3). Con 1016 編集, quien no es master abre y modifica cualquier オススメ, y al guardar la tienda pasa a ser la suya: una de 全店舗 queda solo en su tienda. El legacy lista todas con 修正 y manda la tienda de la sesión. Si Japón lo pide, se cierra con el criterio de 求人 (#2). |
