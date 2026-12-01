# Verificación con datos aleatorios — Operaciones e integraciones (S5)

**Fase:** pruebas con datos aleatorios ([plan](../planificacion/fase-pruebas-aleatorias.md)), 2026-11-30, sobre `laravel13` 8f6d5e9.
**Datos:** `database/seeders/Aleatorio/OperacionesAleatorioSeeder.php` (tarea A), encima de `DemoSeeder` y del `NucleoAleatorioSeeder` de S1.
**Prueba:** `tests/Feature/Recorrido/OperacionesRecorridoTest.php` (tarea B). Cada ejecución usa una semilla al azar, que sale en el mensaje si algo falla; `CRM_SEED=<n>` la repite. La hora simulada es 2026-11-30 10:00 (Asia/Tokyo); `CRM_NOW="2026-12-01 04:59"` la cambia. Las filas al azar se eligen con `mt_rand`/`shuffle` sobre filas ordenadas por `cd`, para que la misma semilla elija las mismas: `inRandomOrder(mt_rand())` en PostgreSQL es `RANDOM()` y no usa la semilla, y por eso el CSV de 勤怠 fallaba a veces (2026-12-01, semilla 71390090: una jornada de descanso, única de su mes, deja el CSV mensual solo con la cabecera, como en el legacy).

## Resumen

- **Filas de la tabla de paridad que no son descartes:** 98 (97 «hecho» y 1 pendiente ⏸), todas recorridas.
  - 12 fallaban por el doble escape de nombres (§2) y quedan arregladas en este commit.
  - Una es una diferencia de contrato documentada para Japón: el JSON de `getCustomerDetail`.
  - 2 no se pudieron probar con datos aleatorios: `zip.php` es de S1 y `get_shukei_data` está pendiente ⏸.
  - Las demás, verificadas.
- **Descartados:** 28. Solo uno es (f), la guía `/ipad/` (§3), y se avisó a S0.
- **Menú:** cada entrada de `left_navi5.php` lleva a una pantalla que funciona; las que no están, están descartadas con motivo (§4).
- **Cálculos de 勤怠:** coinciden con la fórmula del legacy, contada con datos aleatorios. Las dudas de fondo siguen esperando a Japón y están anotadas en `para-japon.md`.

## 1. Qué se probó

**Datos (`OperacionesAleatorioSeeder`).** Usa `mt_rand` y un Faker `ja_JP` sembrado con él, así que la misma semilla da los mismos datos. Se puede repetir: añade filas nuevas (cd por `hatuban` o createHatsuban, `login_id` único) y en las tablas por mes solo rellena días vacíos.

- **Staff:** 24 empleados en las tiendas activas y en la de baja. Llevan los grupos de la demo (店長, スタッフ, QA部分権限) o los nuevos. Incluye:
  - 退職, y un empleado borrado y recuperado;
  - uno con todos los varchar al máximo (255) y otro solo con los campos obligatorios;
  - kanji poco comunes (𠮷, 﨑, 髙), kana de ancho medio y emoji;
  - nacimientos el 29/2 y el 31/12, y una fecha de ingreso futura;
  - 歩合 a 0 y con decimales.
- **Grupos:** スタッフグループ nuevas (una con nombre de 255 caracteres) y una borrada. Una シフト区分 con emoji y otra borrada.
- **Tarjetas e インフォメーション:**
  - tarjetas FeliCa asignadas y libres;
  - インフォメーション para 全店舗 o una tienda, con cargos y 所属, algunas borradas, una larga, una con emoji y otra con `<b>`, `&` y comillas.
- **営業日:** 5 meses alrededor del actual, febrero de 2024 y el cambio de año 2025/2026. Cierra un día fijo por semana, los 祝日 y algún día suelto.
- **Turnos y 勤怠:** 10 empleados nuevos, los últimos 40 días más el 28/2–1/3/2024 y el 30/12/2025–2/1/2026. Cada día trabajado escribe el turno, la タイムカード (`tb_work_time`) y la jornada del terminal con sus marcas. Casos que salen:
  - turnos de noche que cruzan el día y 残業 hasta pasada la medianoche;
  - salidas sin fichar y vueltas del descanso sin fichar;
  - 休日出勤 en 祝日;
  - 遅刻, 早出 y 早退;
  - los 勤務状況 de descanso (欠勤, 有給休暇, 忌引休暇, 特別有給, シフト休) y otros (出張, 半有給, 直行…).

**Prueba (`OperacionesRecorridoTest`).**

1. **El seeder:** sale la variedad pedida (noches, salidas sin fichar, festivos, 29/2) y una segunda ejecución con otra semilla añade sin duplicar `cd` ni `login_id`.
2. **Rutas GET de 業務支援管理** (`admin.operaciones.*` y `legacy.operaciones.*`), como master, 店長 (`tencho_umeda`) y staff limitado (`qa_partial`, solo 閲覧). Criterio: ningún 500, nada en el log de errores, y 403 en:
   - las pantallas solo de master (グループ, シフト区分, 端末パスワード, 各種設定, 編集 y CSV mensual de 勤怠);
   - las que piden un permiso de スタッフ管理 que el limitado no tiene (新規, 修正, 完了, 復活 y la foto).
3. **Cada pantalla con los datos, como master:**
   - el menú lateral;
   - 詳細 (3 pestañas), 修正 y 復活 de los 24 empleados, y la lista completa y paginada;
   - 12 jornadas al azar: la lista del día y la edición en el terminal, el CSV diario y el mensual (Shift_JIS), 勤怠一覧 (día, variante y NG), el CSV de 勤怠 del día, 帳票, y los turnos del día y del mes;
   - el calendario de 勤怠 y el 営業日設定 en febrero de 2024, diciembre de 2025, enero de 2026, el mes actual y enero de 2027;
   - スタッフ一覧 y 集計;
   - el formulario de cada インフォメーション.
