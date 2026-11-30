# Verificación con datos aleatorios: contenido y terminales (S4)

**Fase:** pruebas con datos aleatorios (`Doc/planificacion/fase-pruebas-aleatorias.md`), S4, rama `l13/contenido` sobre `laravel13` 8f6d5e9, 2026-11-30.

## Resumen

- **Tabla de paridad** (`Doc/diseno/contenido-terminales.md`): 70 filas «hecho», todas verificadas, y 46 descartadas, todas clasificadas. Quedan 4 pendientes de ビーコン, que esperan a Japón y no se tocan. Las 35 filas «falta verlo con el layout real en navegador» se vieron en :8081 y se quitó la nota.
- **Fallos encontrados:** ninguno en la primera pasada. En el repaso con los datos de S0 salió uno de paridad: editar un 素材, プログラム o ディスプレイ de otra tienda daba 404, y el legacy vuelve a la portada. Está arreglado (ver la última sección).
- **Diferencias:** las que salieron son del legacy (paridad) y se anotan abajo. Ninguna nueva para `para-japon.md`.
- **(f) para S0 / Antony:** 2 (Flash). Ver «Descartados».
- **Fallos ajenos:** ninguno.

## Datos (Tarea A)

`database/seeders/Aleatorio/ContenidoAleatorioSeeder.php`.

- **Semilla:** usa la de `AleatorioSeeder::ensureSeed()` (S1). `CRM_SEED=<n>` la repite.
- **Carga:** corre encima de DemoSeeder y solo añade. Lo único que no repite es la configuración única de ガチャリン, que solo se crea si no existe.
- **Por tanda:**
  - オススメ: 40, en todas las tiendas y 全店舗.
  - 求人: 15 職種 (uno de 全店舗) y 50 求人.
  - ガチャリン: tiradas de hasta 30 socios en fechas variadas, con premios vigentes y caducados.
  - 電子看板: 30 素材 (con y sin imagen), 15 プログラム (archivos, システム内蔵 y cupones si los hay) y 15 ディスプレイ (alguna sin programa).
  - ペーパーサイネージ: 20 tarjetas, con 停止 y bajas, y de 0 a 150 accesos `/ptag` cada una (socio, no socio y visitante).
  - ICカード: 30, con bajas, perdidas, tipo oculto y puntos 0 y 99999. Algunas se asignan a socios libres.
  - 端末: 10, スリム y ビズ.
  - signage/: tallas, imágenes, vídeos sin archivo, 4 paquetes con ciclos siempre, diarios y por periodo, terminales y お問い合わせ.
- **Variedad:** `disp_flg` 9, opcionales vacíos, textos al máximo de la pantalla, medio ancho, kanji raros (𠮷, 髙, 﨑, 𩸽), emoji, HTML, y fechas de fin de mes, 29-02 (de 2024, 2028 y 2026, que no existe), 31-12, 01-01, pasadas y futuras.
- **Comprobado en la BD del worktree:**
  - semillas 101, 102, 103 y 404 (la última con el llamador completo `AleatorioSeeder`), sin errores;
  - unas 4100 filas de accesos y unas 140 オススメ y 160 求人 acumuladas.

## Recorrido (Tarea B)

### Prueba automática

`tests/Feature/Recorrido/ContenidoRecorridoTest.php`: 6 pruebas, en verde con las semillas 101, 202, 303 y una al azar. La semilla sale en el mensaje del fallo.

- **Base:** `seedNucleoAleatorio()` de S1, más `ContenidoDemoSeeder`, 60 socios y no socios QA, staff fijo (店長 de otra tienda y staff solo con オススメ 閲覧) y `ContenidoAleatorioSeeder`.
- **Rutas GET:** todas las de `admin.mypage/terminales/senalizacion`, `legacy.*` y `publico.senalizacion.*`, con los parámetros rellenos con registros reales. Los dos `{kind}` y las 5 `{section}`. Variantes `?page=2`, `?page=999`, `?kensu=50` y `?shop_cd=`; 集計 y CSV con tarjeta existente e inexistente.
  - **master:** ningún 500 ni 403.
  - **店長:** 403 solo en signage/ (Gate master); el resto entra.
  - **Limitado:** 403 en 求人, 職種, マイコレ y signage/; entra en オススメ y 端末管理.
  - En los tres, nada en el log de error.
- **POST de マイページ:**
  - オススメ: alta, inválida (fecha mal formada), modificación, 表示情報を更新 y borrado.
  - 職種 y 求人: alta, inválida, modificación y borrado.
  - ガチャリン: válidos e inválidos.
- **POST de 端末管理:**
  - 素材, プログラム (con su XML) y ディスプレイ (con su reproductor): alta, inválida, modificación y borrado.
  - ペーパーサイネージ: alta, inválida, cambio, 停止, 集計 y borrado.
  - ICカード: asignación y fila inválida.
- **Reproductores:**
  - `index2.php` de cada display sembrado;
  - XML de cada programa de archivos;
  - `floormap.xml`;
  - `signage/view` y `ajax.php` de cada terminal.
- **Pruebas del grupo:** `Mypage`, `Senalizacion`, `Terminales`, `Contenido` y el recorrido. 190 en verde, 1235 aserciones.

### Navegador (:8081, Playwright)

Con los datos que ya había (S0 aún no ha cargado los aleatorios). Solo se crearon registros `QA-contenido`, y todos se borraron desde la propia pantalla (quedan en `disp_flg` 9): ペーパーサイネージ 18, 素材 19–21, プログラム 14, ディスプレイ 14, 求人 18, 職種 23 y オススメ 19.

**Las 35 filas:**
- 33 URL de マイコレ (5 secciones), オススメ, 求人, ガチャリン, ペーパーサイネージ, 電子看板 y floormap.
- Todas dan 200, sin errores de JS, recursos 4xx ni imágenes rotas.
- Títulos iguales al legacy. 放映素材 se llama «放映プログラム管理», como en `screen_saver_list.php`, y 集計 sale sin título, como en el legacy.
- Capturas comparadas con development.crm-s.net (solo lectura): オススメ y 放映素材.

