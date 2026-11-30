# Verificación del núcleo y 基本情報管理 con datos aleatorios

> S1 · rama `l13/nucleo` · 2026-11-30. Fase de pruebas aleatorias (`Doc/planificacion/fase-pruebas-aleatorias.md`), Tareas B y C. Tabla de paridad: `Doc/diseno/nucleo-base.md` §1.

## Cómo se probó

- **Datos:** `AleatorioSeeder` (llamador) + `Aleatorio/NucleoAleatorioSeeder`. Cada ejecución añade:
  - tiendas: una completa con campos de 255 caracteres, una mínima sin área ni grupo y, a veces, una de baja;
  - una rama de エリア con una hija borrada, kanji poco comunes y emoji;
  - 4 grupos de staff: permisos al azar, 閲覧のみ, 削除以外 y uno desactivado (con staff activo);
  - 12 staff, con 退職, kana de ancho medio, 29/02, fin de año y opcionales vacíos;
  - y recoloca la ショートカット y el 機能設定.
- **Prueba automática** `tests/Feature/Recorrido/NucleoRecorridoTest.php` (4 pruebas, ~680 aserciones), con semilla al azar o la de `CRM_SEED`, que se imprime en cada fallo. Base: backup mínimo + catálogos reales del backup (`tests/Fixtures/legacy/catalogo-nucleo.sql`) + DemoSeeder del núcleo + aleatorio. Comprueba:
  - todas las rutas GET del núcleo (55 URL: algunas rutas con varios juegos de parámetros) con 5 tipos de staff: master, 店長, QA部分権限, 閲覧のみ y grupo desactivado. Además, master con `STAGE=docker` para el mantenimiento;
  - el menú global, la cabecera, la portada y las ショートカット: cada enlace visible, siguiendo redirecciones;
  - login, cambio de tienda y logout;
  - los POST de 基本情報管理 con datos aleatorios válidos e inválidos.

  Criterio: ningún 500, ninguna excepción reportada (`Exceptions::fake`) y nada hacia fuera (`Http::fake`, `Mail::fake`).
- **Semillas:** 11, 22 y 33, más las al azar de cada ejecución: todo en verde. `Nucleo/AleatorioSeederTest` comprueba el seeder: que repite los datos con la misma semilla y que no hay choques al repetirlo.
- **BD del worktree con volumen** (backup + DemoSeeder + VolumenSeeder de S2 con 50.000 socios + AleatorioSeeder con 3 semillas: 715477046, 12345 y 999). Se pasó `tests/Rendimiento/recorrer-nucleo.php`, que solo hace GET por el kernel HTTP. Resultado: master 61 enlaces de menú, 店長 50, QA部分権限 38, 閲覧のみ 38 y grupo desactivado 53, más 17 pantallas de 基本情報管理 por tipo. **Sin problemas.**
- **Comparación con el legacy:** cada pantalla se escribió contra su `.php` de `crm2-php8`; las diferencias están en `nucleo-base.md` §3 y en `para-japon.md`. En esta fase no apareció ningún fallo nuevo del núcleo.

## 1. Tabla de verificación

