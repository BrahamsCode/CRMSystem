# Rendimiento con volumen — operaciones e integraciones (S5)

**Fase de endurecimiento, tarea B** (`Doc/planificacion/fase-endurecimiento.md`). Medido el 2026-11-30 sobre `laravel13` adf4d97 + tarea A (306ac5c), en la BD del worktree `crmsystem2_operaciones`.

## Volumen

- **`VolumenSeeder` (S2):** 50.000 socios, 496.785 visitas, 1,7 M filas de `tb_customer_sub`, 298.138 puntos y 20.000 reservas.
- **`OperacionesVolumenSeeder` (S5, nuevo, `database/seeders/Volumen/`):** el de S2 solo crea 4 empleados por tienda y nada de 勤怠. Este añade:
  - empleados hasta 25 por tienda (89 con 勤怠);
  - 3 años de 勤怠, cinco días de cada siete: 69.848 jornadas y 232.622 marcas del terminal;
  - 3.204 filas mensuales de タイムカード (`tb_work_time`) y otras tantas de turnos (`tb_staff_shift`).
  
  Tarda 10 s, por lotes y empleado a empleado. Es idempotente y tiene prueba a escala pequeña (`OperacionesVolumenSeederTest`).

  ```
  bash scripts/en-docker.sh php -d memory_limit=1G artisan db:seed --class='Database\Seeders\Volumen\OperacionesVolumenSeeder'
  ```

## Cómo se mide

`tests/Rendimiento/medir-operaciones.php` (fuera de las suites de Pest):

```
bash scripts/en-docker.sh php -d memory_limit=1G tests/Rendimiento/medir-operaciones.php [filtro]
```

Funcionamiento:
- Lanza cada petición por el kernel HTTP, con una de calentamiento antes y la segunda medida.
- Toma tiempo total, número de consultas, la consulta más lenta, memoria pico de la petición y tamaño de la respuesta.
- Socio de prueba: el de más visitas. El panel entra con la sesión del master.
- Las claves de la API JWT y de `tool/api` se fijan en memoria (las de prueba de `tests/Fixtures`).

## Resultados

Dos pasadas: la 1.ª con la máquina tranquila y la 2.ª con otras sesiones pasando sus suites en Docker. Cuando difieren, se dan las dos. «Consulta» es la más lenta de la petición.

| Pantalla / endpoint | Tiempo | Consultas | Consulta | Memoria | Respuesta |
|---|---|---|---|---|---|
| `tool/api` searchCustomerList (sin filtro / keyword común) | 55–70 ms | 3 | 50–60 ms | 1,7 MB | 212 KB (100 filas) |
| `tool/api` searchCustomerList offset=40000 | 105–118 ms | 3 | 99–109 ms | 1,7 MB | 212 KB |
| `tool/api` getCustomerDetail | 42–47 ms | 4 | 34–36 ms | 0,1 MB | 2 KB |
| `tool/api` getRaitenList del socio / último mes | 22–40 ms | 3 | 18–34 ms | 0,3 MB | 8–38 KB |
| `tool/api` getRaitenList sin filtro (500.000 visitas) | 110–120 ms | 3 | 105–113 ms | 0,3 MB | 38 KB (100 filas) |
| `tool/api` getRaitenDetail / getStaffList | 5–25 ms | 3–4 | ≤ 18 ms | ≤ 1,7 MB | — |
| CTI ctiWindow / jGetCustomerData / customerDetailHtml | 3–55 ms | 2–4 | ≤ 18 ms | 0,1 MB | — |
| API JWT `/api/customer` (LIKE de 1 carácter en el nombre) | 23–39 ms | 4 | 10 ms | 5 MB | 834 KB |
| API JWT `/api/point`, `mobile_shop/customer/<id>`, `mobile_shop/point` | 11–51 ms | 4 | ≤ 14 ms | 0,1 MB | — |
| **API JWT `mobile_shop/customer` (lista, disp_flg=1)** | **235–272 ms** | 4 | 118–122 ms | **92 MB** | **18,9 MB** |
| appview memberId / coupon / stamp | 10–23 ms | 3–11 | ≤ 3 ms | 0,1 MB | — |
| `mpa_corresponding` / `mpa_getTopBanner` | 17–280 ms | 5–6 | ≤ 5 ms | 0,1 MB | — |
| スタッフ一覧 | 50–240 ms | 9 | 1 ms | 0,2 MB | 19 KB |
| スタッフ CSV | 5–9 ms | 4 | 1 ms | 1,1 MB | 8 KB |
| 勤怠データ一覧 (día con 25 empleados) | 81–252 ms | 10 | 9 ms | 0,2 MB | 14 KB |
| 勤怠 CSV diario / mensual (233.000 marcas) | 21–23 ms | 4–5 | 15–17 ms | 0,2 MB | 2–3 KB |
| 日別シフト (25 empleados) | 152–686 ms | 11 | 1 ms | 1,6 MB | 479 KB |
| 月別シフト | 56–235 ms | 11 | 2 ms | 2,1 MB | 639 KB |
| インフォメーション / 営業日設定 | 43–247 ms | 7–11 | 1 ms | 0,2 MB | — |

## Conclusión

**Nada que arreglar con el criterio de la fase:** ninguna consulta pasa de 1 s (la peor, 113 ms), no hay N+1 (de 2 a 11 consultas por petición, fijas, sin crecer con el volumen) y los CSV del grupo son acotados (un día o un empleado-mes; el de personal, unas decenas de filas). Por eso no hay «antes y después»: la tabla de arriba es la medición final.

- **Panel:** el tiempo es casi todo Blade, con el HTML del legacy (en 日別シフト, una celda por franja de 15 min y empleado: 479 KB). Las consultas suman menos de 20 ms. La variación entre pasadas (×3-4) viene de la carga de la máquina, no de la BD.
- **`mobile_shop/customer` (lista)** devuelve **todas** las filas que cumplen el filtro, sin `LIMIT`, igual que el legacy (`CustomerForMobileShop::fetchList`; `page` no se usa). Es contrato: no se toca. Con 50.000 socios usa 92 MB de los 512 MB del `memory_limit` de producción, y crece lineal (≈ 1,9 KB por socio): el tope se alcanzaría hacia los 250.000 socios activos en un solo dominio. Anotado en `para-japon.md` §5 (deuda), con la propuesta de paginar si la app lo admite.
- **`/api/customer`** tampoco pagina (contrato): con un filtro amplio son 834 KB y 5 MB. Sin riesgo con este volumen.
- **`tool/api` searchCustomerList y getRaitenList** recorren la tabla para el `ORDER BY` (y el `OFFSET` alto): 100–120 ms con 50.000 socios y 500.000 visitas. **No propongo índices:** están muy por debajo de 1 s y `tb_customer`/`tb_raiten_rireki` son de S2. Si la BD real fuera 10 veces mayor, el candidato sería `tb_raiten_rireki (raiten_time)`; habría que medirlo con el volcado de producción.
