# Seguridad del núcleo (S1): fase de endurecimiento, Tarea A

S1, 2026-11-30, sobre `laravel13` adf4d97. Alcance:

- código: `routes/web.php`, `routes/legacy/base.php`, `bootstrap/`;
- controladores: `Admin/Base/*`, `Admin/Nucleo/*`, `Publico/Nucleo/*` y `LegacyAssetController`;
- servicios: `Services/Nucleo/*`, `Services/Base/*` y `App\Support\*`;
- `ValidateStaffSession`, `LegacyStaffUserProvider` y los modelos del núcleo;
- vistas: `admin/base`, `admin/nucleo`, `layouts` y `mail/base`.

Ver `Doc/planificacion/fase-endurecimiento.md`.

## Pruebas globales nuevas

`tests/Feature/Nucleo/StaffGuardRoutesTest.php` comprueba cuatro cosas:

1. **Guard en todo el panel.** Ninguna ruta `admin/*` ni `system/*` puede quedar sin `auth:admin` + `ValidateStaffSession`. Exentas, por lista (`RUTAS_PANEL_SIN_GUARD`):
   - `login` y `login.attempt` (GET/POST `system/login.php`);
   - `logout`;
   - todo `publico.*` (las rutas de `routes/publico/`: dispositivos, API y contratos externos).

   Hoy no falta ninguna ruta, de ningún grupo. El POST del login no tenía nombre: ahora es `login.attempt`.
2. **Sin sesión.** Todas las rutas del núcleo (más de 50) (`legacy.base.*`, `legacy.nucleo.*` y `nucleo.select`), con todos sus métodos, responden 302 al login.
3. **CSRF.** Ninguna ruta del panel fuera de `publico.*` excluye `PreventRequestForgery`.
4. Las rutas exentas siguen existiendo.

## Hallazgos

