# Revisión cruzada de seguridad — clientes, reservas, ventas y 勤怠一覧 (S2)

**Quién y cuándo:** S5, 2026-11-30, sobre `laravel13` 312f1ff. **Solo lectura:** no se arregla nada.

**Encargo de S0:** buscar lo que no cubre `Doc/qa/seguridad-clientes.md` (S2, 21 filas), con los 8 puntos de `Doc/planificacion/fase-endurecimiento.md`. Foco pedido por S0: **acceso entre tiendas**, **CSV con datos personales** y el **token md5 de `r/` y `reserve/`** (contrato: solo documentar).

**Alcance:**
- **Panel:** `Admin/{Customers,Reservations,Sales}` y sus servicios.
- **勤怠一覧:** `Admin/Operaciones/Working*`, los W1/W2 de S2 dentro de mi módulo.
- **Reserva pública:** `Publico/Reservas` (`r/`, `reserve/`).
- **Lo que S2 tomó de promoción:** F4/F5 (ポイント, スタンプ, お知らせ). Sus hallazgos de la revisión de promoción ya están arreglados: S2 y S4 movieron esas pruebas a las suyas y `RevisionCruzada/PromocionTest.php` quedó vacío.

**Método para el acceso entre tiendas:** comparé las pantallas del legacy que miran `$_SESSION['rank'] != 'master'` en category1, category5/working y category9 con su equivalente en Laravel. Para las descargas, cada CSV o impresión de S2 con su permiso y su filtro de tienda.