4. **POST principales con datos válidos e inválidos.**
   - Como 店長:
     - alta de staff: con errores (`class="Ng"`) y correcta, que queda en su tienda;
     - 修正, 削除 y 復活;
     - búsqueda (con una columna secreta, que se ignora);
     - CSV (403);
     - インフォメーション: alta forzada a su tienda, edición y baja;
     - 勤怠 manual: inválido, y válido con salida a las 26:30;
     - 日別シフト nocturna: el turno de un empleado de otra tienda se ignora;
     - 営業日 del 29/2/2028;
     - 403 en lo que es solo de master.
   - Como master:
     - grupo de 200 caracteres con emoji, con ▲▼ y baja; シフト区分 (alta, edición, ▲▼ y baja);
     - corrección de 勤怠一覧 de noche (22:30 → 2:15 del día siguiente, comprobado en la BD) y 出勤区分 por AJAX;
     - 営業日 desde el calendario de 勤怠;
     - edición de una jornada del terminal (salida a las 27:45), borrado de una marca y de la jornada;
     - 端末パスワード (inválida y válida) y 各種設定;
     - スタッフ検索項目設定, 関連付けを解除する y 月別シフト;
     - CSV de staff en Shift_JIS.
5. **勤怠 contra el código del legacy.** `legacyHorasTrabajadas()` es una copia literal de `utAfterKizamiTime`, `utBeforeKizamiTime` y `aTimeBetweenHours` de `working_list.php`. Se compara con lo que calcula Laravel:
   - 労働時間 de cada día con entrada de cada タイムカード aleatoria, contra `WorkingTotals::dayRow`;
   - 出勤日数 y 欠勤日数 de スタッフ勤怠集計一覧, contados con la fórmula de `working_total_list.php` (tomando el 営業日設定 de la tienda, como ya hacía Laravel).
6. **Escape de nombres:** staff y tienda con `& < > "` guardados como el legacy (`get_form`) salen escapados una sola vez en 12 pantallas.
7. **Integraciones con los datos, sin tocar el contrato.** Se crean 14 socios aleatorios (`ClientesAleatorioSeeder` de S2 aún no está): kanji raros, emoji, `<b>`, 29/2, borrados y sin registro.
   - `getStaffList`: lista de cada tienda, solo con su staff activo, más paginación y JSONP;
   - `getCustomerDetail`, `searchCustomerList` y `getRaitenList`;
   - CTI: `customerDetailHtml` sin HTML crudo, `jGetCustomerData` por teléfono (los borrados y sin registro no salen) y `ctiWindow`;
   - API JWT: `auth`, el passcode de cada tienda (bueno y malo) y `mobile_shop/customer/<cd>`;
   - appview: `member_login` (clave buena y mala) y 6 páginas de socio.

**Semillas.** Cada ejecución del archivo usa semillas al azar distintas, y a lo largo del trabajo se pasó más de diez veces. Las que fallaron se arreglaron por su causa (§2), no se fijó ninguna. Para repetir una:

```
bash scripts/en-docker.sh env CRM_SEED=<n> php artisan test tests/Feature/Recorrido/OperacionesRecorridoTest.php
bash scripts/en-docker.sh env CRM_SEED=<n> php artisan db:seed --class=AleatorioSeeder
```

## 2. Tabla de verificación

Resultado:

- `verificado`;
- `fallaba → arreglado (commit)`;
- `diferencia documentada (para-japon)`;
- `no se pudo probar (motivo)`.

Prueba: el archivo Pest que lo cubre, y entre comillas la prueba del recorrido.

**Arreglo de esta fase: doble escape.**

- **Qué fallaba:** las vistas imprimían con `{{ }}` nombres de staff y de tienda que el legacy guarda ya escapados (`get_form`). Un `&` salía en pantalla como `&amp;` y un `<` como `&lt;`.
- **Dónde:** 勤怠一覧 (calendario, día, variante, NG), 集計, スタッフ一覧 mensual, 帳票, 勤怠データ (lista y alta), 日別/月別シフト, インフォメーション, スタッフ (formulario, resumen y búsqueda) y el parcial de `<option>`.
- **Cómo queda:** se escapa sin doble codificación (`e($x, false)`). El valor del legacy sale igual que en el legacy, y un valor crudo (de la app o de una importación) sigue escapado.
- **Prueba:** «una sola vez».
- **De quién es el código:** las pantallas de `working` las escribió S2 dentro de la carpeta y la tabla de S5; avisado a S0.


**1.1 スタッフ管理 (`system/category5/staff/`)**

| archivo legacy | función (ja) | ruta Laravel | resultado | prueba |
|---|---|---|---|---|
| `staff_entry.php` | スタッフ新規登録 | `admin.operaciones.staff.create` | verificado | tests/Feature/Recorrido/OperacionesRecorridoTest.php |
| `staff_entry_confirm.php` | (confirmación) | `admin.operaciones.staff.confirm` (POST) | verificado | tests/Feature/Recorrido/OperacionesRecorridoTest.php |
| `staff_entry_register.php` | スタッフ登録情報 | `admin.operaciones.staff.store` | verificado | tests/Feature/Recorrido/OperacionesRecorridoTest.php |
| `staff_entry_complete.php` | スタッフ登録情報 | `admin.operaciones.staff.complete` | verificado | tests/Feature/Recorrido/OperacionesRecorridoTest.php |
| `staff_list.php` | スタッフ一覧 | `admin.operaciones.staff.index` | verificado | tests/Feature/Recorrido/OperacionesRecorridoTest.php |
| `staff_detail.php` | スタッフ登録情報 | `admin.operaciones.staff.show` | verificado | tests/Feature/Recorrido/OperacionesRecorridoTest.php |
| `staff_delete_register.php` | スタッフ登録情報 (削除) | `admin.operaciones.staff.destroy` | verificado | tests/Feature/Recorrido/OperacionesRecorridoTest.php |
| `staff_recover_confirm.php` | スタッフ登録情報 (復活) | `admin.operaciones.staff.restore` | verificado | tests/Feature/Recorrido/OperacionesRecorridoTest.php |
| `staff_card_delete.php` | (カード解除) | `admin.operaciones.staff.card.destroy` | verificado | tests/Feature/Recorrido/OperacionesRecorridoTest.php |
| `staff_group.php`, `staff_group_frm.php`, `staff_group_register.php` | スタッフグループ設定 | `admin.operaciones.staff-groups.*` (index, store, update, destroy, `sort`) | verificado | tests/Feature/Recorrido/OperacionesRecorridoTest.php |
| `form_config.php`, `form_config_register.php` | スタッフ検索項目設定 | `admin.operaciones.staff-fields.edit` / `.update` | verificado | tests/Feature/Recorrido/OperacionesRecorridoTest.php |
| `information.php`, `information_register.php`, `information_delete_register.php` | インフォメーション管理 | `admin.operaciones.information.*` (index, store, destroy) | fallaba → arreglado (este commit): nombre de tienda doble escapado | tests/Feature/Recorrido/OperacionesRecorridoTest.php («una sola vez», «cada pantalla», «POST principales») |
| `csv_download.php`, `csv_download/csv_file_out.php` | (CSV スタッフ) | `admin.operaciones.staff.csv` | verificado | tests/Feature/Recorrido/OperacionesRecorridoTest.php |
| `zip.php` | (código postal → dirección) | endpoint común de S1 sobre la tabla `zip` | no se pudo probar aquí (endpoint de S1, en su recorrido) | — |
| `inc/disp_pic.php`, `inc/upload.php` | (foto) | `admin.operaciones.staff.photo.upload` / `.temp` | verificado (la subida no usa los datos aleatorios) | StaffEntryTest, SeguridadTest |
| `inc/search_set1.php`, `inc/search_set2.php` | (formulario de búsqueda) | parcial Blade `admin/operaciones/staff/partials/search-fields` + `StaffSearch` | verificado | tests/Feature/Recorrido/OperacionesRecorridoTest.php |