| # | archivo:línea | tipo | riesgo | qué se hizo |
|---|---|---|---|---|
| 1 | `app/Http/Controllers/Admin/Base/OfficeController.php:28` | Permisos (escalada) | **alto** | **Arreglado con prueba.** El asistente de primer acceso (`system/config.php` → `config_register.php`) no pide ser master, igual que el legacy. Pero, como en el legacy, quedaba abierto para siempre, y su registro reescribe `tb_staff.login_pass` del master (cd 1): cualquier staff con sesión podía cambiar la clave del master y entrar como él. Ahora solo funciona mientras `tb_office.kaishamei` está vacío. Después, el GET manda a システム選択 y los POST dan 403. Pruebas en `Category0AccessTest` («un staff no puede usar el asistente…»). Anotado en `para-japon.md` §1. |
| 2 | `app/Http/Controllers/Publico/Nucleo/HpUploadsController.php:23` | XSS (archivo subido) | medio | **Arreglado con prueba** (`LayoutTest`). `/hp/uploads/{path}` sirve en el dominio del CRM lo que suben los módulos. Un `.html` o `.svg` con script se ejecutaba allí, como en el Apache del legacy. Ahora va con `X-Content-Type-Options: nosniff` en todo y `Content-Security-Policy: sandbox` en html/svg/xml. Las imágenes se ven igual. `../` ya daba 404. |
| 3 | `app/Services/Nucleo/TempUploads.php:109` | Archivos (bomba de descompresión) | bajo | **Arreglado con prueba** (`PicUploadTest`). `ajax_picupload.php` abría con GD cualquier imagen válida: un PNG de pocos bytes con cabecera de 20.000 × 20.000 agotaba la memoria (error 500). Ahora rechaza las de más de 40 MP con el error del legacy (el legacy tenía el límite de `policy.xml` de ImageMagick). Lo demás ya estaba bien: nombre limpiado por el servidor, extensión fija `.jpg`/`.gif`, imagen re-codificada con GD (un PHP disfrazado no sobrevive) y tamaño según `upload_max_filesize`. |
| 4 | `app/Providers/NucleoServiceProvider.php:50` | Pruebas | — | **Arreglado con prueba** (`LegacyCsvTest`). Con `artisan test --parallel`, la conexión `signage` seguía en la BD base y todos los procesos recreaban a la vez su esquema: 8 fallos. Ahora sigue a `<bd>_test_<n>` (si no tiene `DB_SIGNAGE_DATABASE` propia). |
| 5 | `config/session.php:172` | Cookies | medio | **Documentado.** `SESSION_SECURE_COOKIE` vacío = cookie de sesión sin `Secure`. En producción, `true`: ya estaba en `DESPLIEGUE.md` §3; añadido a `.env.example` (comentado) y a `DEPLOY_RENDER.md`. |
| 6 | `routes/web.php:23` | CSRF (logout) | bajo | **Documentado, igual que el legacy.** `logout.php` es un enlace GET de la cabecera. Una página ajena puede cerrar la sesión (molestia, sin robo de datos). Cambiarlo a POST obliga a tocar la cabecera de todas las pantallas: se deja. |
| 7 | `app/Services/Nucleo/StaffLogin.php:48` | Enumeración de usuarios | bajo | **Documentado, igual que el legacy.** Mensajes distintos para «ユーザーIDは無効» y «パスワードが正しくありません». Lo mitiga el throttle de 20 intentos/min por usuario+IP (`login.attempt`). Unificar el mensaje cambia la pantalla: decide Japón. |
| 8 | `app/Services/Nucleo/StaffLogin.php:55` | Claves | — | Ya en `para-japon.md` §2: `login_pass` en texto plano (contrato con el legacy). La comparación es en tiempo constante (`hash_equals`) y la sesión guarda una huella HMAC, no la clave. `login_pass`, `pass` y `smtp_login_pass` están en `$hidden`. |
| 9 | `app/Services/Base/SystemSettingsService.php:157` | Disponibilidad | bajo | **Documentado.** El bucle de `change_master_cate` usa `change_tb_base_system_row`/`child_max` del formulario como límite. Solo master con `nucleo.maintenance` (soporte o desarrollo) llega ahí, y cada vuelta sin `cd` numérico no toca la BD. |
| 10 | Cabeceras HTTP | Clickjacking | bajo | **Documentado.** Ni el legacy ni Laravel mandan `X-Frame-Options`/`frame-ancestors`. Antes de ponerlo hay que confirmar que nadie enmarca pantallas del CRM desde otro dominio (señalización, app): propuesta en `para-japon.md` §2. |

### Revisado sin hallazgos

- **Autenticación y permisos (A.1):**
  - category0 entero exige `nucleo.master`, y 権限項目管理, CRM端末管理 y システム管理 además `nucleo.maintenance`;
  - las portadas, `zip.php`, お問い合わせ, `graph_*`, `ajax_picupload` y `system/uploads` exigen el guard, como el `session.php` del legacy.
- **IDOR (A.2):**
  - category0 es solo de master, así que no hay acceso entre tiendas;
  - el contador de socios de las portadas de category1/3 cuenta solo la tienda de la sesión para quien no es master, como `entry_counter.php`;
  - お問い合わせ fija la tienda del staff para quien no es master, aunque se cambie `tb_shop_cd` en el formulario.
- **SQL (A.3):** los `whereRaw`, `DB::statement` y `unprepared` del núcleo usan columnas o tablas literales y bindings; `bookmark_reset.sql` es un archivo fijo. No hay orden dinámico que venga de la petición.
- **XSS (A.4):** 157 `{!! !!}` en las vistas del núcleo:
  - son atributos `checked`/`selected` literales, tooltips y mensajes fijos, `nl2br(e())`, JSON con `JSON_HEX_*` (`graph_*`) y HTML de `LegacyUi::part()`, que escapa sus datos;
  - las パスコード se guardan con `htmlspecialchars`;
  - los correos de お問い合わせ y de alta de tienda son de texto plano.
- **Asignación masiva (A.5):**
  - `OfficeService`, `ShopService` y `FeatureSettingsService` reciben `$request->all()`, pero arman las columnas una por una (o con `array_intersect_key` contra `FIELDS`);
  - no hay `create()`/`fill()` con la petición entera.
