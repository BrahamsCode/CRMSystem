# Rendimiento: 販売促進管理 (S3)

Fase de endurecimiento ([fase-endurecimiento.md](../planificacion/fase-endurecimiento.md)). S3, 2026-11-30.

## 1. Envío masivo: `SendMailmagJob` / `promocion:send-mail` (DESPLIEGUE §13, punto 10)

**Cómo se midió.** BD `crmsystem2_promocion` con el `VolumenSeeder` de S2 (50.000 socios `vol{n}@example.com`, 4 tiendas). Script fuera de git (`storage/app/s3-bench.php`) que, dentro de una transacción que se deshace al final, deja a los 50.000 como activos con メルマガ, crea una お知らせ de texto con etiquetas (`{名前}`, `{苗字}`, `{ID}`) y llama a `MailSender::send()` como lo hacen el job y el comando. `MAIL_MAILER=log` con canal `null` (renderiza y «envía» cada correo sin escribir 50.000 mensajes en el log), `CRM_GAPI_ENABLED=false`, `system_mail` vacío. Nunca SMTP real ni g-api. Contenedor PHP 8.5 de `en-docker.sh`, portátil de desarrollo. El correo real por SMTP añade la latencia del servidor de correo a cada envío (el legacy tenía la misma).

### Antes

| Medida | Valor |
|---|---|
| Tiempo (50.000) | 365 s (7,3 ms por correo) |
| Memoria pico | 585 MB (los 50.000 socios con `SELECT *` de una vez; incluye el registro de consultas del script) |
| Consultas | 151.514: **3 lecturas de `admin_master` por correo** (`SystemDomain` para el remitente, el return-path y el enlace) |
| Envíos dobles | Ninguno en una pasada (50.000 únicos). Entre procesos: el programado único se reserva borrando su `send_schedule` antes de enviar; el inmediato y `promocion:send-mail <cd>` no tenían candado |
| Corte a la mitad (20.000) | El resto (30.000) se perdía: `配信状況` queda 1 (programado) o ya 2 (inmediato), sin rastro de por dónde iba; `mailmag_sended_log` solo guarda los primeros 1.500 (tope de `admin_master`). Volver a lanzarlo mandaba otra vez los 20.000 primeros |
| Inmediato con `QUEUE_CONNECTION=sync` | `dispatch()->afterResponse()` corre dentro del proceso de Apache: `max_execution_time = 60` lo corta hacia los ~8.000–10.000 correos |

### Arreglos (con prueba, `tests/Feature/Promotions/EnvioMasivoTest.php`)

1. **Destinatarios por lotes** (`MailSender::recipients()` / `customers()`): primero solo los `cd` en el orden del legacy (`touroku_date DESC`, más `cd DESC` para que el orden sea total), después las filas de `tb_customer` de 500 en 500. El conjunto no cambia aunque el envío dé de baja a alguien (`mailmaga_flg = 9`) por el camino.
2. **Sin N+1**: remitente, return-path y nombre una vez por envío; `SystemDomain::domain()` memorizado por instancia.
3. **Sin envíos dobles**: candado por cd en la caché (`promocion:send-mail:<cd>`). Si otro proceso ya envía ese cd, `send()` no hace nada y lo deja en el log.
4. **Reanudación**: en los envíos únicos (メルマガ, デコメール, クーポン, アンケート; no en フォロー/自動/リマインダ, que se recalculan cada día) la lista de `cd` se guarda en la caché al empezar y cada 10 correos un punto de control (`enviados`, contadores, latido). Si el proceso se corta, volver a llamar a `send()` (reintento de la cola o `php artisan promocion:send-mail <cd>`) sigue donde se quedó, con los contadores bien y sin volver a sumar `send_count`. Se repiten como mucho 9 correos (los posteriores al último punto de control) si el proceso muere de golpe; con una excepción, ninguno. Si el proceso murió con el candado tomado, se libera cuando el latido lleva más de 5 min parado.
5. **Job**: `SendMailmagJob` con `$timeout = 3600`, `$tries = 3` (reintentar es seguro por 3 y 4) y `dispatchForSend()`: con `sync`, después de responder (como hasta ahora); con una cola real, al worker.

### Después

**Pendiente de medir con 50.000.** La segunda tanda (completo, corte a 20.000 + reanudación, y sin registro de consultas) se detuvo porque la máquina de desarrollo se quedó sin memoria (no fue el script); se repetirá cuando haya memoria libre con:

`bash scripts/en-docker.sh env CRM_GAPI_ENABLED=false MAIL_MAILER=log MAIL_LOG_CHANNEL=null php -d memory_limit=2G storage/app/s3-bench.php full` (y `cut 20000`; `BENCH_LOG=0` sin registro de consultas).

