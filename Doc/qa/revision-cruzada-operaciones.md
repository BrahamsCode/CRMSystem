# Revisión cruzada de seguridad de operaciones e integraciones (S5)

**Quién y cuándo:** S4 (en lugar de S1), 2026-11-30, sobre `laravel13` cc500ed. **Solo lectura:** no se arregla nada. Cada hallazgo es de su dueño (S5).

**Encargo de S0:** buscar lo que no cubre `Doc/qa/seguridad-operaciones.md` (S5, 18 filas), con los 8 puntos de `Doc/planificacion/fase-endurecimiento.md`. Lo que sea contrato, solo se documenta, con una propuesta que no lo rompa.

## Alcance

- **Panel:**
  - `routes/{modulos,legacy}/operaciones.php`, sin los bloques `working` de S2;
  - `Admin/Operaciones/*` (salvo `Working*`), `Services/Operaciones`, `Models/Operaciones`, `Requests/Operaciones`;
  - las vistas `admin/operaciones` y el JS de `public/legacy/system/category5`.
- **Integraciones:**
  - `routes/publico/integraciones.php`;
  - `Publico/Integraciones/**`: appview, `mpa_*`, `tool/api`, la API JWT de la tienda móvil, CTI y los utilitarios (`ptag`, `air`);
  - `Services/Integraciones/**`, `Middleware/Integraciones` y las vistas `publico/integraciones`.

## Método y verificación

La lectura se repartió en dos pasadas: el panel y las integraciones. Leí el código y lo comparé con `crm2-php8`.

- **Comprobé leyendo yo mismo el código** los hallazgos #1, #3, #5, #6, #7 y #8.
- **Pruebas** en `tests/Feature/Contenido/RevisionCruzada/OperacionesTest.php`, para el #1, #3, #6 y #7.
  - Describen el comportamiento propuesto y hoy **fallan**. Lo verifiqué con `REVISION_CRUZADA_OPERACIONES_PENDIENTE = false`.
  - En el #1, «secreto» da 1 resultado y «zzz» da 0.
  - Van saltadas.
- **Sin prueba en Pest:**
  - **#2** necesita navegador (el XSS ocurre en el JS).
  - **#4** depende de la política de ImageMagick del servidor.
  - **#5** y **#8** necesitan el JWT y el dominio de appview de las fixtures; se reproducen con la URL de la tabla.

## Resumen

