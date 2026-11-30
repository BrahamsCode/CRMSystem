<?php

namespace App\Providers;

use App\Services\Integraciones\MobileShop\HttpMobileShopClient;
use App\Services\Integraciones\MobileShop\MobileShopClient;
use App\Services\Integraciones\NullPosGateway;
use App\Services\Integraciones\PosGateway;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

/** Enlaces del módulo de integraciones externas */
class IntegracionesServiceProvider extends ServiceProvider
{
    public array $bindings = [
        // POS fuera de alcance: implementación nula
        PosGateway::class => NullPosGateway::class,
        // API extlink de la tienda móvil (有料会員); la usa también S2
        MobileShopClient::class => HttpMobileShopClient::class,
    ];

    public function boot(): void
    {
        $this->rateLimiters();
    }

    /**
     * Límites de las URL públicas (revisión cruzada de S4, revision-cruzada-operaciones.md #5, #9, #14, #15).
     * Por clave del contrato + IP y no solo por IP: los móviles salen muchos por la misma IP (CGNAT de la operadora).
     * Por encima del límite responde 429; un cliente normal no llega.
     */
    private function rateLimiters(): void
    {
        $param = fn (Request $request, string $key) => is_scalar($request->input($key)) ? (string) $request->input($key) : '';
        $json = function (Request $request, string $key): string {
            $data = json_decode((string) $request->getContent());

            return is_object($data) && is_scalar($data->{$key} ?? null) ? (string) $data->{$key} : '';
        };

        // Fuerza bruta de la clave de 4 cifras del socio (appview/member_login.php)
        RateLimiter::for('integraciones-member-login', fn (Request $request) => Limit::perMinute(10)
            ->by('member-login|'.$param($request, 'login_id').'|'.$request->ip()));
        // Passcode de la tienda móvil (/api/mobile_shop/passcode) y /api/auth
        RateLimiter::for('integraciones-passcode', fn (Request $request) => Limit::perMinute(10)
            ->by('passcode|'.$json($request, 'shop_cd').'|'.$request->ip()));
        RateLimiter::for('integraciones-auth', fn (Request $request) => Limit::perMinute(20)
            ->by('auth|'.$request->ip()));
        // Escrituras públicas sin login (visita por beacon, altas de socio) y ptag (md5 de toda tb_customer por petición)
        RateLimiter::for('integraciones-publico', fn (Request $request) => Limit::perMinute(60)
            ->by('publico|'.$request->path().'|'.$request->ip()));
    }
}