Comprobado con las pruebas (1.200 socios, `EnvioMasivoTest`): un correo a cada uno y en el orden del legacy; menos de 5 lecturas de `admin_master` en todo el envío (antes 3 por correo); corte a 700 y reanudación por `promocion:send-mail <cd>` → 1.200 únicos, `配信総数` = 1.200 y `send_count` = 1; candado tomado → no envía nada; proceso muerto con el candado → reanuda a los 5 min. Lo esperable con 50.000: memoria del orden de la lista de `cd` y un lote de 500 filas (decenas de MB en lugar de ~550), unas 100.000 consultas menos y el tiempo dominado por el render y el transporte del correo.

## 2. Recomendación: cola `database`

**Recomiendo `QUEUE_CONNECTION=database` con un worker** para producción, en lugar de `sync`:

- Con `sync`, el envío inmediato corre en el proceso de Apache después de responder y `max_execution_time = 60` lo corta en listas grandes (50.000 tardan ~6 min). Ahora se puede reanudar a mano, pero el corte llegaría en cada envío grande.
- El envío programado (`promocion:send-mail` desde `schedule:work`) corre en CLI sin límite de tiempo: con `sync` ya funciona. Mientras uno de 6 min está en marcha, `withoutOverlapping` hace esperar al siguiente minuto (los demás programados salen al terminar).
- Configuración: `QUEUE_CONNECTION=database` (las tablas `jobs`/`failed_jobs` ya existen), `DB_QUEUE_RETRY_AFTER=3900` (mayor que el `$timeout` de 3600 del job: si no, la cola daría el job por perdido a los 90 s y otro worker lo empezaría; el candado lo evita, pero se perdería el reintento) y el worker del entrypoint de S1 con `CRM_QUEUE_WORKER_ENABLED=true` (`php artisan queue:work --timeout=3600`). `CACHE_STORE=file` vale con un solo contenedor (candados y puntos de control); con varias instancias, `database` o `redis`.
- Los `ShouldQueue` del núcleo (`ContactMail`, `ShopCreatedMail`, `ContactReceivedMail`) pasarían también al worker: es la decisión de convención que DESPLIEGUE §4 deja a S0.
- Si se decide seguir con `sync`: funciona para listas de unos pocos miles; para las grandes, programar el envío (aunque sea para el minuto siguiente) en lugar de «今すぐ配信», o reanudar con `php artisan promocion:send-mail <cd>`.

## 3. Tarea B: pantallas con volumen

**Cómo se midió.** `storage/app/s3-pantallas.php` (fuera de git) sobre `crmsystem2_promocion` con el VolumenSeeder (50.000 socios, ~300.000 movimientos de puntos). Como el seeder casi no llena las tablas de promoción, el script añade, dentro de una transacción que se deshace: 3.000 envíos ya enviados (4 tiendas; texto, デコ y クーポン), 50.000 配信先 de un envío, 120.000 clics (30.000 de ese envío) y 200.000 cupones entregados con 50.000 usos. Cada pantalla se llama por el kernel HTTP como master (y la lista una vez como personal de tienda): tiempo, consultas y memoria pico de la petición. El primer acceso incluye compilar las vistas (~0,5–0,7 s).

| Pantalla | Antes | Después |
|---|---|---|
| 過去配信 lista (3.000 envíos), página 1 / página 100 / tienda | 41 ms (p. 100), 38 q | igual |
| 過去配信 詳細 con clicks (30.000) | 61 ms, 36 q | igual |
| 配信先 (50.000) página 1 / página 500 | 96 / 129 ms, 33 q | igual |
| 配信先 CSV (50.000 filas, 2,8 MB) | `get()` + una cadena con todo | 157 ms, 3 q, fila a fila con `cursor()` |
| CSV de clics de un envío (30.000) | `get()` | 77 ms, 3 q, `cursor()` |
| クリックカウンタ y su CSV (120.000 clics, 6,3 MB) | 85 ms / 378 ms (ya con `cursor()`) | igual |
| 予定配信 lista | 52 ms, 36 q | igual |
| クーポン一覧, 詳細+解析, ランキング, 利用数確認 y su detalle (200.000 entregados, 50.000 usos) | 33–55 ms, 30–39 q | igual |
| **過去クーポン配信** lista | 42 ms, **57 q** (título del cupón consultado por fila desde la vista) | 51 ms, **38 q** (una consulta para la página) |
| 例外顧客 buscador (50.000 socios, apellido) | 26–38 ms, 1 q | igual |
| ポイント仕様管理 y preaviso de caducidad (46.000 saldos) | 39 ms / 35 ms | igual |
| ポイント発行ルール lista | 54 ms, 31 q | igual |
| 発行条件選択 / 確認: conteo por tipo de dirección + muestra (49.002) | 71 ms, 2 q | igual |

- Ninguna consulta pasa de 1 s ni hace falta un índice nuevo con este volumen.
- Las ~30 consultas fijas por pantalla son del layout y del menú (permisos, módulos activos) de S1, no de cada lista; anotado para S1 por si quiere memorizarlas por petición.
- Prueba del N+1: `RendimientoPantallasTest`.