**1.2 勤怠管理 — terminal de asistencia (`system/category5/kintai/`)**

| archivo legacy | función (ja) | ruta Laravel | resultado | prueba |
|---|---|---|---|---|
| `index.php` | 日付別勤怠データ一覧 | `admin.operaciones.kintai.index` | fallaba → arreglado (este commit): nombres de staff y tienda doble escapados | tests/Feature/Recorrido/OperacionesRecorridoTest.php («una sola vez», «POST principales») |
| `kintai_new.php` | 勤怠データ新規追加 | `admin.operaciones.kintai.create` | fallaba → arreglado (este commit): nombres de staff y tienda doble escapados | tests/Feature/Recorrido/OperacionesRecorridoTest.php («una sola vez», «POST principales») |
| `kintai_new_up.php` | 勤怠データ新規追加 | `admin.operaciones.kintai.store` | verificado | tests/Feature/Recorrido/OperacionesRecorridoTest.php |
| `kintai_update.php` | 勤怠データ編集 | `admin.operaciones.kintai.edit` | verificado | tests/Feature/Recorrido/OperacionesRecorridoTest.php |
| `kintai_update_up.php` | 勤怠データ編集 | `admin.operaciones.kintai.update` | verificado | tests/Feature/Recorrido/OperacionesRecorridoTest.php |
| `kintai_update_del.php` | (marca: borrar) | `admin.operaciones.kintai.records.destroy` (DELETE) | verificado | tests/Feature/Recorrido/OperacionesRecorridoTest.php |
| `kintai_delete.php` | (día: borrar) | `admin.operaciones.kintai.destroy` | verificado | tests/Feature/Recorrido/OperacionesRecorridoTest.php |
| `password_update.php`, `password_update_complete.php` | 端末パスワード変更 | `admin.operaciones.kintai.password.edit` / `.update` | verificado | tests/Feature/Recorrido/OperacionesRecorridoTest.php |
| `config.php` | 各種設定データ | `admin.operaciones.kintai.config.edit` / `.update` | verificado | tests/Feature/Recorrido/OperacionesRecorridoTest.php |
| `staff_shift_kind.php`, `_frm.php`, `_register.php` | シフト区分管理 | `admin.operaciones.shift-kinds.*` (index, store, update, destroy, `sort`) | verificado | tests/Feature/Recorrido/OperacionesRecorridoTest.php |
| `csv_out.php`, `csv_download/csv_out.php` | (CSV diario) | `admin.operaciones.kintai.csv.daily` | verificado | tests/Feature/Recorrido/OperacionesRecorridoTest.php |
| `monthly_csv_out.php`, `csv_download/monthly_csv_out.php` | (CSV mensual por persona) | `admin.operaciones.kintai.csv.monthly` | verificado | tests/Feature/Recorrido/OperacionesRecorridoTest.php |

**1.3 勤怠一覧 / 集計 (`system/category5/working/`)**

| archivo legacy | función (ja) | ruta Laravel | resultado | prueba |
|---|---|---|---|---|
| `working_calendar.php` | 勤怠一覧 (calendario) | `admin.operaciones.working.calendar` | fallaba → arreglado (este commit): nombres de staff y tienda doble escapados | tests/Feature/Recorrido/OperacionesRecorridoTest.php («una sola vez», «cada pantalla», «fórmula del legacy») |
| `work_list.php` | 勤怠一覧 (día) | `admin.operaciones.working.day` | fallaba → arreglado (este commit): nombres de staff y tienda doble escapados | tests/Feature/Recorrido/OperacionesRecorridoTest.php («una sola vez», «cada pantalla», «fórmula del legacy») |
| `work_list2.php` | 勤怠一覧 (variante) | `admin.operaciones.working.day2` | fallaba → arreglado (este commit): nombres de staff y tienda doble escapados | tests/Feature/Recorrido/OperacionesRecorridoTest.php («una sola vez», «cada pantalla», «fórmula del legacy») |
| `ng_work_list.php` | 勤怠一覧 (NG: sin salida) | `admin.operaciones.working.ng` | fallaba → arreglado (este commit): nombres de staff y tienda doble escapados | tests/Feature/Recorrido/OperacionesRecorridoTest.php («una sola vez», «cada pantalla», «fórmula del legacy») |
| `work_list_update.php` | 勤怠情報 | `admin.operaciones.working.update` | verificado | tests/Feature/Recorrido/OperacionesRecorridoTest.php |
| `change_syukkin.php` | (ajax 出勤区分) | `admin.operaciones.working.change` (POST) | verificado | tests/Feature/Recorrido/OperacionesRecorridoTest.php |
| `working_list.php` | スタッフ一覧 (mensual) | `admin.operaciones.working.monthly` (+ `.search` POST) | fallaba → arreglado (este commit): nombres de staff y tienda doble escapados | tests/Feature/Recorrido/OperacionesRecorridoTest.php («una sola vez», «cada pantalla», «fórmula del legacy») |
| `working_total_list.php` | スタッフ勤怠集計一覧 | `admin.operaciones.working.totals` (+ `.search` POST) | fallaba → arreglado (este commit): nombres de staff y tienda doble escapados | tests/Feature/Recorrido/OperacionesRecorridoTest.php («una sola vez», «cada pantalla», «fórmula del legacy») |
| `working_chouhyou.php` | 日別シフト管理 (帳票管理) | `admin.operaciones.working.report` | fallaba → arreglado (este commit): nombres de staff y tienda doble escapados | tests/Feature/Recorrido/OperacionesRecorridoTest.php («una sola vez», «cada pantalla», «fórmula del legacy») |
| `csv_download.php`, `csv_download/csv_file_out.php` | (CSV 勤怠 mensual) | `admin.operaciones.working.csv` (+ URL del legacy) | verificado | tests/Feature/Recorrido/OperacionesRecorridoTest.php |

