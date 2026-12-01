# UI anterior (igual que el legacy) en http://127.0.0.1:8090, junto a la UI moderna de http://localhost:8081.
# Sirve la rama congelada l13/ui-legacy (tag ui-legacy-final) desde el worktree ../CRMSystem-ui-legacy,
# contra la MISMA BD crmsystem2 que :8081: mismos datos y mismas funciones; solo cambia el diseno.
# Se usa 127.0.0.1 (no localhost) para que la cookie de sesion no choque con la de :8081.
# Es idempotente: crea lo que falte y, si ya esta todo, solo arranca el contenedor. Lo llama iniciar-sesiones.ps1.
# Uso suelto: powershell -ExecutionPolicy Bypass -File scripts\ui-legacy.ps1
# Nota: archivo solo con caracteres ASCII a proposito (PowerShell 5.1 lee mal los acentos sin BOM).

param([switch]$SoloVerificar)

$ErrorActionPreference = 'Continue'
$repo = Split-Path -Parent $PSScriptRoot
$wt = Join-Path (Split-Path -Parent $repo) 'CRMSystem-ui-legacy'
$app = Join-Path $wt 'public_html'
$contenedor = 'crm-ui-legacy'
$imagen = 'crmsystem2-app'
$puerto = 8090
$receta = '3'  # subirla al cambiar los parametros de docker run (fuerza recrear el contenedor)

function Write-Paso($texto) { Write-Host "-> $texto" -ForegroundColor Cyan }
function Write-Aviso($texto) { Write-Host "!! $texto" -ForegroundColor Yellow }

if (-not (Get-Command docker -ErrorAction SilentlyContinue)) { Write-Aviso 'UI anterior: no hay docker, se omite.'; exit 0 }

# 1. Worktree de la rama congelada (nunca se hace commit en ella)
if (-not (Test-Path $wt)) {
    if ($SoloVerificar) { Write-Paso "UI anterior: crearia el worktree $wt (rama l13/ui-legacy)" }
    else {
        Write-Paso "UI anterior: creando el worktree $wt (rama l13/ui-legacy)"
        git -C $repo worktree add $wt l13/ui-legacy
        if ($LASTEXITCODE -ne 0) { Write-Aviso 'UI anterior: no se pudo crear el worktree. Se omite.'; exit 0 }
    }
}

# 2. CSS/JS compilados de ESA rama (public/build esta fuera de git): se compilan una sola vez
$manifiesto = Join-Path $app 'public\build\manifest.json'
if ((Test-Path $wt) -and -not (Test-Path $manifiesto)) {
    if ($SoloVerificar) { Write-Paso 'UI anterior: compilaria el CSS/JS (npm ci + npm run build)' }
    else {
        Write-Paso 'UI anterior: compilando el CSS/JS de l13/ui-legacy (la primera vez tarda unos minutos)'
        docker run --rm --user 1000:1000 -e HOME=/tmp -v "${app}:/var/www" -w /var/www $imagen sh -c 'npm ci --no-audit --no-fund && npm run build'
        if ($LASTEXITCODE -ne 0) { Write-Aviso 'UI anterior: fallo npm run build; la pagina saldra sin estilos.' }
    }
}

# 3. Contenedor: php -S con el mismo vendor (volumen crmsystem2_vendor), el mismo .env (solo lectura) y la BD crmsystem2
# La imagen crmsystem2-app trae las etiquetas de compose (proyecto crmsystem2, servicio app): un contenedor creado
# con docker run las hereda y compose lo trata como suyo (lo para o arranca con el stack). Se sobrescriben con un
# proyecto propio; un contenedor viejo con las heredadas se recrea.
$existe = docker ps -a --filter "name=^$contenedor$" --format '{{.Names}}'
if ($SoloVerificar) { Write-Paso "UI anterior: arrancaria $contenedor en http://127.0.0.1:$puerto"; exit 0 }
if ($existe) {
    $etiquetas = docker inspect $contenedor --format '{{json .Config.Labels}}' | ConvertFrom-Json
    $proyecto = $etiquetas.'com.docker.compose.project'
    # Version de la receta del contenedor: si cambia (p. ej. el boton de cambio de UI), se recrea
    if ($proyecto -ne $contenedor -or $etiquetas.'crm.receta' -ne $receta) { docker rm -f $contenedor | Out-Null; $existe = $null }
}
if ($existe) {
    docker start $contenedor | Out-Null
}
elseif (Test-Path $app) {
    $envPrincipal = Join-Path $repo 'public_html\.env'
    $phpIni = Join-Path $repo 'docker\php.ini'
    # Boton de cambio a la UI moderna en cada pagina HTML (sin tocar la rama congelada): scripts/ui-legacy-boton.php
    $boton = Join-Path $PSScriptRoot 'ui-legacy-boton.php'
    docker run -d --name $contenedor --restart unless-stopped --network crmsystem2_default -p "${puerto}:8000" `
        --label "com.docker.compose.project=$contenedor" --label com.docker.compose.service=ui-legacy --label "crm.receta=$receta" `
        --user 1000:1000 -w /var/www/public `
        -e HOME=/tmp -e DB_HOST=db -e DB_PORT=5432 -e DB_DATABASE=crmsystem2 -e MAIL_HOST=mailpit -e MAIL_PORT=1025 `
        -e "APP_URL=http://127.0.0.1:$puerto" -e PHP_CLI_SERVER_WORKERS=4 -e TZ=Asia/Tokyo -e CRM_UI_ALTERNA_URL=http://localhost:8081 `
        -v "${app}:/var/www" -v crmsystem2_vendor:/var/www/vendor:ro `
        -v "${envPrincipal}:/var/www/.env:ro" -v "${phpIni}:/usr/local/etc/php/conf.d/zz-app.ini:ro" -v "${boton}:/opt/crm/ui-legacy-boton.php:ro" `
        $imagen php -d auto_prepend_file=/opt/crm/ui-legacy-boton.php -S 0.0.0.0:8000 ../vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php | Out-Null
}
if ($LASTEXITCODE -eq 0) { Write-Paso "UI anterior lista: http://127.0.0.1:$puerto/system/login.php (moderna: http://localhost:8081)" }
else { Write-Aviso "UI anterior: no se pudo arrancar $contenedor (revisar Docker Desktop)." }