**Uso con JS:**
- ペーパーサイネージ: alta, QR (el diálogo enseña la URL con `&` bien), 停止 y 削除 con su confirmación. El gráfico de 集計 tiene 24 puntos.
- 放映素材:
  - alta con imagen entrando por 新規追加, que pasa el display del listado como el legacy;
  - ▲▼ entre dos registros QA, que vuelven al orden original;
  - detalle en popup sin cabecera (igual que el legacy) y borrado.
- 放映プログラム: 「選択する」, orden por arrastre en la lista izquierda, 「この内容で登録する」, el XML en el orden elegido y borrado.
- ディスプレイ: alta 「最後に追加」 con la プログラム QA. El reproductor HTML5 muestra la imagen y la テロップ con medio ancho y emoji, sin errores. Borrado.
- 求人:
  - 職種 QA en 梅田店;
  - el desplegable de 職種 por AJAX al cambiar de tienda;
  - imagen por AjaxUpload (temporal y luego `/hp/uploads/c6/recruit/18/1.jpg`);
  - 完了, edición, listado y borrado del 求人 y del 職種.
- オススメ: imagen por AjaxUpload (miniatura de 150 px y `_big`), push OFF, alta y borrado desde el listado (página 2).
- **Perfiles:** `tencho_umeda` y `qa_partial`, 14 pantallas cada uno. Los 403 cuadran con la prueba automática.
- **signage/ como master:** 200 en las 7 pantallas y en `signage/view`.

**Paridad observada (no son fallos):**
- **Kana:** el título de ペーパーサイネージ convierte el medio ancho a ancho completo (`form2Db()`: `mb_convert_kana('KV')`). 放映素材 no lo convierte, igual que el legacy.
- **Fecha de オススメ:** no se valida (`disp_date` es texto). 2026/02/29 se guarda y se ordena como texto, como en `recommend.php`.
- **Rank:** el alta 「先頭に追加」 desplaza el rank del resto y el borrado no lo compacta, como el legacy.
- **Select de tienda de オススメ:** con varias tiendas ocupa todo el ancho y estrecha la columna de etiquetas. Es el mismo HTML que `recommend.php` (development.crm-s.net tiene una sola tienda y enseña el nombre). El rediseño queda para el final (CONVENCIONES §0).
- **Menú de ガチャリン:** no hay entrada. El legacy la tiene comentada en `left_navi6.php` desde 2016.

**No se tocó en :8081:** las configuraciones únicas de マイコレ y ガチャリン, para no cambiar datos que no son QA. Se vieron sus pantallas; el guardado está cubierto en Pest y en el recorrido.

## Menú (Tarea C.3)

Todas las entradas de `config/menu/mypage.php` y `config/menu/terminales.php` llevan a una pantalla que responde 200 en :8081 con master. Las portadas `category6/index.php` y `category7/index.php` también dan 200.

- **マイページ管理:** マイコレ管理, カバーフロー画像設定管理, バナー画像設定管理, HOMEメインイメージ管理, サムネイル画像管理 y オススメ管理.
- **求人情報管理:** 求人情報新規登録, 求人情報一覧 y 求人職種管理.
- **電子看板管理:** 放映プログラム管理 y ディスプレイ管理.
- **ペーパーサイネージ:** カード管理.
- **ICカード管理:** 端末管理 y カード管理.
- **ビーコン管理:** sigue apuntando al legacy (pendiente de Japón).

## Tabla de verificación (Tarea C.1)