| Riesgo | Hallazgos |
|---|---|
| alto | 3 (#1, #2, #3) |
| medio | 6 (#4–#9) |
| bajo | 9 (#10–#18) |

El informe de S5 cubre bien lo que trata: la contraseña en スタッフ登録 完了, los permisos de 1024, la tienda en インフォメーション y turnos, y el tope de píxeles. Además, el JWT está bien validado (RS256 fijo, `exp`, sin `alg: none`), la clave de `tool/api` se compara con `hash_equals` y el SQL va con bindings.

Lo nuevo de peso:
- **#1:** un **oráculo de contraseñas** en スタッフ検索, abierto a todo el personal.
- **#2:** un **XSS almacenado** en el comentario de los turnos.
- **#3:** el `/api/auth` de la tienda móvil se salta con **booleanos JSON**. Es heredado, pero se cierra sin tocar el contrato.

## Hallazgos

| # | archivo:línea | tipo | riesgo | cómo reproducirlo | ¿legacy / contrato? | propuesta |
|---|---|---|---|---|---|---|
| 1 | `app/Services/Operaciones/StaffSearch.php:181` (`isColumn` acepta **cualquier** columna de `tb_staff`), desde `StaffController::search:75`. Las rutas `staff` y `staff/search` no piden permiso | Oráculo de contraseñas → toma de cuentas | **alto** | Cualquier empleado con sesión, sin permisos de 1024: `POST /admin/operaciones/staff/search` con `search_staff=1&login_id=<víctima>&login_id_type=xxx&login_pass=<trozo>&login_pass_type=xxx`, y después `GET /admin/operaciones/staff?act=up`. Si la clave contiene el trozo, sale «1件見つかりました»; si no, «0». La clave está en texto plano, así que se reconstruye carácter a carácter. Vale para `rank_pass` y para cualquier fila: la consulta (`Staff::withDeleted()`) no excluye al master. Prueba #1. | El legacy igual (`staff/inc/search_set2.php` mete cualquier clave de `$_REQUEST` en el WHERE). | En `parse()`, solo las columnas de `fields()` (`tb_koumoku` con `mail_mag_select='1'`) más `disp_flg`, y **siempre** fuera `login_pass`, `rank_pass` y `login_id`. La lista negra hace falta porque スタッフ検索項目設定 tampoco pide permiso. |
| 2 | `public/legacy/system/category5/schedule/js/add.shift.js:412` (`append("<input … value='" + setVal + "'>")`), con `shifts/day.blade.php:17`, `month.blade.php:14` (`urlencode`) y `ShiftBoard::parse():144` | XSS almacenado | **alto** | Cualquier empleado: `POST /admin/operaciones/shifts/day` con `d=20261130` y `sch[]=<staff_cd>_<ini>_<fin>_0_'><script>alert(1)<!--`. El comentario (`komment`) se guarda tal cual. La vista lo emite con `urlencode` y el JS lo devuelve con `decodeURI`, que deja pasar `'`. Después lo concatena en un `value='…'`. Se ejecuta al abrir 日別 o 月別シフト de esa tienda, también con el master. Además, cualquier comentario con `'` rompe el hidden y el turno se guarda mal. | El legacy igual (`staff_shift.php:361`, mismo JS). Pero allí el menú de turnos solo salía en un servidor; aquí lo ve todo el personal. | Crear el input con jQuery (`$('<input type="hidden">').attr('name', …).val(setVal)`), o `rawurlencode` + `decodeURIComponent`. No cambia la pantalla. |
| 3 | `app/Services/Integraciones/MobileShop/MobileShopJwt.php:28-31` (`validCredentials` con `==`) | Autenticación eludible | **alto** | `POST /api/auth` con cuerpo JSON `{"user_id":true,"password":true}`. En PHP 8, `true == "<texto no vacío>"` es cierto: responde `Success.` con un JWT de 30 días. Ese JWT abre toda la API: `point_use` (restar puntos a cualquier `customer_id`), `point_exchange_item` y los datos personales de `customer/<id>` y `/api/customer`. Prueba #3. | El legacy igual (`api/auth.php` `is_valid()` con `==`). | `is_string()` en los dos valores y `hash_equals`. Las apps mandan texto: el contrato no cambia. Y `throttle` en `/api/auth`, que no tiene. |
| 4 | `app/Services/Integraciones/Mpa/PhotoAlbumUploader.php:76-78` (`Imagick::readImageBlob` del archivo subido) + `docker/policy.xml` | Subida sin autenticación decodificada por ImageMagick | medio (alto si la política de producción deja SVG/MVG/TEXT) | `POST /api/mpa_albumUpdate.php` (multipart) con `cd=<id de socio>` y un `pic_name` llamado `a.jpg` que contiene un SVG con `<image xlink:href="text:/var/www/html/.env">`. `readImageBlob` elige el formato por el **contenido**. Si la política permite los coders SVG/MVG/MSL/TEXT, el archivo leído queda público en `0_l.jpg`; con PDF/PS (Ghostscript), DoS o algo peor. No lo ejecuté. | El legacy igual (`convert` decide por el contenido). | Antes de Imagick: `getimagesize()` o finfo y solo JPEG/PNG/GIF/WEBP/BMP; el tope de `ImageLimit`; `readImageBlob($blob, 'x.jpg')` para forzar el formato. En `policy.xml`: `rights="none"` para `{SVG,MSVG,MVG,MSL,TEXT,PDF,PS,EPS,URL,EPHEMERAL}`. La respuesta no cambia. (El HTML disfrazado en `0_moto` es el #1 de `revision-cruzada-nucleo.md`.) |
| 5 | `app/Services/Integraciones/MobileShop/MobileShopApi.php:262-273` (`passcodeMatches`, `is_scalar` + `==`) | Passcode eludible | medio | Con un JWT (por ejemplo el del #3): `POST /api/mobile_shop/passcode` con `{"shop_cd":1,"passcode":true}` → `{"status":"ok"}`. Sin throttle contra fuerza bruta. | El legacy igual (`src/MobileShop/Config.php:30`). | Solo `is_string`/`is_int`, comparando como `(string)` sin ceros a la izquierda para mantener `'04321' == '4321'`. `throttle` por `shop_cd` + IP. |
| 6 | `resources/views/publico/integraciones/cti/customer-detail.php:82,103,115` (y `appview/coupon-use.php:38`) | XSS almacenado desde una entrada pública | medio | `POST /appview/member_complete.php` con `regist=1&name=<img src=x onerror=alert(1)>&tel=1&mail=a`. Sin sesión pasa por el `null == null` ya documentado y guarda `name` crudo. `GET /system/desktop_request/customerDetailHtml.php?cd=<cd>` ejecuta el script en el puesto del personal. La fila 18 de S5 supone «lo escribe el personal», pero `tb_customer` también se escribe desde el alta pública. Prueba #6. | El legacy igual. | `h()` en la ficha CTI y en `coupon-use.php`. Para nombres japoneses la salida no cambia. |
| 7 | `app/Http/Controllers/Publico/Integraciones/Appview/CouponController.php:124` (`Mycoupon::find()` sin socio) | IDOR (matiz del ya documentado) | medio | `POST /appview/coupon_control.php` con `act=use&my_coupon_cd=<cupón ajeno>&customer_cd=1&tb_shop_cd=1`: usa el cupón de otro socio. No hace falta conocer el `customer_cd` de la víctima, así que se pueden quemar todos recorriendo `my_coupon_cd`. Prueba #7. | El legacy igual. | `->where('tb_customer_cd', (int) $customerCd)`. La app manda siempre su socio: no le afecta. |
| 8 | `resources/views/publico/integraciones/appview/customer-update.php:104,117`, origen `Appview/MemberController.php:145-161` | XSS reflejado | medio | `GET /appview/customerUpdate.php?domain=<dominio crm válido>&customer_cd="><script>alert(1)</script>`. Sin socio con ese `(int)`, `$id` se queda con el valor crudo y sale sin escapar en `ID: <?=$id?>` y en `value="<?=$id?>"`. | El legacy igual. | `$h($id)` en las dos líneas. Con un id numérico la salida es idéntica. |
| 9 | `app/Http/Controllers/Publico/Integraciones/Appview/MemberController.php:83-92` (`member_login.php`) | Fuerza bruta | medio | `POST /appview/member_login.php` con `login_id=<id>` y claves `0000`–`9999`: la del alta es de 4 cifras (`randomPassword`) y los `id` son secuenciales. Sin throttle. | El legacy igual. | `throttle` por `login_id` + IP (como `staff-login`). |
| 10 | `app/Http/Controllers/Admin/Operaciones/StaffController.php:150` (borrado) | Bloqueo del master | bajo | Con 1024/4: `DELETE /admin/operaciones/staff/{cd}` sobre la fila `login_id='master'` cuando no es cd 1 → `disp_flg='9'` y el master no puede entrar. También permite borrarse a sí mismo. | El legacy igual o peor. | `abort_if` sobre el master y sobre uno mismo. |
| 11 | `StaffEntryController.php:156-157` (`edit` e `input`) | Cambio de tienda | bajo (amplía la fila 9 de S5) | Quien no es master pero tiene 1024/3 edita un empleado de **otra tienda** (o el master). Al guardar, `shop_cd` se fuerza a la suya: se lo lleva a su tienda y le puede cambiar `login_pass`. | El legacy igual. | Si no es master, solo empleados de su tienda. Si no, ampliar la fila 9. |
| 12 | `StaffController.php:226-231` (`kensu`) | DoS por paginación | bajo | `GET /admin/operaciones/staff?act=up&kensu=10000000` pinta todo `tb_staff` en una página. | El legacy igual. | Tope (por ejemplo 200). |
| 13 | `StaffEntryController.php:135` (`staff/photo/{token}`) | Lectura de foto temporal | bajo | Cualquier sesión ve la foto subida por otro si adivina el token (milisegundos + 3 dígitos). | El legacy igual (carpeta pública). | Pedir 1024/2 o 1024/3, como `uploadPhoto`. |
| 14 | `app/Http/Controllers/Publico/Integraciones/UtilityController.php:45-46` (`ptag`) | Coste por petición pública | bajo | `GET /ptag/<id>` con `Cookie: UID=x` → `md5(login_id\|\|'/'\|\|login_pass)` sobre toda `tb_customer`. Es el mismo patrón que `r/index.php` (ya limitado por S4, 12f152a). | Contrato igual. | `throttle` en la ruta `ptag`. |
| 15 | `routes/publico/integraciones.php:41,77,79` (`mpa_setraiten`, `member_regist`, `member_complete`) | Escrituras públicas sin throttle | bajo | `mpa_setraiten.php?regist_id=N` registra una visita y devuelve el `name` (enumeración). `member_regist` en bucle con `introducer_cd` crea altas en masa con sus puntos de presentación. | Contrato igual. | `throttle:60,1` en el grupo `appview` y en los `mpa_*` que escriben. |
| 16 | `MobileShopApi.php:65` (filtro de `/api/customer` sobre cualquier columna) | Oráculo de `login_pass` | bajo (detrás del JWT, pero ver #3) | `GET /api/customer` con el cuerpo `{"login_pass":"12"}`: devuelve los socios cuya clave contiene «12». | El legacy era peor (inyección SQL). | Quitar `login_pass` y `paid_member_*` de las columnas filtrables. |
| 17 | `app/Services/Integraciones/Mpa/AppImages.php:25`, `MemberController.php:51` | Cabecera `Host` reflejada | bajo | `GET /api/mpa_getTopBanner.php` con `Host: evil.example` devuelve URLs `http://evil.example/…`. Solo importa con caché o CDN delante. | El legacy igual. | `TrustHosts` (también el #4 de `revision-cruzada-nucleo.md`). |
| 18 | `UtilityController.php:56-86` (`air/air_info_out.php`) | Información interna sin autenticación | bajo | `GET /air/air_info_out.php` devuelve la última インフォメーション general; con `login_id=master`, todas. | El legacy igual. | Confirmar con Japón si el cliente AIR sigue en uso; si no, retirarlo. |

## Revisado y correcto

- **Permisos del panel:**
  - Lo que el legacy reservaba al master lo exige `can:nucleo.master`: 勤怠 (editar, borrar, borrar marcas, 端末パスワード, 各種設定, CSV mensual), スタッフグループ, シフト区分 y CSV de staff.
  - En スタッフ: borrar, restaurar y soltar la tarjeta piden 1024/4 y 1024/3; alta y edición, 1024/2 y 1024/3.
  - スタッフ一覧, 検索項目設定, インフォメーション, 営業日 y turnos no piden permiso, como el menú del legacy (pero ver #1).
- **Acceso entre tiendas en el panel:** 勤怠 (`shopFor`) y su CSV diario, 営業日, turnos e インフォメーション limitan bien la tienda.
- **SQL:** sin datos de la petición en `whereRaw`/`selectRaw`/`DB::raw`.
  - `MobileShopApi` usa bindings y compara la columna con `Schema::getColumnListing`.
  - `LIMIT`/`OFFSET` van con `(int)`; `tool/api` limita el `LIMIT` a 100.
  - `ptag`, CTI y `AppCustomer::validate` usan binding.
- **JWT:** firebase/php-jwt con `Key(…, 'RS256')`, sin `alg: none` ni confusión HS/RS, `exp` validado y clave pública de config. `CheckCrmApiKey` usa `hash_equals` y una clave vacía cierra el acceso.
- **Asignación masiva:** ninguna con la petición entera. `AppCustomer::columns()` solo usa las columnas de `tb_koumoku`.
- **Archivos:**
  - foto de staff: lista blanca y recodificada con GD;
  - fondo de 勤怠: finfo y solo master;
  - sin rutas de descarga tomadas de la petición.
- **Redirecciones:** solo a rutas con nombre, a URL de la BD (`ptag`) o a un host fijo (`mpa_albumUpdate`, fila 13 de S5).
- **JSONP de `tool/api`:** `callback` pasa por `h()` y va detrás de la clave. Opcional: exigir un identificador JS (`^[A-Za-z_$][\w$.]*$`).
- **Logs:** sin claves. `paid_member` ya está documentado (fila 16 de S5).

## Para S0

- **S5, arreglar con prueba:**
  - #1 y #2 (altos, en el panel; sin contrato de por medio);
  - #6, #8, #10–#13.
- **S5, contrato pero se puede cerrar sin romperlo:** #3 (alto), #5, #7 y #9, y los throttle de #14 y #15. Para #4, comprobar la `policy.xml` de producción **ya**.
- **Para `para-japon.md` §2:** #4 (si queda algo tras la política), #16, #17 y #18.
