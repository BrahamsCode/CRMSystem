# Migración del CRM legacy a Laravel 13 (leer primero)

> Creado: 2026-11-26 · Rama `brahamscode/modulo-promocion`.
> Documento de entrada para rehacer el CRM en este repositorio. Al terminar cada fase, actualizar "Estado" y "Siguiente paso".

## 1. Contexto: de dónde sale este proyecto

| Fuente | Qué es | Dónde |
|---|---|---|
| **Página de desarrollo** | El CRM legacy funcionando. CRMSystem empezó analizando sus pantallas (mockups y diseño de BD en `Doc/`) | `https://development.crm-s.net/system/login.php` · usuario `master` / clave `master` · **solo lectura** |
| **crm2-php8** | El código fuente del legacy, entregado después. Antony lo migró de PHP 7 a **PHP 8.5.12** sin cambiar el comportamiento | `C:\Users\User\VivaTech\crm2-php8` · rama `refactor/fase-0` |
| **Legacy original (PHP 7)** | Los 2 primeros commits de crm2-php8, tal como estaba en producción | `a1447e81` "First commit" y `6aae16ba` "Second commit" (2026-10-29) |
| **Este repo (CRMSystem)** | La reescritura en Laravel. Hoy en **Laravel 12** (`laravel/framework ^12.0`, PHP ^8.2, Fortify, Pest 3, Vite 7, Tailwind 4) con avance en clientes y promociones | `public_html/` |

**Objetivo:** pasar todo el CRM a **Laravel 13** (última estable: `v13.44.1`, 2026-11-24, requiere PHP `^8.3`; comprobado en Packagist) sobre **PHP 8.5**, usando crm2-php8 como referencia de comportamiento y la página de desarrollo como muestra visual.

### Cómo consultar cada fuente

```sh
# Legacy original en una carpeta aparte, sin tocar la rama de trabajo de crm2-php8
cd C:/Users/User/VivaTech/crm2-php8
git worktree add ../crm2-legacy 6aae16ba

# Un archivo concreto tal como estaba en producción (PHP 7)
git show 6aae16ba:public_html/system/category1/customer/customer_list.php

# Qué cambió la migración a PHP 8.5 en un archivo
git diff 6aae16ba refactor/fase-0 -- public_html/system/category1/customer/customer_list.php
```

- **Local (crm2-php8 en Docker):** `https://localhost/system/login.php`, `master` / `12345678`. No levantar crm2-php8 y CRMSystem con los mismos puertos: CRMSystem usa 8081/8444/15434/8026 (`docker/.env`).
- **BD de referencia:** `crm2-php8/db/crm2019.backup` (dump `pg_dump -Fc`). Tiene el esquema completo (175 tablas) pero **no hay datos reales**: 0 clientes, 0 reservas; el 98 % son códigos postales. Para datos reales hace falta un volcado de producción o staging (pregunta abierta a Japón).

## 2. Reglas heredadas del refactor PHP 8.5 que siguen valiendo

1. **"Que la funcionalidad no cambie para nada"** (Antony, 2026-11-10). Ante una duda, vale lo que hace el legacy (`master` en PHP 7) y la página de desarrollo es la muestra. Los resultados que estaban rotos y se decidió corregir están en [legacy-crm2/PENDING.md](legacy-crm2/PENDING.md) (sección 1b) y [legacy-crm2/CONTINUE.md](legacy-crm2/CONTINUE.md) ("Decisiones").
2. **Integraciones externas:** tablets, quioscos y otros servidores llaman al CRM desde fuera del repositorio. **Laravel tiene que respetar sus URL y contratos** (o redirigirlos). Ver sección 5 y [legacy-crm2/INTEGRATIONS.md](legacy-crm2/INTEGRATIONS.md).
3. **Textos para el usuario final en japonés**, como en las pantallas actuales. Términos de dominio con el nombre que ya usa el legacy (`kaiin_cd`, `hatuban`, `yoyaku`) cuando aparezcan en el esquema o en integraciones.
4. **Nunca lanzar contra el legacy** (local ni desarrollo):
   - `system/login.php?activation=1` → con otro `Host` borra ~100 tablas.
   - `system/create_customer.php` / `create_shop.php` → un GET sobrescribe clientes y tiendas.
   - Antes de sondear una página sin sesión, leer su código.
5. **Fuera de alcance:** `admin/` (su BD no existe ni en desarrollo), 女の子管理 (`category8`, retirado) y **`hp/`** (sitio viejo; decisión del 2026-11-26).

## 3. Mapa del legacy → Laravel

Contado en `crm2-php8/public_html` (2,441 archivos PHP). Nombres de módulo según [legacy-crm2/MANUAL-TESTS.md](legacy-crm2/MANUAL-TESTS.md).

### Sistema del personal (`/system`, 1,363 archivos)

| # | Módulo | Carpeta legacy | PHP | Submódulos | Estado en CRMSystem |
|---|---|---|---|---|---|
| 1 | Subir Laravel 12 → 13 y PHP 8.5 (`composer.json`, Pest 4, Fortify, Dockerfile de Render) | **Hecho (2026-11-27)**: Laravel 13.44.1, PHP 8.5.13 (S1, b44dcea) |
| 2 | 販売管理 | `system/category2/` | 5 | 商品情報管理 | Pendiente |
| 3 | 販売促進管理 | `system/category3/` | 390 | お知らせ配信, 来店履歴, 予約, ポイント, スマトピ連携, スタンプ, デコメール, 自動お知らせ, フォローお知らせ, アンケート, マイクーポン, お客様アンケート, プッシュ通知, リマインダ | **En curso**: `Doc/database/TABLAS_MODULO_PROMOCIONES.md`, modelos `Coupon`, `Message*`, `Point*`, `Stamp*`, `Rank*`, `Survey` |
| 4 | マイページ管理 | `system/category6/` | 83 | マイページ, 携帯HP, フォトギャラリー, 求人情報 | Pendiente |
| 5 | ホームページ管理 | `system/category4/` | 91 | 不動産管理 | Pendiente |
| 6 | 業務支援管理 | `system/category5/` | 70 | スタッフ, 勤怠, 初期設定, スケジュール | Pendiente |
| 7 | 端末管理 | `system/category7/` | 78 | ビーコン, サイネージ, カード | Pendiente |
| 8 | 予約管理 | `system/category9/` | 67 | タイムテーブル | Pendiente |
| 9 | 女の子管理 | `system/category8/` | 15 | — | **Fuera de alcance** (retirado) |
| 10 | 基本情報管理 | `system/category0/` | 65 | 店舗, 設定, システム選択 | Parcial: `システム選択` (commit `7cf0c1c`) |
| — | POS | `system/category11/` | 139 | — | **Fuera por ahora** (Antony, 2026-11-26) |
| — | SNS | `system/category12/` | 24 | — | **Fuera por ahora** (APIs de Twitter/Facebook muertas) |