**1.4 スケジュール管理 (`system/category5/schedule/`)**

| archivo legacy | función (ja) | ruta Laravel | resultado | prueba |
|---|---|---|---|---|
| `staff_shift.php` | 日別シフト管理 | `admin.operaciones.shifts.day` + `.save` (POST) | fallaba → arreglado (este commit): nombre de tienda doble escapado | tests/Feature/Recorrido/OperacionesRecorridoTest.php («una sola vez», «cada pantalla», «POST principales») |
| `staff_shift_month.php` | 月別シフト管理 | `admin.operaciones.shifts.month` | fallaba → arreglado (este commit): nombre de tienda doble escapado | tests/Feature/Recorrido/OperacionesRecorridoTest.php («una sola vez», «cada pantalla», «POST principales») |

**1.5 初期設定管理 (`system/category5/config/`) y menú**

| archivo legacy | función (ja) | ruta Laravel | resultado | prueba |
|---|---|---|---|---|
| `shop_work_calendar.php` | 営業日設定 | `admin.operaciones.shop-work.edit` / `.update` | verificado | tests/Feature/Recorrido/OperacionesRecorridoTest.php |
| `index.php` (category5) | 業務支援管理 (menú) | `legacy.nucleo.category-top.5` + `config/menu/operaciones.php` | verificado | tests/Feature/Recorrido/OperacionesRecorridoTest.php |
| `inc/page_control.php` | (paginador) | paginador con el HTML del legacy | verificado | tests/Feature/Recorrido/OperacionesRecorridoTest.php |

**1.6 API JWT de la tienda móvil (`api/`)**

| archivo legacy | función (ja) | ruta Laravel | resultado | prueba |
|---|---|---|---|---|
| `api/.htaccess`, `api/index.php` | `/api/<ruta>` | rutas explícitas + fallback del prefijo | verificado (contrato con las fixtures del legacy; sin datos aleatorios) | MobileShopContractTest |
| `api/auth.php` | `POST /api/auth` | `publico.integraciones.api.auth` | verificado | tests/Feature/Recorrido/OperacionesRecorridoTest.php («integraciones»), MobileShopContractTest |
| `api/customer.php` | `GET /api/customer` | `publico.integraciones.api.customer` | verificado (contrato con las fixtures del legacy; sin datos aleatorios) | MobileShopContractTest |
| `api/shop.php` | `GET /api/shop` | `publico.integraciones.api.shop` | verificado (contrato con las fixtures del legacy; sin datos aleatorios) | MobileShopContractTest |
| `api/point.php` | `GET /api/point` | `publico.integraciones.api.point` | verificado (contrato con las fixtures del legacy; sin datos aleatorios) | MobileShopContractTest |
| `api/mobile_shop/customer.php` | `GET /api/mobile_shop/customer[/<cd>]` | `publico.integraciones.api.ms.customer` | verificado | tests/Feature/Recorrido/OperacionesRecorridoTest.php («integraciones»), MobileShopContractTest |
| `api/mobile_shop/fetch_paid_member.php` | `POST /api/mobile_shop/fetch_paid_member` | `publico.integraciones.api.ms.fetch-paid-member` | verificado (contrato con las fixtures del legacy; sin datos aleatorios) | MobileShopContractTest |
| `api/mobile_shop/send_unpaid_member_status.php` | `POST /api/mobile_shop/send_unpaid_member_status` | `publico.integraciones.api.ms.send-unpaid` | verificado (contrato con las fixtures del legacy; sin datos aleatorios) | MobileShopContractTest |
| `api/mobile_shop/passcode.php` | `POST /api/mobile_shop/passcode` | `publico.integraciones.api.ms.passcode` | verificado | tests/Feature/Recorrido/OperacionesRecorridoTest.php («integraciones»), MobileShopContractTest |
| `api/mobile_shop/point.php` | `GET/POST /api/mobile_shop/point` | `publico.integraciones.api.ms.point` | verificado (contrato con las fixtures del legacy; sin datos aleatorios) | MobileShopContractTest |
| `api/mobile_shop/point_use.php` | `POST /api/mobile_shop/point_use` | `publico.integraciones.api.ms.point-use` | verificado (contrato con las fixtures del legacy; sin datos aleatorios) | MobileShopContractTest |
| `api/mobile_shop/point_exchange_item.php` | `POST /api/mobile_shop/point_exchange_item` | `publico.integraciones.api.ms.point-exchange` | verificado (contrato con las fixtures del legacy; sin datos aleatorios) | MobileShopContractTest |
| `api/mobile_shop/sales_items.php` | `GET /api/mobile_shop/sales_items[/<cd>]` | `publico.integraciones.api.ms.sales-items` | verificado (contrato con las fixtures del legacy; sin datos aleatorios) | MobileShopContractTest |

