# Convenciones compartidas (el "contrato" entre sesiones)

> Lo cambia **solo S0**. Si una sesión necesita otra cosa, la pide a S0 por mensaje y la anota en "Pedidos" de su archivo de estado.
> Objetivo: que 5 sesiones trabajen en paralelo en el mismo Laravel sin pisarse al fusionar.

## 0. Base: misma BD y misma UI que el legacy (Antony, 2026-11-26)

**BD = la del legacy.**
- El esquema es `public_html/database/schema/pgsql-schema.sql`, generado desde `crm2-php8/db/crm2019.backup` (175 tablas `tb_*`, `admin_master`, `hatuban`, `mailmag_master`, `zip`…) más las tablas base de Laravel (`users`, `cache`, `jobs`, `sessions`…), que **existen pero no se usan**: sesión y caché en archivo (`SESSION_DRIVER=file`, `CACHE_STORE=file`), colas síncronas (`QUEUE_CONNECTION=sync`) y login contra el personal del legacy, no contra `users`.
- `php artisan migrate` (y `migrate:fresh`, y `RefreshDatabase` en las pruebas) carga ese esquema. Datos base del legacy (códigos postales, `admin_master`, tienda, `hatuban`…): `bash scripts/bd-legacy.sh <bd>`.
- **Modelos Eloquent sobre las tablas del legacy:** `protected $table = 'tb_customer'`, `protected $primaryKey = 'cd'`, `public $timestamps = false` (o las columnas de fecha del legacy con `const CREATED_AT`/`UPDATED_AT`), los nombres de columna tal cual (`kaiin_cd`, `touroku_date`…). Numeración con `hatuban` como el legacy. Borrado lógico con `disp_flg = 9` como el legacy (scope global o trait propio, **no** SoftDeletes).
- **Migraciones nuevas solo si hacen falta** y siempre compatibles con el legacy: agregar tablas o columnas nullable; **nunca** borrar ni renombrar columnas del legacy (la BD de producción es la misma).
- No hay importador: pasar a producción es apuntar a la misma BD.
- Otras BD del legacy: la BD `admin` de `signage/` va en una conexión aparte (`signage`, configurada por S1 con `DB_SIGNAGE_*`), igual que el legacy. Su esquema no está en `crm2019.backup`: hace falta un volcado (Antony).
- `login_pass` del cliente y las demás columnas sensibles se quedan como en el legacy: la app y las integraciones dependen de ellas. Los cambios de seguridad que rompan el contrato se anotan para Japón.
- `Doc/database/ESTANDARES_BD.md` y `TABLAS_MODULO_*.md` **ya no aplican** (eran para un esquema nuevo).
- Lo que CRMSystem tenía sobre tablas nuevas (clientes, promociones, layout Tailwind) se borró; queda en git (commit `8d84c98`) solo como referencia de lógica.

**UI: moderna (Antony, 2026-11-30).** Sustituye a la regla «UI = la del legacy» de abajo, que vale solo para las pantallas aún no migradas. CSS nuevo con Tailwind 4, layout nuevo y responsive, con la misma función y los mismos textos, campos y rutas. Plan: `Doc/planificacion/fase-ui-moderna.md`. Guía: `Doc/contratos/UI-MODERNA.md` (la escribe S1).

**UI = la del legacy (hasta 2026-11-30; base de la paridad).**
- Mismo HTML y **mismos CSS**, imágenes y JS del legacy. S1 copia los estáticos de `crm2-php8/public_html` (`system/css`, `system/js`, `system/images`, `common/`…) a `public_html/public/legacy/` conservando la estructura relativa (así funcionan los `url(../images/...)` de los CSS), y arma el layout Blade con la cabecera y el menú lateral idénticos.
- Cada módulo pasa a Blade el HTML de cada pantalla, con las mismas clases e ids, y usa los mismos JS (jQuery 3.7.1 + compat del legacy). Textos japoneses directamente en el Blade, copiados del legacy.
- **Responsive y rediseño: al final**, cuando todo funcione igual. *Empezado el 2026-11-30 (fase de UI moderna).*

## 1. Versiones

