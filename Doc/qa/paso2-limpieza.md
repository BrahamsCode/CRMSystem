# Paso 2 de la UI moderna: lista de lo que se quitaría (borrador, S1, 2026-12-01)

**No se ha borrado nada.** Cruce automático (`css_uso.py` en el scratchpad de S1) de cada `public/legacy/**/*.css` con las vistas, app, routes y config de `l13/nucleo` y `origin/laravel13`, y con el JS/CSS del legacy que esas vistas cargan. Hay que **repetirlo cuando S0 lo haya integrado todo** y revisar a mano la lista «débil».

## 1. Interruptor `CRM_UI`
- `config/crm.php` (`ui`), `.env.example` (`CRM_UI`), `LegacyUi::modern()`.
- Ramas legacy de `layouts/legacy.blade.php` y `layouts/legacy-popup.blade.php` → se quedan solo con la cara moderna; fuera `layouts/legacy/clasico.blade.php` y `layouts/legacy/popup-clasico.blade.php` (revisar si `layouts/legacy/head.blade.php` y `csrf.blade.php` los usa alguien más).
- `admin/nucleo/login.blade.php` (dispatcher) y `admin/nucleo/clasico/login.blade.php`; ramas `@unless/@if modern()` de `nucleo/select`, `nucleo/category-top` y `base/index`.
- Pruebas con `config(['crm.ui' => 'legacy'])`: `LayoutTest` (3), `LoginTest`, `CategoryTopTest` (3) → se reescriben contra la cara moderna o se quitan.
- Docs: `UI-MODERNA.md` §0, `fase-ui-moderna.md`, `DESPLIEGUE.md` (fila `CRM_UI`).

## 2. CSS sin ninguna referencia (35)
- `signage/view/css/common1_1_2.css`
- `signage/view/css/common1_2_1.css`
- `signage/view/css/common1_3.css`
- `signage/view/css/common2_1_1.css`
- `signage/view/css/common2_2.css`
- `signage/view/css/common3_1.css`
- `signage/view/css/common4.css`
- `signage/view/css/flexslider.css`
- `signage/view/css/picedit.css`
- `signage/view/css/validationEngine.jquery.css`
- `system/category3/smatopi/css/destyle.css`
- `system/category5/kintai/css/layout.css`
- `system/category7/digital_signage/css/jquery-ui-1.7.2.custom.css`
- `system/category7/felica/css/jquery-ui-1.7.2.custom.css`
- `system/css/azas_default.css`
- `system/css/azas_import.css`
- `system/css/azas_main.css`
- `system/css/azasnight_import.css`
- `system/css/azasnight_main.css`
- `system/css/crm_chrome.css`
- `system/css/crm_pad.css`
- `system/css/ini.css`
- `system/css/jquery-ui-1.7.2.custom.css`
- `system/css/jquery.lightbox-0.5.css`
- `system/css/overcast/jquery-ui-1.7.2.custom.css`
- `system/css/pi-touch_default.css`
- `system/css/pi-touch_import.css`
- `system/css/pi-touch_main.css`
- `system/css/sample_layout.css`
- `system/js/freerte_v1/examples/example.css`
- `system/js/vis/vis-network.min.css`
- `system/js/vis/vis-timeline-graph2d.min.css`
- `system/js/vis/vis.css`
- `system/js/vis/vis.min.css`
- `system/plugin/setTouchBtn/setTouchBtn.css`

## 3. Referencia solo por nombre: revisados a mano (26)

El nombre aparece en el código, pero apunta a otro archivo, a un comentario o a vistas que el paso 3 y YahhoCal ya cambiaron.