| Archivo legacy | Función (ja) | Ruta Laravel | Resultado | Prueba |
|---|---|---|---|---|
| `category6/index.php`, `inc/page_control.php`, `inc/left_navi6.php` | マイページ管理 | `legacy.nucleo.category-top.6` | verificado (menú y portada en :8081) | Terminales/S4MenuTest, Recorrido/ContenidoRecorridoTest |
| `user_hp/mobile_mycolle_edit.php` + `ajax_apliFileUpload.php` | マイコレ管理 | `admin.mypage.app-images.edit` (`?section=`) | verificado (navegador :8081: las 5 secciones, sin errores JS; subida probada en Pest, no se toca la configuración única de :8081) | Mypage/AppImagesTest, Recorrido/ContenidoRecorridoTest |
| `user_hp/mobile_mycolle_edit_coverflow.php` | カバーフロー画像設定管理 | `admin.mypage.app-images.edit` `section=cover` | verificado (navegador :8081: las 5 secciones, sin errores JS; subida probada en Pest, no se toca la configuración única de :8081) | Mypage/AppImagesTest, Recorrido/ContenidoRecorridoTest |
| `user_hp/mobile_mycolle_edit_banner.php` | バナー画像設定管理 | ídem `section=banner` | verificado (navegador :8081: las 5 secciones, sin errores JS; subida probada en Pest, no se toca la configuración única de :8081) | Mypage/AppImagesTest, Recorrido/ContenidoRecorridoTest |
| `user_hp/mobile_mycolle_edit_main.php` | HOMEメインイメージ管理 | ídem `section=main` | verificado (navegador :8081: las 5 secciones, sin errores JS; subida probada en Pest, no se toca la configuración única de :8081) | Mypage/AppImagesTest, Recorrido/ContenidoRecorridoTest |
| `user_hp/mobile_mycolle_edit_thumbnail.php` | サムネイル画像管理 | ídem `section=thumbnail` | verificado (navegador :8081: las 5 secciones, sin errores JS; subida probada en Pest, no se toca la configuración única de :8081) | Mypage/AppImagesTest, Recorrido/ContenidoRecorridoTest |
| `user_hp/mobile_hp_edit.php` (+ `ajax_change_pattern/pic`, `ajax_picupload`, `pic_config_function`, `base_color_function`) | マイページデザイン管理 | `admin.mypage.app-images.edit` (`section=all`), `.home-comment`, `.customer-group` | verificado (navegador :8081: las 5 secciones, sin errores JS; subida probada en Pest, no se toca la configuración única de :8081) | Mypage/AppImagesTest, Recorrido/ContenidoRecorridoTest |
| `user_hp/recommend.php`, `recommend_register.php`, `recommend_delete_register.php` | オススメ管理 | `admin.mypage.recommendations.*` (resource) | verificado (navegador: alta con imagen AjaxUpload, push OFF, borrado; fecha 2026/02/29 se guarda sin validar como el legacy) | Mypage/RecommendationsTest, Mypage/PermissionsTest, Recorrido/ContenidoRecorridoTest |
| `recruit/recruit_new.php` + `recruit_register.php`, `ajax_category.php` | 求人情報新規登録 | `admin.mypage.job-postings.create/store` | verificado (navegador: 職種 QA, alta con imagen, 職種 por AJAX, edición, 完了, borrado) | Mypage/RecruitsTest, Mypage/PermissionsTest, Recorrido/ContenidoRecorridoTest |
| `recruit/recruit_list.php` | 求人情報一覧 | `admin.mypage.job-postings.index` | verificado (navegador: 職種 QA, alta con imagen, 職種 por AJAX, edición, 完了, borrado) | Mypage/RecruitsTest, Mypage/PermissionsTest, Recorrido/ContenidoRecorridoTest |
| `recruit/recruit_detail.php` | 求人情報詳細 | `admin.mypage.job-postings.show` | verificado (navegador: 職種 QA, alta con imagen, 職種 por AJAX, edición, 完了, borrado) | Mypage/RecruitsTest, Mypage/PermissionsTest, Recorrido/ContenidoRecorridoTest |
| `recruit/recruit_update.php`, `recruit_complete.php` | 求人情報修正 / 完了 | `admin.mypage.job-postings.edit/update` | verificado (navegador: 職種 QA, alta con imagen, 職種 por AJAX, edición, 完了, borrado) | Mypage/RecruitsTest, Mypage/PermissionsTest, Recorrido/ContenidoRecorridoTest |
| `recruit/recruit_delete.php` | 求人情報削除 | `admin.mypage.job-postings.destroy` | verificado (navegador: 職種 QA, alta con imagen, 職種 por AJAX, edición, 完了, borrado) | Mypage/RecruitsTest, Mypage/PermissionsTest, Recorrido/ContenidoRecorridoTest |
| `recruit/recruit_category.php`, `_register`, `_delete` | 求人職種管理 | `admin.mypage.job-categories.*` | verificado (navegador: 職種 QA, alta con imagen, 職種 por AJAX, edición, 完了, borrado) | Mypage/RecruitsTest, Mypage/PermissionsTest, Recorrido/ContenidoRecorridoTest |
| `kujibiki/kujibiki_config.php` | ガチャリン管理 各種設定 | `admin.mypage.lottery.edit/update` | verificado (navegador: pantalla; sin menú, como el legacy desde 2016; guardado probado en Pest) | Mypage/LotteryTest, Recorrido/ContenidoRecorridoTest |
| `category7/index.php`, `inc/*` | 端末管理 | `legacy.nucleo.category-top.7` | verificado (menú y portada en :8081) | Terminales/S4MenuTest, Recorrido/ContenidoRecorridoTest |
| `card_signage/list.php` (+ `cPageControl`, descarga QR) | ペーパーサイネージ (カード管理) | `admin.terminales.paper-cards.index`, `…qr` | verificado (navegador: alta, QR, 停止, borrado, 集計 con gráfico de 24 h; kana a ancho completo como form2Db) | Terminales/PaperCardScreensTest, Terminales/PaperCardStatsTest, Recorrido/ContenidoRecorridoTest |
| `card_signage/new.php` + `control.php` (`insert`) | ペーパーサイネージ 新規 | `admin.terminales.paper-cards.create/store` | verificado (navegador: alta, QR, 停止, borrado, 集計 con gráfico de 24 h; kana a ancho completo como form2Db) | Terminales/PaperCardScreensTest, Terminales/PaperCardStatsTest, Recorrido/ContenidoRecorridoTest |
| `card_signage/edit.php` + `control.php` (`update`, `hyoujiOff`, `delete`) | ペーパーサイネージ 編集 | `admin.terminales.paper-cards.edit/update/stop/destroy` | verificado (navegador: alta, QR, 停止, borrado, 集計 con gráfico de 24 h; kana a ancho completo como form2Db) | Terminales/PaperCardScreensTest, Terminales/PaperCardStatsTest, Recorrido/ContenidoRecorridoTest |
| `card_signage/aggregate.php` | 集計 | `admin.terminales.paper-cards.stats` | verificado (navegador: alta, QR, 停止, borrado, 集計 con gráfico de 24 h; kana a ancho completo como form2Db) | Terminales/PaperCardScreensTest, Terminales/PaperCardStatsTest, Recorrido/ContenidoRecorridoTest |
| `card_signage/csv_output.php` | 集計CSV | `admin.terminales.paper-cards.stats.csv` | verificado (navegador: alta, QR, 停止, borrado, 集計 con gráfico de 24 h; kana a ancho completo como form2Db) | Terminales/PaperCardScreensTest, Terminales/PaperCardStatsTest, Recorrido/ContenidoRecorridoTest |
| `digital_signage/screen_saver_list.php` | 放映素材管理 | `admin.terminales.signage-materials.index` | verificado (navegador: alta con imagen desde 新規追加, ▲▼, detalle en popup como el legacy, borrado) | Terminales/SignageMaterialScreensTest, Recorrido/ContenidoRecorridoTest |
| `digital_signage/screen_saver_new.php` + `_frm`, `_register`, `pic_up.php` | 放映素材 新規登録 | `…signage-materials.create/store` (+ `upload`) | verificado (navegador: alta con imagen desde 新規追加, ▲▼, detalle en popup como el legacy, borrado) | Terminales/SignageMaterialScreensTest, Recorrido/ContenidoRecorridoTest |
| `digital_signage/screen_saver_detail.php` | 放映素材 詳細 | `…signage-materials.show` | verificado (navegador: alta con imagen desde 新規追加, ▲▼, detalle en popup como el legacy, borrado) | Terminales/SignageMaterialScreensTest, Recorrido/ContenidoRecorridoTest |
| `digital_signage/screen_saver_update.php` | 放映素材 修正 | `…signage-materials.edit/update` | verificado (navegador: alta con imagen desde 新規追加, ▲▼, detalle en popup como el legacy, borrado) | Terminales/SignageMaterialScreensTest, Recorrido/ContenidoRecorridoTest |
| `digital_signage/screen_saver_delete.php`, `_delete_complete.php` | 放映素材 削除 / 完了 | `…signage-materials.destroy` | verificado (navegador: alta con imagen desde 新規追加, ▲▼, detalle en popup como el legacy, borrado) | Terminales/SignageMaterialScreensTest, Recorrido/ContenidoRecorridoTest |
| `digital_signage/movie_program_list.php` | 放映プログラム管理 | `admin.terminales.signage-programs.index` | verificado (navegador: 選択する, orden por arrastre, alta, XML, borrado) | Terminales/SignageProgramScreensTest, Terminales/SignageFeedTest, Recorrido/ContenidoRecorridoTest |
| `digital_signage/movie_program_new.php` + `_frm`, `_register`, `xml_up.php` | 放映プログラム 新規登録 | `…signage-programs.create/store` | verificado (navegador: 選択する, orden por arrastre, alta, XML, borrado) | Terminales/SignageProgramScreensTest, Terminales/SignageFeedTest, Recorrido/ContenidoRecorridoTest |
| `digital_signage/movie_program_detail.php` | 放映プログラム 詳細 | `…signage-programs.show` | verificado (navegador: 選択する, orden por arrastre, alta, XML, borrado) | Terminales/SignageProgramScreensTest, Terminales/SignageFeedTest, Recorrido/ContenidoRecorridoTest |
| `digital_signage/movie_program_update.php` | 放映プログラム 修正 | `…signage-programs.edit/update` (botón 「…選択中のディスプレイに反映する」) | verificado (navegador: 選択する, orden por arrastre, alta, XML, borrado) | Terminales/SignageProgramScreensTest, Terminales/SignageFeedTest, Recorrido/ContenidoRecorridoTest |
| `digital_signage/movie_program_delete.php` | 放映プログラム 削除 | `…signage-programs.destroy` | verificado (navegador: 選択する, orden por arrastre, alta, XML, borrado) | Terminales/SignageProgramScreensTest, Terminales/SignageFeedTest, Recorrido/ContenidoRecorridoTest |
| `digital_signage/display_list.php` | ディスプレイ管理 | `admin.terminales.signage-displays.index` | verificado (navegador: alta 最後に追加 con la プログラム QA, reproductor HTML5, borrado) | Terminales/SignageDisplayScreensTest, Recorrido/ContenidoRecorridoTest |
| `digital_signage/display_new.php` + `_frm`, `_register` | ディスプレイ 新規登録 | `…signage-displays.create/store` | verificado (navegador: alta 最後に追加 con la プログラム QA, reproductor HTML5, borrado) | Terminales/SignageDisplayScreensTest, Recorrido/ContenidoRecorridoTest |
| `digital_signage/display_detail.php` | ディスプレイ 詳細 | `…signage-displays.show` | verificado (navegador: alta 最後に追加 con la プログラム QA, reproductor HTML5, borrado) | Terminales/SignageDisplayScreensTest, Recorrido/ContenidoRecorridoTest |
| `digital_signage/display_update.php` | ディスプレイ 修正 | `…signage-displays.edit/update` | verificado (navegador: alta 最後に追加 con la プログラム QA, reproductor HTML5, borrado) | Terminales/SignageDisplayScreensTest, Recorrido/ContenidoRecorridoTest |
| `digital_signage/display_delete.php` | ディスプレイ 削除 | `…signage-displays.destroy` | verificado (navegador: alta 最後に追加 con la プログラム QA, reproductor HTML5, borrado) | Terminales/SignageDisplayScreensTest, Recorrido/ContenidoRecorridoTest |
| `digital_signage/xml_info_up.php` | (floormap.xml) | — (servicio) | verificado (floormap.xml 200 en :8081 y con datos aleatorios) | Terminales/SignageFeedTest, Terminales/DisplayXmlRouteTest, Recorrido/ContenidoRecorridoTest |
| `felica/terminal_list.php` + `ajax_del.php` (`tbNo=terminal`) | 端末管理 (FeliCa) | `admin.terminales.felica-terminals.index/sort`; borrado `legacy.terminales.felica-del-terminal` (POST `system/category7/felica/ajax_del.php/terminal`) | verificado (GET en :8081 con los tres perfiles; asignación con datos aleatorios) | Terminales/FelicaCardScreensTest, Terminales/FelicaTerminalScreensTest, Recorrido/ContenidoRecorridoTest |
| `felica/card_list.php` + `ajax_del.php` (`tbNo=customer_card`) | カード管理 | `admin.terminales.felica-cards.index/update`; borrado `legacy.terminales.felica-del-card` (POST `…/ajax_del.php/card`) | verificado (GET en :8081 con los tres perfiles; asignación con datos aleatorios) | Terminales/FelicaCardScreensTest, Terminales/FelicaTerminalScreensTest, Recorrido/ContenidoRecorridoTest |
| `felica/ajax_search_kaiin.php` | (búsqueda de socio) | `legacy.terminales.felica-search-kaiin` (POST, URL literal, HTML como el legacy) | verificado (GET en :8081 con los tres perfiles; asignación con datos aleatorios) | Terminales/FelicaCardScreensTest, Terminales/FelicaTerminalScreensTest, Recorrido/ContenidoRecorridoTest |
| `signage/index.php` | ホーム (現在表示中のサイネージ) | `admin.senalizacion.index` | verificado (GET en :8081 como master, 403 al 店長; datos aleatorios en pruebas); esquema provisional hasta el volcado de Antony | Senalizacion/SignageCmsTest, Senalizacion/SignageScreensTest, Senalizacion/SignagePlayerTest, Recorrido/ContenidoRecorridoTest |
| `signage/list/terminal.php` | 端末一覧 | `admin.senalizacion.terminals.*` | verificado (GET en :8081 como master, 403 al 店長; datos aleatorios en pruebas); esquema provisional hasta el volcado de Antony | Senalizacion/SignageCmsTest, Senalizacion/SignageScreensTest, Senalizacion/SignagePlayerTest, Recorrido/ContenidoRecorridoTest |
| `signage/list/packages.php` | パッケージ一覧 | `admin.senalizacion.packages.*` | verificado (GET en :8081 como master, 403 al 店長; datos aleatorios en pruebas); esquema provisional hasta el volcado de Antony | Senalizacion/SignageCmsTest, Senalizacion/SignageScreensTest, Senalizacion/SignagePlayerTest, Recorrido/ContenidoRecorridoTest |
| `signage/list/cycle.php` | サイネージ管理 (ciclos) | `admin.senalizacion.cycles.edit/update` | verificado (GET en :8081 como master, 403 al 店長; datos aleatorios en pruebas); esquema provisional hasta el volcado de Antony | Senalizacion/SignageCmsTest, Senalizacion/SignageScreensTest, Senalizacion/SignagePlayerTest, Recorrido/ContenidoRecorridoTest |
| `signage/list/contents_category.php` | 画像サイズ別一覧 | `admin.senalizacion.content-categories.*` | verificado (GET en :8081 como master, 403 al 店長; datos aleatorios en pruebas); esquema provisional hasta el volcado de Antony | Senalizacion/SignageCmsTest, Senalizacion/SignageScreensTest, Senalizacion/SignagePlayerTest, Recorrido/ContenidoRecorridoTest |
| `signage/list/contents.php`, `contents_detail.php` | サイネージ管理 (画像) | `admin.senalizacion.contents.*` (`kind=image`) | verificado (GET en :8081 como master, 403 al 店長; datos aleatorios en pruebas); esquema provisional hasta el volcado de Antony | Senalizacion/SignageCmsTest, Senalizacion/SignageScreensTest, Senalizacion/SignagePlayerTest, Recorrido/ContenidoRecorridoTest |
| `signage/list/movie_contents.php`, `movie_contents_detail.php`, `movie_contents_category.php` | サイネージ管理 (動画) | `admin.senalizacion.contents.*` (`kind=video`) | verificado (GET en :8081 como master, 403 al 店長; datos aleatorios en pruebas); esquema provisional hasta el volcado de Antony | Senalizacion/SignageCmsTest, Senalizacion/SignageScreensTest, Senalizacion/SignagePlayerTest, Recorrido/ContenidoRecorridoTest |
| `signage/list/signage.php` | サイネージ管理 (ファイル) | `admin.senalizacion.files.store/destroy` | verificado (GET en :8081 como master, 403 al 店長; datos aleatorios en pruebas); esquema provisional hasta el volcado de Antony | Senalizacion/SignageCmsTest, Senalizacion/SignageScreensTest, Senalizacion/SignagePlayerTest, Recorrido/ContenidoRecorridoTest |
| `signage/list/inc/*`, `inc_flame_cd/*`, `inc_js/*` | (17 diseños de marco) | — | verificado (GET en :8081 como master, 403 al 店長; datos aleatorios en pruebas); esquema provisional hasta el volcado de Antony | Senalizacion/SignageCmsTest, Senalizacion/SignageScreensTest, Senalizacion/SignagePlayerTest, Recorrido/ContenidoRecorridoTest |
| `signage/view/index.php` + `view/h_*`, `v_*` | (pantalla) | `GET /signage/view/` y `/signage/view/index.php` (`?cd=`) — **público** | verificado (GET en :8081 como master, 403 al 店長; datos aleatorios en pruebas); esquema provisional hasta el volcado de Antony | Senalizacion/SignageCmsTest, Senalizacion/SignageScreensTest, Senalizacion/SignagePlayerTest, Recorrido/ContenidoRecorridoTest |
| `signage/view/ajax.php` | (sondeo de cambios) | `/signage/view/ajax.php` — público, JSON | verificado (GET en :8081 como master, 403 al 店長; datos aleatorios en pruebas); esquema provisional hasta el volcado de Antony | Senalizacion/SignageCmsTest, Senalizacion/SignageScreensTest, Senalizacion/SignagePlayerTest, Recorrido/ContenidoRecorridoTest |
| `signage/view/packages.php` | (vista previa de paquete) | `admin.senalizacion.packages.preview` | verificado (GET en :8081 como master, 403 al 店長; datos aleatorios en pruebas); esquema provisional hasta el volcado de Antony | Senalizacion/SignageCmsTest, Senalizacion/SignageScreensTest, Senalizacion/SignagePlayerTest, Recorrido/ContenidoRecorridoTest |
| `signage/mail/index.php` | GoTel管理 (お問い合わせ) | `admin.senalizacion.contact` y `/signage/mail/index.php` (`legacy.senalizacion.contact.index`) | verificado en pruebas; provisional (en pausa hasta Japón: GoTel/PDF) | Senalizacion/GoTelTest, Recorrido/ContenidoRecorridoTest |
| `signage/pdf/invoice.php` | 請求書 | `admin.senalizacion.invoice` y `/signage/pdf/invoice.php` | verificado en pruebas; provisional (en pausa hasta Japón: GoTel/PDF) | Senalizacion/GoTelTest, Recorrido/ContenidoRecorridoTest |
| `signage/pdf/receipt.php` | 領収書 | `admin.senalizacion.receipt` y `/signage/pdf/receipt.php` | verificado en pruebas; provisional (en pausa hasta Japón: GoTel/PDF) | Senalizacion/GoTelTest, Recorrido/ContenidoRecorridoTest |
| `signage/inc/*`, `basic_authentication.php` | (núcleo, login `?s=`) | — | verificado (GET en :8081 como master, 403 al 店長; datos aleatorios en pruebas); esquema provisional hasta el volcado de Antony | Senalizacion/SignageCmsTest, Senalizacion/SignageScreensTest, Senalizacion/SignagePlayerTest, Recorrido/ContenidoRecorridoTest |
| `digitalsignage/index.php` → `index2.php` | digital signage | `GET /digitalsignage/`, `/digitalsignage/index.php`, `/index2.php` (`?shop_cd=&display_cd=`) — público | verificado (reproductor de cada display y XML de cada programa con datos aleatorios; navegador con la ディスプレイ QA) | Senalizacion/PlayerTest, Senalizacion/PollsTest, Senalizacion/CouponPrintTest, Recorrido/ContenidoRecorridoTest |
| `hp/uploads/c7/display/<cd>.xml` (generado por `xml_up.php`) | (programa XML) | `GET /hp/uploads/c7/display/{cd}.xml` — público | verificado (reproductor de cada display y XML de cada programa con datos aleatorios; navegador con la ディスプレイ QA) | Senalizacion/PlayerTest, Senalizacion/PollsTest, Senalizacion/CouponPrintTest, Recorrido/ContenidoRecorridoTest |
| `ajax_xml_check.php`, `ajax_xml_check_2.php` | (sondeo XML) | mismas URL — público | verificado (reproductor de cada display y XML de cada programa con datos aleatorios; navegador con la ディスプレイ QA) | Senalizacion/PlayerTest, Senalizacion/PollsTest, Senalizacion/CouponPrintTest, Recorrido/ContenidoRecorridoTest |
| `ajax_display_config_check.php`, `_2.php` | (sondeo config) | mismas URL | verificado (reproductor de cada display y XML de cada programa con datos aleatorios; navegador con la ディスプレイ QA) | Senalizacion/PlayerTest, Senalizacion/PollsTest, Senalizacion/CouponPrintTest, Recorrido/ContenidoRecorridoTest |
| `ajax_network_check.php` | (red) | misma URL | verificado (reproductor de cada display y XML de cada programa con datos aleatorios; navegador con la ディスプレイ QA) | Senalizacion/PlayerTest, Senalizacion/PollsTest, Senalizacion/CouponPrintTest, Recorrido/ContenidoRecorridoTest |
| `ajax_print_coupon_crawl.php`, `ajax_print_coupon_craw_2l.php` | (cupón impreso por visita) | mismas URL | verificado (reproductor de cada display y XML de cada programa con datos aleatorios; navegador con la ディスプレイ QA) | Senalizacion/PlayerTest, Senalizacion/PollsTest, Senalizacion/CouponPrintTest, Recorrido/ContenidoRecorridoTest |
| `ajax_touch_print_coupon_crawl*.php` | (cupón táctil) | mismas URL | verificado (reproductor de cada display y XML de cada programa con datos aleatorios; navegador con la ディスプレイ QA) | Senalizacion/PlayerTest, Senalizacion/PollsTest, Senalizacion/CouponPrintTest, Recorrido/ContenidoRecorridoTest |
| `ajax_shinkyaku_print_coupon_crawl*.php` | (cupón cliente nuevo) | mismas URL | verificado (reproductor de cada display y XML de cada programa con datos aleatorios; navegador con la ディスプレイ QA) | Senalizacion/PlayerTest, Senalizacion/PollsTest, Senalizacion/CouponPrintTest, Recorrido/ContenidoRecorridoTest |
| `ajax_kaiin_raiten_print_coupon_crawl.php` | (cupón socio por visita) | misma URL | verificado (reproductor de cada display y XML de cada programa con datos aleatorios; navegador con la ディスプレイ QA) | Senalizacion/PlayerTest, Senalizacion/PollsTest, Senalizacion/CouponPrintTest, Recorrido/ContenidoRecorridoTest |
| `ajax_Mujyouken_print_coupon_crawl_2.php` | (cupón sin condición) | misma URL | verificado (reproductor de cada display y XML de cada programa con datos aleatorios; navegador con la ディスプレイ QA) | Senalizacion/PlayerTest, Senalizacion/PollsTest, Senalizacion/CouponPrintTest, Recorrido/ContenidoRecorridoTest |
| `ajax_kaiin_mycoupon_print_crawl.php` | (cupón del socio, marca impreso/usado) | misma URL | verificado (reproductor de cada display y XML de cada programa con datos aleatorios; navegador con la ディスプレイ QA) | Senalizacion/PlayerTest, Senalizacion/PollsTest, Senalizacion/CouponPrintTest, Recorrido/ContenidoRecorridoTest |
| `roulette.php` (+ `.swf`, `tig_game/`) | ルーレット | `/digitalsignage/roulette.php` | verificado (reproductor de cada display y XML de cada programa con datos aleatorios; navegador con la ディスプレイ QA) | Senalizacion/PlayerTest, Senalizacion/PollsTest, Senalizacion/CouponPrintTest, Recorrido/ContenidoRecorridoTest |
| `slot.php` (+ `.swf`) | スロット | `/digitalsignage/slot.php` | verificado (reproductor de cada display y XML de cada programa con datos aleatorios; navegador con la ディスプレイ QA) | Senalizacion/PlayerTest, Senalizacion/PollsTest, Senalizacion/CouponPrintTest, Recorrido/ContenidoRecorridoTest |
| `fla/floormap/ajax_print_crawl.php` | (mapa de planta + 求人) | misma URL | verificado (reproductor de cada display y XML de cada programa con datos aleatorios; navegador con la ディスプレイ QA) | Senalizacion/PlayerTest, Senalizacion/PollsTest, Senalizacion/CouponPrintTest, Recorrido/ContenidoRecorridoTest |

