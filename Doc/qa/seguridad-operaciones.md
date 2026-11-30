# Auditoría de seguridad — operaciones e integraciones (S5)

**Fase de endurecimiento, tarea A** (`Doc/planificacion/fase-endurecimiento.md`). Revisado el 2026-11-30 sobre `laravel13` adf4d97.

**Alcance:** el código de S5 según `CONVENCIONES.md`:
- **Panel:** `routes/modulos/operaciones.php` (salvo los bloques W1/W2 de S2), `Admin\Operaciones\*` (salvo `Working*`), `Services/Operaciones`, `Models/Operaciones` y sus vistas.
- **Integraciones:** `routes/publico/integraciones.php` (API JWT de la tienda móvil, `mpa_*`, `tool/api`, CTI, `appview`, utilitarios), `Publico\Integraciones\*` y `Services/Integraciones`.

**Pruebas:** `tests/Feature/Operaciones/SeguridadTest.php` (9 pruebas). Las integraciones ya tienen sus contratos byte a byte (`MobileShopContractTest`, `ToolApiContractTest`, `AppviewContractTest`, `MpaTest`).

**Regla aplicada:**
- **Panel:** se arregla con prueba.
- **Contrato externo:** solo se documenta, en `Doc/qa/para-japon.md` §2.
- **Cambios de comportamiento frente al legacy:** en `para-japon.md` §1.

## Resumen