- **PHP 8.5** (Docker `php:8.5-fpm-trixie`), **Laravel 13** (`laravel/framework ^13.0`, `php: ^8.3` en `composer.json`), PostgreSQL 18, Pest. UI moderna con Vite + Tailwind 4 + Alpine (sección 0, fase de UI moderna); jQuery y los JS del legacy siguen mientras alguna pantalla los use.
- Solo **S1** cambia `composer.json`, `composer.lock`, `package.json`, `package-lock.json`, `config/`, `bootstrap/`. Otra sesión que necesite un paquete lo pide a S0.

## 2. Propiedad de carpetas

Cada módulo escribe **solo** en sus carpetas. `<Modulo>` en PascalCase inglés, `<modulo>` en kebab-case.

| Carpeta | Dueño |
|---|---|
| `routes/web.php`, `routes/api.php`, `routes/console.php` | S1 (solo incluyen los archivos de `routes/modulos/`) |
| `routes/modulos/<modulo>.php` | El módulo. Se carga dentro del grupo `admin` (prefijo, `auth:admin`, nombre `admin.`) |
| `routes/publico/<modulo>.php` | El módulo. Rutas de dispositivos y contratos externos (reproductores de señalización, API, app, CTI): S1 las carga **fuera** del grupo `admin`, sin `auth:admin`, sin CSRF y sin prefijo, para conservar las URL literales del legacy (con `.php`). Nombre de ruta `publico.<modulo>.*` |
| `routes/legacy/<modulo>.php` | El módulo. URL literales del legacy dentro del sistema del personal (`/system/category<N>/…/*.php`) que llaman los JS del legacy por AJAX o en formularios, para no tocar esos JS. S1 las carga sin prefijo, con `web` + el guard del personal, y nombre `legacy.<modulo>.*`. El CSRF lo añade el layout de S1 a todas las peticiones jQuery (cabecera `X-CSRF-TOKEN` con `beforeSend`, que también funciona con jQuery 1.3.2). Las pantallas nuevas siguen en `routes/modulos/` |
| `GET /hp/uploads/{path}` (redirección genérica a Storage) | S1. Una ruta específica de un módulo bajo `/hp/uploads/...` (p. ej. el XML de señalización de S4) tiene prioridad |
| `app/Http/Controllers/Admin/<Modulo>/`, `app/Http/Requests/<Modulo>/` | El módulo (pantallas y `routes/legacy`) |
| `app/Http/Controllers/Publico/<Modulo>/` | El módulo (controladores de `routes/publico`: dispositivos, API, app) |
| `resources/views/admin/<modulo>/` | El módulo |
| `resources/views/layouts/`, `resources/views/components/`, `public/legacy/` (CSS, JS e imágenes del legacy) | S1. Componentes nuevos genéricos: pedirlos a S0 |
| `public/legacy/system/category<N>/…` y estáticos propios de una carpeta pública (`public/legacy/appview/`, `r/`, `signage/`, `digitalsignage/`…) | El módulo dueño de esa categoría o carpeta: copia del legacy sus CSS, JS e imágenes con la misma estructura relativa. S1 copia solo lo común (`system/css`, `system/js`, `system/images`, `system/plugin`, `common/`). Si una carpeta pública necesita sus URL relativas originales, puede ir en `public/<carpeta>/`, con el mismo dueño |
| `resources/css/ui/<modulo>.css` (UI moderna, 2026-12-01) | El módulo. Solo para lo que no salga con utilidades o componentes `x-ui.*`, sin colores sueltos. Se importa con **una línea** en `app.css` (de S1), entre `paginas.css` y `puente.css`. En un conflicto se conservan las dos líneas |
| `lang/ja/<modulo>.php` | El módulo (opcional: los textos pueden ir directo en el Blade, como en el legacy) |
| `config/menu/<modulo>.php` | El módulo (entradas del menú lateral; S1 las une) |
| `app/Models/` | Raíz y `app/Models/Concerns/`: S1 (modelos del núcleo y traits comunes `HasHatuban`, `LegacySoftDeletes` (`disp_flg = '9'`), `LegacyTimestamps` (`touroku_date`/`update_date`)). Cada módulo pone sus modelos en `app/Models/<Modulo>/` (`Customers`, `Sales`, `Reservations`, `Promotions`, `Mypage`, `Terminales`, `Senalizacion`, `Operaciones`, `Integraciones`); un modelo por `tb_*`, del dueño de la sección 3 |
| `app/Enums/`, `app/Jobs/`, `app/Mail/`, `app/Console/Commands/` | Subcarpeta `<Modulo>/` del módulo para archivos nuevos |
| `database/schema/pgsql-schema.sql` | S1 (no se edita a mano: es el esquema del legacy) |
| `database/migrations/` | Solo si hace falta algo nuevo, compatible con el legacy (sección 0). Nombre `AAAA_MM_DD_HHMMSS_<modulo>_<accion>.php` |
| `database/seeders/<Modulo>Seeder.php`, `database/factories/` | El módulo |
| `tests/Feature/<Modulo>/`, `tests/Unit/<Modulo>/` | El módulo |
| `Doc/diseno/<grupo>.md` | El módulo |
| `Doc/contratos/`, `CLAUDE.md`, `Doc/planificacion/`, `Doc/MIGRACION-LARAVEL13.md` | S0 |