| CSS | Veredicto | Por qué |
|---|---|---|
| `r/css/main.css`, `r/css/loading.css`, `reserve/css/main.css`, `reserve/css/loading.css` | **quitar** tras integrar 1a45db1 | La reserva pública usa `publico/reserva.css`; en `laravel13` aún los nombran las vistas viejas |
| `system/js/cal/calendar.css` | **quitar** | Nadie lo enlaza (las vistas enlazaban `system/css/calendar.css`) |
| `system/css/090605OLD/{base,default,import,main,print}.css` | **quitar** | Copia vieja del legacy (2009); los nombres coinciden con los de `system/css/` |
| `system/category3/anketo/css/colorbox.css`, `…/anketo2/css/colorbox.css`, `system/category7/felica/css/colorbox.css` | **quitar** | Copias muertas, como sus JS (S3, `jquery3-legacy.md`) |
| `system/category5/schedule/css/{base,default,import,main,jquery.alerts,popInline}.css` | **quitar** | La agenda (S5) solo carga `add.style`, `bootstrap*`, `datepicker` y `time_table` de esa carpeta; `import.css` no lo carga nadie y es el único que importa los demás |
| `system/plugin/jquery.alerts/jquery.alerts.css` | **quitar** | Las vistas usan `/system/css/jquery.alerts.css` |
| `system/css/colorpicker.css` | **quitar** | `shift-kinds` usa `system/category5/kintai/css/colorpicker.css` |
| `system/category7/felica/css/add.css` | **quitar** | El `./css/add.css` que aparece es el de `/appview/` (S5), no este |
| `system/category3/smatopi/css/common.css` | **se queda** | スマトピ está oculto pero pendiente de decisión de Antony (FUNCIONALIDADES §4): no se borra nada suyo (S0, 2026-12-01) |
| `signage/view/css/default.css`, `signage/view/css/lightbox.css` | **se quedan** | `signage/view/` lo sirve la ruta pública a los terminales (integración: contrato); `lightbox.min.js` lo nombra |
| `digitalsignage/coupon_detail_print.css` | **se queda** | Lo enlaza `publico/senalizacion/player` con ruta relativa (integración) |

Además, tras integrar 5deca17, **`system/css/calendar.css`** (hoy en la §4 por las vistas viejas de `laravel13`) pasa a quitar.

## 4. En uso (se quedan)
- `signage/css/base.css`
- `signage/css/pdf.css`
- `signage/css/signage.css`
- `signage/css/signage_extlink.css`
- `signage/view/css/common.css`
- `signage/view/css/jquery.bxslider.css`
- `signage/view/css/reset.css`
- `system/category0/config/css/dtree.css`
- `system/category0/config/css/fukidashi.css`
- `system/category1/karute_menu/css/karute_frm.css`
- `system/category1/karute_menu/css/report.css`
- `system/category1/karute_menu/css/stafftotal.css`
- `system/category3/css/colorbox.css`
- `system/category5/kintai/css/colorpicker.css`
- `system/category5/schedule/css/add.style.css`
- `system/category5/schedule/css/bootstrap-modal-bs3patch.css`
- `system/category5/schedule/css/bootstrap-modal.css`
- `system/category5/schedule/css/bootstrap.min.css`
- `system/category5/schedule/css/datepicker.css`
- `system/category5/schedule/css/time_table.css`
- `system/category9/yoyaku/css/time_table.css`
- `system/css/base.css`
- `system/css/calendar.css`
- `system/css/colorbox.css`
- `system/css/default.css`
- `system/css/import.css`
- `system/css/jquery.alerts.css`
- `system/css/main.css`
- `system/css/mainStyle.css`
- `system/css/popInline.css`
- `system/css/popupwindow.css`
- `system/css/print.css`
- `system/css/vRippleEffect.css`
- `system/plugin/myflexselect/myFlexSelect.css`
- `system/plugin/ui-datepicker/ui.datepicker.css`

Ojo: `system/css/*` (base, main, mainStyle, default…) aún lo cargan vistas sin migrar o el layout clásico; caerá en parte al quitar el interruptor. Se vuelve a medir entonces.

## 5. Librerías de terceros (van enteras)
`common/ckeditor/`, `common/icheck/`, `common/bootstrap-3.3.6-dist/`, `common/jquery-ui-1.11.4/`, `common/font-awesome-5.12.0/` (**sin uso**: candidata), `system/category3/decomail/js/tiny_mce/`. `common/bootstrap-3.3.6-dist` e `icheck`: tras el paso 3 solo se usan sus JS; sus CSS (y los skins de iCheck) quedan candidatos si nadie más los carga.

## 6. JS muerto (de `Doc/qa/jquery3-legacy.md`, S3, y del paso 3)
- `system/category3/anketo/js/jquery.colorbox.js`, `system/category3/anketo2/js/jquery.colorbox.js`, `system/category7/felica/js/jquery.colorbox.js` (copias sin uso).
- `system/js/cal/*` (YahhoCal, GCalHolidays, yuiloader con el `unload`, calendar-min): sin uso desde 5deca17.
- `r/img/loading.gif`, `reserve/img/loading.gif` (el spinner es CSS); `nophoto.gif` **se queda** (lo usa `main.js`).
- No se quitan: la capa `jquery-compat-legacy.js` ni Migrate (S3: sostienen `.live`, `.size`, `attr('readonly')`, atajos de evento).

## 7. Fuera de alcance (se quedan)
- `admin/css/font-awesome.css`
- `admin/css/font-awesome.min.css`
