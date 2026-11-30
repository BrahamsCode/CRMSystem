# Rendimiento con volumen: 顧客管理, 売上管理, 予約管理 y 勤怠 (S2)

**Fase de endurecimiento, tarea B** ([fase-endurecimiento.md](../planificacion/fase-endurecimiento.md)). Medido el 2026-11-30/12-01 sobre `laravel13` 5e4850c + los arreglos de esta tarea, en la BD del worktree `crmsystem2_clientes`.

## Volumen

- **`VolumenSeeder` (S2, `database/seeders/Volumen/`):** 4 tiendas con 4 empleados, 50.000 socios, 496.719 visitas con su venta (1,71 M filas de `tb_customer_sub`), 298.086 puntos, 20.000 reservas en 5.665 franjas. Tarda 51 s.
- **`OperacionesVolumenSeeder` (S5):** 勤怠 de 3 años para las pantallas de `working`.
- **Sin índices:** el esquema del legacy (`pgsql-schema.sql`, el de producción) no tiene ningún índice en `tb_customer`, `tb_raiten_rireki`, `tb_customer_sub`, `tb_point_log`, `tb_yoyaku*` ni `tb_staff` (solo 6 en toda la BD). Toda consulta sobre esas tablas es una lectura completa.

## Cómo se mide

`tests/Rendimiento/medir-clientes.php` (fuera de las suites de Pest, mismo método que el de S5):

```
bash scripts/en-docker.sh php -d memory_limit=2G tests/Rendimiento/medir-clientes.php [filtro] [todo]
```

- Cada petición pasa por el kernel HTTP con la sesión del master: una de calentamiento y la segunda, medida.
- Toma tiempo, número de consultas, la consulta más lenta, memoria pico de PHP y tamaño de la respuesta.
- `statement_timeout` de 60 s: una consulta colgada sale como 500 en vez de bloquear la medición.
- `todo` añade el CSV de todas las visitas (unos minutos).
- Los tiempos tienen ±30 % de ruido: otras sesiones pasan sus suites en el mismo Docker.

## Resultados

«Antes» = código de `laravel13` 5e4850c. «Consulta» = la más lenta de la petición.

### Lo que se arregló

| Pantalla | Antes | Después | Causa y arreglo |
|---|---|---|---|
| 顧客検索 (`customer_list.php`), página 1 / 2 | 870 ms / 1.209 ms | 190–260 ms | El 来店回数 de cada fila era una subconsulta en el `SELECT`, y PostgreSQL la evaluaba también en las filas que salta el `OFFSET`; cada una recorría las 500.000 visitas. **Ahora:** primero la página y después una sola consulta agrupada para sus cd. El legacy también contaba solo las filas mostradas. (`CustomerListService::page`) |
| 顧客検索, página 2000 | **no termina** (>10 min) | 193 ms | Lo mismo: 20.000 subconsultas por petición. |
| 顧客 CSV (この条件でCSV出力する), 50.000 socios | 7,2 s, 206 consultas | 1,2 s, 208 consultas | `lazy(500)` paginaba con `OFFSET` y repetía la consulta ordenada en cada lote. **Ahora:** `ServerCursor` (cursor de servidor `DECLARE … CURSOR` + `FETCH 500`): una sola ejecución y memoria acotada. 15,7 MB pico (la mitad es el CSV que guarda el medidor). |
| 顧客 DM用 CSV | 7,8 s | 0,2 s | Igual. |
| csv_export.php (volcado de maestras, `nucleo.maintenance`) | — | — | Mismo cambio a `ServerCursor` (no medido: tablas pequeñas). |
| ポイント履歴 CSV (298.086 filas) | **110 s**, 599 consultas | 2,3 s | Igual: `lazy(500)` con `OFFSET` hasta 300.000. |
| csv出力 来店 CSV, bloque de 1000 visitas | **53,6 s**, 1.012 consultas | 0,48 s, 16 consultas | N+1 heredado: dos consultas por visita sobre `tb_customer_sub` (1,7 M filas, sin índice). **Ahora:** por bloques de 1000, dos consultas para los 追加情報 del bloque y la principal con `ServerCursor` (antes `cursor()` de PDO, que trae todo el resultado a memoria del cliente). (`VisitCsvService::prefetch`) |
| csv出力 来店 CSV, bloque de 5000 | (≈4,5 min estimado) | 1,0 s | Igual. |
| csv出力 来店 CSV, todas las visitas (496.719) | (≈7 h estimado) | 70,6 s, 989 consultas | Igual. Pico de 135 MB, casi todo el CSV de 70 MB que guarda el medidor; en una descarga real sale por bloques de 200 líneas. |

Pruebas: `CustomerListTest`, `VisitCsvTest` y `PointSettingTest` siguen en verde con el mismo contenido. Nueva: `ServerCursorTest` (orden, lotes, una sola consulta principal, dentro de una transacción y cortado a medias).

### Lo que ya iba bien (< 1 s)

