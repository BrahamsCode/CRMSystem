# Revisión cruzada de seguridad — contenido, terminales y señalización (S4)

**Quién y cuándo:** S5, 2026-11-30, sobre `laravel13` 5e4850c. **Solo lectura:** no se arregla nada.

**Encargo de S0:** buscar lo que no cubre `Doc/qa/seguridad-contenido.md` (S4, 19 filas), con los 8 puntos de `Doc/planificacion/fase-endurecimiento.md`.

**Alcance:**
- **Panel:** マイページ (`Admin/Mypage`, `Services/Mypage`), 端末管理 (`Admin/Terminales`, `Services/Terminales`) y la señalización `signage/` (`Admin/Senalizacion`, `Services/Senalizacion`).
- **Rutas públicas:** `routes/publico/senalizacion.php` (`digitalsignage/`, `signage/view`, `signage/upload`, XML de `hp/uploads/c7/display/`).
- **Bloques de promoción de S4:** F6 アンケート, F7 来店履歴, M7 QR y M8 DM. Ya los repasé en `revision-cruzada-promocion.md` (filas 9-17): aquí solo M8 (PDF) y lo público. M5 プッシュ tiene sus hallazgos allí (#1, #2, #7).

**Cómo verlos fallar:** `tests/Feature/Operaciones/RevisionCruzada/ContenidoTest.php` (#1 y #2). Describen el comportamiento propuesto y hoy fallan (verificado con `REVISION_CRUZADA_CONTENIDO_PENDIENTE = false`). Van saltadas.

## Resumen

| Riesgo | Hallazgos |
|---|---|
| alto | 0 |
| medio | 1 (#1) |
| bajo | 2 (#2, #3) |
| falso positivo / sin riesgo | 10 (#4-#13) |

El informe de S4 es sólido: no encontré agujeros nuevos en el panel. Los permisos de マイページ están en el servidor, el 求人 está cerrado por tienda y la señalización `signage/` es solo del master (el Gate va en el constructor de `SignageController`).

Lo único de peso es una **inexactitud** en su fila 14 (#1): un sondeo público sí modifica datos.

## Hallazgos

| # | archivo:línea | tipo | riesgo | cómo reproducirlo |
|---|---|---|---|---|
| 1 | `app/Services/Senalizacion/CouponPrintCrawler.php:128-155` (`mycoupon`), ruta pública `digitalsignage/ajax_kaiin_mycoupon_print_crawl.php` — **S4** | Escritura sin autenticación (contrato) | medio | La fila 14 de `seguridad-contenido.md` dice que los sondeos de cupones «solo leen: no emiten ni marcan nada», pero este **marca como usados** (`CouponService::markUsed`) los cupones que un socio mandó a imprimir desde マイページ (`print_flg = <tienda>`). Lo hace igual que el legacy, y `CouponPrintTest` ya lo prueba.<br>Basta `GET /digitalsignage/ajax_kaiin_mycoupon_print_crawl.php?shop_cd=1&KaiinMycouponPrint_kanshi_time=0`, sin sesión: devuelve el HTML de los cupones en cola del último socio y los consume. El reproductor de la tienda ya no los imprime y el socio los pierde. Prueba #1.<br>**Propuesta:** contrato, no se toca. Corregir la fila 14 de S4 y añadirlo a `para-japon.md` §2 junto a «`signage/view` es público», con la misma propuesta: limitar por terminal registrado (token del reproductor).<br>**Arreglado (S4, 2026-11-30):** contrato intacto; el sondeo solo responde con el `display_cd` de un display cuyo programa imprime マイページ (la condición con la que el reproductor lo lanza). Fila 14 de `seguridad-contenido.md` corregida y línea en `para-japon.md` §2. Prueba en `Senalizacion/CouponPrintTest` («revisión cruzada #1»). |
| 2 | `routes/modulos/terminales.php:20, :44, :66` (▲▼ de 素材, 電子看板 y ICカード端末) — **S4**; también `routes/modulos/operaciones.php:25, :32` (スタッフグループ y シフト区分) — **S5** | CSRF en GET | bajo | Las flechas ▲▼ cambian `rank` con un **GET**, así que no pasan por el token CSRF. Un enlace en otra web, abierto con la sesión iniciada, reordena la lista (las cookies `SameSite=Lax` sí viajan en una navegación de primer nivel). Solo cambia el orden. **Paridad:** el legacy hace lo mismo con enlaces. Prueba #2. **Propuesta:** pasarlas a POST con `@csrf` (botón en un formulario) cuando se toque la UI. Las dos mías las anoto en `S5-operaciones.md`.<br>**Documentado (S0, 2026-11-30):** se quedan en GET por paridad (riesgo bajo, solo reordenan). Fila 20 de `seguridad-contenido.md`. La prueba #2 sigue saltada como propuesta. |
| 3 | `app/Services/Mypage/RecommendationService.php:51` (`find`) y `RecommendationRequest::recommendationData` — **S4** | Acceso entre tiendas | bajo | Quien no es master pero tiene 1016 編集 abre y modifica cualquier オススメ, también las de otra tienda o de 全店舗. Al guardar, la tienda se fuerza a la suya: una オススメ de 全店舗 del master **pasa a ser solo de su tienda** y deja de salir en las demás. **Paridad:** `recommend.php` lista todas las filas con 修正 y manda un hidden con la tienda de la sesión. **Documentado.** Si Japón quiere cerrarlo, el mismo criterio que 求人 (fila 2 de S4).<br>**Documentado (S4):** paridad, fila 21 de `seguridad-contenido.md`. |
| 4 | `resources/views/publico/senalizacion/player.blade.php:160, :246, :254`, `roulette.blade.php:36`, `slot.blade.php:23` | XSS reflejado | — | **Falso positivo.** `shop_cd`/`display_cd` de la petición van dentro de cadenas JS y de `content=` con `{{ }}`: `"`, `<` y `'` salen como entidades, que no se decodifican dentro de `<script>`. No se puede cerrar la cadena. |
| 5 | `app/Http/Controllers/Publico/Senalizacion/SignageUploadController.php` | Path traversal | — | **Falso positivo.** Rechaza `..` y solo lee del disco public bajo `signage/upload/` (fila 15 de S4, confirmada). |
| 6 | `app/Services/Promotions/DmLabelPdf.php:100` (M8) | Inyección HTML en mPDF / SSRF | — | **Falso positivo.** Las etiquetas usan `WriteText()` (texto plano, sin interpretar HTML): un `<img src=…>` en la dirección de un socio no se pide. |
| 7 | `resources/views/admin/terminales/paper-cards/edit.blade.php:44` (`value="{!! $card->url !!}"`) | XSS | — | **Falso positivo.** La URL se guarda con `htmlspecialchars(ENT_QUOTES)`, como el legacy (`PaperCardService::url`): no puede cerrar el atributo. |
| 8 | `resources/views/admin/mypage/recommendations/index.blade.php:254, :278, :310` | XSS | — | **Falso positivo.** `title`, `link` y `pic_link` se guardan con `LegacyText::input()` (`RecommendationService::save`). |
| 9 | `app/Services/Mypage/AppImageUploader.php`, `AppImageFiles::readTemp` (マイコレ) | Subida / path traversal | — | **Falso positivo.** Extensión en lista blanca, recorte con GD, nombre temporal generado y validado con `TEMP_NAME_PATTERN` antes de leerlo. |
| 10 | `app/Http/Controllers/Admin/Senalizacion/*` | Permisos | — | **Correcto.** Todas heredan de `SignageController`, que hace `Gate::authorize('senalizacion.manage')` (master) en el constructor; en Laravel 13 el controlador se crea después del middleware `auth`. |
| 11 | `app/Http/Controllers/Admin/Mypage/LotteryController.php` (ガチャリン) | Permisos | — | **Paridad.** Sin permiso en el servidor, como el legacy (`kujibiki_config.php` no mira `cKengen` y su menú está comentado: se entra por URL). |
| 12 | `app/Http/Controllers/Admin/Terminales/PaperCardController.php` (ペーパーサイネージ) | Acceso entre tiendas | — | **Paridad.** Las tarjetas son de toda la empresa (sin `tb_shop_cd` en el filtro del legacy). El nombre del JPG de descarga se limpia de `"`, `/` y `\`. |
| 13 | `app/Services/Terminales/*Shop*::scope` + `SignageDisplayRequest` (`tb_c7_movie_program_cds`) | Acceso entre tiendas | — | **Ya documentado por S4** (fila 11): el filtro del legacy no filtra nada, así que se puede asignar el programa de otra tienda. Sin nada nuevo. |

## Para S0

- **S4:**
  - #1: corregir la fila 14 de su informe y añadir la línea en `para-japon.md` §2.
  - #2: propuesta, cuando se toque la UI.
  - #3: documentado.
- **S5 (yo):** el ▲▼ GET de スタッフグループ y シフト区分 (#2) queda anotado en mi archivo como propuesta. Lo cambio si S0 lo aprueba: es un cambio de UI pequeño (enlace → formulario POST).
