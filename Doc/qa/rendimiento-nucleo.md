# Rendimiento del núcleo con volumen (S1): fase de endurecimiento, Tarea B

S1, 2026-11-30, sobre `laravel13` (con el `VolumenSeeder` de S2, adf4d97) más la Tarea A de S1. BD del worktree: `crmsystem2_nucleo`.

## Volumen

Se usa el `VolumenSeeder` de S2, en 50 s:

| Tabla | Filas |
|---|---|
| `tb_customer` | 50.000 (27.482 en la tienda 1) |
| `tb_raiten_rireki` | 496.777 |
| `tb_customer_sub` | 1,7 M |
| `tb_point_log` | 298.186 |
| `tb_yoyaku` | 20.000 |

El núcleo no tiene tablas grandes propias. Las tiendas, las áreas, los permisos y la configuración son decenas de filas. La única pantalla del núcleo que recorre datos de volumen es la portada de 顧客管理/販売促進管理, por el contador de socios de `inc/entry_counter.php`.

## Cómo se mide

`tests/Rendimiento/medir-nucleo.php`, fuera de las suites de Pest, con la misma mecánica que `medir-operaciones.php` de S5:

```
bash scripts/en-docker.sh php -d memory_limit=1G tests/Rendimiento/medir-nucleo.php [filtro]
MEDIR_SQL=1 …   # además lista todas las consultas de cada petición medida
```

Cada petición pasa por el kernel HTTP con la sesión real del formulario de login, primero como master y luego como un staff de la tienda con más socios. Se hace una petición de calentamiento y se mide la segunda: tiempo total, consultas, la consulta más lenta, memoria pico y tamaño.

## Resultados

| Pantalla | Antes | Después |
|---|---|---|
| master: category1 (contador) | 131 ms · 18 consultas · 9 × `count(*)` de 6–18 ms | **58 ms · 10 consultas · 1 consulta de 14 ms** |
| master: category3 (contador) | 145 ms · 39 consultas | **72 ms · 31 consultas** |
| tienda: category1 (contador) | 124 ms · 18 consultas | **69 ms · 10 consultas** |
| tienda: category3 (contador) | 138 ms · 32 consultas | **56 ms · 24 consultas** |

Sin cambios porque ya iban bien:

| Pantalla | Tiempo | Consultas |
|---|---|---|
| login (GET) | 21 ms | 0 |
| システム選択 (master / tienda) | 85 / 67 ms | 3 |
| category0 / 5 / 6 / 7 | 39–65 ms | 5–11 |
| 店舗情報管理: lista / detalle / formulario | 51 / 62 / 77 ms | 27 / 8 / 25 |
| 店舗グループ, エリア管理, 権限管理, ショートカット管理 | 40–80 ms | 5–23 |
| 機能設定, 基本情報確認・変更 | 84 / 42 ms | 13 / 5 |
| `zip.php`, `graph_pie.php`, お問い合わせ | 21 / 24 / 58 ms | 1 / 0 / 1 |

Ninguna consulta pasa de 20 ms. La memoria pico de cada petición no llega a 0,3 MB. No hay CSV ni PDF en el núcleo.

## Cambio aplicado

**Contador de socios de las portadas** (`CategoryTopController::entryCounter`). Hacía 9 `count(*)` sobre `tb_customer`: total, mes y día por alta, 退会 y 不達, y cada uno recorría la tabla. Ahora es una sola pasada con `count(*) FILTER (WHERE …)` y los mismos filtros y bindings. Las fechas vacías o no numéricas siguen sin entrar en el mes ni en el día.

La prueba `CategoryTopTest` («el contador de socios da los 9 valores del legacy…») fija los 9 números con casos límite, como master y como staff de tienda:

- fechas en texto no numérico;
- registros borrados;
- no socios;
- otra tienda.

Pasó con la implementación anterior antes del cambio, y comprueba que ahora hay una sola consulta a `tb_customer`.

El coste crece con el número de socios. Con 500.000, por estimación lineal (no medido), antes serían 9 recorridos (≈1 s) y ahora uno (≈0,15 s). No hace falta índice, porque el contador recorre la tabla entera de todos modos.

## Visto y no cambiado