**1.7 API de la app マイページ (`api/mpa_*.php`)**

| archivo legacy | función (ja) | ruta Laravel | resultado | prueba |
|---|---|---|---|---|
| `mpa_corresponding.php` | `/api/mpa_corresponding.php` | `publico.integraciones.mpa.corresponding` | verificado (contrato con las fixtures del legacy; sin datos aleatorios) | MpaTest, MobileShopContractTest |
| `mpa_getTopBanner.php` | `/api/mpa_getTopBanner.php` | `publico.integraciones.mpa.top-banner` | verificado (contrato con las fixtures del legacy; sin datos aleatorios) | MpaTest, MobileShopContractTest |
| `mpa_getCoverFlow.php` | `/api/mpa_getCoverFlow.php` | `publico.integraciones.mpa.cover-flow` | verificado (contrato con las fixtures del legacy; sin datos aleatorios) | MpaTest, MobileShopContractTest |
| `mpa_albumUpdate.php` | `POST /api/mpa_albumUpdate.php` | `publico.integraciones.mpa.album-update` | verificado (contrato con las fixtures del legacy; sin datos aleatorios) | MpaTest, MobileShopContractTest |
| `mpa_setraiten.php` | `/api/mpa_setraiten.php` | `publico.integraciones.mpa.set-raiten` | verificado (contrato con las fixtures del legacy; sin datos aleatorios) | MpaTest, MobileShopContractTest |

**1.8 `appview/` (WebView de la app del cliente)**

| archivo legacy | función (ja) | ruta Laravel | resultado | prueba |
|---|---|---|---|---|
| `coupon.php` | クーポン | `publico.integraciones.appview.coupon` | verificado | tests/Feature/Recorrido/OperacionesRecorridoTest.php («integraciones»), AppviewContractTest |
| `coupon_detail.php` | クーポン詳細 | `publico.integraciones.appview.coupon-detail` | verificado (contrato con las fixtures del legacy; sin datos aleatorios) | AppviewContractTest, Appview*Test |
| `coupon_use.php` | クーポン利用 | `publico.integraciones.appview.coupon-use` | verificado (contrato con las fixtures del legacy; sin datos aleatorios) | AppviewContractTest, Appview*Test |
| `coupon_control.php` | (AJAX uso) | `publico.integraciones.appview.coupon-control` | verificado (contrato con las fixtures del legacy; sin datos aleatorios) | AppviewContractTest, Appview*Test |
| `used_coupon_list.php` | 利用済みクーポン | `publico.integraciones.appview.used-coupons` | verificado | tests/Feature/Recorrido/OperacionesRecorridoTest.php («integraciones»), AppviewContractTest |
| `stamp.php` | スタンプ | `publico.integraciones.appview.stamp` | verificado | tests/Feature/Recorrido/OperacionesRecorridoTest.php («integraciones»), AppviewContractTest |
| `visit_history.php` | 来店履歴 | `publico.integraciones.appview.visit-history` | verificado (contrato con las fixtures del legacy; sin datos aleatorios) | AppviewContractTest, Appview*Test |
| `qr_code.php` | (QR) | `publico.integraciones.appview.qr-code` | verificado | tests/Feature/Recorrido/OperacionesRecorridoTest.php («integraciones»), AppviewContractTest |
| `memberId.php` | (会員ID) | `publico.integraciones.appview.member-id` | verificado | tests/Feature/Recorrido/OperacionesRecorridoTest.php («integraciones»), AppviewContractTest |
| `photo_gallery.php` | フォトギャラリー | `publico.integraciones.appview.photo-gallery` | verificado (contrato con las fixtures del legacy; sin datos aleatorios) | AppviewMemberTest |
| `member_login.php` | 会員ページ | `publico.integraciones.appview.member-login` | verificado | tests/Feature/Recorrido/OperacionesRecorridoTest.php («integraciones»), AppviewContractTest |
| `member_kiyaku.php` | 顧客登録ページ | `publico.integraciones.appview.member-kiyaku` | verificado (contrato con las fixtures del legacy; sin datos aleatorios) | AppviewContractTest, Appview*Test |
| `member_regist.php` | 新規会員登録フォーム | `publico.integraciones.appview.member-regist` | verificado (contrato con las fixtures del legacy; sin datos aleatorios) | AppviewContractTest, Appview*Test |
| `member_comfirm.php` | 登録確認ページ | `publico.integraciones.appview.member-comfirm` | verificado (contrato con las fixtures del legacy; sin datos aleatorios) | AppviewContractTest, Appview*Test |
| `member_complete.php` | 登録完了ページ | `publico.integraciones.appview.member-complete` | verificado (contrato con las fixtures del legacy; sin datos aleatorios) | AppviewContractTest, Appview*Test |
| `member_init.php` | 会員ページ (inicio) | `publico.integraciones.appview.member-init` | verificado (contrato con las fixtures del legacy; sin datos aleatorios) | AppviewContractTest, Appview*Test |
| `member_comp.php` | 会員ページ (vinculación) | `publico.integraciones.appview.member-comp` | verificado (contrato con las fixtures del legacy; sin datos aleatorios) | AppviewContractTest, Appview*Test |
| `customerUpdate.php` | 個人情報の登録変更フォーム | `publico.integraciones.appview.customer-update` | verificado (contrato con las fixtures del legacy; sin datos aleatorios) | AppviewContractTest, Appview*Test |
| `anketo2.php` | 問診表 | `publico.integraciones.appview.anketo2` | verificado (contrato con las fixtures del legacy; sin datos aleatorios) | AppviewContractTest, Appview*Test |
| `privacyPage.php` | プライバシーポリシー | `publico.integraciones.appview.privacy` | verificado | tests/Feature/Recorrido/OperacionesRecorridoTest.php («integraciones»), AppviewContractTest |

**1.9 `system/tool/api` y CTI (`system/desktop_request`)**