### Fuera de `/system`

| Carpeta | PHP | Qué es | Notas |
|---|---|---|---|
| `hp/` | 387 | Sitio y área de socio (マイページ del cliente final) | **Fuera de alcance** (obsoleto). Lo que la app o los dispositivos leían de `hp/uploads/` se migra a Storage |
| `touchcation/` | 305 | Quiosco Android (`jp.CrmShWeb`, APK en `version/`) | **Fuera de alcance** (no se usa, Antony 2026-11-26), igual que su gestión `category7/kiosk/` |
| `signage/`, `digitalsignage/` | 92 + 28 | Señalización digital | |
| `api/` | 20 | API JWT para la tienda móvil (`MOBILESHOP_*`) | Contrato en `crm2-php8/README.md` |
| `appview/` | 34 | Vistas para la app | |
| `reserve/`, `r/` | 9 + 9 | Reservas públicas, redirecciones | |
| `exp_cmd/`, `cron/`, `version/` | 13 + 1 + 4 | Actualizaciones de versión, cron, APK | |
| `admin/` | 160 | Panel de soporte con otra BD | **Fuera de alcance** |
| `src/` (raíz) | — | Clases `CrmSystem\*` (Customer, MobileShop, Mypage, Sales, SystemCore, Util, Validator) | Lo más fácil de portar: ya es POO con tests PHPUnit |

## 4. Equivalencias técnicas

| Legacy (crm2-php8, PHP 8.5) | Laravel 13 |
|---|---|
| `pg_*` procedural, `inc/db.php` | Eloquent / Query Builder sobre PostgreSQL |
| `illuminate/database` 13 suelto (en `src/`) | El mismo componente, ya integrado |
| Doctrine Migrations 3.9 (`Migrations/`, 15 versiones) | Migraciones de Laravel |
| `.env` + `env_value()` | `.env` + `config()` (las variables del legacy están en `crm2-php8/.env.example`: **contiene claves reales, no copiar a este repo**) |
| Symfony Mailer (`crm_send_mail()`, `CrmDecomail`, ISO-2022-JP) | Laravel Mail (Symfony Mailer por debajo); decomail con imágenes inline |
| mPDF 8 / FPDF | Mismo paquete, o `barryvdh/laravel-dompdf` si basta |
| `firebase/php-jwt` (API tienda móvil) | Mantener contrato; Sanctum o JWT según decisión |
| `crontab` escrito por PHP (`cSendSchedule.php`) — **no funciona en Docker** | Scheduler de Laravel (`schedule:run` + cola). Resuelve el hueco del cron del legacy |
| `inc/csrf.php` | Middleware CSRF de Laravel (excluir rutas de POS/quiosco) |
| Sesión del personal (`session.php`) | Fortify (ya instalado) |
| `md5(login_pass)` | Mientras haya integraciones que lo usen, mantener compatibilidad; migrar a `password_hash` es decisión pendiente |
| jQuery 3.7 + capa compat, jQuery UI, Bootstrap 3 | Blade + Tailwind 4 + Vite (como el resto de CRMSystem) |
| Descarga CSV con Flash (17 pantallas) | Respuesta en streaming de Laravel |
| CKEditor 4 | Decisión pendiente (licencia) |

## 5. Integraciones que no se pueden romper

Resumen de [legacy-crm2/INTEGRATIONS.md](legacy-crm2/INTEGRATIONS.md):

- **Terminal POS:** `User-Agent: CRMPOS-<id>`, 62 archivos cargan `pos_session.php`. **Fuera por ahora**: el legacy sigue atendiéndolo hasta que se decida.
- **Quiosco Touchcation:** APK compilada; cambiar URLs obliga a publicar una APK nueva.
- **API `system/tool/api/*`** (9 endpoints, `CRM_API_KEY`), `get_touroku_data.php`, `get_shukei_data*.php`: llamadores desconocidos.
- **CTI de escritorio** (`desktop_request/*`).
- **Servidores POS de cada tienda** (`$posConnect`, BD compartida). **Fuera por ahora**: interfaz `PosGateway` sin implementar.
- **Enlaces con `md5(login_pass)`** en correos y `hp/user`.
- **API extlink de la tienda móvil** y buzón POP3 (`mm_add.php`).
- **Restricción por IP** solo con `REMOTE_ADDR`: tenerla en cuenta si producción va detrás de un proxy.

## 6. Docker (2026-11-26)

`docker/` copia la arquitectura de crm2-php8, adaptada a Laravel:

| Servicio | Antes en CRMSystem | Ahora (igual que crm2-php8) |
|---|---|---|
| PHP | `php:8.2-apache` (mod_php, un solo contenedor) | `app`: `php:8.5-fpm-trixie` |
| Web | el mismo contenedor | `web`: Apache en `debian:trixie-slim` → `proxy:fcgi://app:9000`, HTTP + HTTPS autofirmado |
| BD | `postgres:15-alpine` | `postgres:18`, volumen nuevo `dbdata18` |
| Correo | mailpit | mailpit (crm2-php8 usa mailhog, sin mantenimiento) |
| Node | `node:20-alpine` | `node:24-alpine` (perfil `node`) |

