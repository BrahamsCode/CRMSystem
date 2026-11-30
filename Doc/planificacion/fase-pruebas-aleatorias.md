# Fase de pruebas con datos aleatorios y verificación de paridad

**Asignada por S0 el 2026-11-30. CERRADA el 2026-11-30:** los cinco generadores y los cinco recorridos están hechos, las pantallas se vieron en navegador con los datos de los 5 módulos, salieron 11 fallos y están arreglados, la suite en serie dio 1213 en verde y 5 en skip, y la sexta regresión (S3) quedó arreglada con el versionado de `add.shift.js` (S5). Resultado para Antony en `Doc/FUNCIONALIDADES-LEGACY.md` §3b. Antony: «sí, y haz tú las pruebas poniendo datos random, no hago despliegue por ahora, y dime si tiene todas las funcionalidades del legacy excepto las que te dije no trabajar».

No hay volcado de producción: las sesiones generan datos aleatorios y prueban con ellos **cada función migrada**. El despliegue queda aplazado (`DESPLIEGUE.md` no se toca). Al final, S0 escribe el inventario completo para Antony en [`Doc/FUNCIONALIDADES-LEGACY.md`](../FUNCIONALIDADES-LEGACY.md).

## Punto de partida (S0, 2026-11-30)

- Las tablas de paridad de `Doc/diseno/*.md` tienen 624 filas: 475 hechas, 7 pendientes (スマトピ ×2, ビーコン ×4 y `get_shukei_data`, todas esperan a Antony o a Japón) y 142 descartadas.
- Cruce de archivos: los 1372 `.php` del legacy dentro del alcance (sin `hp/`, `admin/`, touchcation, category8, category11, category12 ni librerías) aparecen todos en alguna tabla. No falta ninguno.
- Lo que **no** está comprobado: que cada fila «hecho» funcione con datos variados. S4 tiene además 35 filas con «falta verlo con el layout real en navegador».

## Reglas

Son las de la fase de endurecimiento, y además:

- Cada sesión prueba y arregla **solo su código**. Si encuentra un fallo ajeno, lo anota en su informe y avisa a S0.
- **Paridad:** el resultado tiene que ser el del legacy (`crm2-php8`, solo lectura): mismos registros, totales, orden, textos y CSV. Si Laravel difiere, se arregla con su prueba Pest. Si el legacy estaba roto, se deja como en Laravel y se anota en `Doc/qa/para-japon.md`.
- **BD:** sin columnas ni tablas nuevas.
- **Seguridad de los datos:**
  - Nada externo. `CRM_GAPI_ENABLED=false`, correo solo a Mailpit o `log`, y ninguna llamada a `b.g-api.net`, SMTP real ni el servidor POS.
  - `development.crm-s.net` sigue siendo de solo lectura.
- **Memoria:** en los worktrees, solo las pruebas del grupo (por ruta o `--filter`), nunca la suite completa. La suite completa en serie la pasa S0.
- **:8081 (`crmsystem2`):** solo S0 carga datos ahí. Las sesiones pueden crear registros que empiecen por `QA-<grupo>` y borrar únicamente esos.
- **Terminado** = pruebas del grupo en verde, informe escrito, commit, `git push origin l13/<grupo>` y aviso a S0 en una línea, todo en el mismo turno.

## Tarea A — Datos aleatorios

- **S1** escribe primero `database/seeders/AleatorioSeeder.php`, el llamador:
  - igual que `DemoSeeder`: lista de seeders por módulo y salta los que no existan;
  - semilla aleatoria por ejecución, impresa al empezar; `CRM_SEED=<n>` la repite;
  - Faker `ja_JP`;
  - se niega a correr en producción;
  - corre **encima** de `DemoSeeder` y se puede repetir: añade datos, numera con `hatuban` y no choca con lo que ya hay.
  - Lo sube enseguida, como entregable propio, para que los demás lo usen.
- **Cada sesión** escribe `database/seeders/Aleatorio/<Grupo>AleatorioSeeder.php` para las tablas que leen sus pantallas. Lleva volumen moderado (cientos o miles de filas, no el de `VolumenSeeder`) y variedad a propósito:
  - todos los estados y banderas: `disp_flg` 0/9, `mailmaga_flg` 0/1/9, socio de pago o no, borrados y recuperados;
  - las 4 tiendas y la master;
  - campos opcionales vacíos y textos al largo máximo de la columna;
  - kana de ancho completo y medio ancho, kanji poco comunes y emoji si la columna los admite;
  - fechas pasadas y futuras, fin de mes, 29 de febrero y cambio de año;
  - importes 0, y negativos donde el legacy los admita;
  - staff con permisos limitados y un grupo desactivado (S1).
- **Orden:** cada sesión puede escribir su seeder sin esperar a S1, leyendo las tiendas y el staff que deja `DemoSeeder`.

## Tarea B — Recorrido funcional con los datos

En la BD del worktree (`crmsystem2_<grupo>`): `DemoSeeder` y luego `AleatorioSeeder` con **al menos 3 semillas distintas**.