| archivo legacy | función (ja) | ruta Laravel | resultado | prueba |
|---|---|---|---|---|
| `tool/api/checkKey.php` | (fragmento) | middleware `Integraciones\CheckCrmApiKey` | verificado (contrato con las fixtures del legacy; sin datos aleatorios) | ToolApiContractTest, SetRaitenDetailTest |
| `tool/api/category1/searchCustomerList.php` | `/system/tool/api/category1/searchCustomerList.php` | `publico.integraciones.tool.search-customer-list` | verificado | tests/Feature/Recorrido/OperacionesRecorridoTest.php («integraciones»), ToolApiContractTest |
| `tool/api/category1/getCustomerDetail.php` | `…/getCustomerDetail.php` | `publico.integraciones.tool.customer-detail` | diferencia documentada (para-japon §2): JSON sin escapar, como el legacy | tests/Feature/Recorrido/OperacionesRecorridoTest.php («integraciones»), ToolApiContractTest |
| `tool/api/category1/getSearchCateFormData.php` | `…/getSearchCateFormData.php` | `publico.integraciones.tool.search-form` | verificado (contrato con las fixtures del legacy; sin datos aleatorios) | ToolApiContractTest, SetRaitenDetailTest |
| `tool/api/category1/getRaitenList.php` | `…/getRaitenList.php` | `publico.integraciones.tool.raiten-list` | verificado | tests/Feature/Recorrido/OperacionesRecorridoTest.php («integraciones»), ToolApiContractTest |
| `tool/api/category1/getRaitenDetail.php` | `…/getRaitenDetail.php` | `publico.integraciones.tool.raiten-detail` | verificado (contrato con las fixtures del legacy; sin datos aleatorios) | ToolApiContractTest, SetRaitenDetailTest |
| `tool/api/category1/addRaitenRecord.php` | `…/addRaitenRecord.php` | `publico.integraciones.tool.raiten-add` | verificado (contrato con las fixtures del legacy; sin datos aleatorios) | ToolApiContractTest, SetRaitenDetailTest |
| `tool/api/category1/setRaitenDetail.php` | `…/setRaitenDetail.php` | `publico.integraciones.tool.raiten-set` | verificado (contrato con las fixtures del legacy; sin datos aleatorios) | ToolApiContractTest, SetRaitenDetailTest |
| `tool/api/category5/getStaffList.php` | `…/category5/getStaffList.php` | `publico.integraciones.tool.staff-list` | verificado | tests/Feature/Recorrido/OperacionesRecorridoTest.php («integraciones»), ToolApiContractTest |
| `desktop_request/ctiWindow.php` | `/system/desktop_request/ctiWindow.php?tel=` | `publico.integraciones.cti.window` | verificado | tests/Feature/Recorrido/OperacionesRecorridoTest.php («integraciones»), ToolApiContractTest |
| `desktop_request/customerDetailHtml.php` | `/system/desktop_request/customerDetailHtml.php` | `publico.integraciones.cti.customer-html` | verificado | tests/Feature/Recorrido/OperacionesRecorridoTest.php («integraciones»), ToolApiContractTest |
| `desktop_request/jGetCustomerData.php` | `/system/desktop_request/jGetCustomerData.php` | `publico.integraciones.cti.customer-json` | verificado | tests/Feature/Recorrido/OperacionesRecorridoTest.php («integraciones»), ToolApiContractTest |

**1.10 Utilitarios (`version/`, `air/`, `ptag/`, `exp_cmd/`, `cron/`, `instagram/`, `ipad/`)**

| archivo legacy | función (ja) | ruta Laravel | resultado | prueba |
|---|---|---|---|---|
| `version/crm_version.php` | `/version/crm_version.php` | `publico.integraciones.version.crm` | verificado (pruebas existentes; no leen staff ni 勤怠) | UtilityTest, SeguridadIntegracionesTest |
| `ptag/.htaccess`, `ptag/index.php` | `/ptag/<ID>` | `publico.integraciones.ptag` | verificado (pruebas existentes; no leen staff ni 勤怠) | UtilityTest, SeguridadIntegracionesTest |
| `air/update-info.xml`, `air/crossdomain.xml` | `/air/*.xml` | archivos estáticos en `public/air/` | verificado (pruebas existentes; no leen staff ni 勤怠) | UtilityTest, SeguridadIntegracionesTest |
| `air/air_info_out.php` | `/air/air_info_out.php` | `publico.integraciones.air.info` | verificado (pruebas existentes; no leen staff ni 勤怠) | UtilityTest, SeguridadIntegracionesTest |
| `exp_cmd/cron/get_shukei_data.php`, `get_shukei_data2.php` | `/exp_cmd/cron/get_shukei_data*.php` | comando `integraciones:shukei {year?} {month?}` | no se pudo probar (pendiente ⏸ de Japón: escribe en otro servidor) | — |

**Observado, igual que el legacy (no se cambia).** 勤怠情報 (`work_list_update`) y el AJAX 出勤区分 solo actualizan una fila de `tb_work_time` que ya existe, es decir, la que crea el terminal. A un empleado sin タイムカード ese mes no se le guarda nada y el AJAX responde vacío, como el `UPDATE` del legacy.

## 3. Descartados (28)

Clases:

- **(a)** fuera de alcance por Antony;
- **(b)** solo lo usaba algo de (a);
- **(c)** copia o duplicado;
- **(d)** roto o sin enlace en el legacy;
- **(e)** no es pantalla: lo reemplaza un servicio, el Scheduler o un parcial;
- **(f)** decisión técnica que quita una función visible.

