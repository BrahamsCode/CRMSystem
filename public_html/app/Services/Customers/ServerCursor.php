<?php

namespace App\Services\Customers;

use Illuminate\Database\Eloquent\Builder as EloquentBuilder;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\LazyCollection;

/**
 * Recorre una consulta grande con un cursor de servidor de PostgreSQL (DECLARE … CURSOR + FETCH por lotes): la
 * consulta se ejecuta una sola vez y las filas llegan por partes, con memoria acotada en PHP y en libpq.
 *
 * Sustituye a `lazy()` en los CSV (rendimiento S2): `lazy()` pagina con OFFSET y repite la consulta en cada lote
 * (con 300.000 filas, cientos de consultas cada vez más lentas), y `cursor()` de PDO pgsql trae todo el resultado
 * a memoria del cliente antes de devolver la primera fila.
 */
class ServerCursor
{
    /** @return LazyCollection<int, object> */
    public static function rows(Builder|EloquentBuilder $query, int $batch = 1000): LazyCollection
    {
        $base = $query instanceof EloquentBuilder ? $query->toBase() : $query;
        $sql = $base->toSql();
        $bindings = $base->getConnection()->prepareBindings($base->getBindings());
        $connection = $base->getConnection();

        return LazyCollection::make(function () use ($connection, $sql, $bindings, $batch) {
            $name = 'csr_' . bin2hex(random_bytes(6));
            // El cursor vive dentro de una transacción (sin WITH HOLD); si ya hay una abierta, se usa esa
            $own = $connection->transactionLevel() === 0;
            if ($own) {
                $connection->beginTransaction();
            }
            try {
                $connection->statement("DECLARE {$name} NO SCROLL CURSOR FOR {$sql}", $bindings);
                do {
                    $rows = $connection->select("FETCH {$batch} FROM {$name}");
                    foreach ($rows as $row) {
                        yield $row;
                    }
                } while (count($rows) === $batch);
                $connection->statement("CLOSE {$name}");
                if ($own) {
                    $connection->commit();
                    $own = false;
                }
            } finally {
                // Error o recorrido cortado a medias: se descarta la transacción (solo lectura) y con ella el cursor
                if ($own) {
                    $connection->rollBack();
                }
            }
        });
    }
}
