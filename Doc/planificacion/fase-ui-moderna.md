# Fase de UI moderna (CSS nuevo y responsive)

**Asignada por S0 el 2026-11-30.** Antony, después de ver :8081 en Chrome, dijo: «yo esperaba un css nuevo… que tenga un css muy moderno por favor». Cambia la regla de `CONVENCIONES.md` §0 «misma UI que el legacy». La BD y la función **no cambian**. Lo que cambia es la cara: CSS nuevo, layout nuevo y responsive.

**UI anterior congelada (pedido de Antony, para mostrar la antigua y la moderna):** rama `l13/ui-legacy` y tag `ui-legacy-final`, ambas en 8786f5e: laravel13 justo antes de esta fase, con todas las funciones y la UI igual al legacy. No se toca: nadie hace commit ni merge en ella. Se ve en `http://127.0.0.1:8090` (worktree `CRMSystem-ui-legacy`, contenedor `crm-ui-legacy`, misma BD que :8081), que levantan solos `INICIAR-CRM.bat` y `VER-UI.bat` con `scripts/ui-legacy.ps1`. Para pasar de una UI a la otra en la misma pantalla está el marcador de `scripts/cambiar-ui.html`.

## Objetivo

Que el panel del personal (las 414 vistas Blade) se vea como una aplicación web moderna de 2026, en escritorio y en móvil, **sin perder ninguna función** de las 475 verificadas en `Doc/FUNCIONALIDADES-LEGACY.md`.

**Referencia visual:**
- Los mockups de `Doc/mockups/modulo-clientes/`, publicados en el lienzo `https://claude.ai/artifact/H85itqausayWcS3rntBH65`.
- Los tokens del tema que ya tiene `resources/css/app.css`.

**Tema por defecto:** el «Coral» de los mockups (propuesta 1). Antony no eligió otro.
- La disposición es la de los mockups: barra de módulos (rail), menú del módulo, barra superior y contenido en tarjetas.
- Cada categoría conserva su color de acento: 顧客 rojo, 販促 morado, マイページ violeta, 業務支援 azul, 端末 cian, 予約 verde azulado y 基本情報 verde.
- Hay modo oscuro.
- Las otras propuestas quedan como temas con `data-theme` en `<html>`, sin recompilar.

## Qué no cambia

- **Textos de pantalla en japonés**, los mismos del legacy.
- **Contrato con el servidor:** rutas, URL literales de `routes/legacy`, nombres y valores de los campos de formulario, parámetros de los AJAX, CSV, PDF y correos.
- **Función:** orden, filtros, paginación, totales, permisos y mensajes de validación.
- **Los JS del legacy que la pantalla sigue usando:** se conservan los ids y clases de los que dependen. Si un JS se reemplaza por Alpine o JS nuevo, el resultado tiene que ser el mismo y llevar su prueba.
- **Fuera de esta fase:**
  - los reproductores y salidas de señalización (`publico/senalizacion`, `signage/`, `digitalsignage/`), que son contrato con los equipos;
  - las plantillas de correo y los PDF;
  - las API, `tool/api`, appview y CTI.
- **Páginas públicas para el cliente final** (`r/`, `reserve/`): van al final, en el paso 3, con el mismo sistema de diseño. La マイページ pública es appview (S5), que se ve dentro de la app: queda fuera, como las demás integraciones.

## Reglas técnicas

- **Tailwind 4 + Vite** (ya instalados) y **Alpine** (ya en `package.json`) para menús, pestañas, desplegables y diálogos. jQuery sigue cargado mientras alguna pantalla lo use.
- **Tokens:**
  - colores, radios, sombras y tipografía como variables `--crm-*` en `app.css`;
  - nada de colores sueltos en las vistas: se usan las utilidades del tema.
