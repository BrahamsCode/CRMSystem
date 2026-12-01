# CRMSystem — reglas del proyecto

Reescritura en **Laravel 13 + PHP 8.5** del CRM legacy (VivaTech / Japón). El código vive en `public_html/`.

**Leer primero:** [Doc/MIGRACION-LARAVEL13.md](Doc/MIGRACION-LARAVEL13.md) (contexto, fuentes, estado). Si eres una sesión de la orquestación, tu archivo es `Doc/coordinacion/<tu sesión>.md`.

## Fuentes de verdad

| Qué | Dónde |
|---|---|
| Comportamiento a reproducir | `C:\Users\User\VivaTech\crm2-php8` (legacy migrado a PHP 8.5.12; solo lectura) |
| Muestra visual | `https://development.crm-s.net/system/login.php` (master / master, **solo lectura**: nunca guardar ni borrar nada allí) |
| Análisis vista por vista | `Doc/analisis-legacy/NN-*.md` (buscar la sección por título con grep; no leer completo) |
| Reglas de código y propiedad de carpetas | [Doc/contratos/CONVENCIONES.md](Doc/contratos/CONVENCIONES.md) |
| Base de datos | La del legacy: `public_html/database/schema/pgsql-schema.sql` (desde `crm2-php8/db/crm2019.backup`); datos con `bash scripts/bd-legacy.sh <bd>`. Ver `CONVENCIONES.md`, sección 0 |

## Reglas

- **Misma BD que el legacy** (Antony, 2026-11-26): modelos Eloquent sobre las `tb_*`. Detalle en `CONVENCIONES.md`, sección 0.
- **UI moderna** (Antony, 2026-11-30): CSS nuevo (Tailwind 4), layout nuevo y responsive, con la misma función, textos, campos y rutas del legacy. Plan en `Doc/planificacion/fase-ui-moderna.md`.
- **Paridad funcional:** todo lo que el legacy hace, Laravel lo hace. Los servicios viejos se reemplazan por los de Laravel (Mail + colas, Scheduler, Storage, Policies, StreamedResponse…), paso a paso.
- **Fuera de alcance:** `hp/` (sitio viejo), `admin/` y `system/category8` (女の子管理).
- **Fuera de alcance por ahora:** POS (`system/category11`, terminales `CRMPOS-<id>` y conexión a los servidores POS de tienda), SNS (`system/category12`) y touchcation (quiosco táctil y su gestión `category7/kiosk/`): confirmado que no se usan (Antony, 2026-11-26).
- **Integraciones externas** (APIs, app, señalización): mantener URL y contrato. Ver `Doc/legacy-crm2/INTEGRATIONS.md` y `Doc/analisis-legacy/07-*.md`, `08-*.md` (secciones signage y digitalsignage).
- **Idioma:** respuestas, documentos y comentarios en español; textos de pantalla en japonés (`lang/ja`); identificadores en inglés, salvo términos de dominio que ya existen.
- **Nombres:** PHP `camelCase` en métodos y variables como Laravel, clases `PascalCase`; BD `snake_case`.
- **Secretos:** nunca en el código ni en git. `Doc/legacy-crm2/env-legacy.example` (copia del `.env.example` de crm2-php8) tiene claves reales de producción: se puede leer para configurar el `.env` local, pero sus valores nunca van a un archivo versionado.
- **Nunca** lanzar contra el legacy `system/login.php?activation=1`, `create_customer.php` ni `create_shop.php`.
- **Pruebas:** Pest. Desde cualquier worktree: `bash scripts/en-docker.sh php artisan test` (usa la BD propia de la sesión).
- **Git:** rama de integración `laravel13`. Cada sesión hace commit y `git push origin l13/<grupo>` de **su** rama al terminar un entregable con pruebas en verde; **solo S0** fusiona en `laravel13`. Nunca `push --force`, nunca a `main` ni a `brahamscode/*`.

## Al compactar

Conservar: sesión y rama actuales, tarea en curso y su criterio de terminado, archivos tocados, pruebas que fallan, decisiones tomadas en esta conversación.