| Punto | Resultado |
|---|---|
| 1. Autenticación y permisos | Todo el panel va bajo `auth:admin` + `ValidateStaffSession`. Prueba que recorre las rutas `admin.operaciones.*` y `legacy.operaciones.*` sin sesión: todas dan 302 al login. Arreglados 3 permisos que faltaban (#2, #3, #4). |
| 2. Acceso entre tiendas | 勤怠, 営業日 y turnos ya limitaban como el legacy. Arreglados インフォメーション (#1) y el guardado de 日別シフト (#5). |
| 3. SQL | Sin entrada interpolada. Columnas que vienen de la petición, contra lista blanca; números con `(int)`. |
| 4. XSS | Arreglado el nombre de シフト区分 en el JS de los turnos (#6). Los `{!! !!}` del panel pintan texto guardado con `LegacyText::input()` o HTML fijo. |
| 5. Asignación masiva | Ningún `create`/`update` con la petición entera: todo pasa por listas de columnas. |
| 6. Archivos | Arreglado: tope de píxeles antes de decodificar (#7). Nombres generados por el servidor; sin rutas tomadas de la petición. |
| 7. Redirecciones y CSRF | Sin open redirect. CSRF en todo el panel; solo `routes/publico/integraciones.php` va sin él (contrato). |
| 8. Secretos y registros | Sin claves ni `login_pass` en logs. Dos registros heredados del legacy, documentados (#15, #16). |

## Hallazgos

| # | archivo:línea | tipo | riesgo | qué se hizo |
|---|---|---|---|---|
| 1 | `app/Http/Controllers/Admin/Operaciones/InformationController.php:78` | IDOR entre tiendas | medio | **Arreglado con prueba.** Quien no es master podía editar o borrar インフォメーション de otra tienda y de 全店舗 cambiando el `cd`, abrirlas en el formulario con `?cd=`, y crear o mover avisos a otra tienda o a 全店舗 mandando `shop_cd`. El legacy solo le daba 修正/削除 en las filas de su tienda y un hidden con su tienda. Ahora: solo modifica los de su tienda (`editable()`), y el `shop_cd` es siempre el suyo (`:92`). |
| 2 | `app/Http/Controllers/Admin/Operaciones/StaffEntryController.php:112` | Permiso / fuga de contraseña | alto | **Arreglado con prueba.** スタッフ登録 完了 (`/admin/operaciones/staff/{cd}/complete`) muestra la **ログインパスワード** del empleado y no pedía permiso: cualquier staff con sesión podía leer las contraseñas de toda la plantilla recorriendo `cd`. En el legacy (`staff_entry_complete.php?cd=`) pasaba lo mismo. Ahora pide 新規 o 修正 de スタッフ管理 (1024/2 o 1024/3), que tiene quien acaba de guardar. |
| 3 | `routes/modulos/operaciones.php:54` | Permiso | medio | **Arreglado con prueba.** スタッフ登録情報 (`staff/{cd}`, datos personales) no pedía 閲覧. El legacy solo daba el botón 詳細 con 1024/1 o al master. Ahora `can:kengen.1024.1`. |
| 4 | `app/Http/Controllers/Admin/Operaciones/StaffEntryController.php:125` | Permiso | bajo | **Arreglado con prueba.** La subida de la foto del staff no pedía permiso. Ahora, el mismo 1024/2 o 1024/3 del formulario que la usa. |
| 5 | `app/Services/Operaciones/ShiftBoard.php:184` | IDOR entre tiendas | bajo | **Arreglado con prueba.** 日別シフト guardaba turnos de cualquier `staff_cd` del POST, aunque no fuera de la tienda (quedaba colgado de la tienda del usuario). Ahora solo guarda los empleados activos de la tienda, como 月別. La tienda ya se limitaba a la propia para quien no es master. |
| 6 | `resources/views/admin/operaciones/shifts/day.blade.php:85`, `month.blade.php:44` | XSS almacenado | medio | **Arreglado con prueba.** `add.shift.js` pinta el nombre de la シフト区分 con `.html()`, y el nombre se guarda sin escapar, como el legacy. Un nombre con HTML se ejecutaba en el tablero de turnos de todo el personal. Ahora se emite escapado en `staffKindAry`: un nombre normal se ve igual. |
| 7 | `app/Services/Operaciones/ImageLimit.php`; `StaffPhotoStore.php:27`, `KintaiBackground.php:36` | DoS por subida | bajo | **Arreglado con prueba.** GD decodifica la imagen entera en memoria (≈ 4 bytes/píxel). Un PNG pequeño de 30000×30000 agotaba el `memory_limit` (512 MB). Ahora `getimagesize` (solo la cabecera) y un tope de 40 Mpx; si se pasa, el mismo error que con un archivo inválido. Extensión y tipo ya iban en lista blanca, y los nombres los genera el servidor. |
| 8 | `resources/views/admin/operaciones/shift-kinds/index.blade.php:79,116` | Inyección CSS | bajo | **Documentado.** El color de シフト区分 va dentro de `style="background-color: …"`, escapado como HTML pero no validado como color. Solo lo escribe el master y no rompe el atributo. |
| 9 | `app/Http/Controllers/Admin/Operaciones/StaffEntryController.php:268` | Escalada por grupo | bajo | **Documentado (paridad).** Quien tiene 新規/修正 de スタッフ管理 puede asignar cualquier スタッフグループ (también una con todos los permisos) y fijar `login_pass` de otros, como en el legacy. La cuenta master/cd 1 conserva contraseña, grupo y `rank_pass`. |
| 10 | `app/Services/Integraciones/MobileShop/MobileShopApi.php:65` | SQL | — | **Falso positivo.** `whereRaw('"'.$key.'" LIKE ?')`: `$key` se compara antes con `Schema::getColumnListing('tb_customer')`. LIMIT/OFFSET de `paging()`, enteros. |
| 11 | `app/Http/Controllers/Publico/Integraciones/ToolApi/PagesToolApi.php:13` | SQL | — | **Falso positivo.** OFFSET/LIMIT con `(int)`; el resto de `tool/api` con bindings y `cd` con `(int)`. |
| 12 | `routes/publico/integraciones.php:43` (`mpa_albumUpdate`), `app/Services/Integraciones/Mpa/PhotoAlbumUploader.php` | Subida sin autenticación | medio | **Documentado (contrato) y endurecido.** Cualquiera puede subir fotos al álbum de un socio con solo su `id` (contrato: `para-japon.md` §2). **Arreglado con prueba (2026-11-30, revisión cruzada del núcleo #1):**<br>• el contenido debe ser una imagen real (finfo antes de Imagick, tope de píxeles);<br>• se recodifica sin metadatos;<br>• `0_moto` lleva la extensión del tipo detectado;<br>• si no es imagen, `err2`, como el legacy ante una subida inválida (`MpaTest`). |
| 13 | `app/Http/Controllers/Publico/Integraciones/MpaController.php:197` | Inyección de parámetros | bajo | **Documentado (contrato).** La URL de vuelta a la app (host fijo `b-develop.g-api.net`) concatena `domain` y `cd` sin codificar, como el legacy: se pueden añadir parámetros, no cambiar de dominio. |
| 14 | `app/Http/Controllers/Publico/Integraciones/UtilityController.php:49` | Redirección | — | **Falso positivo.** `ptag` redirige a la URL de `tb_url_list` que registra el personal, no a la de la petición. |
| 15 | `app/Http/Controllers/Publico/Integraciones/MobileShopController.php:306` | Mensaje de error | bajo | **Documentado (contrato).** Un JWT inválido responde el mensaje de la excepción («Expired token», «Signature verification failed»), igual que el legacy. No expone claves. |
| 16 | `app/Services/Integraciones/MobileShop/HttpMobileShopClient.php:64` | Datos personales en log | bajo | **Documentado.** Se registra `paid_member` (user_id y estado de 有料会員), como el log del legacy. Sin contraseñas ni tokens. → `para-japon.md` §2 (propuesta: quitarlo cuando Japón confirme que nadie lo lee). |
| 17 | `routes/publico/integraciones.php` (`appview`, CTI, `mpa_*`, `tool/api`, API JWT) | Autenticación del contrato | alto | **Ya documentado** en `para-japon.md` §2: IDOR por `customer_cd` en appview/mpa, CTI sin autenticación, `getStaffList` con `login_pass`, `md5(login_pass)` en URL y cookie, clave fija de `tool/api`, TLS sin verificar en extlink. Sin cambios: son contrato. |
| 18 | `resources/views/publico/integraciones/appview/*.php` | XSS | bajo | **Documentado.** Las plantillas de appview pintan sin escapar lo que viene de la BD (títulos y textos de cupones, nombre de tienda), como el legacy. Lo escribe el personal con `LegacyText`. Lo que llega de la petición ya sale con `h()` (lotes A-C2). |

## Propuestas de índice

Ninguna en esta tarea. Si hacen falta, se medirán con el `VolumenSeeder` en la tarea B (`Doc/qa/rendimiento-operaciones.md`).

## Para otros grupos

Nada. Las rutas `working` (S2) del mismo archivo de rutas también pasan la prueba sin sesión.

## Revisión cruzada de S4 — estado de cada hallazgo

Informe: `Doc/qa/revision-cruzada-operaciones.md` (S4, 2026-11-30): 3 altos, 6 medios y 9 bajos. Las pruebas de S4 que me tocan pasan a las mías, sin `skip`.

| # | riesgo | estado | prueba |
|---|---|---|---|
| 1 | alto | **Arreglado.** `StaffSearch::parse` solo acepta los campos de 検索項目設定 más `disp_flg`; `login_pass` y `rank_pass` nunca, ni desde una condición vieja de la sesión. En `para-japon.md` §1 | `Operaciones/SeguridadTest` |
| 2 | alto | **Arreglado.** `add.shift.js` crea el hidden con jQuery y `.val()` (sin concatenar el comentario) | `Operaciones/SeguridadTest` (comprueba el JS; el XSS se da en el navegador) |
| 3 | alto | **Arreglado.** `MobileShopJwt::validCredentials`: solo texto o entero, con `hash_equals`. Contrato igual (`MobileShopContractTest` en verde) | `Integraciones/SeguridadIntegracionesTest` |
| 4 | medio | **Cerrado en 9fef4d1.** finfo antes de Imagick y formato forzado con `setFormat`: un SVG o MVG no llega a ImageMagick. La `policy.xml` la revisa S1 | `Integraciones/MpaTest` (incluido el SVG con `text:` del informe) |
| 5 | medio | **Arreglado.** `passcodeMatches`: solo texto o entero; entre cifras, sin ceros a la izquierda (contrato `ms_passcode_leading_zero` igual). `throttle:integraciones-passcode` (10/min por `shop_cd` + IP) | `Integraciones/SeguridadIntegracionesTest` |
| 6 | medio | **Arreglado.** Ficha CTI y `coupon-use.php`: escapadas sin doble escape (lo guardado con get_form sale igual; contrato CTI en verde) | `Integraciones/SeguridadIntegracionesTest` |
| 7 | medio | **Arreglado.** `coupon_control.php`: solo un cupón del `customer_cd` de la petición; uno ajeno responde como uno que no existe | `Integraciones/SeguridadIntegracionesTest` |
| 8 | medio | **Arreglado.** `customerUpdate.php`: `$h($id)` en las dos salidas (con un id numérico, idéntica) | `Integraciones/SeguridadIntegracionesTest` |
| 9 | medio | **Arreglado.** `throttle:integraciones-member-login`: 10/min por `login_id` + IP (no por IP sola: CGNAT de los móviles) | `Integraciones/SeguridadIntegracionesTest` |
| 10 | bajo | **Arreglado.** No se borra la cuenta master (aunque no sea cd 1) ni a uno mismo (403) | `Operaciones/SeguridadTest` |
| 11 | bajo | **Arreglado.** Quien no es master solo edita (y ve el 完了 con la clave) a empleados de su tienda que no sean la cuenta master; si no, 404 | `Operaciones/SeguridadTest` |
| 12 | bajo | **Arreglado.** `kensu` con tope de 200 (el selector llega a 50) | `Operaciones/SeguridadTest` |
| 13 | bajo | **Arreglado.** La foto temporal pide 1024/2 o 1024/3, como la subida | `Operaciones/SeguridadTest` |
| 14 | bajo | **Arreglado.** `throttle:integraciones-publico` en `ptag` (60/min por ruta + IP) | `Integraciones/SeguridadIntegracionesTest` |
| 15 | bajo | **Arreglado.** El mismo límite en `mpa_setraiten`, `member_regist` y `member_complete`. No en todo `appview`: las pantallas de lectura las abren muchos móviles desde la misma IP | — (mismo limitador que #14) |
| 16 | bajo | **Arreglado.** `/api/customer` no acepta `login_pass` ni `registration_id` ni `paid_member_*` como filtro (responde `Error.`, como una columna que no existe) | `Integraciones/SeguridadIntegracionesTest` |
| 17 | bajo | **Documentado** (`para-japon.md` §2). La cabecera `Host` se refleja en las URL de `mpa_*`; la solución común es `TrustHosts` (S1, `revision-cruzada-nucleo.md` #4) | — |
| 18 | bajo | **Documentado** (`para-japon.md` §2). `air/air_info_out.php` da la インフォメーション sin autenticación (contrato del cliente AIR); retirarlo si Japón confirma que nadie lo usa | — |

