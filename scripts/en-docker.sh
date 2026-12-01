#!/usr/bin/env bash
# Ejecuta un comando de PHP 8.5 dentro de un contenedor efímero con el public_html DE ESTE worktree.
# Cada sesión (CRMSystem, CRMSystem-clientes, …) usa su propia BD de desarrollo y de pruebas,
# así las migraciones de una no rompen a otra. Requiere el stack levantado (INICIAR-CRM.bat o docker compose up -d).
#
# Uso (desde cualquier carpeta del worktree):
#   bash scripts/en-docker.sh php artisan test
#   bash scripts/en-docker.sh php artisan migrate --seed
#   bash scripts/en-docker.sh composer install
set -euo pipefail

ROOT="$(git rev-parse --show-toplevel)"
NOMBRE="$(basename "$ROOT")"                                   # CRMSystem, CRMSystem-clientes…
SUFIJO="$(printf '%s' "${NOMBRE#CRMSystem}" | tr -d '-' | tr 'A-Z' 'a-z')"
[ -z "$SUFIJO" ] && SUFIJO="main"

PROYECTO="crmsystem2"
IMAGEN="${PROYECTO}-app"
RED="${PROYECTO}_default"
DB_CONT="${PROYECTO}-db-1"
DB_USER="$(grep -E '^POSTGRES_USER=' "$(dirname "$0")/../docker/.env" 2>/dev/null | cut -d= -f2 || true)"
DB_USER="${DB_USER:-root}"
DB_DEV="${PROYECTO}_${SUFIJO}"
DB_TEST="${PROYECTO}_testing_${SUFIJO}"
# La BD de la sesión principal sigue siendo la del .env (crmsystem2)
[ "$SUFIJO" = "main" ] && DB_DEV="$PROYECTO" && DB_TEST="${PROYECTO}_testing"

if ! docker ps --format '{{.Names}}' | grep -qx "$DB_CONT"; then
  echo "El contenedor $DB_CONT no está corriendo. Levanta el stack: cd docker && docker compose up -d" >&2
  exit 1
fi
if ! docker image inspect "$IMAGEN" >/dev/null 2>&1; then
  echo "Falta la imagen $IMAGEN. Constrúyela: cd docker && docker compose build app" >&2
  exit 1
fi

# Crea las BD de esta sesión si faltan
for db in "$DB_DEV" "$DB_TEST"; do
  if ! docker exec "$DB_CONT" psql -U "$DB_USER" -d postgres -tAc "SELECT 1 FROM pg_database WHERE datname='$db'" | grep -q 1; then
    docker exec "$DB_CONT" createdb -U "$DB_USER" "$db"
    echo "BD creada: $db"
  fi
done

# .env del worktree: copia del principal (no está en git)
PRINCIPAL="$(dirname "$(git rev-parse --path-format=absolute --git-common-dir)")"
if [ ! -f "$ROOT/public_html/.env" ] && [ -f "$PRINCIPAL/public_html/.env" ]; then
  cp "$PRINCIPAL/public_html/.env" "$ROOT/public_html/.env"
  echo ".env copiado desde $PRINCIPAL/public_html"
fi

# Las pruebas usan la BD de pruebas de la sesión (phpunit.xml no la fuerza); el resto, la de desarrollo
DB_USO="$DB_DEV"
case "$*" in
  *"artisan test"*|*pest*|*phpunit*) DB_USO="$DB_TEST" ;;
esac

TTY_FLAGS="-i"
[ -t 0 ] && [ -t 1 ] && TTY_FLAGS="-it"

# vendor/ propio de cada worktree (en su public_html, fuera de git). Se reinstala también cuando
# composer.lock cambió desde la última instalación (p. ej. tras un merge de laravel13 con paquetes
# nuevos): sin esto, las pruebas fallan o se saltan por clases que faltan en vendor/.
LOCK="$ROOT/public_html/composer.lock"
MARCA="$ROOT/public_html/vendor/.composer-lock.md5"
LOCK_MD5="$( [ -f "$LOCK" ] && md5sum "$LOCK" | cut -d' ' -f1 || echo sin-lock )"
if [ "${1:-}" != "composer" ] && { [ ! -f "$ROOT/public_html/vendor/autoload.php" ] || [ "$(cat "$MARCA" 2>/dev/null)" != "$LOCK_MD5" ]; }; then
  echo "Instalando dependencias de Composer en este worktree (composer.lock nuevo o sin vendor)…"
  MSYS_NO_PATHCONV=1 docker run --rm -i --user 1000:1000 -e HOME=/tmp --network "$RED" -v "$ROOT/public_html:/var/www" -w /var/www "$IMAGEN" composer install --no-interaction --no-progress \
    && echo "$LOCK_MD5" > "$MARCA"