Diferencias con crm2-php8, a propósito: `DocumentRoot /var/www/public` (Laravel), puertos configurables en `docker/.env` para levantar los dos proyectos a la vez, `php.ini` mínimo en `conf.d` (el de crm2-php8 es el `php.ini` completo del legacy), base `_testing` creada por `initdb/`, extensión `bcmath`.

**UI anterior en :8090** (2026-12-01): contenedor `crm-ui-legacy` (imagen `crmsystem2-app`, `php -S`, red `crmsystem2_default`, BD `crmsystem2`, vendor del volumen `crmsystem2_vendor` y `.env` de `CRMSystem/` en solo lectura) sobre el worktree `CRMSystem-ui-legacy` (rama congelada `l13/ui-legacy`). Lo crea o arranca `scripts/ui-legacy.ps1`, que llama `INICIAR-CRM.bat`.

**Al cambiar a PostgreSQL 18 la BD empieza vacía** (el volumen de PG 15 no es compatible): `php artisan migrate --seed`. El volumen viejo `crmsystem2_dbdata` sigue existiendo hasta borrarlo a mano.

## 7. Estado

| Fase | Qué | Estado |
|---|---|---|
| 0 | Docker igual que crm2-php8 + documentación de referencia | **Hecho (2026-11-26)** |
| 0b | Análisis vista por vista (`Doc/analisis-legacy/`, ≈ 1.020 vistas, ≈ 615 puntos) y orquestación (`Doc/planificacion/`, `INICIAR-CRM.bat`) | **Hecho (2026-11-26)** |
| 1 | Subir Laravel 12 → 13 y PHP 8.5 (`composer.json`, Pest 4, Fortify, Dockerfile de Render) | **Hecho (2026-11-27)**: Laravel 13.44.1 sobre PHP 8.5.13 |
| 1' | Diseño por grupo (`Doc/diseno/`) | **Hecho (2026-11-27)**: v2 sobre la BD y la UI del legacy, aprobados: S2 (84 pts), S3 (≈83), S4, S5 (63, de los que 22 esperan 勤怠) |
| 2 | **Misma BD y misma UI que el legacy** (Antony, 2026-11-26): esquema `database/schema/pgsql-schema.sql` desde `crm2019.backup`, modelos sobre `tb_*`, mismos CSS; responsive al final. Lo construido sobre tablas nuevas se borró | **Hecho (esquema y limpieza)** |
| 3+ | Módulos en paralelo según `Doc/planificacion/ORCHESTRATION.md` | **Hecho salvo decisiones de Japón** (2026-11-27): 989 pruebas en verde; paridad del 97 % (`Doc/qa/paridad.md`), con 7 pendientes (スマトピ, ビーコン, `shukei`); regresión de punta a punta sin errores 500 (`Doc/qa/regresion.md`); informe en `Doc/qa/para-japon.md` |
| 4 | Endurecer para producción (`Doc/contratos/DESPLIEGUE.md`) | **En curso (2026-11-27, noche)**: imagen de producción lista (S1); falta lo que depende del hosting (§13, puntos 8, 10, 11 y 12) y «Decide Antony» |

### 7b. Avance (bitácora, lo más nuevo arriba)