| Pantalla | Tiempo | Consultas | Consulta más lenta |
|---|---|---|---|
| ficha del socio (pestañas 1, 8–14) | 70–130 ms | 23–30 | 19 ms (ポイント, pestaña 8) |
| 来店処理: pantalla / búsqueda por teléfono / 来店履歴 | 75 / 38 / 58 ms | 10 / 4 / 4 | 24 ms |
| ポイント履歴 (pantalla) | 190 ms | 13 | 110 ms |
| 顧客情報集計 | 240 ms | 8 | 26 ms |
| 集計 point1 / stamp1 / point2 mes / point2 años | 185 / 95 / 67 / 266 ms | 5 | 211 ms |
| csv出力 (pantalla), ランク一覧 | 137 / 81 ms | 35 / 14 | 60 ms |
| スタッフ別集計 1 mes / 1 año | 614 / 711 ms | 6 | 225 ms |
| 日報 1 mes (tienda) | 770 ms | 8 | 221 ms |
| 売上データ作成 (pantalla) | 72 ms | 11 | — |
| 予約表 día / 月間 / 週間 | 80–140 ms | 11 | — |
| 新規予約リスト, 店舗毎予約数, 予約一覧 calendario | 33 / 37 / 89 ms | 4 / 6 / 33 | 8 ms |
| 予約一覧出力 print / CSV | 31 / 11 ms | 7 | 4 ms |
| 勤怠一覧 calendario, スタッフ一覧, 集計一覧, CSV | 46 / 79 / 90 / 7 ms | 5–13 | — |
| 顧客ランク振り分け (`clientes:asignar-rangos`), por rango | 91 ms (金額) / 163 ms (来店) | 1 UPDATE | — |

No había N+1 en estas pantallas. Las 30–48 consultas del 顧客検索 y del csv出力 son las maestras del buscador (grupos, 来店動機, rangos, áreas…), cada una de pocos ms. La más lenta es el `MIN(raiten_time)` del selector de años (55 ms). No se toca.

### Por encima de 1 s sin arreglo en el código

| Pantalla | Tiempo | Por qué |
|---|---|---|
| 売上データ削除 (`karute_delete_list.php`), cualquier página | 0,8–1,2 s | Cruce de `tb_customer_sub` consigo misma (fila 合計 con su fila スタッフ) más el `count(*)` del paginador: dos lecturas completas de 1,7 M filas. Con índice, ver la propuesta 1. |
| 日報・週報・月報, 1 año de 全店舗 | 1,2 s | Agregación de un año de ventas de las 4 tiendas (≈125.000 cuentas). Una vez por consulta, aceptable. Los índices de la propuesta 1 la **empeoran** (230 → 367 ms, cambia el plan), así que no se propone ninguno para ella. |
| 顧客 CSV, 50.000 socios | 1,2 s | Es la descarga de 5,7 MB, en streaming. Correcto. |

## Índices (decisión de S0, 2026-12-01)

Medidos con `	iming` en `crmsystem2_clientes`, primero dentro de una transacción con `ROLLBACK` y después con los índices ya creados.

| # | Índice | Consulta | Sin → con | Crear | Decisión |
|---|---|---|---|---|---|
| 1 | `tb_customer_sub (tb_customer_cd, category_inner_group)` y `tb_customer_sub (tb_search_form_cd, int_data)` | 売上データ削除 (lista y `count`) | 610 ms → 155 ms | 480 ms + 440 ms | **Aplazado:** empeora el 日報 de un año (230 → 367 ms, cambia el plan). Se vuelve a medir con el volcado real. |
| 2 | `tb_raiten_rireki_user_cd_idx` = `tb_raiten_rireki (user_cd)` | 来店回数 de una página del 顧客検索 / visitas de un socio | 36 ms → 2–3 ms / 15 ms → 2 ms. Pantalla 来店履歴 (`ajax_raiten_list.php`): 58 ms → 15 ms | 87 ms | **Creado** |
| 3 | `tb_customer_token_md5_idx` = `tb_customer (md5(cd \|\| ':' \|\| touroku_date))` | Token de マイコレ en `r/index.php?token=` y `ajax_reserveRegister.php` (`r/` y `reserve/`) | 27 ms → 0,1 ms (lectura de los 50.000 socios → `Bitmap Index Scan`) | 44 ms | **Creado.** Las dos consultas usan `Customer::TOKEN_EXPRESSION`, la misma expresión del índice. |

Cómo se aplican:
- **Desarrollo y pruebas:** migración `database/migrations/2026_12_01_000000_clientes_indices.php` (`CREATE INDEX CONCURRENTLY IF NOT EXISTS`, `$withinTransaction = false`).
- **Producción:** `database/sql/indices-produccion.sql`, el mismo SQL e idempotente, a mano después de restaurar el volcado (`DESPLIEGUE.md` §9). En la BD del legacy no se corre `migrate`.

Prueba: `tests/Feature/Customers/IndicesTest.php`. Comprueba que existen los índices, que el plan de la consulta del token usa el suyo y que el SQL de producción coincide con la migración.

## CSV: charset declarado

Todos los CSV de S2 salen en SJIS-win. Se revisó la cabecera de cada uno:
- `text/x-csv; charset=Shift_JIS`: clientes, DM, csv_export, 来店 CSV y 予約一覧.
- `application/octet-stream`, sin charset: ポイント履歴 y 予約機種一覧.
- Dos declaraban UTF-8, porque Symfony añade `charset=UTF-8` a los `text/*` sin charset: la ひな形 de 一括付与 (`text/csv`) y el CSV de 勤怠 (por defecto de `LegacyCsv`). Ahora declaran `Shift_JIS`; probado en `F4PointsTest` y `WorkingSummaryTest`. S1 corrige además el valor por defecto de `LegacyCsv`.

## Nota sobre `r/` (revisión cruzada S5 #5)

El `throttle` de `index.php` y `check.php` lo hace S4 (reparto de S0). Buscar el socio por token sin recorrerlos todos, con el mismo resultado, solo es posible con el índice 3: el md5 no se invierte, y deducir `touroku_date` de las 10 primeras cifras del `cd` no vale para los socios importados.