| archivo legacy | motivo | clase |
|---|---|---|
| `staff/csv_download/csv_file_del.php` | borraba el CSV temporal; la descarga es directa (`StreamedResponse`) | (e) |
| `kintai/csv_download/csv_file_out.php`, `csv_file_del.php` | archivo temporal del botón Flash; descarga directa | (e) |
| `kintai/ajax_session_update.php` | guardaba la tienda para el botón Flash del CSV; Flash ya no existe y el CSV se descarga directo | (e) |
| `working/change_syukkin2.php` | sin enlaces y con inyección SQL; su regla «hora < 5 → día anterior» está en `WorkTimeService` | (d) |
| `working/csv_download/csv_file_del.php` | borraba el CSV temporal; descarga directa | (e) |
| `schedule/ajax_staff_shift_hatuban.php` | el `cd` se numera al guardar (`hatuban`) | (e) |
| `schedule/schedule.php` | duplicado de `config/shop_work_calendar.php` | (c) |
| `schedule/shift.php` | sin lógica; su enlace está comentado en `left_navi5.php` | (d) |
| `schedule/staff_shift.function.php` | funciones de fecha: `LegacyMonth` (Carbon) | (e) |
| `config/felica_mode.php` (カードリーダーモード設定) | solo sirve para fichar con FeliCa en touchcation | (b) |
| `config/card_new.php` (新規カード管理) | ídem; las tarjetas ya asignadas se siguen viendo y desvinculando desde la ficha | (b) |
| `config/card_staff_select.php` | fragmento de `card_new.php` | (b) |
| `api/mpa_customerSync.php` | sincronización con el POS | (a) |
| `api/mpa_registCustomer.php` | archivo vacío | (d) |
| `appview/anketo2_register.php` | include de `anketo2.php`; directo daba fatal 500 | (d) |
| `appview/reservation.php` | lee la BD `admin` y la クイック予約 de touchcation | (b) |
| `appview/quick_reservation.php`, `quick_reservation_register.php` | クイック予約 de touchcation (`numbered_ticket` no está en el backup) | (b) |
| `appview/introduction.php`, `detail_view.php` | leen la BD `admin` y sus enlaces salen de `admin/api` | (b) |
| `appview/ms_paid_member_regist.php`, `ms_paid_member_test.php` | código de prueba con un cliente fijo | (d) |
| `appview/class/*` | clases: su lógica está en servicios | (e) |
| `tool/api/category0/setPosdomain.php` | escribe el dominio del POS | (a) |
| `version/pos`, `android3`, `sharp` y las 6 APK | actualizador de touchcation (`jp.CrmShWeb`) | (a) |
| `exp_cmd/verUp/*` (11) | actualizadores históricos del esquema, de un solo uso | (d) |
| `cron/regenerateCronJob.php` | lo reemplaza el Scheduler | (e) |
| `instagram/index.php` | API de Instagram retirada: ya no funcionaba | (d) |
| `ipad/index.php`, `downLoadInfo.php`, `otherBrowser.php` | guía «ホームへダウンロードしてください» para añadir el CRM a la pantalla de inicio del iPad. Estática, sin enlaces desde el CRM, pero visible para quien tenga la URL | **(f)** |

**(f) avisada a S0:** la guía `/ipad/`. Si Antony quiere conservarla, basta con copiar las tres páginas como estáticos (sin lógica); el descarte fue por obsoleta.

## 4. Menú de 業務支援管理 (`system/inc/left_navi5.php`)

Cada enlace de `config/menu/operaciones.php` sale en la página y responde 200 como master (prueba «cada pantalla»). Para 店長 y staff limitado, ver el punto 2 de §1.

| bloque | entrada del legacy | en Laravel | visible para |
|---|---|---|---|
| スタッフ管理 | スタッフ新規登録 | `/admin/operaciones/staff/create` | 1024/新規 o master |
| | スタッフ検索・一覧 | `/admin/operaciones/staff` | todos |
| | スタッフグループ設定 | `/admin/operaciones/staff-groups` | master |
| | スタッフ検索項目設定 | `/admin/operaciones/staff-fields` | todos |
| | インフォメーション管理 | `/admin/operaciones/information` | todos |
| 勤怠管理 | 勤怠一覧 | `/admin/operaciones/working/calendar` | todos |
| | 勤怠データ一覧 | `/admin/operaciones/kintai` | todos |
| | 端末パスワード変更 | `/admin/operaciones/kintai/password` | master |
| | 各種設定 | `/admin/operaciones/kintai/config` | master |
| | 帳票管理 | `/admin/operaciones/working/report` | el legacy solo lo mostraba en un servidor (`SERVER_ADDR`); aquí, interruptor `CRM_WORKING_REPORT` |
| スケジュール管理 | 日別シフト管理, 月別シフト管理 | `/admin/operaciones/shifts/day`, `/shifts/month` | todos; en el legacy, solo en el servidor de 帳票 |
| | シフト区分管理 | `/admin/operaciones/shift-kinds` | master; en el legacy era una sección de 各種設定 |
| 初期設定管理 | 営業日設定 | `/admin/operaciones/shop-work` | todos |
| | カードリーダーモード設定, 新規カード管理 | — | descartados (b), §3 |
| | シフト管理 (`shift.php`) | — | comentado en el legacy, (d) |

Los enlaces comentados en el legacy (勤怠一覧 `working_list.php` y 勤怠集計一覧) tampoco salen en el menú, pero sus pantallas existen y están probadas.

## 5. Para Japón

Añadido a `Doc/qa/para-japon.md`:

- **§2:** el JSON de `tool/api` se arma sin escapar, como el legacy. Unas comillas crudas lo rompen; desde las pantallas no pasa.
- **Pendientes de Japón:** cómo cuentan 出勤日数 y 欠勤日数 en 集計. Solo cuenta «出勤» (no 遅刻 ni 早出), y 欠勤日数 puede salir negativo con 休日出勤.
- **Para S2 (datos, no código):** los socios de los datos de demostración y aleatorios llevan el móvil con guiones (`090-0000-0058`). El legacy los guarda sin guiones (`replace_tel` al dar de alta) y el CTI busca el número exacto que manda la centralita, así que con esos datos `jGetCustomerData?tel=09000000058` da `NO_DATA` (con guiones sí los encuentra). Avisado a S0.

## 6. Recorrido en navegador (:8081, tarea B.3)

- **Dónde:** :8081 (`crmsystem2`, `laravel13` b7bd8f3), con los datos aleatorios que cargó S0 (`CRM_SEED=20261130`, encima de los de los cinco módulos). No se volvió a sembrar nada.
- **Cómo:** Playwright (Chromium), comprobando en cada pantalla el estado HTTP, los errores de JS (`pageerror` y consola), `SQLSTATE` y el doble escape.
- **Usuarios:** `tencho_umeda` (店長, 梅田店) y `qa_partial` (solo 閲覧). El master no se usó: su clave en :8081 es la del backup y no está documentada (S2 hizo lo mismo); sus pantallas las cubre la prueba Pest «cada pantalla».

