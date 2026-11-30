# Revisión cruzada de seguridad del núcleo (S1)

**Quién y cuándo:** S4, 2026-11-30, sobre `laravel13` badfe6b. **Solo lectura:** no se arregla nada, cada hallazgo es de su dueño.

**Encargo de S0:** buscar lo que no cubre `Doc/qa/seguridad-nucleo.md` (S1, 10 filas), con los 8 puntos de `Doc/planificacion/fase-endurecimiento.md`. Además: fijación de sesión al entrar, regeneración del token CSRF y límite de intentos de login, comparados con el legacy.

## Alcance

- **Login y sesión:** `LoginController`, `StaffLogin`, `ValidateStaffSession`, `bootstrap/app.php`, `config/session.php` y el `RateLimiter` `staff-login`.
- **Pantallas:**
  - システム選択 (`SelectController`);
  - el asistente de primer acceso (`OfficeController` con `setup`);
  - category0 completo: システム管理, 権限管理 y 権限項目, CRM端末管理, 店舗情報, エリア, 店舗グループ, ブックマーク y 機能設定.
- **Permisos:** Gates (`kengen`, `nucleo.*`) y `Services/Nucleo/Kengen`.
- **Rutas compartidas:** `routes/legacy/base.php` (`zip.php`, `graph_*`, portadas, `ajax_picupload`, `system/uploads`, お問い合わせ) y `/hp/uploads` (`HpUploadsController`).
- **Soporte:** `TempUploads`, `LegacyText` y `LegacyHtml`.

## Cómo verlos fallar

