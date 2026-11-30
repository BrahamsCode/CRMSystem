# Rendimiento con volumen: contenido y lo tomado de promoción (S4)

**Fase de endurecimiento, tarea B** (`Doc/planificacion/fase-endurecimiento.md`), 2026-11-30.

## Condiciones de la medición

- **Datos:** BD `crmsystem2_contenido` con el `VolumenSeeder` de S2: 4 tiendas, 50.000 socios, 498.495 visitas (`tb_raiten_rireki`), ~300.000 puntos y 20.000 reservas.
- **Cómo:** `storage/app/medir-s4.php` (fuera de git). Recorre las pantallas como master dentro del contenedor `app`, con PHP 8.5 y PostgreSQL del stack de desarrollo. Mide el tiempo de la petición completa (vista incluida), el número de consultas y el pico de memoria.

## Qué se midió y qué no

Se midieron las pantallas de S4 que crecen con socios o visitas: 来店履歴 (F7), DM (M8), ICカード 会員検索, プッシュ集計 y 過去配信.

No se pudo medir con volumen:
- **アンケート, ペーパーサイネージ 集計 y señalización:** dependen de tablas que el seeder no llena (`tb_c3_anketo*_sub`, `url_transfer_data`, `signage_web_*`).
- **Conclusión por revisión de código:**
  - Sus CSV usan `cursor()` + `StreamedResponse` (ペーパーサイネージ).
  - El CSV de アンケート es un resumen agregado de pocas líneas.
  - Las listas van paginadas con `LIMIT`.

## Resultados (antes → después)

| Pantalla | Antes | Después | Consultas | Pico de memoria | Notas |
|---|---|---|---|---|---|
| 来店履歴一覧 (`visit_stats2`), 当日 / 今月 / 今年 / 全て | 0,19–0,72 s | 0,21–0,69 s | 34–38 | ≤ 1,6 MB | La primera petición incluye compilar la vista. Lista paginada |
| 来店履歴 日別 (`day_visit_list`), 今年 | **6,68 s** | **0,32 s** | 33 | 34 MB | Arreglado (ver abajo). Sin hora elegida, pinta la lista entera de visitantes del periodo (7 MB de HTML con este volumen), como el legacy (`day_visit_list.php` sin `LIMIT` cuando `hhh` está vacío) |
| 個別来店履歴 (`store_visit_list`), 今年 | **1,15 s** | **0,52 s** | 32 | 64 MB | Arreglado (misma causa). 14 MB de HTML: lista completa, como el legacy |
| CSV de visitas (`csv_download`), todo el periodo | 1,61 s | 1,67 s | 2 | 6,7 MB | Ya era `cursor()` + `StreamedResponse`: 14 MB de CSV con memoria constante |
| CSV por tienda (`storecsv_download`) | 0,06 s | 0,06 s | 2 | 0,1 MB | Agregado |
| CSV diario (`daycsv_download`), 今年 | **6,59 s** | **0,17 s** | 3 | 13,5 MB | Arreglado (misma causa) |
| DM 顧客一覧, búsqueda sin filtros (50.000) | 0,28 s | — | 68 | 1,9 MB | Paginada (100 por página) |
| DM ラベル PDF, 50.000 socios | 1,66 s | — | 1 | 88 MB | Lee con `cursor()`. El PDF (3,9 MB) se arma en memoria; cabe en el `memory_limit` de producción (512M) |
| ICカード 会員検索, «山» (8.355 socios) | 0,07 s | — | 1 | 2,5 MB | Con criterio. Sin criterio, la pantalla no busca (igual que el legacy) |
| ICカード カード管理 | 0,06–0,11 s | — | 6–7 | 0,6 MB | |
| プッシュ集計 / 過去配信内容一覧 | 0,32 s / 0,08 s | — | 35 / 33 | ≤ 1,5 MB | Paginadas |

No hay N+1: el número de consultas no depende del volumen. Son las del layout y la pantalla, entre 32 y 38.

## Arreglo: conteo por franjas (`VisitStatsService::countRanges` / `countRangesByShop`)

**Causa.** 日別 de un año cuenta 365 franjas (días de negocio 05:00→04:59). Cada franja era una columna `SUM(CASE WHEN <raiten_time> BETWEEN ? AND ? …)`, y `<raiten_time>` es a su vez un `CASE` con expresión regular. Con 500.000 visitas eso son ~180 millones de evaluaciones en una sola consulta: 6,4 s.

**Arreglo.**
- Cuando las franjas están ordenadas y no se solapan (siempre en 日別, 個別 y el CSV diario), se cuenta en una pasada con `width_bucket(<raiten_time>, ARRAY[límites])` y `GROUP BY` del cubo (y de la tienda en 個別). Los huecos entre franjas son cubos propios que no se cuentan.
- Si alguna llamada pasa franjas solapadas, se usa la forma anterior.
- El resultado es idéntico: el HTML de 日別 y de 個別 sale con los mismos bytes antes y después.

**Prueba.** `VisitStatsTest` → «rendimiento: countRanges por width_bucket…» (franjas seguidas, con hueco, solapadas y por tienda).

## Índices

No hace falta ninguno: tras el arreglo, nada de S4 pasa de 1 s salvo el CSV completo de visitas (1,7 s por 14 MB, en flujo).

Un índice sobre `raiten_time` no se aprovecharía mientras el filtro sea el `CASE … ~ '^[0-9]+$'` del legacy (la columna es texto). Si en producción el CSV de visitas crece mucho, la propuesta para S0 es un índice de expresión `(shop_cd, (raiten_time::bigint))` junto con un filtro que lo use, medido antes.

## Pendiente

- **Volver a medir con datos reales** cuando llegue el volcado de producción, sobre todo アンケート (respuestas) y ペーパーサイネージ (`url_transfer_data`).
- **Listas completas de 日別 y 個別 sin hora elegida:** con 50.000 socios por año salen 7–14 MB de HTML, igual que el legacy. Si Japón lo nota, la mejora natural es paginarlas como cuando hay hora elegida, pero eso cambia la pantalla y queda para la fase de rediseño.
