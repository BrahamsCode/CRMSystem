# S0 — Coordinador y orquestador

**Modelo:** Opus 5.5, esfuerzo alto · **Carpeta:** `CRMSystem/` · **Rama:** `laravel13` (integración)
**Escribe en:** `Doc/contratos/`, `Doc/planificacion/`, `Doc/MIGRACION-LARAVEL13.md`, `CLAUDE.md`, este archivo. **No escribe código de módulos:** delega.

## Próximo paso

1. **Fase de UI moderna CERRADA (2026-12-01, noche)** (`Doc/planificacion/fase-ui-moderna.md`):
   - Paso 1 integrado y subido en `laravel13`, con la suite completa en verde (suite final: 1254 pasan, 5 omitidas, 0 fallos).
   - Regresión en el navegador de S3 (`Doc/qa/regresion-ui-moderna.md`): sus 3 fallos están arreglados.
     - Doble escape del nombre de tienda y de staff: S5 lo arregló en el origen de la barra superior y S2 con `LegacyPlain::text()` en 66 vistas.
     - Scroll horizontal a 390 px: S5.
     - Botón de :8090: S0.
   - **Paso 2 aplazado por Antony.** Se quedan las dos UI y el interruptor `CRM_UI`, y no se borra el CSS legacy hasta que Antony decida. `Doc/qa/paso2-limpieza.md` queda como inventario.
   - **Copia sin historia en GitLab** (Antony, 2026-12-01): `crm2-laravel13`, carpeta hermana de `CRMSystem`, en `https://peru-gitlab.neo-develop.net/neotech/refactoring/crm2-laravel13`. `main` es `laravel13` y la rama `l13/ui-legacy` es la UI anterior.
     - Por pedido expreso de Antony **incluye las claves**: `public_html/.env`, `Doc/legacy-crm2/env-legacy.example` y `storage/app/keys/*.pem`. En `CRMSystem` y GitHub siguen fuera de git.
     - El desarrollo sigue en `CRMSystem` (GitHub). Para actualizar la copia de GitLab se repite el mismo proceso.
   - Pendientes sin urgencia:
     - barrido de otros textos `get_form2` con el mismo patrón de doble escape, como los nombres de socios (lo ofreció S2);
     - selectores de tienda en contenedores flex con nombres de 255 caracteres (aviso de S5).
   - Después de cada merge con CSS o JS: `bash scripts/en-docker.sh npm run build` en `CRMSystem/` (si `node_modules` es de root, `chown -R 1000:1000` con un `docker run` puntual).
   - **`CRMSystem/` siempre en `laravel13`.** La UI anterior ya no se muestra cambiando de rama ahí: tiene su propio worktree y puerto (abajo).