1. **Prueba automática**: `tests/Feature/Recorrido/<Grupo>RecorridoTest.php`.
   - Siembra el seeder del grupo con una semilla aleatoria y la imprime si falla.
   - Recorre **todas las rutas GET** del grupo como master, como 店長 de una tienda y como staff con permisos limitados.
   - Criterio: ningún 500, ninguna excepción en el log, y 403 o redirección donde el legacy no deja entrar.
   - Además, los POST principales de cada pantalla (alta, edición, borrado), con datos aleatorios válidos e inválidos.
2. **Recorrido fila por fila** de la tabla de paridad del grupo: cada fila «hecho» se usa de verdad, comparándola con el código del legacy.
   - **Listas y búsquedas:** filtros, orden y paginación.
   - **Fichas:** alta, edición, borrado y recuperación.
   - **CSV y PDF:** se abren, salen en Shift_JIS donde toca y llevan las columnas del legacy.
   - **Envíos:** llegan a Mailpit o al log.
   - **Cálculos:** puntos, sellos, rangos, 集計, ventas y 勤怠, con totales comparados con la fórmula del legacy.
3. **En navegador sobre :8081**, cuando S0 avise de que los datos aleatorios están cargados. Prioridad para las pantallas con JS, como calendarios, AJAX, ordenar con ▲▼ y subidas, y para las 35 filas de S4 sin ver en navegador.

## Tarea C — Informe e inventario

`Doc/qa/verificacion-<grupo>.md`:

1. **Tabla de verificación**: una fila por cada fila «hecho» de la tabla de paridad, con las columnas `archivo legacy | función (ja) | ruta Laravel | resultado | prueba`.
   - Resultado: `verificado`, `fallaba → arreglado (commit)`, `diferencia documentada (para-japon)` o `no se pudo probar (motivo)`.
2. **Descartados**: cada fila «descartado» del grupo, con su motivo en una de estas clases:
   - (a) fuera de alcance por Antony: POS, SNS, touchcation, `hp/`, `admin/`, category8;
   - (b) solo lo usaba algo de (a);
   - (c) copia o duplicado;
   - (d) roto o sin enlace en el legacy;
   - (e) no es pantalla: lo reemplaza un servicio, el Scheduler o un parcial;
   - (f) **decisión técnica que quita una función visible**, como un backup desde la pantalla o el volcado de tablas. Las (f) se avisan a S0, que las pregunta a Antony.
3. **Menú**: cada entrada del menú del legacy de sus categorías lleva a una pantalla que funciona. S1 revisa además la cabecera, la portada y los accesos directos.
4. **Estado** actualizado en su `Doc/diseno/<doc>.md`: quitar «falta verlo…» cuando esté visto y corregir los estados viejos.

## Reparto

| Sesión | Datos (A) | Además |
|---|---|---|
| S1 Nucleo | `AleatorioSeeder` (llamador, **primero**) + núcleo: tiendas extra, grupos de staff con combinaciones de permisos (incluido uno desactivado), staff, 機能設定, ショートカット, エリア, お問い合わせ | Menú global, cabecera y portada; login, cambio de tienda y logout con cada tipo de staff |
| S2 Clientes | Clientes (personas físicas y empresas), visitas, ventas, カルテ, fotos, puntos y sellos del cliente, productos, reservas (estados, tiendas, staff, equipos) | Reserva web pública `r/` y `reserve/` sin cambiar el contrato; CSV de importación con filas aleatorias válidas e inválidas |
| S3 Promocion | Correos (todas las familias, enviados y programados), push, cupones y su uso, encuestas y respuestas, reglas de puntos, sellos y rangos, 新着情報, DM | Envíos solo a Mailpit; 集計 de puntos, sellos y rangos contra la fórmula del legacy |
| S4 Contenido | マイページ, マイコレ, オススメ, 求人, ガチャリン, señalización (素材, programas, displays, paquetes), ペーパーサイネージ, 端末 | Las 35 filas «falta verlo con el layout real en navegador»; reproductores (`routes/publico`) con los datos |
| S5 Operaciones | Staff (fichas y grupos de su módulo), 勤怠 con marcas aleatorias (noches que cruzan el día, salidas que faltan, festivos), turnos, 営業日, información | API JWT, appview, `tool/api` y CTI con los datos, sin tocar el contrato; 勤怠 contra el código del legacy (los cálculos dudosos siguen esperando a Japón) |

## Integración (S0)

1. Integrar cada entrega con el protocolo: pruebas del grupo en el worktree, merge, push y actualizar los worktrees.
2. Cuando estén los cinco seeders: cargar `DemoSeeder` y `AleatorioSeeder` en `crmsystem2` (:8081), anotar la semilla y avisar a todos para el recorrido en navegador.
3. Al cerrar: suite completa en serie, una regresión final en :8081 (S3, como en la fase anterior) y `Doc/FUNCIONALIDADES-LEGACY.md` completo, con el resultado de la verificación por módulo.