## Descartados (Tarea C.2)

**Clases:**
- (a) fuera de alcance por Antony;
- (b) solo lo usaba algo de (a): aquí, el sitio `hp/`;
- (c) copia;
- (d) roto o sin enlace;
- (e) lo reemplaza un servicio;
- (f) decisión técnica que quita una función visible.

| Archivo legacy | Función (ja) | Clase | Motivo |
|---|---|---|---|
| `user_hp/config.php`, `config_register.php` | ユーザーマイページ設定 | (b) | sin consumidor (`tb_hp_color` solo `hp/`) |
| `user_hp/topics.php`, `topics_register.php`, `topics_delete_register.php`, `inc/upload_topics.php` | トピックス管理 | (b) | sin consumidor |
| `user_hp/header.php`, `header_register.php`, `header_delete_register.php` | ヘッダ画像管理 | (b) | sin consumidor |
| `user_hp/my_freepage_list.php` | フリーページ管理 | (b) | sin consumidor |
| `user_hp/my_freepage.php`, `my_freepage_register.php`, `my_freepage_delete_register.php` | フリーページ記事管理 | (b) | sin consumidor |
| `shop_hp/mobile_hp_edit.php` (+ ajax y funciones) | 携帯HPデザイン管理 | (b) | sin consumidor (`hp/m`) |
| `shop_hp/config.php`, `config_register.php` | ショップページ設定 | (b) | sin consumidor |
| `shop_hp/whatsnew.php`, `whatsnew_register.php`, `whatsnew_delete_register.php` | 新着情報管理 | (b) | sin consumidor |
| `shop_hp/header.php`, `header_register.php`, `header_delete_register.php` | ヘッダ画像管理 | (b) | sin consumidor |
| `shop_hp/company.php` | 店舗詳細管理 | (b) | sin consumidor (los campos extra de `tb_shop` solo los mostraba `hp/m`; la ficha de tienda es de S1) |
| `shop_hp/company_detail.php`, `company_update.php`, `company_register.php`, `company_complete.php` | 店舗詳細 | (b) | sin consumidor |
| `shop_hp/freepage.php`, `freepage_register.php`, `freepage_delete_register.php` | フリーページ管理 | (b) | sin consumidor |
| `digital_catalog/digital_catalog_new.php` + `_frm`, `_register` | フォトギャラリー 新規登録 | (b) | sin consumidor (`hp/user/sc/digital_catalog`; `appview/photo_gallery` no lee estas tablas) |
| `digital_catalog/digital_catalog_list.php` + `ajax_check_star`, `ajax_check_hyouji`, `_update`, `_delete` | 掲載一覧 | (b) | sin consumidor |
| `digital_catalog/digital_catalog_tag.php` + `ajax_tag`, `ajax_search_tags` | カテゴリ管理 | (b) | sin consumidor |
| `category4/index.php` | ホームページ管理 | (b) | sin consumidor |
| `contents/sitemap.php`, `sitemap_edit.php`, `sitemap_confirm.php`, `sitemap_register.php` | サイトマップ管理 | (b) | sin consumidor |
| `contents/contents_list.php` | コンテンツ一覧・検索 | (b) | sin consumidor |
| `contents/contents_detail.php` | コンテンツ登録情報 | (b) | sin consumidor |
| `contents/contents_entry.php`, `_confirm`, `_register`, `_complete` | コンテンツ登録 | (b) | sin consumidor |
| `contents/contents_change_status.php`, `contents_delete_register.php` | コンテンツ情報 | (b) | sin consumidor |
| `contents/contents_recover_confirm.php` | コンテンツ登録情報 | (b) | sin consumidor (además roto en el legacy) |
| `contents/form_config.php`, `form_config_register.php` | コンテンツ検索項目設定 | (b) | sin consumidor (`tb_koumoku` de clientes lo gestiona S2) |
| `page/page_list.php` | ページ管理 | (b) | sin consumidor |
| `page/entry_list.php` | ページ管理 (記事一覧) | (b) | sin consumidor |
| `page/report.php` | ページ管理 (詳細) | (b) | sin consumidor |
| `page/report_entry.php`, `report_entry2.php`, `report_entry_confirm.php`, `entry_register.php`, `entry_delete.php` | 記事登録 | (b) | sin consumidor |
| `page/textlist_entry.php`, `textlist_entry_confirm.php` | テキストリスト登録 | (b) | sin consumidor |
| `pc_shop_hp/config.php`, `config_register.php` | PCホームページ設定 | (b) | sin consumidor |
| `pc_shop_hp/header.php`, `header_register.php` | ヘッダ管理 | (b) | sin consumidor |
| `pc_shop_hp/footer.php`, `footer_register.php` | フッタ管理 | (b) | sin consumidor |
| `pc_shop_hp/report_list.php` | — | (d) | archivo vacío |
| `category4/user_hp/*`, `shop_hp/*`, `recruit/*` | (copias) | (c) | copia antigua de category6 sin enlace |
| `category4/stamp/*` | スタンプ設定 (copia) | (c) | copia; lo vigente es `category3/stamp` (S3) |
| Enlace 不動産管理 | 不動産管理 | (b) | otro sistema (enlace externo) |
| `kiosk/movie_program_*` (7) | 映像管理 | (a) | touchcation fuera de alcance |
| `kiosk/movie_program.php`, `ajax_movie_program.php`, `movie_program_frm_rAJAX.php` | 映像 editor | (a) | touchcation fuera de alcance |
| `kiosk/movie_program_popPre.php` | プレビュー | (a) | touchcation fuera de alcance |
| `kiosk/display_*` (7) | 映像振り分け管理 | (a) | touchcation fuera de alcance |
| `kiosk/screen_saver_*` (7) | 素材 | (a) | touchcation fuera de alcance |
| `kiosk/pic_up.php`, `inc/*`, `xml_up.php`, `xml_info_up.php` | — | (a) | touchcation fuera de alcance |
| `kiosk/obi_sample.php`, `wait_time_sample.php` | 帯/待ち時間サンプル | (a) | touchcation fuera de alcance |
| `signage/_tool.php` | (chmod 777) | (d) | peligroso, sin función |
| `signage/sample.php` … `sample4.php` | (pruebas) | (d) | pruebas de desarrollo |
| `fla/immovables/getFlash.php`, `html/immovables/*` (6) | 不動産 | (d) | micro-sitio de otro sistema (`tb_madori`, `tb_item` no están en el CRM) y `index.php` roto en el legacy |
| `html/recipe/index.php`, `recipe_detail.php` | レシピ | (d) | contenido estático de demostración, sin datos; se rehace solo si el cliente lo pide |