- **Tipografía:** Inter (o la de los mockups) para el texto latino, y para el japonés la del sistema: `"Hiragino Sans", "Noto Sans JP", "Yu Gothic UI", Meiryo, sans-serif`. Sin depender de un CDN en producción: lo que haga falta se empaqueta con npm (S1).
- **Iconos:** SVG en línea, de un juego con licencia MIT como Lucide o Heroicons, en lugar de los GIF y PNG del legacy.
- **Responsive:**
  - desde 360 px sin scroll horizontal de la página;
  - las tablas anchas hacen scroll dentro de su contenedor o pasan a tarjetas en móvil;
  - en móvil, los menús van en un cajón.
- **Accesibilidad:**
  - contraste AA y foco visible;
  - `<label>` en cada campo;
  - botones de verdad, no imágenes clicables.
- **Sin columnas ni tablas nuevas.** El tema elegido por cada usuario se guarda en `localStorage`.
- **Impresión:** las pantallas que el legacy imprimía conservan una hoja `@media print` limpia.
- **Interruptor de transición:** `config('crm.ui')`, que lee `CRM_UI=moderna|legacy` (por defecto `moderna`). Mientras dure la fase, permite comparar con el layout viejo. Se quita al cerrar la fase.

## Paso 0 — Base común (S1, primero; los demás esperan su entrega)

S1 entrega, en una sola rama y con sus pruebas:

1. **Layout nuevo** detrás del mismo contrato de `layouts.legacy` y `layouts.legacy-popup`:
   - mismas secciones: `title`, `menu`, `css`, `js`, `content`, `body_class`, `wrapClass`…;
   - así, **todas las vistas pasan al shell nuevo sin tocarlas**;
   - lleva el rail de módulos con los permisos de siempre, el menú del módulo desde `config/menu/*.php` con plegado en Alpine, una barra superior (tienda actual y cambio de tienda, staff, お問合せ, ログアウト, Bookmark/ショートカット, tema claro/oscuro) y el cajón para móvil;
   - también se rediseñan el login, la selección de sistema (`select.php`) y la portada de cada categoría.
2. **Componentes Blade** en `resources/views/components/ui/`:
   - `page-header`, `card`, `section` (sustituye a los títulos ■ del legacy), `button`, `input`, `select`, `textarea`, `checkbox`, `radio` y `field` (label, ayuda y error);
   - `table`, con contenedor de scroll, cabecera fija, orden ▲▼ y estado vacío;
   - `pager`, `tabs`, `badge`, `alert`/`flash`, `modal`, `empty`, `stat` y `toolbar` (filtros y acciones).
3. **CSS puente:** estilos modernos para las clases genéricas del legacy que usan muchas vistas (tablas de listado y de formulario, títulos de sección, botones, mensajes de error, paginación…). Con ellos, una vista aún no migrada **se ve moderna y legible** dentro del layout nuevo. Los CSS del legacy (`/system/css/*.css`) dejan de cargarse en el layout moderno.
4. **Guía `Doc/contratos/UI-MODERNA.md`:**
   - tokens y componentes con ejemplos;
   - cómo migrar una vista (antes y después con una real de cada tipo: lista, formulario, ficha con pestañas, informe y popup);
   - qué ids y clases conservar por el JS;
   - cómo compilar Vite en un worktree y cómo se pasa `public/build` (y que `en-docker.sh` no copie un build viejo).
4b. **Layout simple** (`layouts.moderno-simple`, sin rail ni menú del panel, con los mismos tokens, componentes y modo oscuro) para las pantallas con layout propio: la gestión de `signage/` (S4) y lo que haga falta en popups.
5. **Galería** `GET /system/ui-kit` (solo fuera de producción), con todos los componentes en claro y oscuro.
6. **Build de producción:**
   - etapa de Node en la imagen de `Doc/contratos/DESPLIEGUE.md` (`npm ci && npm run build`);
   - `public/build` sigue fuera de git.
7. **Prueba de arquitectura:**
   - ninguna vista de `admin/` enlaza `/system/css/`;
   - el layout moderno no carga CSS del legacy.
   - La primera regla se activa por módulo a medida que se cierra el paso 1.