## 3. Módulos y sesiones

| Sesión | Módulos (`<modulo>`) | Análisis | Modelos de los que es dueña |
|---|---|---|---|
| S1 Núcleo | `nucleo`, `base` (基本情報管理), layout y estáticos del legacy | `00-nucleo-y-base.md` | `Admin`, `Shop`, `Terminal`, `Staff` (login y permisos), `BaseModel`, `Concerns/*`, módulos activables, `hatuban`/numeración, configuración global (`admin_master`, `contents_master`) |
| S2 Clientes | `clientes` (顧客管理), `ventas` (販売管理), `reservas`, y por reparto (2026-11-27) 勤怠一覧/集計 (`category5/working`) sobre los modelos de S5, (予約管理: category9, `r/`, `reserve/`) | `01-clientes-y-ventas.md`, `05-…` (sección category9), `07-…` (secciones `r/` y `reserve/`) | `Customer*`, `CustomCategory`, `CustomField*`, `CustomValue`, `FieldSetting`, `Visit*`, productos y ventas, reservas |
| S3 Promoción | `promocion` (販売促進管理: mensajería y fidelización). Reparto de carga (2026-11-27): F6, F7 y M8 → S4; F4 (ポイント集計) y F5 (スタンプ) → S2; M5 (プッシュ) y M7 (QR/基本情報) → S4. Los modelos siguen siendo de S3: quien implementa un submódulo prestado pide los cambios de modelo a S3 vía S0 | `03a-promocion-mensajeria.md`, `03b-promocion-fidelizacion.md` | `Coupon*`, `Message*`, `Point*`, `Stamp*`, `Rank*`, `Survey*`, `CustomerGroup*` |
| S4 Contenido | `mypage` (マイページ管理), y por reparto de carga (2026-11-27) dentro de `promocion`: アンケート/お客様アンケート (F6), 来店履歴 (F7) y DM発行 (M8) con los modelos `App\Models\Promotions\Anketo*`, `web` (ホームページ管理), `terminales` (端末管理: beacon, felica, card_signage, digital_signage de category7), `senalizacion` (`signage/`, `digitalsignage/`) | `04-web-y-mypage.md`, `05-…` (sección category7), `08-…` (secciones signage y digitalsignage) | Contenido de mypage, páginas, catálogos, displays y programas de señalización, beacons, felica |
| S5 Operaciones | `operaciones` (業務支援管理: staff, 勤怠, turnos), `integraciones` (API tienda móvil, `mpa_*`, `appview/`, `tool/api`, CTI, `exp_cmd/`, `version/`) | `05-…` (sección category5), `07-pos-api-y-externos.md` | Asistencia, turnos, horarios; contratos externos (rutas en `routes/publico/integraciones.php`) |

**Fuera de alcance por ahora (Antony, 2026-11-26):** POS (`system/category11` completo, incluido `category11/yoyaku`; terminales `CRMPOS-<id>`/`pos_session.php`; conexión a los servidores POS de cada tienda: donde el legacy llama al POS, dejar una interfaz `PosGateway` sin implementación y anotarlo), SNS (`system/category12`) y touchcation completo (`touchcation/` y su gestión `system/category7/kiosk/`, tablas `tb_nextouch_*`): confirmado que no se usan.

