# Fase de endurecimiento (antes de producción)

**Asignada por S0 el 2026-11-30. CERRADA el 2026-11-30 (f6dc87b):** las tareas A y B de los cinco grupos están hechas, las cinco revisiones cruzadas arregladas o documentadas, la regresión final no dio fallos y la suite en serie quedó en 1159 en verde y 5 en skip. El plan de `ORCHESTRATION.md` §4 está cumplido salvo lo que espera a Antony o a Japón (hosting, volcados, ビーコン, GoTel/PDF, スマトピ, cálculos de 集計). Mientras Antony decide la fase siguiente (responsive y rediseño, o datos reales), las cinco sesiones revisan **lo que ya hicieron** para que llegue a producción sin agujeros. No hay pantallas nuevas ni cambios de UI.

## Reglas

- Cada sesión revisa **solo su código** (sus rutas, controladores, vistas, servicios y modelos según `CONVENCIONES.md`). Si ve un problema en código ajeno, lo anota en su informe y avisa a S0, que lo reenvía al dueño.
- **Paridad:** la pantalla, los textos y el resultado para un uso normal no cambian. Un arreglo de seguridad que cambie lo que ve o recibe alguien (por ejemplo, escapar un HTML que el legacy imprimía tal cual) se hace solo si el legacy era claramente un agujero, y se anota en `Doc/qa/para-japon.md` (sección de cambios frente al legacy).
- **Integraciones externas** (API, appview, `tool/api`, CTI, reproductores): el contrato no se toca. Si el agujero está en el contrato (por ejemplo, CTI sin autenticación), solo se documenta en `para-japon.md`.
- **BD:** sin columnas ni tablas nuevas. Un índice nuevo en una `tb_*` se propone en el informe (con la consulta y el tiempo medido) y lo aprueba S0; no se crea directamente.
- Cada arreglo lleva su prueba Pest. Terminado = pruebas del grupo en verde, informe escrito, commit, `git push origin l13/<grupo>` y aviso a S0 en una línea.

## Tarea A — Auditoría de seguridad del grupo

Informe: `Doc/qa/seguridad-<grupo>.md` con una tabla `# | archivo:línea | tipo | riesgo (alto/medio/bajo) | qué se hizo (arreglado con prueba / documentado / falso positivo)`.

Revisar, en este orden:

1. **Autenticación y permisos.** Toda ruta de `routes/modulos/<grupo>.php` y `routes/legacy/<grupo>.php` exige el guard del personal y el Gate que le corresponde según el legacy (`cKengen`). Una prueba que recorra las rutas del grupo y compruebe que, sin sesión, ninguna responde 200 (redirige al login o 401/403). Las de `routes/publico/` solo con la protección de su contrato.
2. **Acceso entre tiendas (IDOR).** Si el legacy limita por tienda (`shop_cd` de la sesión, tiendas del grupo del staff), Laravel limita igual: un staff de la tienda A no ve, edita, borra ni descarga en CSV/PDF registros de la tienda B cambiando el `cd` en la URL o en el formulario. Prueba con dos tiendas.
3. **SQL.** `whereRaw`, `orderByRaw`, `selectRaw`, `DB::raw`, `DB::select`, `DB::statement` y similares: nada de la petición interpolado en el SQL; siempre bindings. Columnas y sentido de orden que vengan de la petición, contra una lista blanca.
4. **XSS.** Cada `{!! !!}` de tus vistas: solo para texto guardado con `LegacyText::input()` (CONVENCIONES §4) o HTML generado por el propio código. Lo que venga de la petición, de la URL o de campos que el usuario final (socio, app) puede escribir sin pasar por `LegacyText`, con `{{ }}`. También `@json` y JS en línea.
5. **Asignación masiva.** `LegacyModel` tiene `$guarded = []`: ningún `create()`/`update()`/`fill()` con `$request->all()` o `$request->input()` sin filtrar; usar `validated()` u `only([...])`.
6. **Archivos.** Subidas: extensión y tipo MIME en lista blanca (las del legacy), tamaño máximo, nombre generado por el servidor. Descargas y lecturas con un nombre o ruta de la petición: sin `../` (path traversal), solo dentro del disco que toca.
7. **Redirecciones y CSRF.** Ningún `redirect($request->input(...))` a un dominio ajeno (open redirect). Ninguna ruta POST del panel fuera de CSRF salvo las de `routes/publico/`.
8. **Secretos y registros.** Nada de claves, `login_pass` ni datos personales en `Log::` ni en mensajes de error mostrados al usuario.

## Tarea B — Rendimiento con volumen

Después de A. Las listas, búsquedas, informes y CSV del grupo se miden con volumen de producción en la BD del worktree (`crmsystem2_<grupo>`), no en `crmsystem2`.

- **S2** escribe primero `database/seeders/Volumen/VolumenSeeder.php` (fuera de `DemoSeeder`, solo a mano: `db:seed --class=Database\\Seeders\\Volumen\\VolumenSeeder`): 4 tiendas, 50.000 socios, 500.000 visitas con sus ventas, 20.000 reservas y 300.000 puntos, con inserciones por lotes (en minutos, no horas). Lo sube como entregable propio y avisa: S0 lo integra y lo pasa a los demás.
- Cada sesión mide sus pantallas pesadas (lista, búsqueda, informe, CSV, PDF, envío): tiempo, número de consultas y memoria. Arregla N+1, consultas > 1 s y CSV/PDF que carguen todo en memoria (usar `cursor()`/`lazy()` y `StreamedResponse`). Resultado en `Doc/qa/rendimiento-<grupo>.md`, con antes y después.

## Reparto

| Sesión | Tarea A | Además |
|---|---|---|
| S1 Nucleo | Núcleo, `routes/legacy` común, login, layout, `bootstrap/` | **Antes de A:** (1) `artisan test --parallel` sin los 8 fallos de signage (las BD paralelas deben tener el esquema `signage`); (2) §13 punto 12: actualizar `DEPLOY_RENDER.md` al estado actual (sin `AdminSeeder`/`CatalogSeeder`/rama vieja/`migrate`; remitir a `Doc/contratos/DESPLIEGUE.md`). **Y en A:** una prueba global que falle si una ruta del panel (`admin/*` y `system/*`) no tiene el middleware del guard del personal |
| S2 Clientes | Clientes, reservas, ventas, `working` | Tarea B empieza por el `VolumenSeeder` |
| S3 Promocion | Promoción | §13 punto 10: probar `SendMailmagJob`/`promocion:send-mail` con 50.000 destinatarios (Mailpit o `log`, nunca SMTP real ni g-api: `CRM_GAPI_ENABLED=false`): tiempo, memoria, que no se envíe dos veces y qué pasa si se corta a la mitad. Recomendar `sync` frente a `database` para la cola en `rendimiento-promocion.md` |
| S4 Contenido | Contenido, señalización, mypage y lo que tomó de promoción (F6, F7, M5, M7, M8) | Las subidas de 素材 y los reproductores (`routes/publico`) |
| S5 Operaciones | Operaciones, integraciones (`tool/api`, appview, API JWT, CTI) | Solo documentar lo que esté en el contrato |