`tests/Feature/Contenido/RevisionCruzada/NucleoTest.php` tiene una prueba por hallazgo verificable (#1, #2 y #3).
- Cada una describe el comportamiento propuesto y hoy **falla**. Lo verifiqué las tres con `REVISION_CRUZADA_NUCLEO_PENDIENTE = false`: fallan en su `expect`, no al montar los datos.
- Van saltadas para no romper la suite.

## Resumen

| Riesgo | Hallazgos |
|---|---|
| alto | 1 (#1) |
| medio | 3 (#2, #3, #4) |
| bajo | 6 (#5–#9, #18) |
| correcto / falso positivo | 8 (#10–#17) |

El informe de S1 es sólido en lo que cubre: el guard en todo el panel, el asistente cerrado, nosniff y sandbox por extensión, y el tope de píxeles.

Lo más serio es que el sandbox de `/hp/uploads` se decide **por la extensión**, mientras que el `Content-Type` sale **del contenido** (#1). Combinado con una subida pública que guarda el original sin recodificar (`mpa_albumUpdate.php`, de S5), da XSS almacenado sin autenticación en el dominio del CRM.

## Login: fijación de sesión, CSRF e intentos (comparado con el legacy)

| Punto | Legacy (`system/login.php`) | Laravel | Valoración |
|---|---|---|---|
| Fijación de sesión al entrar | No regenera el ID (`session_start` sin `session_regenerate_id`) | `SessionGuard::login()` migra la sesión y `StaffLogin::attempt` llama además a `session()->regenerate()`: ID nuevo | **Correcto**, mejor que el legacy (#10) |
| Token CSRF al entrar y salir | No existe | `regenerate()` renueva el token al entrar. `logout` hace `invalidate()` + `regenerateToken()`, y lo mismo `ValidateStaffSession` si cambia la clave | **Correcto** (#10) |
| Límite de intentos de login | Ninguno | `throttle:staff-login`: 20 por minuto por `admin_id` + IP | Mejor que el legacy, con huecos (#6) |

## Hallazgos

| # | archivo:línea | tipo | riesgo | cómo reproducirlo / propuesta |
|---|---|---|---|---|
| 1 | `app/Http/Controllers/Publico/Nucleo/HpUploadsController.php:23-27` — **S1**; origen del archivo: `app/Services/Integraciones/Mpa/PhotoAlbumUploader.php:73` (`0_moto.<ext del cliente>`) — **S5** | XSS almacenado sin autenticación | **alto** | `ACTIVE_TYPES` pone `Content-Security-Policy: sandbox` solo a `.html/.svg/.xml…`. Pero `Storage::response()` toma el `Content-Type` de finfo, **por el contenido**: un `x.jpg` que contiene HTML sale como `200 text/html; charset=utf-8`, sin CSP (verificado, prueba #1). `nosniff` no ayuda, porque el tipo ya es HTML. `mpa_albumUpdate.php` es público (fila de S5 en `para-japon.md` §2) y guarda el original tal cual como `hp/uploads/c1/photoalbum/<cd>/0_moto.jpg`. Basta con mandar ese enlace a alguien del personal con sesión: el script corre en el dominio del CRM, lee el token CSRF de cualquier pantalla y actúa como él (como master, si lo es). **Propuesta (S1):** en `HpUploadsController`, el `Content-Type` por la **extensión** (lista fija de imagen, vídeo, pdf, css y js), o `sandbox` siempre que el MIME detectado no sea `image/*` rasterizada, `video/*`, `audio/*` ni `application/pdf`. **Propuesta (S5):** que `mpa_albumUpdate` no guarde el original sin recodificar, o que compruebe que es una imagen (ya lo propone su fila de `para-japon.md`).<br>**Arreglado por S1 (2026-11-30):** el `Content-Type` sale de la extensión (`HpUploadsController::SAFE_TYPES`: imagen rasterizada, vídeo, audio, PDF, CSS y JS). Cualquier otra extensión, o un contenido que no cuadra con ella (un `.jpg` que es HTML), lleva `Content-Security-Policy: sandbox`, y todo lleva `nosniff`. Prueba en `Nucleo/LayoutTest` («revisión cruzada de S4, #1»). El origen (`mpa_albumUpdate`) lo arregló S5 en 9fef4d1. |
| 2 | `routes/legacy/base.php` (`ajax_group_authority_register.php`, `Route::match(['get','post'])`) + `AuthorityController::register:51` — **S1** | CSRF (GET que escribe) | medio | El registro de 権限管理 escribe `tb_kengen` también por **GET**: el `$.ajax` de `authority/index.blade.php:57` no pone `type`, igual que el legacy. Un enlace en otra web abierto por el master con la sesión iniciada (las cookies `SameSite=Lax` viajan en una navegación de primer nivel) da todos los permisos a un grupo. Al revés, uno sin casillas **quita todos** los de un grupo. Prueba #2. **Propuesta:** `type: 'POST'` en el `$.ajax` (el layout ya manda `X-CSRF-TOKEN`) y la ruta solo POST. No cambia la pantalla.<br>**Arreglado por S1 (2026-11-30):** la ruta es solo POST y el `$.ajax` lleva `type: 'POST'`; la pantalla no cambia. Prueba en `Base/AuthorityTest` (un GET da 405 y no toca `tb_kengen`). |
| 3 | `app/Services/Nucleo/Kengen.php:52-57` — **S1** | Permisos (escalada heredada) | medio | Si la consulta no devuelve filas, la matriz da **todos** los permisos. Pasa con un staff sin grupo, con un grupo **desactivado** (`tb_staff_group.disp_flg <> '1'`) o con contenidos con `hyouji_flg` apagado. Desactivar un grupo para quitar acceso hace justo lo contrario: sus empleados pasan a tenerlo todo. Prueba #3. **Paridad:** `cKengen.php:73-79` hace lo mismo. **Propuesta:** documentar en `para-japon.md` §2. Si Japón lo confirma, solo dar todo cuando el staff no tiene grupo asignado (`tb_staff_group_cd` nulo) y nada si el grupo está desactivado.<br>**No se cambia (S0):** se lo preguntan a Antony y a Japón, porque cambiarlo puede dejar sin acceso a usuarios reales. Está documentado en `para-japon.md` §2, y la prueba está en `Nucleo/LayoutTest`, en skip. |
| 4 | `app/Services/Nucleo/StaffLogin.php:104` (`$domain = $request->getHost()`) — **S1** | Login de soporte con Host manipulable | medio | Los logins `extsupport` y `Relation` validan la clave de un solo uso contra g-api con `domain = <cabecera Host>`. Si el servidor responde a cualquier Host (Laravel sin `TrustHosts`; el Apache de `docker/produccion` con `ServerName localhost` y un solo vhost), quien tenga una clave de soporte **de otro dominio** (otro cliente de crm-s) entra como master enviando `Host: <ese dominio>`. **Heredado:** el legacy usa `$_SERVER['SERVER_NAME']`, que con `UseCanonicalName Off` también es la cabecera Host. **Propuesta:** el dominio desde `config('app.url')`, o `TrustHosts` con el dominio de producción. Sin prueba: g-api está apagado fuera de producción.<br>**Arreglado por S1 (2026-11-30):** el dominio sale de `config('app.url')` (`StaffLogin::supportDomain()`), nunca de la cabecera Host. `APP_URL` tiene que ser el dominio público (`DESPLIEGUE.md` §3). Prueba en `Nucleo/LoginTest` con `Http::fake`. |
| 5 | `routes/legacy/base.php`: `area.php` (`update=update`, ▲▼), `shop_category.php` (`act=new/up/del`, ▲▼), `bookmark_list.php` (`act_flg=koushin`/`reset`, que ejecuta `bookmark_reset.sql`), `slim_href.php`/`slim_del_href.php` (alta y baja de CRM端末) — **S1** | CSRF (GET que escribe) | bajo | Mismo patrón que el #2, pero en ajustes de menos impacto: orden, grupos de tienda, accesos directos y la tabla de terminales. Todos exigen master (CRM端末 además `nucleo.maintenance`). **Paridad:** enlaces y formularios GET del legacy. **Propuesta:** documentar; pasar a POST cuando se toque la UI (S0 ya decidió lo mismo con los ▲▼ de S4 y S5).<br>**Documentado (paridad, decisión de S0):** se pasa a POST cuando se toque la UI. |
| 6 | `app/Providers/NucleoServiceProvider.php:55` (`staff-login`) + `config/crm.php:49` (`TRUSTED_PROXIES`) — **S1** | Fuerza bruta | bajo | El límite es por `admin_id` + IP. Un ataque repartido entre IPs contra `master` (claves en texto plano y sin bloqueo) no tiene límite global, y probar un usuario distinto en cada intento (password spraying) tampoco. Si en producción `TRUSTED_PROXIES='*'` con la app expuesta directamente, la IP sale de `X-Forwarded-For` y el límite se salta cambiando esa cabecera. **Propuesta:** un segundo límite solo por `admin_id` (por ejemplo, 100/hora), y `TRUSTED_PROXIES` con la IP real del balanceador, nunca `*`, salvo detrás de uno que reescriba la cabecera. Anotar en `DESPLIEGUE.md`.<br>**Arreglado por S1 (2026-11-30):** además del límite de 20/min por usuario+IP, otro de 100/hora por usuario aunque cambie la IP; el que pase de ahí recibe 429. `TRUSTED_PROXIES` nunca `*` con la app expuesta: anotado en `DESPLIEGUE.md` §3. Prueba en `Nucleo/LoginTest`. |
| 7 | `app/Http/Controllers/Admin/Base/OfficeController.php:58` (`register` sin volver a validar) — **S1** | Integridad / reapertura del asistente | bajo | `config_register.php` guarda sin repetir la validación de `confirm` (`blank('kaishamei')`). Un POST directo con `kaishamei` vacío deja `tb_office.kaishamei = ''`, y el asistente de primer acceso **se reabre**: cualquier staff con sesión puede volver a cambiar la clave del master (la fila 1 de S1). Hace falta ser master (o un XSS como el #1) y el CSRF. **Propuesta:** validar también en `register` y, si falla, volver al formulario.<br>**Arreglado por S1 (2026-11-30):** `config_register.php` repite la validación de `config_confirm.php` y, si falla, vuelve al formulario sin guardar. Prueba en `Base/OfficeTest`. |
| 8 | `StaffLogin::supportCredentials` (`http://{host}/api/support/…`) — **S1** | Claves en claro | bajo | La clave de soporte de un solo uso y la de la cuenta `Relation` viajan por **HTTP** a g-api, igual que en el legacy. **Contrato** del servidor de soporte. **Propuesta:** `https` si `b.g-api.net` lo admite; anotar en `para-japon.md` §2.<br>**Documentado (contrato):** en `para-japon.md` §2. |
| 9 | `app/Services/Nucleo/TempUploads.php:42` (`store` con `tempfilename` del cliente) — **S1** | Sobrescritura entre usuarios | bajo | Las subidas temporales comparten `system/uploads/` y el nombre lo elige el JS (limpiado por el servidor). Un staff puede pisar la imagen temporal de otro que esté rellenando un formulario si conoce o adivina su nombre, y ver las de los demás (`/system/uploads/<nombre>`). **Paridad** con el legacy; el contenido siempre se recodifica con GD. **Propuesta:** prefijo por sesión cuando se toque.<br>**Documentado (paridad):** el contenido se recodifica siempre con GD. Prefijo por sesión cuando se toque la subida. |
| 10 | `StaffLogin::attempt:62-64`, `logout:83-86`, `ValidateStaffSession:24-27` | Fijación de sesión / CSRF | — | **Correcto.** ID de sesión y token nuevos al entrar; al salir y al expulsar por cambio de clave, `invalidate()` + `regenerateToken()`. El legacy no hacía nada de esto. |
| 11 | `config/session.php` | Cookies | — | **Correcto.** `http_only` true, `same_site` lax y driver `database`. `secure` ya lo documentó S1 (su fila 5). |
| 12 | `app/Support/LegacyText.php:35` (`input()` con `ENT_COMPAT`) | XSS | — | **Correcto por paridad.** Es el `get_form2()` del legacy (`kihon.php:68`, `ENT_COMPAT` explícito): no escapa `'`. Regla para todos los grupos: lo guardado con `input()` y pintado con `{!! !!}` **nunca** dentro de un atributo o una cadena JS entre comillas simples. Busqué `'{!!` en todas las vistas: el único caso con texto de `input()` es el #18 (S2). |
| 13 | `GraphController` (`graph_pie.php`, `graph_bar.php`) | XSS reflejado | — | **Falso positivo.** Colores con lista y formato de color, tamaños enteros, y etiquetas y valores a la vista por JSON con `JSON_HEX_*` (fila A.4 de S1). |
| 14 | `ZipController` | SQL | — | **Falso positivo.** `where('zip', …)` con binding; respuesta JSON. |
| 15 | `ContactController` + `Mail/Base/ContactMail` | Inyección de cabeceras / XSS | — | **Falso positivo.** El destinatario sale de `config('crm.notify.contact')`. El asunto (con `kaishamei`) lo arma Symfony Mailer, que no deja meter saltos de línea en cabeceras. `type` va contra lista blanca y el mensaje de éxito se pinta con `e()`. Duplicados cortados con el `verify` de sesión. |
| 16 | `PicUploadController::upload` (sin `up`: `<img src="…/<f>">`) y `show` | XSS / path traversal | — | **Falso positivo.** `f` se limpia a `[A-Za-z0-9_.-]` y va con `e()`. `show` exige `TempUploads::FILE_PATTERN`. |
| 17 | `routes/legacy/base.php` (category0 entero `can:nucleo.master`; 権限項目, CRM端末 y システム管理 además `nucleo.maintenance`) | Permisos | — | **Correcto.** El asistente (`system/config.php`) va sin `nucleo.master` a propósito y está cerrado por `setupOpen()` (salvo el #7). |
| 18 | `resources/views/admin/clientes/custom-fields/_options.blade.php:11,15` (`onClick="addForms(…,'{!! $val('form_type') !!}')"`) + `app/Services/Customers/CustomFieldService.php:144` — **S2** (fuera del núcleo, sale de la regla del #12) | XSS almacenado | bajo | `form_type` se guarda con `LegacyText::input()` sin comprobarlo contra `CustomFieldService::FORM_TYPES`, y se pinta con `{!! !!}` dentro de una cadena JS entre comillas simples. `input()` no escapa `'`, así que un `form_type` manipulado en el POST (por ejemplo `');alert(1);//`) se ejecuta al abrir el formulario del campo. Hace falta acceso a 顧客項目管理 (personal). **Propuesta (S2):** `form_type` contra `FORM_TYPES` al guardar, y `@js()` o `{{ }}` en el `onClick`. Sin prueba aquí (es de S2).<br>**Arreglado por S2 (2026-11-30, b457436):** lista blanca `FORM_TYPES` al guardar (Form Request y servicio) y `@js()` en `_options.blade.php`. Prueba en `CustomFieldSettingsTest`; fila 22 de `seguridad-clientes.md`. |

## Para S0

- **S1:**
  - #1 (alto, con el apoyo de S5 en el origen del archivo);
  - #2 y #4 (medio);
  - #3 (medio, decide Japón);
  - #5–#9 (bajo; #5, #8 y #9 se documentan por paridad o contrato).
- **S2:** #18 (bajo), en 顧客項目管理. **Hecho** (b457436).
- **S5:** en el #1, el original sin recodificar de `mpa_albumUpdate.php` es lo que lo hace explotable sin sesión. **Hecho** (9fef4d1): tipo real con finfo, recodificado sin metadatos y extensión según el tipo detectado.
- **Para `para-japon.md` §2** (lo añade S1 o S0): el #3 (grupo desactivado = todos los permisos), el #4 (login de soporte ligado a la cabecera Host) y el #8 (g-api por HTTP).