**Registros creados (todos QA-operaciones, no se borró nada ajeno):**

- staff `QA-operaciones 試験 &<太郎>` (cd 1796078373000860386, 梅田店);
- una jornada de 勤怠 del 28/11 (22:00 → 26:30, 備考 «QA-operaciones 夜勤 🌙»);
- un turno el 28/11 (22:00 → 26:00, comentario «QA-operaciones 夜勤 <b>&</b>») y otro el 2/12 (18:00 → 25:00).

Se quedan en :8081 como muestra. Para quitarlos: 削除 de la ficha (deja `disp_flg 9`) y, como master, 削除 de la jornada.

| pantalla | qué se hizo | resultado |
|---|---|---|
| スタッフ検索・一覧 | この条件で抽出する; cambiar 表示件数 (JS) | 9 empleados de 梅田店, incluidos los aleatorios (齋藤 邊). Sin búsqueda la lista sale vacía, como el legacy. 表示件数 recarga con `kensu=20` |
| スタッフ新規登録 | alta con 郵便番号 → 住所 (AJAX `zip.php`), confirmación y registro | dirección rellenada (大阪府 / 大阪市北区 梅田); 確認 y 完了 con el nombre escapado una sola vez; queda en su tienda |
| 勤怠データ一覧 / 新規追加 | cambiar fecha con los desplegables; 勤怠データを追加する para el staff QA con salida a las 26:30 | 勤怠データを新規追加しました。 La lista del 28/11 la muestra con 22:00 / 26:30, y las noches aleatorias salen igual que en el legacy (`30:27`) |
| CSV diario del terminal | enlace CSVとして出力する | `text/x-csv; charset=Shift_JIS`, `kintai20261128.csv`, columnas del legacy; el emoji sale como `?` (no existe en Shift_JIS). El nombre va tal como está en la BD, igual que `csv_out.php` |
| 勤怠一覧 (calendario) | flechas de mes (<< 11月へ) y 表示 del día 28 | navega por GET y abre la lista del día de 梅田店 con 10 empleados |
| 勤怠一覧 día / variante / NG | abrir; AJAX `change_syukkin.php` con jQuery de la página sobre el staff QA; abrir y cerrar el formulario 訂正内容を入力 de NG | AJAX 200 con CSRF. Sin タイムカード responde vacío y no escribe, como el legacy. El formulario de NG se pinta con sus 出勤状況/区分 y se cierra. No se guardó nada sobre staff que no fuera QA |
| スタッフ一覧 mensual / 集計 | abrir con 100 por página | 200, sin doble escape |
| 日別シフト | modal スケジュール設定 del staff QA: horas, 役職 y メモ; 設定 (JS) y 更新 | guardado y recargado; los nombres de シフト区分 salen bien |
| 月別シフト | elegir el staff QA, botones de mes, modal del día 2 y 更新 | guardado (18:00 → 25:00) |
| 帳票管理 | abrir | 403: el interruptor `CRM_WORKING_REPORT` está apagado en :8081, como por defecto (el legacy solo lo enseñaba en un servidor). La pantalla con datos la prueba Pest con el interruptor encendido |
| インフォメーション, 営業日設定, スタッフ検索項目設定 | abrir | 200, sin errores |
| qa_partial | las mismas pantallas | 403 en 新規, 修正, グループ, 各種設定 y シフト区分; el menú oculta スタッフ新規登録; el resto 200, sin errores de JS |
| appview | memberId, qr_code, coupon, stamp, used_coupon_list, privacyPage, member_kiyaku, visit_history y photo_gallery de un socio aleatorio; member_login con clave errónea | todas 200. El login erróneo da «ログイン情報に間違いがあります». `privacyPage.php` sin parámetros da «不正なリクエストです», como el legacy. En `stamp.php` faltaban dos imágenes (ver abajo) |
| CTI | customerDetailHtml, jGetCustomerData (con y sin guiones) y ctiWindow (sin socio y con socio) | ficha con sus 来店履歴; JSON en líneas `cd<>nombre<>…`; 302 a 顧客一覧・検索 y a 予約表 (`isCti=1`), y la redirección abre la lista con la sesión del staff |

**Fallos encontrados y arreglados en este recorrido:**

1. **シフト (día y mes), la メモ se estropeaba al volver a guardar.**
   - **Qué pasaba:** el comentario llega al JS con `urlencode` y `add.shift.js` lo decodifica con `decodeURI`, que no deshace `+`, `%26` ni `%2F`. El campo oculto quedaba como `QA-operaciones+夜勤+<b>%26<%2Fb>` y el siguiente 更新 de ese día lo guardaba así, en todos los turnos del día con espacios, `&` o `/`.
   - **En el legacy:** pasa lo mismo (`staff_shift.php:361` y `add.shift.js:237`).
   - **Arreglo:** `rawurlencode` en las dos vistas y `decodeURIComponent` en `add.shift.js`. Ahora el valor vuelve exacto.
   - **Prueba:** `StaffShiftTest` («la メモ llega al JS codificada…»), que falla con la codificación vieja.
   - **Pendiente:** :8081 sirve la copia de S0, así que el arreglo se verá allí cuando lo integre.
2. **appview `stamp.php` sin imágenes de sello.**
   - **Qué pasaba:** pintaba los sellos conseguidos con `/hp/inc_m/img/stamp_get.gif`, un estático de `hp/` que no se había copiado (404).
   - **Arreglo:** copiados byte a byte `public/hp/inc_m/img/stamp_get.gif` y `public/hp/user/img/spacer.gif` (los espaciadores de los cupones), con su prueba en `AppviewCouponTest`.
   - **Otra imagen:** `/hp/uploads/c4/stamp/11.gif` (el diseño de sello de los datos de S3) también da 404. Es un dato de demostración sin archivo, no código.