fi

# Una sola vez por worktree: devuelve a apache lo que crearon versiones anteriores de este script como root
if [ ! -f "$ROOT/public_html/storage/framework/cache/.uid1000" ] && [ "$(MSYS_NO_PATHCONV=1 docker run --rm -v "$ROOT/public_html:/var/www" "$IMAGEN" sh -c 'find /var/www/vendor/pestphp /var/www/storage /var/www/bootstrap/cache -maxdepth 4 ! -user 1000 2>/dev/null | head -1')" != "" ]; then
  echo "Corrigiendo el propietario de vendor/, storage/ y bootstrap/cache (eran de root)…"
  MSYS_NO_PATHCONV=1 docker run --rm -v "$ROOT/public_html:/var/www" "$IMAGEN" chown -R 1000:1000 /var/www/vendor /var/www/storage /var/www/bootstrap/cache
fi
touch "$ROOT/public_html/storage/framework/cache/.uid1000" 2>/dev/null || true

# Assets de Vite (public/build, fuera de git) al día con los fuentes de ESTE worktree (UI-MODERNA.md §8).
# Sin manifiesto, cada prueba de pantalla falla con ViteManifestNotFound; con un build viejo (copiado del
# principal o de antes de un merge), el CSS no corresponde a resources/. Huella = md5 de package-lock.json,
# vite.config.js, resources/css y resources/js (la misma que guarda «npm run build» en public/build/.fuente,
# vite-huella.mjs). Si no coincide: se copia el build del principal si tiene la misma huella; si no, se
# compila aquí (con npm ci si falta node_modules). Las vistas Blade no entran: una clase de Tailwind nueva
# en una vista pide «bash scripts/en-docker.sh npm run build» antes de mirarla en el navegador.
huella_assets() {
  (cd "$1/public_html" 2>/dev/null \
    && find package-lock.json vite.config.js resources/css resources/js -type f 2>/dev/null | LC_ALL=C sort \
    | while IFS= read -r f; do cat "$f"; done | md5sum | cut -d' ' -f1)
}
case "${1:-}" in
  npm|npx|node|composer) ;;
  *)
    BUILD="$ROOT/public_html/public/build"
    BUILD_PRINCIPAL="$PRINCIPAL/public_html/public/build"
    HUELLA="$(huella_assets "$ROOT")"
    if [ "$(cat "$BUILD/.fuente" 2>/dev/null)" != "$HUELLA" ]; then
      if [ "$BUILD_PRINCIPAL" != "$BUILD" ] && [ -f "$BUILD_PRINCIPAL/manifest.json" ] && [ "$(cat "$BUILD_PRINCIPAL/.fuente" 2>/dev/null)" = "$HUELLA" ]; then
        rm -rf "$BUILD" && mkdir -p "$BUILD" && cp -r "$BUILD_PRINCIPAL/." "$BUILD/"
        echo "public/build copiado desde $PRINCIPAL/public_html (misma huella de fuentes)"
      else
        echo "Compilando los assets de Vite de este worktree (public/build no corresponde a resources/css y resources/js)…"
        NPM_CI=""
        [ -d "$ROOT/public_html/node_modules" ] || NPM_CI="npm ci --no-audit --no-fund && "
        if ! MSYS_NO_PATHCONV=1 docker run --rm -i --user 1000:1000 -e HOME=/tmp -v "$ROOT/public_html:/var/www" -w /var/www "$IMAGEN" sh -c "${NPM_CI}npm run build" >/dev/null; then
          echo "AVISO: no se pudo compilar (npm run build). Se sigue con el public/build que haya." >&2
          if [ ! -f "$BUILD/manifest.json" ] && [ -f "$BUILD_PRINCIPAL/manifest.json" ]; then
            mkdir -p "$BUILD" && cp -r "$BUILD_PRINCIPAL/." "$BUILD/" && echo "public/build copiado desde $PRINCIPAL/public_html (de otra huella)"
          fi
        fi
      fi
    fi
    ;;
esac

# Como apache (uid 1000), el mismo usuario que PHP-FPM: si corre como root, lo que crea en storage/
# (subidas de seeders, caché de vistas) deja de ser escribible para la web
MSYS_NO_PATHCONV=1 exec docker run --rm $TTY_FLAGS \
  --user 1000:1000 -e HOME=/tmp \
  --network "$RED" \
  -v "$ROOT/public_html:/var/www" -w /var/www \
  -e DB_HOST=db -e DB_PORT=5432 -e DB_DATABASE="$DB_USO" \
  -e MAIL_HOST=mailpit -e MAIL_PORT=1025 \
  "$IMAGEN" "$@"
