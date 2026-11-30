<?php

use App\Http\Middleware\ValidateStaffSession;
use Illuminate\Routing\Route;

/*
 * Toda ruta del panel (admin/* y system/*) exige el guard del personal (`auth:admin`) y la revalidación de la
 * sesión (ValidateStaffSession), como el include de session.php del legacy. Se exentan por lista: el login,
 * las rutas públicas (routes/publico, nombre `publico.*`: dispositivos, API y contratos externos) y las
 * que el legacy abre sin sesión (fase de endurecimiento, Tarea A.1).
 */

/** Nombres (o prefijos terminados en «.») de rutas del panel que no llevan el guard a propósito */
const RUTAS_PANEL_SIN_GUARD = [
    'login',               // GET system/login.php
    'login.attempt',       // POST system/login.php (throttle:staff-login)
    'logout',              // system/logout.php: sin sesión solo vuelve al login
    'publico.',            // routes/publico/*.php
];

/** Rutas del panel sin guard que aún no están exentas, como «MÉTODOS uri (nombre)» */
function rutasPanelSinGuard(): array
{
    $faltan = [];
    /** @var Route $route */
    foreach (app('router')->getRoutes()->getRoutes() as $route) {
        $uri = $route->uri();
        // `/system` (sin barra) es solo un redirect a system/select.php, que sí lleva el guard
        if (! str_starts_with($uri, 'admin/') && ! str_starts_with($uri, 'system/')) {
            continue;
        }

        $name = (string) $route->getName();
        $exenta = collect(RUTAS_PANEL_SIN_GUARD)->contains(
            fn (string $e) => str_ends_with($e, '.') ? str_starts_with($name, $e) : $name === $e
        );
        if ($exenta) {
            continue;
        }

        $middleware = $route->gatherMiddleware();
        if (! in_array('auth:admin', $middleware, true) || ! in_array(ValidateStaffSession::class, $middleware, true)) {
            $faltan[] = implode('|', array_diff($route->methods(), ['HEAD'])) . " {$uri} ({$name})";
        }
    }

    sort($faltan);

    return $faltan;
}

it('toda ruta de admin/* y system/* exige el guard del personal, salvo las exentas', function () {
    expect(rutasPanelSinGuard())->toBe([]);
});

it('las rutas exentas del panel siguen existiendo', function () {
    expect(app('router')->getRoutes()->getByName('login'))->not->toBeNull()
        ->and(app('router')->getRoutes()->getByName('logout'))->not->toBeNull();
});

it('sin sesión, ninguna ruta del núcleo responde 200: todas vuelven al login', function () {
    $nucleo = collect(app('router')->getRoutes()->getRoutes())
        ->filter(fn (Route $route) => str_starts_with((string) $route->getName(), 'legacy.base.')
            || str_starts_with((string) $route->getName(), 'legacy.nucleo.')
            || $route->getName() === 'nucleo.select');

    expect($nucleo->count())->toBeGreaterThan(50);

    $abiertas = [];
    foreach ($nucleo as $route) {
        $uri = '/' . preg_replace('/\{[^}]+\}/', 'x.jpg', $route->uri());
        foreach (array_diff($route->methods(), ['HEAD']) as $method) {
            $response = $this->call($method, $uri);
            if ($response->getStatusCode() !== 302 || ! str_ends_with((string) $response->headers->get('Location'), '/system/login.php')) {
                $abiertas[] = "{$method} {$uri} → {$response->getStatusCode()}";
            }
        }
    }

    expect($abiertas)->toBe([]);
});

it('ninguna ruta del panel se salta el CSRF, salvo las públicas', function () {
    $sinCsrf = collect(app('router')->getRoutes()->getRoutes())
        ->filter(fn (Route $route) => str_starts_with($route->uri(), 'admin/') || str_starts_with($route->uri(), 'system/'))
        ->reject(fn (Route $route) => str_starts_with((string) $route->getName(), 'publico.'))
        ->filter(fn (Route $route) => collect($route->excludedMiddleware())->contains(
            fn ($m) => is_a($m, \Illuminate\Foundation\Http\Middleware\PreventRequestForgery::class, true)
                || is_a($m, \Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class, true)
        ))
        ->map(fn (Route $route) => implode('|', $route->methods()) . ' ' . $route->uri())
        ->values()->all();

    expect($sinCsrf)->toBe([]);
});