- **Archivos (A.6):** `LegacyAssetController` usa `realpath` dentro de `public/legacy`, `/system/uploads/{file}` exige `^[A-Za-z0-9_-]+\.(jpg|gif)$` y `/hp/uploads` rechaza `..`.
- **Redirecciones (A.7):** todos los `redirect()` del núcleo van a rutas fijas; el login no usa `intended()` ni URL de la petición.
- **Registros (A.8):** el único `Log::` del núcleo es `GApi`, que enmascara el payload (`mask()`). Ningún error muestra claves ni datos personales.

## Para otras sesiones

Ninguna ruta de otro grupo queda fuera del guard ni del CSRF (prueba global en verde con todas las rutas de `laravel13` adf4d97).

## Revisión cruzada de S4 (2026-11-30)

`Doc/qa/revision-cruzada-nucleo.md`, con cada fila marcada:

- **Arreglados, con prueba:**
  - #1 (alto): `/hp/uploads` sirve el tipo según la extensión y pone sandbox a lo demás o a lo que no cuadre con ella;
  - #2: 権限管理 guarda solo por POST;
  - #4: el login de soporte usa el dominio de `APP_URL`;
  - #6: límite de 100 intentos/hora por usuario;
  - #7: `config_register.php` vuelve a validar.
- **Documentados:**
  - #3: grupo desactivado = todos los permisos; decide Japón, prueba en skip;
  - #5: ▲▼ y ajustes por GET, por paridad;
  - #8: g-api por HTTP, por contrato;
  - #9: nombres de las subidas temporales, por paridad.
- Las pruebas de S4 (`tests/Feature/Contenido/RevisionCruzada/NucleoTest.php`) pasan a `Nucleo/LayoutTest` y `Base/AuthorityTest`.

Además, a pedido de S0, `LegacyCsv::download` declara por defecto `text/x-csv; charset=Shift_JIS` (antes Symfony añadía `charset=utf-8` aunque el cuerpo iba en Shift_JIS). A un `content_type` `text/*` sin charset se le añade el mismo.

## Política de ImageMagick (revisión cruzada de operaciones de S4, #4; 2026-11-30)

`docker/policy.xml` la usan dos sitios: desarrollo (`docker-compose` la monta) y producción (el `Dockerfile` la copia a `/etc/ImageMagick-7/policy.xml`). Solo `PhotoAlbumUploader` (`mpa_albumUpdate.php`, público) pasa las subidas por Imagick: lee la foto y escribe JPEG. El resto va con GD, y los PDF con mPDF, sin ImageMagick.

- **Antes:**
  - se prohibían PS/EPS/XPS y los delegados de URL;
  - se permitía PDF (no lo usa nadie);
  - SVG, MVG, MSL, `text:` y `ephemeral:` quedaban abiertos.
- **Ahora:**
  - todos los coders, módulos, delegados y filtros están prohibidos, y también los `@archivo`;
  - se pueden leer JPEG, PNG, GIF, WEBP, HEIC/HEIF/AVIF (fotos de iPhone), TIFF y BMP;
  - solo se escriben JPEG, PNG, GIF y WEBP;
  - además se prohíben expresamente MVG, MSL, EPHEMERAL, URL/HTTP/HTTPS/FTP, TEXT, SVG, PS/EPS, PDF, XPS, LABEL y CAPTION;
  - límites: memoria 256MiB, map 512MiB, disco 1GiB, ancho y alto 12KP, área 100MP, 64 fotogramas y 60 s.
- **Prueba:** `tests/Feature/Nucleo/ImagickPolicyTest.php` solo corre con esta política montada (con `en-docker.sh` se salta). Comprueba tres cosas:
  - lee JPEG, PNG, GIF, WEBP y BMP y escribe JPEG;
  - rechaza SVG, MVG, MSL, PostScript, `text:`, `ephemeral:`, `msl:`, `@archivo` y URL;
  - rechaza una cabecera PNG de 20.000 × 20.000.

  Con la política anterior, la segunda falla.
- **Verificado en el contenedor con la política montada:** las 26 pruebas de subida de imágenes de todos los módulos y la nueva dan 227 en verde.