| Archivo legacy | Función (ja) | Ruta Laravel | Resultado | Prueba |
|---|---|---|---|---|
| `category0/index.php` | 基本情報管理トップ | `legacy.base.index` | verificado | `Recorrido/NucleoRecorridoTest`, `Base/Category0AccessTest` |
| `shop/shop_list.php` | 店舗検索・一覧 | `legacy.base.shops.index` | verificado: filtros (nombre, グループ, de baja, `all`), 件数 y paginación con tiendas aleatorias | `Base/ShopTest`, `Recorrido/NucleoRecorridoTest` |
| `shop/shop_detail.php` | 店舗・営業所詳細 | `legacy.base.shops.show` | verificado: activa y de baja, campos de 255 caracteres | `Base/ShopTest`, `Recorrido/NucleoRecorridoTest` |
| `shop/shop_new*.php` | 店舗登録情報 | `legacy.base.shops.form/confirm/register/complete` | verificado: edición aleatoria 確認 → 登録, errores (kana, 郵便番号, correo, URL, obligatorios); el alta solo con `nucleo.shop-create` | `Base/ShopTest`, `Recorrido/NucleoRecorridoTest` |
| `shop/shop_delete_register.php` | 店舗削除 / 取り消し | `legacy.base.shops.delete` | verificado: el staff pasa a la tienda 1 y se recupera; la tienda 1 no se borra | `Base/ShopTest`, `Recorrido/NucleoRecorridoTest` |
| `shop/shop_category*.php` | 店舗グループ | `legacy.base.shop-categories` | verificado: alta con kana de ancho medio (se guarda en ancho completo), edición, borrado y ▲▼ | `Base/ShopCategoryTest`, `Recorrido/NucleoRecorridoTest` |
| `config/config*.php` | 基本情報確認・変更 | `legacy.base.config.*` | verificado: con errores vuelve al formulario sin guardar | `Base/OfficeTest`, `Recorrido/NucleoRecorridoTest` |
| `system/config*.php` | 基本情報登録 (primer acceso) | `legacy.base.setup.*` | verificado: ya registrado, manda a システム選択 y el POST da 403 (agujero del legacy cerrado, revisión cruzada #7) | `Base/OfficeTest`, `Base/Category0AccessTest`, `Recorrido/NucleoRecorridoTest` |
| `config/features_config.php` | 機能設定 | `legacy.base.features` | verificado: el seeder guarda 10 bloques al azar por el mismo servicio y la pantalla los vuelve a pintar | `Base/FeaturesTest`, `Recorrido/NucleoRecorridoTest` |
| `config/authority.php` + `ajax_group_authority*.php` | 権限管理 | `legacy.base.authority.*` | verificado: una matriz aleatoria se guarda y se lee igual; los Gates siguen la matriz (閲覧のみ, 削除以外) | `Base/AuthorityTest`, `Nucleo/AleatorioSeederTest`, `Recorrido/NucleoRecorridoTest` |
| `config/bookmark*.php`, `ajax_bookmark.php` | ショートカット管理 | `legacy.base.bookmarks.*` | verificado: marca y orden aleatorios, y se ven en la cabecera de los módulos | `Base/BookmarkTest`, `Recorrido/NucleoRecorridoTest` |
| `config/area*.php` | エリア管理 | `legacy.base.areas.*` | verificado: alta con emoji bajo un padre aleatorio, edición, borrado (las hijas suben) y error de nombre vacío | `Base/AreaTest`, `Nucleo/AreaTreeTest`, `Recorrido/NucleoRecorridoTest` |
| `config/authority_contents*.php` | 権限項目管理 | `legacy.base.authority-contents.*` | verificado: 403 sin desarrollo o soporte, también para master; con `STAGE=docker` abre con los 86 contenidos reales del backup | `Base/AuthorityContentsTest`, `Recorrido/NucleoRecorridoTest` |
| `config/system.php` | システム管理 | `legacy.base.system.*` | verificado: los mismos accesos que 権限項目管理; los ajustes con `Base/SystemTest` | `Base/SystemTest`, `Recorrido/NucleoRecorridoTest` |
| `config/slim_list.php`, `slim_href.php`, `slim_del_href.php` | CRM端末管理 | `legacy.base.access-terminals.*` | verificado: los mismos accesos; la vuelta del popup sin Referer no da 500 | `Base/AccessTerminalTest`, `Recorrido/NucleoRecorridoTest` |
| `shop/zip.php`, `config/zip.php` (+ `category1/customer`, `category5/staff`, `inc`) | 郵便番号 | `legacy.nucleo.zip.*` | verificado: las 5 URL con códigos aleatorios | `Base/ShopTest`, `Recorrido/NucleoRecorridoTest` |

**Núcleo común** (no está en la tabla de `nucleo-base.md`; es la Fase 1 del núcleo):

| Archivo legacy | Función (ja) | Ruta Laravel | Resultado | Prueba |
|---|---|---|---|---|
| `system/login.php`, `logout.php` | ログイン / ログアウト | `login`, `login.attempt`, `logout` | verificado: entran los 5 tipos; con clave errónea no entra; ningún 退職 entra (el de demo y los aleatorios); tras salir, todo manda al login | `Nucleo/LoginTest`, `Recorrido/NucleoRecorridoTest` |
| (sesión: `shop_cd`, `master_cd`) | 店舗の切替 | — | verificado: en el legacy no hay selector de tienda, la tienda sale del staff al entrar. Se sale y se entra con staff de 3 tiendas, y la sesión y la portada cambian | `Recorrido/NucleoRecorridoTest` |
| `system/select.php` | システム選択 (portada) | `nucleo.select` | verificado con los 5 tipos | `Nucleo/LayoutTest`, `Recorrido/NucleoRecorridoTest` |
| `system/category{1,3,5,6,7}/index.php`, `category9/index.php` | Portadas de módulo (contador de socios) | `legacy.nucleo.category-top.*` | verificado, también con 50.000 socios; 予約管理 va a la タイムテーブル como el legacy | `Nucleo/CategoryTopTest`, `Recorrido/NucleoRecorridoTest` |
| `inc/header.php`, `left_navi*.php`, `footer.php` | Cabecera, menú lateral y pie | `layouts.legacy` | verificado (ver §3) | `Nucleo/LayoutTest`, `Recorrido/NucleoRecorridoTest` |
| `system/contact/*.php` | 要望・お問い合わせ | `legacy.nucleo.contact.*` | verificado: texto aleatorio con emoji, error de 本文 vacío y un solo envío por `verify` (en cola, `Mail::fake`) | `Nucleo/ContactTest`, `Recorrido/NucleoRecorridoTest` |
| `inc/graph_bar.php`, `graph_pie.php` | グラフ | `legacy.nucleo.graph.*` | verificado: con valores aleatorios y sin datos | `Nucleo/GraphTest`, `Recorrido/NucleoRecorridoTest` |
| `inc/ajax_picupload.php`, `/system/uploads/` | 画像アップロード | `legacy.nucleo.uploads.*` | verificado: un archivo que no existe da 404, no 500 | `Nucleo/PicUploadTest`, `Recorrido/NucleoRecorridoTest` |
| `/hp/uploads/` | Archivos subidos | `publico.nucleo.hp-uploads` | verificado: 404 si no existe; tipos y CSP en `LayoutTest` | `Nucleo/LayoutTest`, `Recorrido/NucleoRecorridoTest` |

**Diferencia de paridad que sigue abierta:** el staff de un grupo desactivado recibe todos los permisos, como en el legacy. En el recorrido ve 53 enlaces de menú, frente a los 50 del 店長. Está en `para-japon.md` §2 (revisión cruzada #3) y lo deciden Antony y Japón.

## 2. Descartados

| Archivo legacy | Función | Clase | Motivo |
|---|---|---|---|
| `config/config_complete.php` | 基本情報 完了 | (d) | El flujo del legacy no llega a él: `config_register.php` vuelve a `config.php`. |
| `config/ajax_point_yukoukigen_kakunin.php` | ポイント有効期限の確認 | (d) | Sin entrada: su formulario (`#point_yukoukigen_form`) ya no existe en 機能設定. |
| `config/{point,stamp}_{alert,shikkou}_mail_template_*.php` (8) | 失効予告・失効メールテンプレート | (c) | Copias sin enlace: nada de category0 las enlaza. Las que se usan son las de `category3/point` y `category3/stamp` (S3). |
| `config/db_config.php`, `ajax_tb_config.php` | データベース管理 | **(f)** | Editor de tablas crudo. Estaba en el menú lateral, pero solo para desarrollo o soporte (`$is_develop` o `support_login`). Se usa una herramienta de BD. |
| `config/system.php`: 初期化 (`act=init_all`) | システム初期化 | **(f)** | Botón de システム管理 (desarrollo y soporte) que reinicializa la BD con `Util\Initialize`. |
| `config/system.php` → `db_export.php`, `db_export2.php`, `db_export_another.php`, `system_file_export.php` | エクスポート (同期) | **(f)** | Botones de システム管理 (desarrollo y soporte): copian la BD y los archivos a otro servidor `*.crm-s.net`. Lo sustituye `pg_dump` programado y el despliegue. |
| `config/system.php` → `upfile_fix.php` | アップロードファイル初期化 | **(f)** | Botón de システム管理 (desarrollo y soporte) que borra `hp/uploads`. |
| `config/backup.php`, `export_all.php`, `versionUpAjax.php`, `db_bigint.php` | バックアップ / バージョンアップ | (d) | Nada los enlaza, salvo entre ellos. `db_bigint.php` es un script de conversión de tipos de una sola vez. |
| `config/db_fix.php`, `db_fix_light.php`, `dbphp_fix.php`, `test.php`, `test_fix.php`, `test/`, `change_html_initialize.php`, `change_html_juku.php`, `create_immovables.php`, `system_option.php` | (mantenimiento) | (d) | Scripts de arreglo o inicialización sin enlace en ninguna pantalla. |
| `config/features_config.php`: `change_login_point_settings` | ログインポイント設定 | (d) | El bloque no tiene formulario en la pantalla del legacy. |

**Las (f) son 4**, y todas solo las veía el personal de desarrollo o soporte (nunca el cliente): データベース管理, 初期化, エクスポート (同期) y アップロードファイル初期化. Se avisan a S0 para que se las pregunte a Antony.

## 3. Menú, cabecera, portada y accesos directos

- **Menú lateral de 基本情報管理** (`config/menu/base.php` = `inc/left_navi0.php`): las 12 entradas del legacy salvo データベース管理, con las mismas condiciones. 権限項目管理, システム管理 y CRM端末管理 salen con desarrollo o soporte y sin `relation_login`; 店舗新規登録 sale con desarrollo o `support_master`. データベース管理 no está porque es (f). Todas llevan a una pantalla (200), y en el servidor las condiciones también se aplican (403).
- **Pestañas de módulo** (`header.php`): salen los módulos activos de `tb_base_system`, en su orden. 基本情報管理 solo para master. Cada pestaña abre su portada (予約管理 redirige a la タイムテーブル).
- **Cabecera**:
  - logo → システム選択 y TOPへ戻る;
  - お問合せ, en un popup;
  - 仕入れや y ユーザーサポート: enlaces externos, como el legacy;
  - ログアウト.
- **ショートカット**: los atajos marcados en ショートカット管理 salen en la cabecera de cada módulo, en su orden, y solo los de pantallas activas (`hasScreen`).
- **Resultado del recorrido:** para cada tipo de staff, todos los enlaces que ve en la portada y en la página de cada módulo (pestañas, menú lateral, cabecera y atajos) llevan a una pantalla. Ninguno da 403 (no se muestra nada que luego se prohíba), ni 404, ni 500. Se recorrieron 38–62 enlaces por tipo en la BD de prueba y 38–61 en la del worktree con volumen.

## 4. Estado en `nucleo-base.md`

No había filas «falta verlo…» y los estados son correctos (16 hechas y 4 descartadas). Se añade la referencia a este informe.

## 5. Recorrido en navegador sobre :8081 (Tarea B.3, 2026-12-01)

Datos de S0 en `crmsystem2`: DemoSeeder + AleatorioSeeder con `CRM_SEED=20261130` (núcleo, clientes, promoción y contenido; 711 clientes, 29 staff y 9 tiendas). Navegador Playwright (Chromium), recogiendo `pageerror` y los errores de consola en cada página.

**Login con cada tipo de staff, por el formulario:** 店長 (`tencho_umeda`), QA部分権限 (`qa_partial`), 閲覧のみ (`r19`) y grupo desactivado (`r28`, grupo `無効グループ8` con disp_flg 9).
- Todos entran a システム選択.
- ログアウト lleva al login, y después `select.php` también.
- 0 errores de JS.

**master:** su clave viene del backup, así que no la leí ni la escribí. Creé su sesión desde el servidor (solo la cookie) para recorrer sus pantallas; el formulario de login de master lo cubren `Nucleo/LoginTest` y el recorrido Pest.

| Qué | Resultado |
|---|---|
| Portada (システム選択) | Las pestañas de módulo usan `onclick="location.href='categoryN/'"` (JS del legacy), y con clic abren los 7 módulos; 予約管理 va a la タイムテーブル. Los atajos de la portada dependen de los permisos: 店長 15, QA部分権限 y 閲覧のみ 9. |
| Cabecera | Pestañas de módulo con el actual marcado. La お問合せ abre su popup (`/system/contact?wintype=no_headers`) con los 4 tipos; 総合トップ y ログアウト funcionan. |
| ショートカット de la cabecera | La barra «Bookmark» se despliega por JS (de 31 a 89 px de alto) y muestra los 15 atajos con ★. Los 15 abren con 200. |
| Menú lateral | El acordeón (`.accordionBlock dt`) abre y cierra en todos los módulos. Número de enlaces: 店長 48 en 販売促進管理, grupo desactivado 52 (todos los permisos, paridad con cKengen), QA部分権限 36 y 閲覧のみ 37. Con master, el de 基本情報管理 tiene las 7 entradas que tocan sin desarrollo (sin las de mantenimiento ni 店舗新規登録) y todas abren con 200. |
| 権限管理 | Con el grupo `QA-nucleo権限`, creado para la prueba: al elegirlo, la matriz llega por AJAX (`ajax_group_authority.php?gcd=…`, 188 casillas). Marcar 4 y 登録する las guarda por POST; en la BD quedan 54 filas y solo los contenidos 1 y 2 con 閲覧 y 新規. Al recargar se leen igual. 全て選択する y 全て選択解除する funcionan. 店長 carga su matriz completa (188 de 188). |
| エリア管理 | Rama `QA-nucleo親` con 2 hijas, creadas por 確認画面へ → この内容で登録する; el comentario con emoji se guarda bien. ▼ intercambia el orden (`thisCd`/`thisRow`/`kind=down`). El árbol dtree abre y cierra todo (19 y 7 nodos). 削除 desde la pantalla pone disp_flg 9. |
| 店舗グループ | Alta de `QA-nucleoｸﾞﾙｰﾌﾟ` con el confirm() del legacy; se guarda en ancho completo (`QA-nucleoグループ`). |
| Ficha de tienda (sin guardar) | 住所検索 llama por AJAX a `zip.php?zip=5300001` y rellena 大阪府 / 大阪市北区 梅田 / オオサカシキタク ウメダ. |
| ショートカット管理 (sin guardar) | `bookmark.php` monta el ordenable de jQuery UI con los 15 atajos; no arrastré porque cambiaría el orden real, y el guardado lo prueba `Base/BookmarkTest`. `bookmark_list.php` muestra 51 casillas, 15 marcadas. |
| 機能設定 | Abre con sus 14 formularios, sin errores de JS. |

**Resultado: sin fallos.** 0 errores de JS en todo el recorrido. El título 「販売促進管理トップ -総合業務管理システム-」 no sigue el patrón 「… - shop」 de las demás portadas, pero es a propósito: copia el del legacy. Al terminar, borré los registros QA-nucleo (el grupo y sus 54 filas de tb_kengen, las 3 áreas y el 店舗グループ). La sesión de master se cerró con ログアウト.