**Terminado:**
- la suite del grupo y las pruebas de pantalla de todos los módulos en verde (las vistas no cambian);
- capturas del login, `select.php`, una lista, un formulario y la galería a 1440 y 390 px, en claro y oscuro, en `Doc/qa/ui-capturas/`;
- commit, push y aviso.

## Mientras tanto (S2–S5): inventario, sin tocar código

`Doc/qa/ui-<grupo>.md`, con una fila por vista de sus carpetas: `vista | pantalla (ja) | tipo (lista/formulario/ficha/informe/popup/impresión) | JS del legacy que usa y de qué ids/clases depende | tablas anchas | prioridad`. La prioridad la marca el uso diario: búsqueda de clientes, 来店処理, reservas, 勤怠 y ventas primero.

## Paso 1 — Migración por módulo (S1–S5 en paralelo, después del paso 0)

Cada sesión pasa **sus** vistas a los componentes, en tandas por prioridad, siguiendo `UI-MODERNA.md`:

- Se quitan las `<table>` de maquetación, los `<font>`, los `style=` sueltos, las imágenes de botón y los títulos con GIF. Se usan los componentes y las utilidades del tema.
- Los formularios usan el componente `field`, los listados el `table` con `pager`, y las fichas `tabs`.
- Los popups (`legacy-popup`) pasan a `modal` donde el legacy abría una ventana para elegir un dato, sin cambiar lo que se envía. Si no compensa, se dejan como popup con el estilo nuevo.
- Las pruebas Pest que comprueban marcado viejo (clases, estructura) se ajustan. Las que comprueban textos, campos, datos, permisos y respuestas **no se debilitan**.

**Terminado por tanda:**
- pruebas del grupo en verde;
- cada vista de la tanda vista en :8081 a 1440 y 390 px, sin scroll horizontal ni errores de consola, en claro y oscuro;
- el flujo principal de cada vista usado de verdad (buscar, dar de alta, editar, borrar, CSV);
- la tabla `ui-<grupo>.md` con la columna «migrada (commit)»;
- commit, push y aviso.

| Sesión | Vistas |
|---|---|
| S1 Nucleo | `admin/nucleo`, `admin/base/index` y `admin/base/bookmarks` (portada y ショートカット), layout, login, select, portadas, cabecera, お問い合わせ |
| S2 Clientes | `admin/clientes`, `admin/reservas`, `admin/ventas` |
| S3 Promocion | `admin/promocion` |
| S4 Contenido | `admin/mypage`, `admin/senalizacion` (pantallas de gestión, no los reproductores; la gestión de `signage/` sobre `layouts.moderno-simple`), `admin/terminales` |
| S5 Operaciones | `admin/operaciones` y, en préstamo de S1 (dueño según CONVENCIONES §3), el resto de `admin/base` (店舗, エリア, 権限, 機能設定, システム, CRM端末…), que S5 ya inventarió. Se suma el arrastre táctil (Pointer Events) en `add.shift.js`, con el mismo resultado que con ratón |

## Paso 2 — Cierre del panel

- S3 hace una regresión en navegador sobre :8081 con los datos aleatorios, con 3 tipos de staff, en escritorio y en móvil.
- S0 pasa la suite completa en serie.
- S1 quita el interruptor `CRM_UI` y los CSS del legacy que ya no use nadie; los de las carpetas públicas fuera de alcance se quedan.

## Paso 3 — Páginas públicas

Reserva web (`r/`, `reserve/`: S2) con el mismo sistema de diseño y la marca de la tienda, sin cambiar URL, parámetros ni contrato.

## Integración (S0)

- Igual que siempre: merge local en `CRMSystem/`, pruebas de los grupos tocados sin caché de rutas, push de `laravel13` y merge en los worktrees.
- Además, después de cada merge con cambios de CSS o JS: `npm run build` dentro del contenedor, como apache, para que :8081 sirva el build nuevo.