### (f): decisiones técnicas que quitan algo visible (avisadas a S0)

Están dentro de filas «hecho». No son filas descartadas, pero quitan una parte visible:

| # | Dónde | Qué se pierde | Por qué |
|---|---|---|---|
| f1 | 放映素材 (`screen_saver_*`) y reproductor `digitalsignage` | Los 素材 de tipo SWF/FLV no tienen vista previa en 詳細, el reproductor HTML5 los salta y ya no se aceptan subidas `.swf`. | Flash no existe en los navegadores actuales. La ルーレット y la スロット se rehicieron en HTML5. |
| f2 | signage/ サイネージ管理 (ファイル) | La lista blanca de subida no incluye `.swf`. | Igual que f1, y además por seguridad. |

**Dudosas** (clasificadas como (d), por si S0 prefiere preguntar):
- `html/recipe/*`: página estática de demostración sin datos, sin consumidor en la BD.
- El enlace 不動産管理: lleva a otro sistema.

**Pendientes, no descartadas:** las 4 de ビーコン (espera a Japón).

## Repaso en navegador con los datos aleatorios de S0 (:8081, `CRM_SEED=20261130`)

S0 cargó en `crmsystem2`, encima de DemoSeeder, los datos aleatorios de núcleo, clientes, promoción y contenido:
- 59 オススメ y 68 求人;
- 51 素材, 29 プログラム y 29 ディスプレイ;
- 38 tarjetas con 1189 accesos;
- 49 ICカード, 22 端末, 75 tiradas y 9 tiendas.

