# Despliegue en Render

> **La referencia completa es [`Doc/contratos/DESPLIEGUE.md`](Doc/contratos/DESPLIEGUE.md)**: la imagen, el entrypoint, las variables, el planificador y la cola, el disco, la BD, las cachés, el proxy, la comprobación final y lo que falta decidir.
> Este archivo solo resume los pasos. Si algo choca, manda `DESPLIEGUE.md`. Actualizado por S1 el 2026-11-30 sobre `laravel13`.

## Antes de empezar: lo que aún no está decidido

El hosting todavía no está elegido. La duda es Render o un servidor en Japón como el del legacy (ver «Decide Antony» en `DESPLIEGUE.md`). Mientras tanto:

- **`render.yaml` no está al día** (§13, punto 8): trae `APP_LOCALE=es`, sesión, caché y cola en `database` y PostgreSQL 15, y no tiene disco persistente. No uses el Blueprint tal cual. Crea el servicio a mano (abajo) o corrige primero `render.yaml`.
- **La BD es la del legacy.** No se crea una vacía ni se corre `migrate`. Se restaura el volcado de producción (`pg_restore`) y se compara su esquema con `public_html/database/schema/pgsql-schema.sql` (`DESPLIEGUE.md` §9). `database/migrations` está vacío a propósito.
- **No hay seeders de producción.** El personal, las tiendas y la configuración vienen del volcado. Los `*DemoSeeder` son solo para desarrollo, y el `AdminSeeder` y el `CatalogSeeder` de antes ya no aplican.

## Archivos

| Archivo | Qué hace |
|---|---|
| `Dockerfile` | `php:8.5-apache-trixie`, extensiones, Node 24 para `npm run build`, IPAex (paquetes de Debian), `docker/produccion/{000-default.conf,php.ini}` y `docker/policy.xml`. |
| `docker-entrypoint.sh` | Espera a PostgreSQL (`DB_WAIT_SECONDS`) y exige `APP_KEY`. Corre `storage:link --force` y `optimize`, y arranca `schedule:work` (`CRM_SCHEDULER_ENABLED`, por defecto `true`) y `queue:work` (`CRM_QUEUE_WORKER_ENABLED`, por defecto `false`). **No** copia `.env`, no genera la clave ni corre `migrate`. |
| `.dockerignore` | Deja fuera `public_html/.env*`, las subidas de desarrollo, `public/build`, las pruebas y `scripts/`. |
| `render.yaml` | Blueprint pendiente de corregir (ver arriba). |

## Servicio web (manual)

1. Render → New → Web Service → este repositorio, rama **`laravel13`**, entorno Docker. La región la decide Antony (Render no tiene Japón; la más cercana es Singapur).
2. Variables de entorno en el panel, **nunca en git**. La lista completa y sus valores de producción están en `DESPLIEGUE.md` §3 y en `public_html/.env.example`. Las imprescindibles:
   ```
   APP_ENV=production
   APP_DEBUG=false
   APP_KEY=base64:...        # php artisan key:generate --show, una sola vez
   APP_URL=https://<dominio>
   APP_LOCALE=ja
   DB_CONNECTION=pgsql
   DB_HOST=... DB_PORT=5432 DB_DATABASE=... DB_USERNAME=... DB_PASSWORD=...
   SESSION_DRIVER=file
   SESSION_SECURE_COOKIE=true
   CACHE_STORE=file
   QUEUE_CONNECTION=sync
   TRUSTED_PROXIES=*         # detrás del balanceador de Render
   LOG_CHANNEL=stderr
   ```
   Más el correo (`MAIL_*`), las integraciones (`MOBILESHOP_*`, `CRM_API_KEY`, `DOMAIN_LIST`…), las conexiones `signage` (`DB_SIGNAGE_*`) y `beacon` (`DB_BEACON_*`), y las claves `keys/*.pem` como *Secret Files*.
3. **Disco persistente** montado en `public_html/storage` (subidas, sesiones, caché y logs), porque `file` lo necesita. Ver `DESPLIEGUE.md` §5 y §6.
4. Desplegar. El entrypoint deja la caché de config, rutas y vistas puesta. Después de cambiar una variable, redesplegar.

## Después de desplegar

Seguir la lista de `DESPLIEGUE.md` §12:

- login en `/system/login.php`;
- estáticos servidos por Apache, sin cookie de Laravel;
- システム選択 y una pantalla por módulo;
- una subida que sobreviva a un redespliegue;
- `schedule:list`, un correo de prueba y `php artisan about`;
- un PDF con 髙;
- señalización y una llamada de integración.

**El crontab del legacy y el planificador de Laravel no pueden correr a la vez** sobre la misma BD: enviarían dos veces las メルマガ y los push (`DESPLIEGUE.md`, «Decide Antony», punto 4).

## Comandos útiles (Shell de Render)

```bash
php artisan about
php artisan schedule:list
php artisan optimize:clear && php artisan optimize   # tras tocar config a mano
```

No corras `migrate`, `db:seed` ni `key:generate` en producción.
