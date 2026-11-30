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