Un modelo que necesitan varios módulos (por ejemplo `Customer`) lo **lee** cualquiera, pero solo su dueño lo **cambia**.

## 4. Código

- Controladores delgados; la lógica en `app/Services/<Modulo>/` o `app/Actions/<Modulo>/`. Validación en Form Requests.
- Textos de pantalla en japonés directo en el Blade (copiados del legacy) o en `lang/ja`. Nada de texto japonés suelto en los controladores.
- Configuración: donde la guarda el legacy (`admin_master`, `contents_master` por `category`/`field`, columnas de `tb_shop`…), leída y escrita con modelos sobre esas tablas. Sin tablas `<algo>_settings` nuevas.
- Códigos: los `cd` del legacy, numerados con `hatuban` (servicio común de S1). Los contratos externos siguen usando los mismos `cd`: no hay mapeo ni importador.
- Modelos de tablas legacy compartidas: un modelo por tabla, del dueño de la sección 3. Si dos módulos necesitan la misma `tb_*`, la lee cualquiera, pero solo su dueño cambia el modelo, igual que antes.
- POS (fuera de alcance): cada módulo que lo necesite declara **su** interfaz en `app/Services/<Modulo>/PosGateway.php`, con los métodos que usa, y la enlaza a una implementación nula en su `<Modulo>ServiceProvider`. No hay una interfaz común: así ningún archivo es compartido.
- **Texto de formularios como el legacy:** cada alta o edición usa **la misma función que su `*_register.php` del legacy**, para que la BD compartida (que leen la app, las API y los reproductores) quede igual:
  - `get_form()` (43 archivos: trim, `"`/`'` → `’`, `\` → `￥`, texto plano) → `App\Support\LegacyText::form()`; se imprime con `{{ }}`.
  - `get_form2()` (34 archivos: trim + `htmlspecialchars`, guarda entidades) → `App\Support\LegacyText::input()`; se imprime con `{!! !!}`. Es seguro solo porque toda escritura de esas columnas pasa por `input()`.
  - En las búsquedas basta con recortar. Las validaciones de 確認 usan `App\Support\LegacyCheck` de S1 (port de `inc/error_check.php`, mismas reglas y mensajes).
- CSV de descarga: Shift_JIS (`SJIS-win`) como el legacy, porque los abren en Excel en Japón. Un helper común lo publica S1; mientras tanto, cada módulo usa uno propio con la misma firma.
- Banderas del legacy (`hyouji_flg`, `disp_flg`, `*_flg` en texto) tal cual: mismos valores que el legacy, con constantes o enums PHP para nombrarlos.
- Borrado lógico con `disp_flg = 9`, como el legacy (sección 0). Fechas con Carbon; **nunca** reproducir el `mktime()` que daba 1970.
- Correo: Mailables (`QUEUE_CONNECTION=sync`: las tablas de Laravel no se usan; los envíos masivos van en comandos del Scheduler). Envíos programados: Scheduler (`routes/console.php`, dueño S1; cada módulo registra sus tareas en un `ServiceProvider` propio en `app/Providers/<Modulo>ServiceProvider.php`).
- CSV: `StreamedResponse` (reemplaza Flash). PDF: el paquete que defina S1.
- Autorización: Policies/Gates según el nivel de permiso que defina S1 (equivalente a `cKengen` / `ACCESS_LEVEL_*`).
- **Contrato del layout** (S1 lo implementa; los módulos lo usan desde ya): `@extends('layouts.legacy')` con las secciones `title` (el `<title>` del legacy), `css` (los `<link>` propios de la pantalla), `js` (los `<script>` propios) y `content` (lo que el legacy pone dentro del área principal, después de `left_navi`). El menú lateral se elige con `@section('menu', '<modulo>')`. Las pantallas sin menú (popups, `yoyaku_navi`) usan `@extends('layouts.legacy-popup')` con las mismas secciones, sin `menu`. Los estáticos se referencian con `asset('legacy/...')` o con la ruta que fije S1 en NUCLEO.md.
- Cada pantalla nueva lleva al menos una prueba Pest de "carga con sesión" y una del flujo principal (alta/edición).
- **Docker y caché** (Antony, 2026-11-27): artisan, seeders y pruebas siempre con `bash scripts/en-docker.sh` (corre como apache, uid 1000) o `docker exec -u apache`, nunca como root, porque deja storage sin permiso de escritura para PHP-FPM. Nunca `config:cache` ni `optimize`: con la config en caché, las pruebas ignoran la BD de testing y borran la de desarrollo. `route:cache` solo lo ejecuta S0 tras integrar. Los contenedores sueltos que se crean con `docker run` desde la imagen `crmsystem2-app` (vistas previas como `s5-ui`) heredan sus etiquetas de compose (proyecto `crmsystem2`, servicio `app`), y entonces compose los para y arranca junto con el stack. Hay que sobrescribirlas: `--label com.docker.compose.project=<nombre> --label com.docker.compose.service=<nombre>` (S5, 2026-12-01). Nunca parar el stack `crmsystem2`: lo usan :8081, :8090 y todas las sesiones.
- **Testeo con datos** (Antony, 2026-11-27): incluye siempre las subidas de archivos (imágenes, CSV, PDF) y revisa `storage/logs/laravel.log` después de cada pantalla.
- **Llamadas a g-api** (b.g-api.net / b-develop.g-api.net) (S0, 2026-11-27): siempre a través de `App\Support\GApi` (S1, NUCLEO.md §9). `CRM_GAPI_ENABLED` vale true por defecto solo en producción; apagado, no sale nada y la llamada queda en el log. En desarrollo nunca se llama a la API de la app.
- **Datos de demostración** (S0, 2026-11-27): `database/seeders/DemoSeeder.php` (de S0) llama en orden a `database/seeders/Demo/<Modulo>DemoSeeder.php` (cada módulo el suyo: `Nucleo`, `Clientes`, `Promocion`, `Contenido`, `Operaciones`). Se carga con `bash scripts/en-docker.sh php artisan db:seed --class=DemoSeeder` sobre una BD con `migrate` + `bd-legacy.sh`. Reglas:
  - Escribe en las `tb_*` con los modelos del módulo (o `DB::table` si no hay modelo), con códigos de `Hatuban` y los formatos del legacy (fechas epoch, banderas, `disp_flg`), para que las pantallas los muestren igual que datos reales.
  - Textos realistas en japonés: `\Faker\Factory::create('ja_JP')` con semilla fija (resultado reproducible). Nada de correos o teléfonos reales: correos `@example.com`, teléfonos `090-0000-xxxx`; ningún push ni correo se envía al sembrar.
  - Idempotente: si ya sembró (p. ej. existe un registro marcador suyo), no duplica. Nunca vacía tablas ni toca datos que no creó.
  - No depende del orden de desarrollo: usa las tiendas y el staff que haya (`tb_shop`, `tb_staff` activos); el de núcleo añade más, pero los demás funcionan también con la única tienda del backup.
  - Fechas alrededor de hoy (últimos 12 meses y próximas 2 semanas), para que 集計, listas y 予約表 salgan llenos.
  - Una prueba Pest en `tests/Feature/<Modulo>/DemoSeederTest.php`: siembra, comprueba conteos y que una segunda ejecución no duplica.
  - `DatabaseSeeder` llama a `DemoSeeder`: `php artisan db:seed` carga todo.
  - Casos de prueba además de los típicos (Antony, 2026-11-27): varias tiendas; estados distintos (activo, baja `disp_flg='9'`, pendiente, enviado, usado, caducado); casos límite (fechas de fin de mes, de año y del 29/02, japonés largo hasta el máximo del campo, kana de ancho medio, campos opcionales vacíos, importes 0 y grandes) y bastantes filas para que haya paginación.

## 5. Paridad

- Por cada vista del análisis, una fila en `Doc/diseno/<grupo>.md` con su ruta Laravel y estado (`pendiente`, `hecho`, `descartado: motivo`).
- Una vista se da por hecha cuando: la pantalla existe, hace lo mismo que el legacy (mismos campos, filtros, botones, validaciones) y sus pruebas pasan.
- Lo que el legacy hacía mal y se corrige se anota en "Decisiones" del archivo de estado.
