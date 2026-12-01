# Regresión en el navegador de la UI moderna (paso 2)

S3, 2026-12-01, a petición de S0.

**Dónde:** `http://localhost:8081`, que sirve `laravel13` f6ced44e con el build al día; UI anterior en `http://127.0.0.1:8090`.

**Quién:** Playwright con dos usuarios:
- **master** (12345678);
- **tencho_umeda** (店長 de 梅田店, demo1234).

**Scripts:**
- `Doc/qa/scripts/regresion_ui.js`: recorre los menús del layout moderno. Hace BFS por `#crm-nav`, `.crm-side-nav`, los accesos rápidos `a.crm-quick` y `.crm-group-links`, sin seguir enlaces de borrado ni de cierre de sesión.
- `Doc/qa/scripts/regresion_forms.js`: lleva los formularios principales hasta la pantalla de confirmación, sin registrar.

**Qué se mira en cada pantalla:**
- estado HTTP;
- errores de JS (`pageerror` y `console.error`);
- texto de error de PHP o SQL;
- entidades escapadas dos veces, visibles en el texto o en `title`, `placeholder`, `aria-label`, `value` o `href`;
- recursos que fallan (XHR, scripts, CSS);
- el enlace 旧デザイン.

## 1. Resumen

| Recorrido | Pantallas | 500 / error PHP | Errores de JS | Escape doble | Otros |
|---|---|---|---|---|---|
| Menús, master | 109 | 0 | 0 | 0 | — |
| Menús, tencho_umeda | 91 | 0 | 0 | **1** (fallo 1) | — |
| Rutas GET de `admin/` sin parámetros, master | 242 | 0 | 0 | 0 | 403, 404 y fragmentos AJAX esperados (§3) |
| Rutas GET de `admin/` sin parámetros, tencho_umeda | 242 | 0 | 0 | **5** (fallo 1) | Los mismos de master, más 403 de permisos de 店長 (§3) |
| 390 px claro y oscuro, menús, master | 109 | — | — | — | **3 con scroll horizontal** (fallo 2) |
| Formularios hasta 確認, master y tencho_umeda | 15 | 0 | 0 | 0 | No se grabó nada (§4) |
| 旧デザイン ⇄ 新デザイン | 109 + clic real en los dos sentidos | — | — | — | Falta el botón ⇄ en 1 pantalla de :8090 (fallo 3) |

**Módulos cubiertos (menús):**
- 顧客管理 (`category1`), incluidos 入退室 y 売上管理;
- 販売促進管理 (`category3`), con お知らせ, デコメール, プッシュ通知, フォロー, 自動, クーポン, スタンプ, ポイント, アンケート, 来店履歴, 予約 y リマインダ;
- 予約管理 (`admin/reservas/timetable`, el inicio de `category5`);
- マイページ (`category6`);
- 業務管理 (`operaciones`);
- 端末・サイネージ (`category7` / `terminales`);
- 基本設定 (`category0`).

## 2. Fallos

| # | Dónde | Qué pasa | Dueño |
|---|---|---|---|
| 1 | Nombres de staff en 5 pantallas, vistas como 店長 de 梅田店 (donde está la fila):
- スタッフ別集計 (`ventas/reports/staff`), lista «集計を行うスタッフ», que llega por AJAX;
- 売上データ削除 (`ventas/sales`);
- 売上データ内容 (`ventas/sales/form`);
- 予約新規登録 (`reservas/create`);
- スタッフ施術管理 (`reservas/staff-works`). | El nombre `QA-operaciones 試験 &<太郎>` sale como `QA-operaciones 試験 &amp;&lt;太郎&gt;`. `tb_staff.name` lo guarda escapado (`&amp;&lt;太郎&gt;`, como el legacy). `Admin\Sales\OptionController::staff` (`ajax_staff.php` de `karute_menu`) lo pinta con la vista `admin.ventas.options.staff`, que lo vuelve a escapar (`&amp;amp;…`). El `OptionController` de clientes usa `e($name, false)` y no tiene el problema. Como master no se ve hasta elegir tienda, porque la lista llega por AJAX. En las otras cuatro pantallas el nombre se pinta en el servidor con `{{ }}` y tiene el mismo problema. El legacy guarda los textos escapados (`htmlspecialchars` al grabar) y los muestra en crudo | **S2** (ventas y reservas): `e($s->name, false)`, el mismo criterio que `Admin\Customers\OptionController::options()`, en las 5 pantallas. La pantalla es de S3 (préstamo, 3564cdf), pero el fallo está en el parcial de opciones |
| 2 | 日別シフト (`operaciones/shifts/day`), 月別シフト (`operaciones/shifts/month`) y エリア管理 (`/system/category0/config/area.php`) a 390 px, claro y oscuro | La **página** tiene scroll horizontal: 3022 px en las dos de シフト (la rejilla de horas no queda dentro de `#printArea`/`.center-block` a ese ancho) y 688 px en エリア (`form.form` con el árbol dTree en `float` al 30 %). `ui-operaciones.md` dice que la rejilla de シフト «ya hace scroll dentro de `#printArea`»: a 1440 sí, a 390 no | **S5** |
| 3 | :8090, inicio de 予約管理 (`/admin/reservas/timetable`) | Sin botón «⇄ 新デザイン». `scripts/ui-legacy-boton.php` solo lo pone en páginas con `id="header"`, para no tocar las ventanas emergentes, y esta pantalla del legacy no lo tiene. Las otras 108 pantallas del menú sí lo tienen y apuntan a la misma ruta | **S0** (script del contenedor `crm-ui-legacy`) |