- **`admin_master` se lee unas 20 veces por pantalla** (el menú lateral evalúa sus condiciones con `AdminMaster::current()`). Cuesta unos 0,3 ms cada vez, unos 6 ms por pantalla. No se cachea: varios módulos actualizan `admin_master` con `DB::table()->update()` y siguen leyendo en la misma petición, y una caché por petición les daría datos viejos. Si algún día hace falta, se puede cachear `current()` por petición y borrar esa caché en cada escritura de `admin_master`.
- **Índices:** ninguno propuesto. Las consultas del núcleo van por clave primaria o sobre tablas pequeñas.

## Consultas fijas del layout y del menú (pedido de S0, 2026-11-30)

S3 midió unas 30 consultas fijas por pantalla que no eran de la lista, sino del layout y del menú. Con `MEDIR_SQL=1` se ven dos causas:

- `admin_master` se leía unas 15 veces por pantalla, por las condiciones del menú (`*.enabled`), `LegacyUi` y los títulos;
- `contents_master` se leía unas 5 veces.

Además, el árbol de エリア (`AreaTree` y `LegacyHtml::areaOptions`) hacía dos consultas por área: hijas y `exists`.

### Cambios

- **`App\Services\Nucleo\RequestMemo`** (binding `scoped`): `AdminMaster::current()` y `ContentsMaster::entryRow()` (y con él `text()`/`int()`) se leen **una vez por petición**.
  - Cada llamada recibe su propia copia del modelo, así que modificarla no afecta a las demás.
  - **No hay caché entre peticiones.** Con PHP-FPM cada petición empieza de cero; en Octane y en los jobs de la cola, Laravel vacía los `scoped`.
  - Dentro de la petición, cualquier sentencia que no sea `SELECT` vacía el memo entero (escucha `QueryExecuted`), y también cualquier `ROLLBACK`. Así lo cubren también los `DB::table('admin_master')->update()` de los módulos sin tocar su código. Una lectura posterior nunca ve un valor viejo.
  - `LegacyUi` ya no guarda su propia copia de `admin_master`, que antes no se invalidaba.
  - Los permisos (`Kengen`, ya `scoped`) y las tiendas del staff no cambian: no salían repetidos en la medición.
- **`AreaTree`**: una sola consulta a `tb_area` por árbol pintado, y el árbol se arma en memoria con la misma semántica del SQL:
  - `disp_flg <> '9'` deja fuera los NULL;
  - `flg = '1'`;
  - la raíz es `pid` NULL o < 1;
  - `exists` cuenta cualquier fila, también las borradas u ocultas;
  - el orden es `row_lis` y, en caso de empate, `cd` (antes un empate salía en orden indefinido).

  `LegacyHtml::areaOptions()` usa el mismo árbol. El HTML de 店舗一覧, エリア管理, エリア編集 y 店舗フォーム sale idéntico byte a byte con los datos de desarrollo, salvo el token CSRF.

### Antes y después (consultas por petición)

| Pantalla | Antes | Después |
|---|---|---|
| category3 (master / tienda) | 31 / 24 | **7 / 7** |
| category1 (master / tienda) | 10 / 10 | **8 / 8** |
| 店舗情報管理 lista | 27 | **10** |
| 店舗フォーム | 23 | **7** |
| エリア管理 | 23 | **7** |
| 機能設定 | 13 | **10** |
| 予定配信 / 過去配信 / ポイントルール (promoción, medidas por S3) | 36 / 38 / 31 | **10 / 10 / 8** |
| システム選択, category0/5/6/7, 権限管理 | 3–6 | igual |

Los tiempos van de 40 a 70 ms y casi todo es render de Blade. En las pantallas de promoción, S3 midió con más datos propios de su módulo: el número de consultas del layout no depende del volumen.

### Pruebas

- `tests/Feature/Nucleo/RequestMemoTest.php`:
  - la portada de 販売促進管理 (el menú más largo) no pasa de 8 consultas, ni para master ni para un staff de tienda, y lee `admin_master` una sola vez;
  - una escritura o un ROLLBACK en la misma petición vacía el memo;
  - cada llamada recibe su copia;
  - lecturas y escrituras se distinguen bien (también `WITH … UPDATE`).
- `tests/Feature/Nucleo/AreaTreeTest.php`: compara las opciones y el dTree con el algoritmo SQL anterior (copiado en la prueba) sobre áreas con casos raros:
  - anidadas;
  - ocultas;
  - borradas;
  - `disp_flg` NULL;
  - `pid` 0, NULL y negativo;
  - padre inexistente.

  También comprueba que cada árbol hace una sola consulta y qué tiendas quedan «sin área».