No se volvió a sembrar. Solo se creó la ディスプレイ QA-contenido 30, borrada después desde la pantalla.

### Master

**マイページ: 139 pantallas sin fallos.** Sin errores de JS, recursos 4xx ni imágenes rotas.
- Portada; las 5 secciones de マイコレ; ガチャリン; 職種 (2 páginas); alta de 求人.
- オススメ, páginas 1 a 7.
- 求人: páginas 1 a 8, `kensu` 50 y 100, y detalle y edición de los 56 求人 vigentes.

**category7: 236 pantallas.**
- Pantallas recorridas:
  - portada; ICカード 端末 y カード (con varias páginas); ペーパーサイネージ (listado, páginas y alta);
  - 放映素材 de los 11 displays, más alta y borrados;
  - プログラム y ディスプレイ (3 páginas y alta);
  - detalle y edición de los 39 素材, 26 プログラム y 20 ディスプレイ vigentes;
  - 集計 de las 34 tarjetas.
- **Fallo de paridad encontrado y arreglado:** 61 respuestas eran 404, todas en la edición de un 素材, プログラム o ディスプレイ de otra tienda.
  - El legacy tampoco deja editarlos, ni al master: `*_update.php` hace `header("Location: ../index.php")` si `tb_shop_cd` no es el de la sesión.
  - Pero el detalle enseña 「編集する」 y el legacy lleva a la portada de 端末管理, no a una página de error.
  - **Arreglado:** trait `Terminales\Concerns\RejectsForeignShop` en los tres controladores. Si el registro es de otra tienda, redirige a `system/category7/index.php`; si no existe, sigue el 404. Prueba: `Terminales/SignageOtraTiendaTest.php`. :8081 lo tendrá cuando S0 integre la rama.