| Cuándo | `laravel13` | Qué | Pruebas |
|---|---|---|---|
| 2026-12-01 noche | a177fb4b | **CIERRE de la fase de UI moderna.** Paso 1 de las 5 sesiones integrado y subido. La regresión en el navegador de S3 (`Doc/qa/regresion-ui-moderna.md`) da 0 errores 500 y 0 de JS; sus 3 fallos están arreglados: doble escape de tienda y staff (S5 y S2, `LegacyPlain::text()`), scroll a 390 px (S5) y botón de :8090 (S0). Interruptor de UI desde el HTML: **旧デザイン** (S1, `CRM_UI_ALTERNA_URL`) ⇄ **新デザイン** (:8090). Paso 2 (borrar el CSS legacy y `CRM_UI`) **aplazado por Antony**: se quedan las dos UI. Copia sin historia, con claves por pedido de Antony, en GitLab `neotech/refactoring/crm2-laravel13` | suite final: 1254 pasan, 5 omitidas, 0 fallos |
| 2026-12-01 tarde | eec8fda (local, sin push) | **Paso 1 de la UI moderna fusionado en local** (nucleo, operaciones, promocion, contenido y clientes, con conflictos resueltos). **Las dos UI a la vez:** moderna en :8081 y anterior (rama congelada `l13/ui-legacy`) en `http://127.0.0.1:8090`, misma BD. Las levantan solos `INICIAR-CRM.bat` y `VER-UI.bat` (`scripts/ui-legacy.ps1`); `scripts/cambiar-ui.html` trae el marcador «⇄ 新旧デザイン» para cambiar de diseño en la misma pantalla. Barra Bookmark de :8081: son datos del seeder aleatorio, no código (S0-coordinador, próximo paso 3) | Cada rama en verde en su grupo; las de lo fusionado esperan el sí de Antony |
| 2026-12-01 madrugada | 0f0557a (S1) | **UI moderna, paso 0 integrado.** Layout moderno detrás de `layouts.legacy` (rail, menú plegable, barra superior, cajón, oscuro, 5 temas), `moderno-simple`, 24 componentes `x-ui.*`, CSS puente, login, select y portadas nuevos, galería `/system/ui-kit`, etapa `assets` en el Dockerfile, guía `UI-MODERNA.md`. Build hecho en :8081. Inventarios S2–S5 en `Doc/qa/ui-*.md`. UI anterior congelada en `l13/ui-legacy` | Suite en serie: 1223 + 5 skip + 2 rotas (`PushNewTest` de S3, fecha fija 2026/12/01 ya pasada; no es del layout) |
| 2026-11-30 noche | be8e475 | **Arranca la fase de UI moderna.** Antony vio :8081 en Chrome y pidió «un css nuevo, muy moderno». Plan en `Doc/planificacion/fase-ui-moderna.md`. Se actualizan CONVENCIONES §0 y CLAUDE.md. S1: base común. S2–S5: inventario de vistas | — |
| 2026-11-30 19:20 | 5bbfe51 (S5) | **CIERRE de la fase de pruebas con datos aleatorios.** `add.shift.js` versionado (`?v=filemtime`) en 日別 y 月別シフト, con su prueba. Resultado para Antony en `Doc/FUNCIONALIDADES-LEGACY.md` §3b: todas las funciones migradas verificadas con datos aleatorios, 12 fallos arreglados, 7 pendientes de Antony o Japón y 10 (f) para confirmar | Operaciones + recorrido 109 + 1 skip; suite en serie anterior: 1213 + 5 skip |
| 2026-11-30 19:00 | 23bf740 + 4af9c3c (S3) | **Fase aleatoria casi cerrada.** Teléfonos sin guiones en los seeders (S1, S2; S4 y S5 ya estaban bien). En :8081 se limpiaron los teléfonos ya cargados (701 socios, 24 staff) y el CTI encuentra a los socios. Arreglados: 500 con importe enorme en メニュー y 割引 (S2) y la prueba intermitente de `r/` (era el seeder). Sexta regresión (S3): sin 500 ni errores de JS; un fallo medio, `add.shift.js` sin versión (caché), para S5. `Doc/FUNCIONALIDADES-LEGACY.md` actualizado con el resultado (sección 3b) y 10 (f) para Antony | **1213/1218** (5 skip: 3 de ImageMagick sin la política montada en :8081, grupo desactivado y token de `r/`) en serie, 1479 s |
| 2026-11-30 17:15 | b7bd8f3 | **Fase aleatoria: los cinco seeders integrados y cargados en `crmsystem2`** (:8081, `CRM_SEED=20261130`, encima de DemoSeeder: 711 clientes, 29 staff, 9 tiendas, más promoción, contenido y 勤怠). Recorridos en navegador de S1, S2, S3 y S4 sin errores de JS. Arreglos: ▼ en 顧客グループ, 来店動機 y レベル (S2); `popInline.js` pierde el puerto (S1); ポイント集計 «null ～ null» → 未設定 (S2); 404 en el diálogo 例外顧客 (S3); editar señalización de otra tienda vuelve a la portada como el legacy en lugar de 404 (S4); producto con cd fuera de integer daba 500 y el 予約管理 simple enviaba a correos mal formados (S2); doble escape de nombres en 勤怠 (S5). S5: tareas A–C (una sola (f): la guía `/ipad/`). Pendiente: prueba de `r/` intermitente según la semilla (S2) y el recorrido en navegador de S5 | grupos afectados 406 y 576 + 5 skip (1 fallo intermitente de `r/` que no se reproduce en 5 repeticiones) |
| 2026-11-30 16:30 | 635ae9e (S2), 8e6f410 (S1), d697158 (S4), ae129c5 (S3) | **Fase aleatoria: entregas de S1, S2, S3 y S4.** Seeders aleatorios de clientes, promoción y contenido, y recorridos con 3 perfiles y varias semillas. Informes `Doc/qa/verificacion-{nucleo,contenido,promocion}.md`: 0 fallos nuevos. S4 vio en navegador las 35 filas de category7. S3 anotó en `para-japon.md` una diferencia del legacy (毎月○○日). (f) para Antony: S1, 4 herramientas de desarrollo y soporte (データベース管理, 初期化, エクスポート/同期, アップロードファイル初期化); S4, 2 de Flash (vista previa de SWF/FLV y subida de .swf). La carga en `crmsystem2` falló en `ClientesAleatorioSeeder` (más de 65535 parámetros por insert): se devolvió a S2 y la BD se restauró | Clientes 319; Nucleo+Contenido 344 + 4 skip; Promoción 312 (en `CRMSystem/`) |
| 2026-11-30 | 85e0bb6 (S1) | **`AleatorioSeeder`** (llamador con semilla impresa y `CRM_SEED=<n>` para repetirla, Faker `ja_JP`, encima de `DemoSeeder` y repetible) + `Aleatorio/NucleoAleatorioSeeder` (tiendas, grupos de staff con combinaciones de permisos, incluido uno desactivado, staff, 機能設定, ショートカット, エリア). Base común de los recorridos: `tests/Feature/Recorrido/helpers.php` → `seedNucleoAleatorio()` | Nucleo 101 + 4 skip |
| 2026-11-30 16:00 | (este commit) | **Inicio de la fase de pruebas con datos aleatorios** (Antony: «sí, y haz tú las pruebas poniendo datos random; no hago despliegue por ahora»). Plan en `Doc/planificacion/fase-pruebas-aleatorias.md`. Inventario para Antony en `Doc/FUNCIONALIDADES-LEGACY.md`: 624 filas de paridad (475 hechas, 7 pendientes que esperan a Antony o a Japón, 142 descartadas con motivo). Cruce de S0: los 1372 `.php` del legacy dentro del alcance aparecen todos en alguna tabla | — |
| 2026-11-30 14:15 | f6dc87b | **CIERRE de la fase de endurecimiento.** Quinta pasada de regresión (S3) en :8081 sin fallos: login, 権限管理 por POST (GET 405), alta y edición de staff por el 店長, comentario de turnos escapado, fotos en `/hp/uploads` con `nosniff`, un CSV por módulo legible en SJIS, `r/` con token válido e inválido, 予約一覧 y `qa_partial` según su matriz. Seguridad: 5 auditorías propias y 5 revisiones cruzadas, todas arregladas o documentadas (`Doc/qa/seguridad-*.md`, `revision-cruzada-*.md`, `para-japon.md`). Rendimiento con 50.000 socios: `Doc/qa/rendimiento-*.md`. Skips documentados: grupo desactivado (#3, decide Antony/Japón) y token de `r/` (contrato) | **1159/1164** (5 skip) en serie |
| 2026-11-30 | fd0312a (S1) | **`policy.xml` de ImageMagick endurecida:** solo lee JPEG, PNG, GIF, WEBP, HEIC, AVIF, TIFF y BMP, y solo escribe JPEG, PNG, GIF y WEBP. Prohibidos SVG, MVG, MSL, `text:`, `ephemeral:`, URL, PS y EPS, PDF, XPS, `@archivo` y delegados. Límites de memoria, disco, 12KP de ancho y alto, 100 MP de área, fotogramas y tiempo. `ImagickPolicyTest` | Nucleo 97 + 4 skip; S1: 26 pruebas de subida con la política montada |
| 2026-11-30 | 8d111b1 + adcfb53 (S5) | **Revisión de operaciones arreglada.** Altos: スタッフ検索 ya no busca por `login_pass` ni `rank_pass` (se podía reconstruir la clave de otro staff); XSS del comentario de turnos; `/api/auth` solo acepta texto o entero y compara con `hash_equals` (con `true` en el JSON daba un JWT de 30 días). Medios y bajos: passcode estricto conservando ceros, escape en CTI y appview, cupón limitado a su socio, throttle por socio o tienda e IP en login, passcode, auth, ptag y altas públicas, cuenta master imposible de borrar, el no master solo edita su tienda, `kensu` ≤ 200, foto temporal con permiso y `/api/customer` sin filtro por `login_pass`. Documentados en `para-japon.md` §2: URLs con la cabecera `Host` y `air_info_out.php`. Contratos byte a byte intactos | Operaciones + Integraciones + Contenido + Unit 231 + 5 skip en `CRMSystem/` |
| 2026-11-30 | 12acbcc (S1) | **Revisión del núcleo arreglada:** `/hp/uploads` sirve el tipo según la extensión y pone sandbox a lo demás o a lo que no cuadre (con el arreglo de origen de S5 en `mpa_albumUpdate`, 9fef4d1, se cierra el alto); 権限管理 solo por POST; login de soporte con el dominio de `APP_URL`; 100 intentos por hora por usuario además del límite por IP. `LegacyCsv` declara por defecto `text/x-csv; charset=Shift_JIS`. El grupo desactivado con todos los permisos (#3) queda documentado y a la espera de Antony | Nucleo, Base, Integraciones, Operaciones, Contenido, Mypage y Unit 407 + 6 skip |
| 2026-11-30 | 9cd1ac2 (S4) | **Revisión cruzada de operaciones** (solo lectura): 3 altos, 6 medios y 9 bajos, casi todos heredados. Informe `Doc/qa/revision-cruzada-operaciones.md` | — |
| 2026-11-30 | 17032ac (S2) + 58ed04d (S4) | **Índices aprobados por S0:** `tb_raiten_rireki(user_cd)` y `tb_customer(md5(cd \|\| ':' \|\| touroku_date))`, este con el token de `r/` y `reserve/` usando la misma expresión (de 27 a 0,1 ms; 来店履歴 de 58 a 15 ms). Se crean con una migración en desarrollo y con `database/sql/indices-produccion.sql` a mano en producción (`DESPLIEGUE.md` §9). El índice de `tb_customer_sub` queda aplazado hasta tener el volcado real. Los CSV de S2 y S4 declaran Shift_JIS | Customers, Reservations, Contenido, Terminales, Promotions y Operaciones 745 + 8 skip |
| 2026-11-30 | 89fa79a + b457436 (S2), 53db88e (S3), 12f152a (S4), 9fef4d1 (S5), 822d46c (S1) | **Suite completa en serie:** 1138 en verde y 4 en skip. S2: 顧客検索 en la página 2000 pasa de colgarse a 193 ms; los CSV de clientes, DM y ポイント履歴 con cursor de servidor, de 110 a 2,3 s; el CSV de 来店 de unas 7 h a 71 s; XSS de `form_type` arreglado. S3: charset de sus CSV. S4: throttle de `r/` y `reserve/`. S5: `mpa_albumUpdate` solo acepta imágenes reales y las recodifica. S1: de 31–38 a 7–10 consultas fijas por pantalla | **1138/1142** (4 skip) |
| 2026-11-30 | 35833e7 (S3) | **Regresión tras el endurecimiento** en :8081 (`Doc/qa/regresion.md`, cuarta pasada): master, 店長 y `qa_partial`, de 131 a 133 pantallas cada uno, más el uso legítimo de lo que se cerró, 勤怠 y `r/`. Sin errores 500, páginas en blanco ni errores de JS; todos los 403 cuadran con la matriz de permisos. Un fallo bajo, de S3: los CSV de 配信先 y de clics van en Shift_JIS pero declaran `charset=utf-8` | Solo documentación |
| 2026-11-30 | 3cc1c1d (S4) | **Revisión cruzada del núcleo** (solo lectura): 1 alto, 3 medios y 6 bajos. Sesión, CSRF y logout, correctos. **Alto:** `/hp/uploads` decide el sandbox por la extensión pero sirve el tipo por el contenido, así que un `.jpg` con HTML sale como `text/html`; `mpa_albumUpdate` (público) guarda el original tal cual: XSS almacenado sin sesión. **Medios:** 権限管理 escribe por GET; un grupo desactivado recibe todos los permisos (como el legacy); el login de soporte valida con el dominio de la cabecera `Host`. **Bajo de S2:** XSS en 顧客項目管理 (`form_type`). Informe `Doc/qa/revision-cruzada-nucleo.md` | 3 pruebas en skip |
| 2026-11-30 | bdb79fd (S5) | **勤怠一覧 limitado a la tienda** para quien no es master (lista del día, CSV aunque no llegue `shop_cd`, edición de horas y `change_syukkin`); el master, igual. En `para-japon.md` §1, y el token de `r/` en §2 | Operaciones + Customers 277 + 2 skip en `CRMSystem/` |
| 2026-11-30 | a817070 (S3) | **Envío masivo, medición «después» con 50.000:** de 365 a 165 s, de 585 a 76 MB y de 151.514 a 6.634 consultas. Un corte a los 20.000 seguido de la reanudación da 50.000 destinatarios únicos, sin repetidos. Informe `Doc/qa/rendimiento-promocion.md` | Solo documentación |
| 2026-11-30 | 73ec3eb (S4) | **Revisión de contenido arreglada:** el sondeo público de マイクーポン solo gasta la cola si llega el `display_cd` de un display cuyo programa imprime cupones de マイページ (es lo que ya manda el reproductor: el contrato no cambia). ▲▼ por GET y オススメ de 全店舗, documentados por paridad. En `para-japon.md` §2 | Contenido, Senalizacion, Terminales y RevisionCruzada 141 + 5 skip |
| 2026-11-30 | 5492ef3 (S5) | **Revisión cruzada de clientes** (solo lectura): 1 alto, de contrato (el token md5 de `r/` se calcula a partir del `cd` del socio, porque `touroku_date` son los 10 primeros dígitos del `cd`: solo se documenta), 3 medios (勤怠一覧 acepta `shop_cd` y staff de otra tienda en la lista del día, en su CSV, que sin `shop_cd` exporta todas las tiendas, y en la edición de horas) y 1 bajo (`r/index.php` calcula el md5 de todos los socios en cada petición, sin límite de peticiones). Los CSV de socios, reservas y ventas, bien protegidos. Informe `Doc/qa/revision-cruzada-clientes.md` | 4 pruebas en skip |
| 2026-11-30 | 05cc2e8 (S1) | **Rendimiento del núcleo (Tarea B):** el contador de socios de las portadas de category1 y 3 pasa a una sola consulta (de 131 a 58 ms y de 145 a 72 ms). El resto del núcleo va por debajo de 90 ms y ninguna consulta pasa de 20 ms. Informe `Doc/qa/rendimiento-nucleo.md` | 1111 en serie y 1083 en `--parallel` (S1); Nucleo + Base 128/128 en `CRMSystem/` |
| 2026-11-30 | e327c30 (S3) | **Rendimiento de promoción (Tarea B):** 21 pantallas y CSV con volumen, todas por debajo de 0,4 s; N+1 de 過去クーポン配信 arreglado (de 57 a 38 consultas). Unas 30 consultas fijas por pantalla vienen del layout y del menú (S1). Informe `Doc/qa/rendimiento-promocion.md` §3 | Promotions 292/292 en `CRMSystem/` |
| 2026-11-30 | 490d92c (S5) | **Revisión cruzada de contenido** (solo lectura): 0 altos, 1 medio y 2 bajos. Medio, de S4 y de contrato: el sondeo público `ajax_kaiin_mycoupon_print_crawl.php` consume sin sesión los cupones en cola de los socios (la fila 14 de `seguridad-contenido.md` decía que solo lee). Bajos: ▲▼ por GET sin CSRF (3 de S4 y 2 de S5) y una オススメ de 全店舗 que pasa a la tienda de quien la edita (paridad). Informe `Doc/qa/revision-cruzada-contenido.md` | 2 pruebas en skip |
| 2026-11-30 | 619b05a (S4) + 62d4173 (S2) | **Revisión cruzada de promoción arreglada:** las reglas de push del master solo las toca el master (403), `push_past_shousai` de correo pasa por `canSeeMail`; スタンプ y お知らせ limitadas a su tienda, ajustes de スタンプ仕様 solo del master, y el 間隔 de un no master ya no pone a 0 el máximo y el bonus (fallo del legacy, en `para-japon.md` §1). #7 y #8, por paridad | Promotions, RevisionCruzada y Contenido 297/297 + 2 skip |
| 2026-11-30 | 27921e7 (S4) | **Rendimiento de contenido (Tarea B):** 来店履歴 con `width_bucket`: 日別 de 6,7 a 0,32 s, CSV diario de 6,6 a 0,17 s y 個別 de 1,15 a 0,52 s. Sin N+1 ni índices nuevos. アンケート y ペーパーサイネージ, a medir con datos reales. Informe `Doc/qa/rendimiento-contenido.md` | Grupo 462 (S4) |
| 2026-11-30 | 8e85dc2 (S3) | **§13.10, envío masivo:** antes 50.000 correos tardaban 365 s, con 585 MB y 3 lecturas de `admin_master` por correo, y un corte perdía el resto. Ahora: lotes de 500, sin N+1, candado por `cd` y reanudación tras un corte; CSV con cursor. Recomendación: cola `database` con worker y `DB_QUEUE_RETRY_AFTER=3900` (con `sync`, `max_execution_time=60` corta el envío inmediato). Falta repetir la medición «después» (la máquina se quedó sin memoria). Informe `Doc/qa/rendimiento-promocion.md` | `EnvioMasivoTest` |
| 2026-11-30 | 67264d3 (S1) | **Seguridad del núcleo (Tarea A):** agujero alto heredado cerrado (cualquier staff cambiaba la clave del master por el asistente `system/config_register.php`); `/hp/uploads` con `nosniff` y CSP sandbox; tope de píxeles en `ajax_picupload`; `StaffGuardRoutesTest` global, sin rutas ajenas sin guard ni fuera de CSRF. Además, `--parallel` sin los fallos de signage y `DEPLOY_RENDER.md` al día (§13.12). Informe `Doc/qa/seguridad-nucleo.md` | 1082 en serie y en `--parallel` (S1) |
| 2026-11-30 | 2f0a5e9 (S5) | **Revisión cruzada de promoción** (solo lectura): 1 alto, 4 medios y 3 bajos, casi todo en lo prestado a S4 (reglas de push del master editables por cualquiera, `push_past_shousai` con `data_type=mailmaga` salta `canSeeMail`) y a S2 (IDOR en スタンプ y お知らせ, ajustes solo de master por POST, 間隔 de un no-master pone `stamp_max`/`touroku_bonus` a 0). 7 pruebas rojas en skip. Informe `Doc/qa/revision-cruzada-promocion.md` | — |
| 2026-11-30 | 443fe7e (S2) | **Seguridad de clientes, ventas y reservas (Tarea A):** permisos de 売上管理 por URL directa; acceso entre tiendas en 店舗毎予約数, 売上データ削除, スタッフ別集計, 予約管理 simple y 予約表; log sin datos personales. `model1Select` con valores siempre entrecomillados (`MailSender` sin cambios). Informe `Doc/qa/seguridad-clientes.md` | Grupo 322 (S2) |
| 2026-11-30 | eb1d4cc (S4) | **Seguridad de contenido (Tarea A):** 172 rutas sin sesión van al login; permisos 1011/1012 en servidor; IDOR de 求人; 4 XSS; subidas a 64 MB y MIME real en `signage/upload`. 電子看板 deja borrar entre tiendas, como el legacy: en `para-japon.md` §2. Informe `Doc/qa/seguridad-contenido.md` | Contenido, Mypage, Senalizacion, Terminales y Promotions 461/461 en `CRMSystem/` |
| 2026-11-30 | 9143c05 (S5) | **Rendimiento de operaciones e integraciones (Tarea B):** 34 pantallas y endpoints con volumen, ninguna consulta pasa de 120 ms, sin N+1 y CSV acotados: nada que arreglar. Nuevos `OperacionesVolumenSeeder` (3 años de 勤怠 y turnos, 10 s) y `tests/Rendimiento/medir-operaciones.php`. Deuda de contrato: `mobile_shop/customer` sin LIMIT (92 MB con 50.000 socios), en `para-japon.md` §5. Informe `Doc/qa/rendimiento-operaciones.md` | Operaciones 88/88 (S5); `OperacionesVolumenSeederTest` 1/1 |
| 2026-11-30 | fa7e499 (S3) | **Seguridad de promoción (Tarea A):** IDOR entre tiendas, un XSS y subidas con `UploadGuard`. Dos puntos de S2 en el informe (nombre del socio en el log de `GrantPaidMemberPointsCommand`; SQL que arma `ReportController::model1Select` y ejecuta `MailSender`). Informe `Doc/qa/seguridad-promocion.md` | Promotions 277/277 en `CRMSystem/` |
| 2026-11-30 | 306ac5c (S5) | **Seguridad de operaciones e integraciones (Tarea A):** 完了 ya no muestra contraseñas (permisos 1024/2\|3; detalle 1024/1), IDOR en インフォメーション, staff de otra tienda en 日別シフト, XSS en シフト区分 y límite de píxeles de las imágenes. Lo que es contrato, en `para-japon.md`. Informe `Doc/qa/seguridad-operaciones.md` | Operaciones 87/87, Integraciones + Nucleo 115/115 en `CRMSystem/` |
| 2026-11-30 | 0578ec1 (S2) | `VolumenSeeder` (solo a mano, fuera de `DemoSeeder`): 4 tiendas, 50.000 socios, ≈497.000 visitas con venta (1,7 M filas de `tb_customer_sub`), ≈298.000 puntos y 20.000 reservas en 51 s; idempotente. Base de la Tarea B | `VolumenSeederTest` 1/1 (solo se añaden seeder y prueba) |
| 2026-11-30 | 275bd53 | **Fase de endurecimiento** asignada a S1–S5 (`Doc/planificacion/fase-endurecimiento.md`): A) auditoría de seguridad por grupo (permisos, acceso entre tiendas, SQL, XSS, asignación masiva, archivos, CSRF y redirecciones), B) rendimiento con volumen (`VolumenSeeder` de S2). Además S1: `--parallel` sin fallos de signage y `DEPLOY_RENDER.md` (§13.12); S3: §13.10 (`promocion:send-mail` con 50.000 destinatarios) | — |
| 2026-11-27 22:50 | 45106e6 (S2) | `DemoSociosSeederTest` ya no depende del orden: tomaba una カルテ con `first()` sin `ORDER BY` | Customers 177/177 (S2: 3 corridas con `--order-by=random`) |
| 2026-11-27 22:45 | 654aadb (S3) | **Hueco de paridad cerrado:** caducidad de puntos del cron del legacy (`promocion:point-shikkou`, `point-shikkou-alert` y `--due`, con `PointExpiryMailer`). `stamp-shikkou` queda programada una sola vez (`ScheduleSinDuplicadosTest`). Auditoría de las tareas del cron del legacy (crontab dinámico de `cSendSchedule` + guardas `PHP_SAPI`) en `Doc/qa/cron-legacy.md`: ninguna en «falta». En producción todo corre con un solo `schedule:run` cada minuto | Promotions 272/272 |
| 2026-11-27 22:35 | 51b2674 | Suite completa en serie con la imagen de S1 y el arreglo de kintai: 1 fallo, `DemoSociosSeederTest`, que depende del orden de las pruebas (sola pasa 3/3). Se la paso a S2 para que no dependa del orden. `RouteTableTest` en verde: ya no quedan rutas duplicadas | **1055/1056** |
| 2026-11-27 22:20 | 6e287cb (S1) | Imagen de producción de S1 (§13, puntos 1–7 y 9): `.dockerignore` sin `.env` (el Dockerfile anterior ni siquiera construía), Apache de producción con `AllowOverride`, `php.ini` de producción, `policy.xml`, IPAex, entrypoint sin `migrate` (habría cargado el esquema sobre la BD del legacy), con `storage:link`, `optimize` y planificador, `trustProxies` y `.env.example` completo. Nuevas `RouteTableTest` y `TrustProxiesTest`. Verificado: build OK, imagen sin `.env`, login y pantallas en 200 con caché | Suite en serie en curso (S1: 1053 en verde en su worktree) |
| 2026-11-27 22:15 | 9bd0f45 | **Fallo real arreglado (S5):** `POST admin/operaciones/kintai` estaba registrada dos veces; con `route:cache` (producción) el alta de 勤怠 no se procesaba. S2, S3 y S4 comprobaron sus pruebas con caché y sin ella: sin más duplicados. `phpunit.xml` ya no depende del `.env` local (`APP_URL`, avisos). En `CRMSystem/` las pruebas se pasan sin caché de rutas | Operaciones 78/78; S2 338, S3 264 y S4 252, con caché y sin ella |
| 2026-11-27 22:05 | 241bf13 | S2 reverifica en :8081 los permisos de reservas y el CSV de 予約一覧出力: sin fallos. S1 escribe `DESPLIEGUE.md` | — |
| 2026-11-27 22:00 | 85a2f10 | Suite completa en serie con las sesiones paradas: 1041 en verde y 5 fallos (4 del entorno y 1 real, el de kintai) | 1041/1046 |