**Cómo verlos fallar:** `tests/Feature/Operaciones/RevisionCruzada/ClientesTest.php` (#1-#4). Describen el comportamiento propuesto y hoy fallan los cuatro (verificado con `REVISION_CRUZADA_CLIENTES_PENDIENTE = false`). Van saltadas.

## Resumen

| Riesgo | Hallazgos |
|---|---|
| alto | 1 (#1, contrato: solo documentar) |
| medio | 3 (#2, #3, #4) |
| bajo | 1 (#5) |
| falso positivo / sin riesgo | 8 (#6-#13) |

El informe de S2 cubre bien clientes, reservas y ventas: no encontré agujeros nuevos ahí. Lo nuevo está en **勤怠一覧** (#2-#4), que su informe solo nombra por el permiso de 帳票, y en el análisis del **token** (#1).

## Hallazgos

| # | archivo:línea | tipo | riesgo | cómo reproducirlo |
|---|---|---|---|---|
| 1 | `app/Http/Controllers/Publico/Reservas/PublicReservationController.php:312` (`loginByToken`), `app/Services/Reservations/WebReservationBookingService.php:224`; generación en `CustomerRegistrationService.php:75` y `AppCustomer.php:531/538` — **S2** (contrato con la app マイコレ) | Autenticación débil (contrato) | **alto** | El token de マイコレ es `md5(cd:touroku_date)`.<br>• El `cd` del socio es `time()` + tienda (3 cifras) + 6 cifras aleatorias, y `touroku_date` es el `time()` del mismo alta. Así, `touroku_date` = los **10 primeros dígitos del `cd`**: el token sale del `cd` sin ningún secreto.<br>• El `cd` no es secreto: viaja en las URL de appview (`?customer_cd=`), en `mpa_albumUpdate` (`cd=`) y en el QR.<br>• `GET /r/index.php?token=<md5(cd:primeros10)>` abre la sesión `mobile` del socio: nombre, correo y teléfono en el formulario, sus reservas activas (`check.php`) y la anulación (`ajax_reserveDelete.php`).<br>• El token no caduca ni se puede revocar.<br>Prueba #1 (saltada, contrato). **Anotado en `para-japon.md` §2 (2026-11-30). Propuesta:** token firmado con caducidad, emitido en el login de la app. **Documentado.** |
| 2 | `app/Http/Controllers/Admin/Operaciones/WorkingController.php:146-156` (`dayList`: `work_list.php`, `work_list2.php`, `ng_work_list.php`) — **S2** | Acceso entre tiendas (lectura) | medio | El legacy `working_calendar.php:56-63` (y Laravel, `WorkingController.php:54-55`) solo ofrece a quien no es master su propia tienda en el calendario. Pero la lista del día acepta cualquier `shop_cd`: `GET /admin/operaciones/working/day?shop_cd=2&dd=2026/2/10` muestra nombres y fichajes del personal de otra tienda. El legacy hace lo mismo (`work_list.php:21,49` sin mirar `rank`). Es el patrón «lista limitada, acción no» que S2 cerró en el 予約表 (su fila 9). **Arreglado por S5 (2026-11-30, asignado por S0):** quien no es master usa siempre la tienda de la sesión (`WorkingController::visibleShopCd`) en las tres variantes. Prueba en `SeguridadTest`. |
| 3 | `app/Http/Controllers/Admin/Operaciones/WorkingSummaryController.php:97-103` (`csv`: `csv_download.php`, `csv_file_out.php`) — **S2** | CSV con datos del personal entre tiendas | medio | El CSV de 勤怠 del día acepta cualquier `shop_cd` y, **sin `shop_cd`, exporta a todo el personal activo de todas las tiendas**: nombre, entrada, salida, horas y 遅刻/残業. Igual que el legacy (`csv_download.php:74`). **Arreglado por S5:** quien no es master descarga siempre su tienda, también sin `shop_cd`; el master, como antes. Prueba en `SeguridadTest`. |
| 4 | `app/Http/Controllers/Admin/Operaciones/WorkingController.php:101` (`update`, `work_list_update.php`) y `:122` (`change`, `change_syukkin.php`) — **S2** | Acceso entre tiendas (escritura) | medio | `POST /admin/operaciones/working/update?dd=…&scd=<empleado de otra tienda>&sh=…` cambia las horas de entrada y salida de cualquier empleado (lo mismo `change` con `staff_cd`). Esos datos van al 集計 y al 帳票 (base de la nómina). Igual que el legacy. **Arreglado por S5:** quien no es master solo guarda el 勤怠 de empleados de su tienda (`canEditStaff`). Con otro, `update` no guarda y `change` responde vacío, como sin fila. Prueba en `SeguridadTest`. |
| 5 | `PublicReservationController.php:319` y `WebReservationBookingService.php:226` (`whereRaw("md5(cd \|\| ':' \|\| touroku_date) = ?")`) — **S2** | Coste por petición pública | bajo | Cada `r/index.php?token=…` (sin `throttle`: solo lo llevan register y cancel) calcula `md5()` de **todos** los socios (sin índice posible). Con 50.000 socios es una lectura completa de `tb_customer` por petición anónima. **Propuesta:** `throttle` también en `index.php` y `check.php`. Si se mantiene el token, un índice de expresión sobre `md5(cd \|\| ':' \|\| touroku_date)` (propuesta a S0, se mediría como en la tarea B).<br>**Arreglado (S4 por encargo de S0, 2026-11-30):** `r/index.php` y `reserve/index.php` con el limitador `reserva-publica-token` (60 por minuto por IP, `ClientesServiceProvider`); `register` y `cancel` ya tenían `throttle:60,1` y `check.php` no busca por token. **La búsqueda sin recorrer todos los socios no se hizo:** el token es un md5 de `cd:touroku_date` y no se puede invertir; saber que `touroku_date` son los 10 primeros dígitos del `cd` no ayuda sin conocer el `cd`, y además no está garantizado en socios importados o sincronizados. Solo lo evitaría el índice de expresión propuesto, que espera la aprobación de S0. Prueba: `Reservations/PublicReservationTest` («…responde 429»). |
| 6 | `app/Http/Controllers/Admin/Customers/VisitController.php:87` (`ajax_raiten_list.php`), `StatisticController.php:19` (`customer_sumup_list.php`), `CustomerDetailData.php:413` (紹介, `detail_tab13.php`) | Acceso entre tiendas | — | **Correcto.** Las tres pantallas de category1 que el legacy limita por tienda (historial de visitas del socio, 集計 y conteos de referidos) están limitadas igual. |
| 7 | `CustomerController.php:76-93` (`csv_download.php`, `_ex02`, plantilla) | CSV con datos personales | — | **Correcto.** Pide 1002/1 (la plantilla, `nucleo.maintenance`) y un formato de la lista. Los socios no son por tienda en el legacy (lista común): misma visibilidad. |
| 8 | `TableExportController.php` (`csv_export.php`, sin menú) | CSV de maestras (con `tb_staff`) | — | **Correcto.** `nucleo.maintenance` y lista blanca de tablas (`CustomerCsvExporter::DUMP_TABLES`); el legacy no pedía nada. |
| 9 | `PointHistoryController` (ポイント利用一覧 y su CSV) | Acceso entre tiendas | — | **Paridad.** `point_history.php` del legacy no limita por tienda: el `shop_cd` es un filtro opcional para todos. |
| 10 | `ReservationListController.php:121, :175` (予約一覧出力 y su CSV) | CSV con datos personales | — | **Correcto.** Para quien no es master, la tienda se fuerza a la de la sesión (`printShopCdFrom`). Además, el legacy interpolaba `$_REQUEST['shop']` en el SQL (`yoyaku_list_print.php:103`) y aquí no. |
| 11 | `VisitCsvController.php:54` (csv出力管理画面) | CSV con datos personales | — | **Correcto.** `can:clientes.view` en sus dos rutas; los criterios salen de la sesión (`SESSION_KEY`), no de la petición. |
| 12 | `PublicReservationController::loginByToken` (sesión existente) y anulación | Fijación / suplantación | — | **Correcto.** Si la sesión ya tiene socio, el token se ignora. La anulación solo vale para reservas del socio de la sesión y lleva `throttle:60,1` (fila 19 de S2). |
| 13 | `WorkingSummaryController.php:73-75` (`working_list.php`, `working_total_list.php`, 帳票) | Acceso entre tiendas | — | **Correcto.** Las pantallas mensuales y el 帳票 solo ofrecen y usan la tienda propia a quien no es master. El hueco es solo de las pantallas del día (#2-#4). |

## Para S0

- **#2, #3 y #4: arreglados por S5** (asignación de S0; el código es de S2). Las pruebas pasaron de `RevisionCruzada/ClientesTest.php` a `tests/Feature/Operaciones/SeguridadTest.php`, más una que comprueba que el master no cambia. Cambio frente al legacy anotado en `para-japon.md` §1 (S5).
- **#1:** anotado en `para-japon.md` §2, con que el token se deduce del `cd`. Su prueba sigue saltada en `ClientesTest.php` (contrato).
- **#5:** el límite de peticiones de `r/index.php`: **hecho por S4** (2026-11-30).