- El resto sin fallos.

**Reproductores: 68 comprobaciones.**
- `digitalsignage/index2.php` de los 20 displays vigentes, en su tienda: 200, sin errores de JS ni imágenes rotas.
- XML de las 26 プログラム: 200. El 22 es システム内蔵 y sale vacío, igual que `xml_up.php` sin datos.
- `floormap.xml`, los sondeos `ajax_xml_check*`, `ajax_display_config_check*` y `ajax_network_check`, ルーレット y スロット.
- `signage/view/index.php` y `ajax.php` de los 14 terminales.
- No se lanzaron los crawl de impresión de cupones: marcan cupones como impresos y esos datos no son QA. Están cubiertos por CouponPrintTest y por el recorrido.

**Flujo con JS:** ディスプレイ QA con la プログラム aleatoria 21, que tiene 7 素材: dos sin imagen, uno de baja y cuatro con imagen.
- El reproductor rota entre las imágenes (50 → 35 en 12 s) y se salta las que no tienen imagen y la de baja.
- Sin errores. Borrada después.

**signage/: 22 pantallas en 200.** Inicio, 端末, paquetes, vista previa, ciclos de 6 paquetes, contenidos de 4 tallas de imagen y 4 de vídeo, ファイル y お問い合わせ.

**CSV de ペーパーサイネージ:** todos los accesos (47 KB) y los de una tarjeta, con `text/x-csv; charset=Shift_JIS`.

### Perfiles

**`tencho_umeda` (店長 de 梅田店):**
- Entra a マイページ y 端末管理, y edita los registros de su tienda (プログラム 3 y ディスプレイ 3).
- signage/: 403.
- Editar el 求人 de otra tienda: 404. Es el cierre del IDOR de la fase de endurecimiento (`seguridad-contenido.md`).

**`qa_partial`:**
- 403 en editar 求人, 職種 y signage/.
- Entra a オススメ, 一覧 de 求人 y 端末管理.

Los dos perfiles cuadran con el recorrido automático.