2. **Las dos UI a la vez (Antony, 2026-12-01):** moderna en `http://localhost:8081` (`laravel13`) y anterior en `http://127.0.0.1:8090` (rama congelada `l13/ui-legacy`, worktree `../CRMSystem-ui-legacy`, contenedor `crm-ui-legacy`). Interruptor desde el HTML: botón **旧デザイン** en la barra superior moderna (S1; sale solo si `CRM_UI_ALTERNA_URL` tiene valor en el `.env`) y **⇄ 新デザイン** en :8090 (lo inyecta el contenedor con `scripts/ui-legacy-boton.php`). Misma BD `crmsystem2`, mismas rutas y campos: solo cambia el diseño. La levanta `scripts/ui-legacy.ps1`, que llama `INICIAR-CRM.bat` (paso 4b) y también `VER-UI.bat`; este abre `scripts/cambiar-ui.html`, con el marcador «⇄ 新旧デザイン» que cambia de diseño en la misma pantalla. `127.0.0.1` y no `localhost` para que las cookies de sesión no se pisen. En local, master no entra con «master» (conserva la clave del backup); para probar: `tencho_umeda` / `NucleoDemoSeeder::DEMO_PASSWORD`. Nunca commit ni merge en `CRMSystem-ui-legacy`.
3. **Barra Bookmark (ショートカット) en :8081 y no en el dev:** no es un cambio de código. El legacy (`system/inc/header.php`, del primer commit) la dibuja solo si `tb_bookmark` tiene filas con `bookmark_flg = '1'`. En el dev y en `crm2019.backup` no hay ninguna (comprobado en solo lectura). En local, `NucleoAleatorioSeeder::bookmarks()` (S1, 85e0bb6) marcó al azar 20 de 63. Antony ya sabe cómo crear atajos (基本情報管理 → ショートカット管理). Pendiente de Antony: si se vacían en local y se quita el sorteo del seeder.
4. VIVACRM apagado por Antony el 2026-12-01 (`docker compose -p vivacrm stop`; se vuelve con `start`). Siguen esperando a Antony: スマトピ, la tabla 5.1 de `FUNCIONALIDADES-LEGACY.md` (10 (f)), el grupo desactivado (#3) y el `git stash drop` de los 5 archivos de Pint de `CRMSystem-promocion` (`stash@{0}`). Despliegue aplazado.
5. `crmsystem2` (:8081 y :8090) sigue con los datos aleatorios (`CRM_SEED=20261130`).

## Protocolo de orquestación

**Al arrancar:**
1. Leer [ORCHESTRATION.md](../planificacion/ORCHESTRATION.md), secciones 4 y 7, y [CONVENCIONES.md](../contratos/CONVENCIONES.md).
2. Leer el archivo de estado de cada sesión en su worktree: `../CRMSystem-nucleo/Doc/coordinacion/S1-nucleo.md`, `../CRMSystem-clientes/Doc/coordinacion/S2-clientes.md`, `../CRMSystem-promocion/Doc/coordinacion/S3-promocion.md`, `../CRMSystem-contenido/Doc/coordinacion/S4-contenido.md`, `../CRMSystem-operaciones/Doc/coordinacion/S5-operaciones.md`.
3. `ListAgents`. Nombres: **"S1 Nucleo"**, **"S2 Clientes"**, **"S3 Promocion"**, **"S4 Contenido"**, **"S5 Operaciones"**. Si alguna no aparece, anotarlo y volver a mirar en el siguiente ciclo, sin esperar en bucle.
4. A cada sesión abierta: `SendMessage` con `notify_when_idle: true` confirmando su tarea actual.
5. Terminar el turno. **No consultar en bucle**: los avisos llegan solos.

**Cada vez que llega un aviso o mensaje:**
1. Leer **solo** el archivo de estado de esa sesión.
2. Decidir según la tabla y actuar en el mismo turno.
3. Al asignar: `SendMessage` con `notify_when_idle: true`, con **tarea**, **criterio de terminado** y **archivos a leer**.
4. Si se terminó un entregable: actualizar "Estado" en `Doc/MIGRACION-LARAVEL13.md`.
5. Anotar la decisión en "Decisiones" (una línea) y terminar el turno.

| Situación de la sesión | Qué hace S0 |
|---|---|
| Terminó su "Próximo paso" | Asignar lo siguiente del plan (ORCHESTRATION.md, sección 4) o de su diseño, que no dependa de algo pendiente |
| Entregó su diseño | Revisar: cada vista del análisis tiene fila; tablas según `ESTANDARES_BD.md`; nada fuera de su propiedad. Aprobar o devolver |
| Pide algo ajeno (paquete, modelo de otro, componente) | Si es razonable, reenviarlo al dueño (S1 para núcleo) con prioridad; si cambia convenciones, editar `CONVENCIONES.md`, commit y avisar a todos |
| Bloqueada por otra sesión | Darle otra tarea de su diseño o que use un stub/factory propio |
| Falló dos veces la misma tarea | Escalar a Antony con el resumen |
| Subió su rama con un entregable | Integrar (ver abajo) |
| Pide algo que solo Antony tiene | Escalar con "ANTONY:" y asignarle otra tarea mientras tanto |

**Integración: la hace S0** (Antony dio todos los permisos el 2026-11-26).
- Cada trabajador hace commit y `git push origin l13/<grupo>` de su rama al terminar un entregable con pruebas en verde, y te avisa.
- **Al recibir el aviso:** en ese worktree, `bash scripts/en-docker.sh php artisan test` (si fallan, devolver la tarea: no se integra); revisar que no entren `.env`, claves, `vendor/`, `node_modules/` ni `.claude/`; después, en `CRMSystem/`: `git merge l13/<grupo>` y `git push origin laravel13`.
- **Actualizar a los demás:** `git -C ../CRMSystem-<otro> merge laravel13` (los trabajadores tienen el merge bloqueado) y avisarles si el cambio les afecta.
- **Conflictos:** resolver solo los triviales (docs, estados); en código, devolverlos a la sesión dueña.
- **Migraciones:** después de cada merge, `bash scripts/en-docker.sh php artisan migrate` en `CRMSystem/` para que la web (`http://localhost:8081`) quede al día.
- **Caché de rutas** (Antony, 2026-11-27): después de cada merge en `CRMSystem/`, `docker exec -u apache crmsystem2-app-1 php artisan route:cache`. Si una ruta nueva da 404, repetirlo. Las pruebas en `CRMSystem/` se pasan **sin** caché (2026-11-27, noche): `route:clear` → `artisan test` → `route:cache`. Comparten `bootstrap/cache/routes-v7.php`: con la caché vieja las rutas nuevas dan 404 (QaSubidasTest de S3), y con cualquier caché fallan las pruebas que añaden rutas en tiempo de ejecución (ReservationFlowTest). Entorno de :8081: `APP_URL=http://localhost:8081` y `public/storage` enlazado con `storage:link` como apache. **Nunca** `config:cache` ni `optimize`: con la config en caché, las pruebas ignoran la BD de testing y borran `crmsystem2`. **Nunca** `docker exec` como root para artisan, seeders o pruebas: usar `en-docker.sh` (corre como apache, uid 1000) o `docker exec -u apache`.
- **Nunca** `push --force`, ni push a `main` o `brahamscode/*`.

**Nunca:** escribir código en módulos; editar estados de otras sesiones (se pide por mensaje).

## Lee solo

- `CLAUDE.md` (se carga solo), `Doc/planificacion/ORCHESTRATION.md` secciones 4 y 7, `Doc/contratos/CONVENCIONES.md`
- Los archivos de estado de S1–S5 y, al revisar, el `Doc/diseno/<grupo>.md` correspondiente
- `Doc/analisis-legacy/README.md` (resumen y puntos)

## Decisiones

- 2026-11-26 (Antony): **misma BD y misma UI que el legacy** (`CONVENCIONES.md` §0). Esquema Laravel = `database/schema/pgsql-schema.sql` desde `crm2019.backup`; lo construido sobre tablas nuevas se borró (clientes, promociones, layout Tailwind, `Admin`). Los diseños ya escritos o aprobados (S4) deben rehacer su parte de esquema y UI. Cada worktree: `git merge laravel13`, después `bash scripts/en-docker.sh php artisan migrate:fresh` y `bash scripts/bd-legacy.sh crmsystem2_<grupo>`.

- 2026-11-26: orquestación creada (S0 + 5 trabajadores, ver ORCHESTRATION.md §7). Rama de integración `laravel13`. Todos los permisos: los trabajadores hacen commit y push de su rama, S0 integra. Fuera (confirmado que no se usan): POS (`category11`), SNS (`category12`) y touchcation con `category7/kiosk/`; `digitalsignage` se mantiene (reproductor Flash → HTML5). Análisis vista por vista en `Doc/analisis-legacy/`. `hp/` fuera de alcance (Antony).
- 2026-11-26: arranque de S0. Fase 1 confirmada a S1 (en su cola, el grupo de rutas del quiosco pasa a ser solo para integraciones y señalización) y diseño confirmado a S2–S5, con aviso del recorte de touchcation (filas `descartado: touchcation fuera de alcance`). A S6 se le pidió detenerse sin hacer commit; la rama `l13/quiosco` y el worktree `CRMSystem-quiosco` quedan sin uso (no se borran sin Antony).
- 2026-11-26: S6 se detuvo y cerró la sesión: worktree limpio, sin commits ni push.
- 2026-11-26: diseño de S4 aprobado con cambios menores (`hyouji_flg` → `status`; revisar `felica_cards.name`; rutas de dispositivos en `routes/publico/senalizacion.php`). CONVENCIONES: nuevo `routes/publico/<modulo>.php` (fuera del grupo `admin`, sin CSRF ni prefijo; también para S5), redirección `/hp/uploads/*` a cargo de S1 y configuración por módulo en tablas `<algo>_settings`. Pedidos de S4 reenviados a S1, S2, S3 y S5; GoTel/PDF y ビーコン escalados a Antony.
- 2026-11-26: diseños de S3 (≈71,5 pts, sin partir la sesión por ahora) y S5 (75 pts) aprobados con cambios menores. CONVENCIONES: códigos legacy en este orden: `id = cd` (1:1 y en contrato) → `legacy_cd` (tablas fundidas y en contrato) → `legacy_id_map` de S1; CSV en SJIS-win. `category3/reservation` → S2. `CustomerDevice` sigue siendo de S2 (regla `Customer*`); S3 lo lee. Cupones migrados sin importe: `type`/`value` nulos = cupón solo de texto, como el legacy (sin preguntar a Antony). A Antony: push (g-api frente a FCM), uso de 新着情報/DM/スマトピ y uso de 勤怠 sin touchcation.
- 2026-11-26: diseño de S2 aprobado (76 pts). Rutas `admin.clientes.*`. CONVENCIONES: `PosGateway` propio de cada módulo en `app/Services/<Modulo>/` (sin interfaz común). La pantalla 顧客グループ設定 es de S2 y usa el modelo `CustomerGroup` de S3 sin cambiarlo. Decidido sin Antony: las ventas viejas (`tb_customer_sub` -1/-2) se importan a `sales`/`expenses`; los campos dudosos (`customer_level`, `school*`, `mail_comment`, `biyou`) se migran como datos, aunque solo tengan pantalla si el legacy la tenía; sin límite de 60 días en los informes (como el legacy).
- 2026-11-26: las pruebas de pantallas fallaban en los worktrees, con 30–70 s por prueba, porque faltaba `public/build/` (Vite, fuera de git). `scripts/en-docker.sh` ahora lo copia del principal si falta, y ya se copió a los 5 worktrees. La línea base de S1 se repite.
- 2026-11-26: cambio de base de Antony (bf3ab66). S2–S5 se detuvieron y guardaron en stash su capa de datos sobre tablas nuevas, que es recuperable. La capa de datos de S4 (23f14c9) no se integra. En CONVENCIONES §4 se quitan las reglas que dependían del esquema nuevo (`<algo>_settings`, `id = cd`/`legacy_cd`/`legacy_id_map`, `hyouji_flg` → `status`). Se quedan: `routes/publico`, `PosGateway` por módulo, CSV SJIS-win y propiedad de modelos. Los diseños aprobados conservan la paridad, las rutas y los servicios; cada sesión rehace las secciones de esquema y UI.
- 2026-11-27: Fase 1 de S1 integrada: Laravel 13.44.1 sobre PHP 8.5.13, pruebas en verde, build OK, web 200 en `CRMSystem/`. Diseños v2 sobre la BD y la UI del legacy aprobados e integrados: S2 (84 pts), S3 (≈83), S4 (sin cambio de orden) y S5 (63, de los que 22 esperan 勤怠). También se integraron `SignageFeedBuilder` sobre `tb_*` (S4) y `LegacyJson` (S5).
- 2026-11-27: CONVENCIONES:
  - Los estáticos de cada categoría o carpeta pública los copia el módulo dueño; S1 solo copia lo común.
  - Los modelos de cada módulo van en `app/Models/<Modulo>/`; los traits comunes son de S1.
  - La BD `admin` de `signage/` usa una conexión aparte `signage`, y falta un volcado (pedido a Antony).
  - `login_pass` y lo sensible se quedan como en el legacy.
  - `tb_mobile_navi` → S4.
  - `numbered_ticket` (クイック予約, solo touchcation, no está en el backup) → descartado.
- 2026-11-27: CONVENCIONES: `routes/legacy/<modulo>.php`, URL literales `/system/category<N>/…` para los AJAX y formularios de los JS del legacy. S1 las carga sin prefijo, con el guard del personal; el layout pone `X-CSRF-TOKEN` en jQuery. Estáticos de S2 integrados (8e15561).
- 2026-11-27: integrados la base legacy de S1 (3666439: `LegacyModel`, traits, `Hatuban`, `Shop`/`Staff`/`Terminal`/`AdminMaster`/`ContentsMaster`, autorregistro de providers; 29 pruebas en verde) y los estáticos de S3 y S4 y la ruta del XML de S4. S2–S5 empiezan sus modelos. El parcial y el servicio de búsqueda de clientes de `system/inc` son de S2 (pedido de S3).
- 2026-11-27: integrados los modelos y las vistas de S4 (submódulos 1–5), el bloque 0.1 de S3 y D1 de S2. `laravel13` con 143 pruebas en verde. Los estáticos, fixtures y modelos de S5 vuelven a S5 por `public/admin/` (choca con el prefijo `/admin` de Laravel: el directorio da 403 en `/admin/`). Pedidos a S1: el scope de `disp_flg` debe incluir NULL (`COALESCE`), `app.timezone = Asia/Tokyo`, el Gate `kengen` con lista de códigos y paso libre a master, jQuery UI en el layout y `/hp/img/banner/`.
- 2026-11-27: integrados los estáticos, las fixtures de contrato (53 casos del legacy) y los modelos de S5, con el font-awesome ya en `public/legacy/admin/`. `laravel13` con 173 pruebas en verde.
- 2026-11-27: integrados el entregable B de S1 (login, logout y システム選択 contra `tb_staff`, ambos layouts, CSRF, `routes/legacy`, estáticos en `/system/...`, Gates, `Asia/Tokyo`, arreglo de `disp_flg` NULL, `php-jwt`, `session('shop_cd')`, `$siteName` y NUCLEO.md), M1 de S3, マイコレ y 電子看板 de S4, R1 de S2 y la API JWT de S5. `laravel13` con 289 pruebas en verde; la web responde 200 en `/system/login.php`.
- 2026-11-27:
  - CONVENCIONES: el texto de formulario se guarda con `LegacyText::input()` (`get_form2()`) y se imprime con `{!! !!}`, como el legacy (propuesta de S1).
  - S4: al borrar un display no se borran sus 素材, igual que el legacy (los deja huérfanos).
  - El port de `Point::setPoint` para la API de S5 es de S3 (`PointService`).
- 2026-11-27 (00:30): integrados en lote:
  - S1: `LegacyText`/`LegacyCheck`, 店舗情報管理 y 店舗グループ, más los comunes `AreaTree::checkUi`, `LegacyHtml` y `zip.php`.
  - S2: R2, la limpieza de los stubs y `CustomerSearchForm`.
  - S3: M2 completo y `exchangeSalesItem`.
  - S4: submódulos 1–5 completos y los menús de category6/7.
  - S5: スタッフグループ, 検索項目, インフォメーション y `point_use`.
  `laravel13` queda con 360 pruebas en verde. En los worktrees aparecen fallos sueltos (QueryException) en pruebas de otros módulos cuando varias sesiones corren pruebas a la vez o cuando `vendor/` está a medio instalar; al repetir pasan. Se integra con la corrida limpia en `CRMSystem/`.
- 2026-11-27 (00:35): integrados 基本情報確認・変更, el asistente de primer acceso y 権限管理 (S1), F1a マイクーポン (S3) y el reproductor `digitalsignage` HTML5 (S4). `laravel13` con 383 pruebas en verde. `MobileShopContractTest` falla solo en el worktree de S4 (entorno de ese worktree) y pasa en `CRMSystem/`. S1, S3 y S4 se detuvieron por límite de uso; sus pendientes están en su archivo de estado.
- 2026-11-27 (00:50): integrados S1 a4dab5f (master ya no salta `*.enabled`/`nucleo.*`, `system/img` completo, `label_from` en el menú) y S5 (API JWT completa, byte a byte con las 53 fixtures, y `MobileShopContractTest` autosuficiente). Causa del fallo en el worktree de S4: `vendor/` viejo, sin `php-jwt`. `en-docker.sh` reinstala ahora `vendor/` cuando cambia `composer.lock`. `laravel13` con 385 pruebas en verde.
- 2026-11-27 (01:10): integrados:
  - S1: `graph_pie`/`graph_bar` y ショートカット管理.
  - S3: F1 completo (issue/hakkou descartados: solo los enlazaba una versión vieja sin uso).
  - S4: ペーパーサイネージ e ICカード.
  - S5: スタッフ管理 completo.
  `laravel13` con 437 pruebas en verde. C1 de S2 (8f39ad3) NO se integra todavía: con él falla `F1CouponsTest`, porque la vista de S3 llama a `route('admin.clientes.show', ['kaiin_cd' => …])` y el parámetro de S2 es `{customer}`. Lo arregla S3.
  La búsqueda guardada de clientes queda en una sola clave de sesión, `customer_search.<uniqid>` (dueño S2), que S3 lee sin copiarla.
- 2026-11-27 (01:20): integrados el arreglo de S3 (541d12d: la ruta de la ficha y la búsqueda en `customer_search.*`), C1 de S2 (顧客一覧・検索, ficha con 14 pestañas, alta y edición), y de S5 `MobileShopClient` y `UrlTransferData::customer()`. `laravel13` con 496 pruebas en verde.
- 2026-11-27 (01:40): integrados:
  - S1: 機能設定 (las plantillas de caducidad de category0 se descartan: ninguna pantalla las abre), la conexión `signage` y `LegacyCsv`.
  - S2: C2 y R3, `VisitRecordService` (firma) y `ajax_changePaidMemberFlg`.
  - S5: `tool/api` 7/8 y CTI, más `mpa_*` (paso 9).
  `laravel13` con 566 pruebas en verde y sin modelos duplicados por tabla.
- Decisión: el reparto de rangos es de S2 (`clientes:asignar-rangos`, como `category1/rank` del legacy) y usa los modelos de rangos de S3. S3 no hace `promocion:customer-rank`.
- Para Japón: `getStaffList` (`tool/api`) devuelve `login_pass` y CTI no tiene autenticación (contrato intacto). `F1CouponsTest` («ranking de uso», 37 s) es lenta e intermitente bajo carga.
- 2026-11-27 (01:45): integrados S3 1031aa0 (rangos fuera; `F1CouponsTest` estable: empataba el ranking y ahora desempata por `cd`) y S1 権限項目管理 y CRM端末管理 (+ `slim_href`, que el análisis descartaba pero se necesita para el alta de terminales; 設定する guarda lo que dice la pantalla: el legacy no guardaba por un error de comillas). `laravel13` con 576 pruebas en verde.
- 2026-11-27 (02:00): integrados:
  - S1: category0 COMPLETO (システム管理, sin 初期化/エクスポート/upfile_fix y sin la bajada de HTTPS a HTTP de `redirectToSslPage`).
  - S5: 営業日, シフト区分, シフト日別/月別 y `setRaitenDetail`.
  `laravel13` con 587 pruebas en verde y 1 «todo» (el contrato de `setRaitenDetail`, que espera C3 de S2).
- Siguiente de S1 (paso 7 del plan, delegado por S0): revisión visual de punta a punta con Playwright, comparando la web local con la muestra de desarrollo (solo lectura), módulo por módulo.
- 2026-11-27 (02:00):
  - Integrados `signage/` de S4 (CMS, reproductor `view/` y esquema mínimo, a la espera del volcado), appview lote A de S5 (20 contratos) y utilidades (shukei ⏸: escribe en la BD externa de VIZAN). `laravel13` con 651 pruebas en verde.
  - `phpunit.xml` con `memory_limit` de 512M: la suite moría por memoria con 128M.
  - Reparto: el módulo `ventas` (販売管理 + `karute_menu`, V1–V3, ≈10 pts) pasa de S2 a S4, que se quedó libre (solo le quedan ビーコン y GoTel/PDF, que esperan a Antony). S2 sigue con lo más largo: C3–C7 y R4–R6.
- 2026-11-27 (02:20):
  - Integrados C3 y R4 de S2, que incluyen las ventas V1–V3 ya hechas; F2 y F3 de S3 (menú de promoción con el contrato §6) y appview lote B de S5 (45 contratos; `coupon_control act=use` da 500 en el legacy y aquí sí usa el cupón: anotado para Japón). `laravel13` con 709 pruebas en verde.
  - ERROR MÍO: pasé `ventas` a S4 sin comprobar que S2 ya lo había terminado. S4 lo rehízo (0cb4201): NO se integra y se queda la de S2 (ya integrada y sin el CSV que el legacy no tenía). `ventas` vuelve a S2 en CONVENCIONES. Antes de reasignar, comprobar el estado en el diseño.
  - Reparto: a S4 le paso, dentro de `promocion`, F6 (アンケート), F7 (来店履歴) y M8 (DM発行), con los modelos `Anketo*`. S3 sigue con el resto.
  - La QA visual de S1 (7d54d3a + 0f029ca) espera a que S2 quite sus rutas `system/category9` y `index.php`: las portadas son del núcleo (NUCLEO.md §3) y con las dos falla `CategoryTopTest`.
  - Felica `terminal_list` con la UI clásica, como la muestra (paridad).
- 2026-11-27 (02:50): integrados:
  - S1: QA visual (portadas del núcleo, diferencias en `Doc/qa/`) y permisos (category0 exige `nucleo.master`; diferencias en `Doc/qa/permisos-*.md`).
  - S2: quitadas sus rutas de category9, más C5, C6 y R5.
  - S3: QA de promoción (las rutas `legacy.legacy.*` daban 500 en `mail_past`).
  - S4: revert de su `ventas`.
  - S5: lote C1 de appview y el contrato de `setRaitenDetail`.
  `laravel13` con 781 pruebas: 780 en verde y 1 que falla solo en la suite completa (`SetRaitenDetailTest`: espera `cd` 900 y recibe 802, porque depende del estado del contador `hatuban` que dejan otras pruebas). Se integra igual, porque las ramas pasan por separado; lo arregla S5 fijando el contador en la prueba. `AppviewContractTest` también es inestable (S5).
- 2026-11-27 (03:30): integrados:
  - S1: `ui_version`, `Doc/qa/paridad.md` y el helper de `hatuban`.
  - S2: C7, R6 y R7 (S2 sin filas pendientes).
  - S3: 3e5f081 (`point_config` de tablet y `CustomerPushService`).
  - S4: permisos de mypage, F6, F7 y M8.
  - S5: arreglo de las pruebas con empates en ORDER BY, y appview terminado.
  `laravel13` con 862 pruebas en verde. El M3 de S3 (c6b03e5) NO se integra: rompe `AnketoMailTest` de S4 (el flujo de `MailController` cambió). Lo arreglan S3 y S4 juntos.
- Reparto final de S3 (el grupo con más pendiente): F4 y F5 → S2; M5 y M7 → S4. S3 se queda con M4, F1b y M6. M10 (apoyo al importador) se descarta: ya no hay importador. M9 y F8 esperan a Antony.
- Para Japón (appview, S5): el legacy fallaba con `touroku_bonus > 0`, el push de bienvenida no llegaba y `pushMessage.php` no existía; aquí funcionan. Además se escapan con `h()` (XSS del legacy).
- 2026-11-27 (05:30): integrados `LegacyPdf` de S1 (mPDF 8.3.1, el mismo del legacy, con fuente japonesa), `AppviewReservationTest` de S5 y la QA parcial de category5 (sin diferencias propias), y las filas de paridad cuadradas de S2. `laravel13` con 868 pruebas en verde.
- La sesión del socio de `r/`/`reserve/` sale del token md5(cd:touroku_date) con el que la app los abre (ya en R7). La otra vía, el login de `hp/user`, está fuera de alcance: se lo pregunto a Antony.
- Las 5 sesiones se detuvieron hacia las 04:05 por límite de uso; se les pide que retomen.
- 2026-11-27 (06:30): integrados:
  - S2: F4 y F5.
  - S3: arreglo de M3, M3, la columna Estado de `promocion.md` (107/35/41), M4, F1b y M6. S3 termina su orden; solo quedan M9 y F8, que esperan a Antony.
  - S4: M5 y M7 (`QrImage` común y DM con `LegacyPdf`).
  - S5: QA de category5 terminada.
  - S1: comprobación del PDF japonés (`髙` necesita IPAex) y segunda pasada de QA.
  Los conflictos aditivos de rutas en `routes/*/promocion.php` (S2, S3 y S4) se resolvieron conservando los dos lados. En `promocion.md` se queda la versión de S3; S2 y S4 vuelven a marcar sus filas. `laravel13` con 931 pruebas en verde.
- Entorno de :8081: el contenedor `app` usa su propio volumen `vendor` (seguía en Laravel 12). Se actualizó con `docker exec crmsystem2-app-1 composer install` y se cargó el esquema `signage` en `crmsystem2`. `bd-legacy.sh` crea ahora también el esquema `signage`, aunque la BD ya tenga datos.
- 2026-11-27 (06:45): integrados:
  - S1: `paridad.md`, con 624 filas: 403 hechas, 79 pendientes y 137 descartadas (83 %). S1 y S2 sin pendientes. Más IPAex documentado y `ajax_picupload`/`system/uploads` en el núcleo.
  - S2: filas F4/F5 y la QA de reservas.
  - S3: `StampService` por `tb_shop_cd` y los enlaces de push.
  - S4: filas y `AnketoMailController` simplificado.
  - S5: `Doc/qa/para-japon.md`.
  `laravel13` con 940 pruebas en verde. Lo pendiente es casi todo lo bloqueado por Antony: 勤怠 (26), reproductores de signage (17, sin volcado), M9/F8 y GoTel/ビーコン.
- 2026-11-27 (07:30): regresión de punta a punta (S1, `Doc/qa/regresion.md`): 132 pantallas con master y 129 con `qa_partial`, sin errores 500, páginas en blanco ni errores en el log. Corregido:
  - Núcleo: ホームページ管理 y データベース管理.
  - S2: el error de JS de `@json` con coma, y ポイント管理 de category1 (C8), que estaba mal marcada como de S3.
  - S3: las URL de follow/auto push redirigen, y スマトピ queda oculto hasta que decida Antony.
  `laravel13` con 948 pruebas en verde. Solo quedan pendientes las decisiones de Antony (`Doc/qa/para-japon.md` §3).
- 2026-11-27 (08:15), respuestas de Antony. Las marcadas como **provisional** valen hasta que conteste Japón:
  1. **Provisional.** BD `admin` de `signage/`: se sigue con `signage-admin.sql` y se reemplaza cuando llegue el volcado real.
  2. **Provisional.** GoTel (`signage/mail`) y `signage/pdf`: en pausa, porque dependen de esa BD. Se dejan preparadas las rutas con la URL legacy, sin bloquear nada. Lo hace S4, sobre el esquema mínimo.
  3. **Provisional.** ビーコン: en pausa. Que no responda en desarrollo no prueba que esté muerto en producción. Se dejan el modelo y la conexión `beacon` sin pantallas: la conexión la hace S1 y los modelos S4.
  4. **Provisional.** Push: se mantiene el GET a `b.g-api.net` como el legacy (ya hecho por S3); FCM se decide después.
  5. 新着情報 (M9) se migra por paridad (S3). DM発行 ya está. スマトピ (F8) sigue oculto.
  6. 勤怠: se migra la gestión, local y sin dependencias externas. Por reparto: `category5/kintai` → S5 y `category5/working` → S2, sobre los modelos de S5 (`KintaiHiduke`, `KintaiRecord`, `WorkTime`). El fichaje desde el quiosco queda fuera, con touchcation.
  7. Login de `hp/user`: fuera (`hp/` completo). La reserva web entra con el token desde la app. El enlace de `mpa_getTopBanner` a `hp/user/control.php` queda como deuda (S5 lo anota en `para-japon.md`).
  Antony pide a Japón: el volcado de la BD `admin`, si `b.g-api.net` sigue activo en producción y qué módulos usan los clientes reales.
- 2026-11-27 (09:30): integradas las tareas que salieron de las respuestas de Antony:
  - S3: 新着情報 (M9). No lo lee ningún reproductor.
  - S1: conexión `beacon` perezosa, con timeout de 5 s.
  - S4: GoTel y `signage/pdf` PROVISIONALES en sus URL legacy (el correo solo se envía si `SIGNAGE_CONTACT_NOTIFY` tiene destinatario: el legacy no enviaba), y modelos de ビーコン sin pantallas.
  - S2: 勤怠一覧/集計.
  - S5: 勤怠管理 y `para-japon.md` §3/§5.
  Conflicto aditivo en `config/menu/operaciones.php` resuelto (勤怠一覧 de S2 primero y después lo de S5). `laravel13` con 989 pruebas en verde.
- Nuevo para Antony y Japón (de S2): qué deben mostrar 普通残業/休日残業/休日出勤 en 集計 (el legacy nunca los calculó; hoy salen los mismos valores) y si 休出勤合計 del 帳票 sigue siendo 外出×休憩. 帳票 queda apagado por defecto (`CRM_WORKING_REPORT`).
- 2026-11-27 (10:00), CIERRE de esta fase:
  - Paridad (S1, sobre 1c56ac2): 97 %. Después del ajuste de S5 (tarjetas FeliCa descartadas, por ser solo para fichar desde touchcation; portada y paginador hechos) quedan 7 pendientes: スマトピ 2 (oculta), ビーコン 4 (provisional, Japón) y `shukei` 1 (BD externa de VIZAN).
  - Regresión 2 sobre :8081: 134/131 pantallas, 0 errores 500, 0 páginas en blanco y 0 errores de JS, con el log limpio. Solo dan 404 las 3 URL pendientes de decisión.
  - `laravel13` con 989 pruebas en verde. Todo está integrado y las 5 sesiones quedan libres.
- 2026-11-27: siguiente tarea de S1 (Antony: el login primero): modelo base y traits comunes, luego el login contra el personal del legacy, el layout idéntico y los estáticos comunes.
- 2026-11-27: Antony pide **datos de demostración** porque la BD sale vacía (0 clientes, visitas, reservas, cupones y envíos). Repartido así:
  - `DemoSeeder` (S0, en 63302f5) llama en orden a `database/seeders/Demo/<Modulo>DemoSeeder.php`: S1 Nucleo → S2 Clientes → S3 Promocion → S4 Contenido → S5 Operaciones.
  - Reglas en CONVENCIONES §4: ja_JP con semilla fija, idempotente y que no dependa del orden de desarrollo.
  - Integración: hago merge de cada rama cuando esté en verde y luego `db:seed --class=DemoSeeder` sobre `crmsystem2` (:8081). La comprobación final es revisar a ojo con master que las listas tengan datos.
- 2026-11-27: datos de demo integrados (S1 93e45f9, S2 8e5bba9, S3 da74db7, S4 55bad98, S5 b1fb055) y cargados en `crmsystem2` (:8081):
  - Volumen: 4 tiendas, 13 staff (clave demo1234), 300 clientes, 1537 visitas, 104 reservas, 8 cupones, 21 envíos y 勤怠.
  - Arreglo de S3: los cd en formato legacy (point_shikkou_alert, por ejemplo) usan `legacyCd` y no pasan por hatuban.
  - Pendiente de Antony: si activa el modo ext-shop para la demo (una fila de contents_master; lo detalla NUCLEO.md §13).
  - `artisan test --parallel` da 8 fallos de signage: las BD paralelas no tienen ese esquema. La referencia es la suite en serie.
- 2026-11-27 (tarde), tercera pasada (orden de Antony: datos con casos límite y testeo real en :8081):
  - Las 5 fases A están integradas y crmsystem2 recargada (migrate:fresh + bd-legacy + db:seed).
  - Riesgo encontrado: :8081 llamaba a b.g-api.net de producción (admin_master.push_api_host=1 del backup). Hubo 2 llamadas setStoreTel con domain=localhost, de S1. Solución: interruptor común `GApi` (S1, dc7f712) y regla en CONVENCIONES §4. S3, S4 y S5 deben adaptar sus servicios. El seeder pone push_api_host=0 y system_mail @example.com.
  - .env local (no versionado): correo a Mailpit, CRM_GAPI_ENABLED=false y claves de prueba de tool/api y JWT (RSA en storage/app/keys). php-fpm corre como `apache`: storage es de apache.
  - Suite completa: solo la paso yo, en serie, porque las sesiones en paralelo agotaban la memoria. Pruebas inestables: Contenido\DemoSeederTest (S4), SimpleReservationTest y WorkingDayTest (en vigilancia).
- 2026-11-27 (16:00), tercera pasada casi cerrada (laravel13 cffd6f3). Fallos corregidos con prueba: S1 4, S2 6, S3 7, S4 5, S5 4. Interruptores para salir a internet: GApi (S1; S3, S4 y S5 ya lo usan) y MOBILESHOP_EXTLINK_ENABLED (S5); auditoría en Doc/qa/llamadas-externas.md. Pendientes: S4 compara el HTML con la muestra; la suite completa en serie la cortó el sistema por falta de memoria (los módulos pasan uno a uno) y hay que relanzarla con las sesiones paradas.
- 2026-11-27 (noche): las 5 sesiones, libres y con todo integrado (laravel13 85a2f10, con el estado de S1). Congelé las pruebas en los worktrees para pasar la suite completa en serie. Mientras tanto, S2 reverifica en :8081 lo que quedaba tras la fusión (permisos de reservas y CSV de 予約一覧出力) y S1 escribe `Doc/contratos/DESPLIEGUE.md` (solo documentación). Le pregunto a Antony por la siguiente fase.
- 2026-11-27 (22:05): integrados la reverificación de S2 (sin fallos; 1028 da 200 a qa_partial porque su matriz lo permite) y `DESPLIEGUE.md` de S1. A S1 le asigno los puntos 1–7 y 9 de §13 (imagen de producción), que no dependen del hosting. Los puntos 8 y 12 esperan a Antony (hosting, dominio y corte), el 10 a S3 y el 11 al volcado real. Bloqueantes encontrados: el `.env` entraba en la imagen y el entrypoint corría `migrate` sobre la BD del legacy.
- 2026-11-27 (22:15): suite completa en serie sobre 85a2f10: 1041 en verde y 5 fallos, todos del entorno de `CRMSystem/`. MpaTest y ContactTest leían el `.env` de :8081 (`APP_URL` y `CRM_NOTIFY_CONTACT`): `phpunit.xml` ahora los fija. KintaiTest y ReservationFlowTest fallaban por la caché de rutas: protocolo nuevo, las pruebas se pasan sin ella. **Fallo real** encontrado así: `POST admin/operaciones/kintai` está registrada dos veces (`index` con match GET|POST y `store`). Con `route:cache` gana `index`, así que en producción (que corre `optimize`) no se daría de alta el 勤怠. Lo arregla S5. A S1, una prueba que falle si hay rutas duplicadas (método+URI o nombre), y que ponga nombre a las rutas de `legacy.nucleo.category-top.`. La caché de :8081 queda borrada hasta el arreglo de S5.
- 2026-11-27 (22:35): integrada la imagen de producción de S1 (6e287cb). Suite en serie: 1055/1056; `DemoSociosSeederTest` depende del orden y va a S2. S3: `stamp-shikkou` programada una sola vez, y caducidad de puntos (`promocion:point-shikkou*`) más `Doc/qa/cron-legacy.md`. Antony pidió que cada avance quede en la bitácora §7b de `MIGRACION-LARAVEL13.md`.
- 2026-11-30: las 5 sesiones libres y al día (e46563d). Mientras Antony decide la fase siguiente y el despliegue, asigno la **fase de endurecimiento** (`Doc/planificacion/fase-endurecimiento.md`): seguridad (A) y rendimiento con volumen (B) de lo ya hecho, sin cambios de UI ni de BD; S1 además `--parallel` y §13.12; S3 §13.10. Se le pregunta a Antony la fase siguiente y lo de «Decide Antony».
- 2026-11-30: integrados `VolumenSeeder` (S2), Tarea A de S3 y A+B de S5 (b6f0b5e). S5, libre, hace revisión cruzada de seguridad (solo lectura) de promoción y luego de contenido. S3 pidió que descartara por él 5 archivos con formato de Pint porque su sesión no tiene permiso de `git checkout`: no lo hago (sería saltarse su permiso); quedan sin commit y se le comenta a Antony.
- 2026-11-30 (tarde): integrados en 5e4850c las Tareas A de S1, S2 y S4, la B de S4, §13.10 de S3 y la revisión cruzada de promoción de S5. Los hallazgos de la revisión van a sus dueños: S4 (push, alto) y S2 (スタンプ, お知らせ, ajustes de master, 間隔). S5 revisa ahora contenido. La recomendación de cola de S3 pasa a «Decide Antony» punto 2. Para no quedarnos sin memoria: la medición de 50.000 envíos de S3 se lanza cuando S0 lo diga, sin otras suites corriendo.
- 2026-11-30 (tarde): integrados la Tarea B de S3, la revisión cruzada de contenido de S5 y los arreglos de la de promoción (S2, S4), en 312f1ff (conflicto de documentación en `revision-cruzada-promocion.md` resuelto por S0). Decisión: los ▲▼ por GET sin CSRF (S4 y S5) se quedan por paridad, porque son de riesgo bajo y solo reordenan; se documentan. S3 lanza la medición de 50.000 con hueco concedido. S5 revisa ahora clientes.
- 2026-11-30 (tarde): integrados en badfe6b la revisión cruzada de clientes (S5) y los arreglos de la de contenido (S4). Reparto: el arreglo de 勤怠一覧 entre tiendas (código de S2) pasa a S5, que está libre y es dueño de los modelos de 勤怠; S2 no toca `working` mientras tanto y después pone throttle en `r/index.php`. S4 revisa el núcleo y S1 operaciones: así cada módulo tiene una revisión cruzada.
- 2026-11-30 (tarde): integrados en cc500ed el arreglo de 勤怠一覧 (S5) y la revisión cruzada del núcleo (S4). Reparto:
  - Alto de `/hp/uploads`: S1 sirve el tipo según la extensión y S5 valida en origen (`mpa_albumUpdate`).
  - S1, además: 権限管理 solo por POST, el login de soporte con el dominio de `app.url` y los bajos baratos.
  - El grupo desactivado con todos los permisos (#3) NO se cambia: puede dejar sin acceso a usuarios reales. Se documenta y se pregunta a Antony.
  - El throttle de `r/` pasa de S2 a S4, que está libre. El XSS de `form_type` va a S2.
- 2026-11-30 19:20: **fase aleatoria cerrada** con el `add.shift.js` versionado de S5 (5bbfe51).
- 2026-11-30 19:00: suite en serie con 1213 en verde y 5 en skip, y sexta regresión (S3) sin 500. Solo falta el versionado de `add.shift.js` (S5) para cerrar la fase. Teléfonos de :8081 limpiados por SQL (copia previa con `pg_dump`). FUNCIONALIDADES con el resultado.
- 2026-11-30 17:15: integrados en b7bd8f3 los recorridos en navegador de S1–S4, los arreglos que salieron de ellos y las tareas A–C de S5. Los datos de operaciones, cargados en :8081. Una prueba de `r/` falla según la semilla: devuelta a S2. Se integró igual porque la prueba ya estaba en laravel13 y esta tanda no la toca.
- 2026-11-30 16:30: integrados S2, S1, S3 y S4 de la fase aleatoria. Las pruebas de integración se pasan en `CRMSystem/` (merge local, grupo, push): en el worktree de S2 fallaban porque S2 pasaba pruebas a la vez sobre la misma BD. La carga en `crmsystem2` (semilla 20261130) falló en el seeder de S2 (65535 parámetros): devuelto, y la BD restaurada desde un `pg_dump` previo. Falta S5. Los (f) de S1 y S4 van a la tabla 5.1 de FUNCIONALIDADES al cerrar.
- 2026-11-30: integrado el `AleatorioSeeder` de S1 (85e0bb6) y repartido a S2–S5 (`ensureSeed()` y `seedNucleoAleatorio()`).
- 2026-11-30 16:00 (Antony): «sí» a probar con datos, generados por nosotros porque no hay volcado; despliegue aplazado; quiere saber si están todas las funciones del legacy. Fase de pruebas con datos aleatorios repartida e inventario en `Doc/FUNCIONALIDADES-LEGACY.md`. El «sí» se toma como respuesta a la fase, no al grupo desactivado, que sigue sin cambiar.
- 2026-11-30 14:15: **fase de endurecimiento cerrada** (f6dc87b): suite en serie con 1159 en verde y 5 en skip, y quinta pasada de regresión sin fallos. Decisiones de S0 en la fase: índices #2 y #3 aprobados, #1 aplazado; ▲▼ por GET por paridad; grupo desactivado sin cambiar (a Antony); `mpa_albumUpdate` acepta también webp, heic, tiff y bmp, recodificados a jpg.

## Hecho

- 2026-11-26: Docker igual que crm2-php8 (PHP 8.5 FPM + Apache + PostgreSQL 18), documentación de referencia y análisis legacy.
- 2026-11-26: `CRMSystem/` con Laravel 12.69.3 en el Docker nuevo: `migrate --seed` OK (121 clientes, 13 envíos de promoción); la web responde en `http://localhost:8081`.
- 2026-11-30 (noche, Antony): **UI moderna.** Vio :8081 en Chrome y dijo: «yo esperaba un css nuevo… muy moderno». Plan en `fase-ui-moderna.md`. CONVENCIONES §0 y CLAUDE.md actualizados. Decidido sin preguntarle, porque no eligió: el tema por defecto es Coral (mockups, propuesta 1) y las demás quedan como `data-theme`; primero el panel y las páginas públicas al final; quedan fuera los reproductores, los correos y los PDF. Se cerró en Chrome la ventana de VIVACRM y se dejó abierto :8081, como pidió.
- 2026-11-30 (noche, Antony): la UI anterior queda congelada en la rama `l13/ui-legacy` y el tag `ui-legacy-final` (8786f5e, sin cambios en `public_html` desde be8e475), para mostrar la antigua y la moderna. No se fusiona nada en ella. Al cerrar la fase: avisar a Antony con el merge hecho y las dos ramas.
- 2026-12-01 (Antony): las dos UI a mano con un clic y sin cambiar funciones. La anterior se sirve en :8090 desde el worktree `CRMSystem-ui-legacy` (rama congelada) contra la misma BD; `CRMSystem/` se queda siempre en `laravel13`. Lo levanta `INICIAR-CRM.bat` (y `VER-UI.bat`); marcador «⇄ 新旧デザイン» en `scripts/cambiar-ui.html`.