**Observación, sin fallo:** :8081 (`localhost`) y :8090 (`127.0.0.1`) no comparten cookie. El primer clic en 旧デザイン lleva al login de :8090, y tras entrar se llega a 総合トップ (`select.php`), como el legacy, no a la pantalla pedida. Desde el segundo clic se abre la misma pantalla.

## 3. Recorrido por rutas: lo marcado que es esperado

De las 242 rutas GET de `admin/` sin parámetros (sin exportaciones, CSV, PDF, QR ni borrados):

- **403, por permisos:**
  - `clientes/import` y `clientes/point-settings` (solo master por IP, como `csv_import`/`point_setting` del legacy);
  - `operaciones/working/report`.

  Son los mismos 403 de la sexta pasada de `regresion.md`.
- **403 solo para tencho_umeda:** `operaciones/kintai/config`, `kintai/password`, `shift-kinds`, `staff-groups` (y sus `sort`) y todo `admin/senalizacion`. Son pantallas de master, y el menú de 店長 no las enlaza.
- **Redirección:** `stamp/stamp_rules_update` sin `cd` vuelve a la lista.
- **404, porque falta el registro:**
  - los detalles `*_shousai` (mail_mag, decomail, mycoupon, push);
  - `mail_mag/customer_list`, `push/push_follow_list` sin `type_flg`, `reservas/slots/edit`, `terminales/paper-cards/aggregate` y `clientes/visit-records/create`.

  Con sus parámetros abren desde los menús.
- **«Página casi vacía»:**
  - fragmentos AJAX y opciones (`*/options/*`, `timetable/data`, `slots/status`, `mail_sended_list`, `clientes/points`, `stamps`, `reports/model1|2`, `sales/form`, `free/ranks`, `calendar-select`, `customer-select`, `related-customer`, `packages/preview`);
  - `anketo*/anketo_answer_shousai` sin respuesta elegida.
- **Descargas:** `senalizacion/invoice` y `senalizacion/receipt` descargan su PDF.
- **Recursos 404:** solo `/hp/uploads/c4/stamp/<n>.gif`, los diseños de sello de los datos de demostración, que no tienen archivo. Ya conocido, no es código.
- **Aviso de Chrome:** «Permissions policy violation: unload» de `tiny_mce.js` (ya anotado en `jquery3-legacy.md`).

## 4. Formularios hasta la confirmación (master y tencho_umeda)

Datos `QA-promocion`, con `& <テスト>` en nombre y texto para ver el escape. Ninguno se registró: tras las pruebas, `tb_customer`, `tb_staff`, `mailmag_master`, `tb_mycoupon_master`, `tb_point_rules`, `tb_stamp_rules`, `tb_recruit` y `push_follow_master` tienen las mismas filas que antes, y no hay ninguna fila `QA-promocion`.

| Formulario | Resultado (los dos usuarios) |
|---|---|
| 顧客新規登録 (`clientes/create`) | Llega a 顧客新規登録 確認 (書き直す / この内容で登録する). El nombre `QA-promocion 顧客 & <テスト>` se ve tal cual. Los errores de validación (半角数字, 形式, 半角英数) se pintan junto a cada campo |
| スタッフ新規登録 (`operaciones/staff/create`) | Llega a スタッフ新規登録 確認 tras corregir los campos que marca la validación |
| フォローお知らせ / フォロー通知 (`follow_new`, `?kind=followPush`) | Llega a フォロー…配信条件確認 (書き直す / 配信内容設定へ). Sin 配信日, el aviso del legacy «配信日が空白です» |
| 自動お知らせ / 自動通知 (`auto_new`, `?kind=autoPush`) | Llega a 自動…配信条件確認. Sin mes, «配信月をご選択下さい。» |
| リマインダーメール (`reminder_new`) | Llega a リマインダーメール配信条件確認 |
| 新規お知らせ配信 (`mail_customer_select` → この条件で配信する → `mail_new` → 配信確認へ) | Llega a `mail_new_confirm` (テストお知らせ配信 / 抽出しなおす / 文章を書き直す / 配信する). El cuerpo con `& <テスト>` se ve sin escape doble. No se pulsó 配信する |
| 簡易予約 (`reservas/simple/create`) | Llega a 確認 (書き直す / この内容で予約する) con `QA-promocion 予約 & <テスト>` tal cual |
| クーポン / ポイントルール / スタンプルール / 求人情報 (graban sin confirmación) | Enviados vacíos: «※店舗を選択して下さい。», «※必須項目です。», «※ルール区分を選択して下さい。», «※職種を選択して下さい。». No se graba nada |
| 売上データ作成 (`ventas/sales/create`) | Abre con 売上データ作成フォームを開く (ventana aparte). Solo se comprobó que la pantalla abre |

## 5. 旧デザイン ⇄ 新デザイン

- En :8081, las 109 pantallas del menú (y 134 de las rutas) tienen 旧デザイン con `http://127.0.0.1:8090` + la misma ruta y query. Ninguna difiere.
- En :8090, 108 de 109 tienen «⇄ 新デザイン» con `http://localhost:8081` + la misma ruta y query. La que falta es el fallo 3.
- El `<title>` de cada una de las 109 pantallas coincide entre :8081 y :8090.
- Clic real en los dos sentidos (`push_follow_list?type_flg=follow`, tencho_umeda): abre フォロー通知設定一覧 en las dos UI.