Hallazgos abiertos: ninguno sin dueño. Las cinco revisiones cruzadas están arregladas o documentadas; lo que queda es de contrato o decide Antony (`para-japon.md` §2, grupo desactivado #3). La regresión final (quinta pasada) salió sin fallos. Lo que queda espera a Antony o a Japón (§8, `Doc/qa/para-japon.md` y `DESPLIEGUE.md`, «Decide Antony»).

## 8. Siguiente paso

0. (2026-12-01, noche) **Fase de UI moderna CERRADA.** Hay dos UI a la vez, con un botón para pasar de una a otra en la misma pantalla. El desarrollo sigue en `CRMSystem` (GitHub `laravel13`); la copia para NeoTech está en GitLab `neotech/refactoring/crm2-laravel13`. Esperando a Antony: si se queda una sola UI (paso 2), スマトピ, la tabla 5.1 de FUNCIONALIDADES, el grupo desactivado y el despliegue.
0. (2026-11-30, noche) **Fase de UI moderna** (`Doc/planificacion/fase-ui-moderna.md`). Antony: «yo esperaba un css nuevo… muy moderno». S1 hace la base (layout, componentes, CSS puente y guía). S2–S5 inventarían sus vistas y después migran por tandas. Tema por defecto: Coral (mockups). Las páginas públicas van al final.
0. (2026-11-30, 19:20) **Fase de pruebas con datos aleatorios CERRADA.** Las cinco sesiones, libres. Esperando a Antony: スマトピ, la tabla 5.1 de FUNCIONALIDADES, el grupo desactivado y la fase siguiente (responsive y rediseño).
0. (2026-11-30, 16:00) **Fase de pruebas con datos aleatorios** (`Doc/planificacion/fase-pruebas-aleatorias.md`): cada sesión genera datos aleatorios (`AleatorioSeeder`), usa cada función migrada con ellos y escribe `Doc/qa/verificacion-<grupo>.md`. S0 consolida en `Doc/FUNCIONALIDADES-LEGACY.md`. **Despliegue aplazado** por Antony.
0. (2026-11-30) **Fase de endurecimiento cerrada** (`Doc/planificacion/fase-endurecimiento.md`): seguridad y rendimiento de todo lo migrado, con revisión cruzada entre sesiones. Las cinco sesiones están libres. Para seguir hace falta que Antony decida la fase siguiente y el despliegue (punto 1), además del grupo desactivado (`para-japon.md` §2).
1. (2026-11-27, noche) El plan de `ORCHESTRATION.md` §4 está cumplido salvo lo que espera a Japón. Ahora se prepara la producción (fase 4). Antony debe decidir el hosting, el dominio, el corte, el SMTP y la versión de PostgreSQL (`DESPLIEGUE.md`, «Decide Antony»), y cuál es la fase siguiente: responsive y rediseño, o datos reales.

## 8b. Respuestas de Antony (2026-11-27)

Provisionales hasta que conteste Japón: (1) BD `admin` de signage con `signage-admin.sql`; (2) GoTel/`signage/pdf` en pausa, con rutas preparadas; (3) ビーコン en pausa, solo con modelo y conexión; (4) push por g-api como el legacy. Firmes: 新着情報 se migra; スマトピ oculto; 勤怠 se migra la gestión (sin quiosco); `hp/user` fuera. Detalle en `Doc/coordinacion/S0-coordinador.md` y en `Doc/qa/para-japon.md`.

## 9. Decisiones abiertas (Antony / Japón)

- Esquema de BD: nuevo con estándares o compatible con `tb_*` (afecta a integraciones que leen la BD: POS).
- ¿Se reescriben `hp/`, `touchcation/`, `signage/` y `api/` en Laravel, o conviven con el legacy al principio?
- Cuándo entra el POS (`category11`); SNS (`category12`) probablemente nunca. Flash CSV, CKEditor, `password_hash`.
- Señalización (S4): ¿se usan `signage/mail` (GoTel, お問い合わせ) y `signage/pdf` (請求書/領収書)? ¿Se mantiene ビーコン管理? Su BD externa `b-develop.g-api.net` no responde. Mientras tanto, S4 deja esas partes al final.
- Push (S3): con la misma BD, `b.g-api.net` puede seguir leyendo `push_master`/`mailmag_master` como hoy, y el contrato no se rompe. Solo falta confirmar que g-api se mantiene (o si algún día se pasa a FCM directo).
- Promoción (S3): ¿se usan 新着情報 (`category3/digital_signage`), DM発行 y スマトピ? Si no, se descartan (≈5,5 puntos).
- Asistencia (S5): los dos registradores de 勤怠 (`touchcation/kintai_crm_n` y `touchcation/timecard`) son touchcation, que no se usa. ¿Se sigue usando 勤怠管理/勤怠一覧 (y el lector FeliCa con sus tarjetas)? Si no, ≈27 puntos pasan a «solo datos históricos».
- Señalización web (S4): volcado de la BD `admin` de `signage/` (no está en `crm2019.backup`). Sin él, el submódulo `signage/` no se puede probar.
- Las de [legacy-crm2/PENDING.md](legacy-crm2/PENDING.md), sección 7 (servidor POS de prueba, staging con datos reales, IPs de desarrollo, `activation=1`).

## 10. Inconsistencias vistas al preparar esto

- `public_html/.env` tiene `DB_DATABASE=crmsystem`, pero `docker/.env` crea `crmsystem2` (y `crmsystem2_testing`). Con la BD nueva de PG 18 hay que alinearlos.
- `docker/apache.conf` y `docker/nginx.conf`: borrados el 2026-11-26 (no los usaba nadie).
- Los documentos de `legacy-crm2/` enlazan a rutas de crm2-php8 (`../tools/`, `../README.md`) que no existen aquí: abrirlas en el repo original.
