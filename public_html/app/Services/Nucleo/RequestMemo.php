<?php

namespace App\Services\Nucleo;

use Closure;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Database\Events\TransactionRolledBack;
use Illuminate\Support\Facades\Event;

/**
 * Memo de una sola petición (binding `scoped`: se vacía entre peticiones de Octane y entre jobs de la cola;
 * con PHP-FPM cada petición empieza de cero) para lecturas de configuración que el layout y el menú repiten
 * decenas de veces: `AdminMaster::current()` y `ContentsMaster::entryRow()`.
 *
 * No hay caché entre peticiones. Dentro de la misma petición, cualquier sentencia que no sea SELECT
 * (UPDATE/INSERT/DELETE/DDL, también los `DB::table('admin_master')->update()` de los módulos) y cualquier
 * ROLLBACK vacían el memo entero: una lectura posterior vuelve a la BD y nunca ve un valor viejo.
 */
class RequestMemo
{
    /** @var array<string, mixed> */
    private array $values = [];

    public function remember(string $key, Closure $resolve): mixed
    {
        if (! array_key_exists($key, $this->values)) {
            $this->values[$key] = $resolve();
        }

        return $this->values[$key];
    }

    public function flush(): void
    {
        $this->values = [];
    }

    public function count(): int
    {
        return count($this->values);
    }

    /** Vacía el memo con cada escritura o ROLLBACK (solo si ya se usó en esta petición) */
    public static function listen(): void
    {
        Event::listen(QueryExecuted::class, function (QueryExecuted $event) {
            if (app()->resolved(self::class) && ! self::isRead($event->sql)) {
                app(self::class)->flush();
            }
        });
        Event::listen(TransactionRolledBack::class, function () {
            if (app()->resolved(self::class)) {
                app(self::class)->flush();
            }
        });
    }

    /** SELECT (también `select exists(…)` y `(select …) union …`); WITH puede llevar UPDATE: cuenta como escritura */
    public static function isRead(string $sql): bool
    {
        return (bool) preg_match('/^\s*\(?\s*select\b/i', $sql);
    }
}
