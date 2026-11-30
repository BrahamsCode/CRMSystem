<?php

use App\Models\Customers\Customer;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Índices aprobados por S0 (2026-12-01) tras la tarea B de rendimiento de S2 (Doc/qa/rendimiento-clientes.md):
 * - tb_raiten_rireki (user_cd): 来店回数 del 顧客検索 y todas las consultas de visitas de un socio.
 * - tb_customer (md5(cd || ':' || touroku_date)): token de マイコレ en r/ y reserve/ (Customer::TOKEN_EXPRESSION).
 *
 * Solo para desarrollo y pruebas: en producción no se corre `migrate` sobre la BD del legacy; allí se aplica a mano
 * database/sql/indices-produccion.sql (mismo SQL, idempotente; Doc/contratos/DESPLIEGUE.md §9).
 * CONCURRENTLY no bloquea las escrituras, pero no puede ir dentro de una transacción.
 */
return new class extends Migration
{
    public $withinTransaction = false;

    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }
        DB::statement('CREATE INDEX CONCURRENTLY IF NOT EXISTS tb_raiten_rireki_user_cd_idx ON tb_raiten_rireki (user_cd)');
        DB::statement('CREATE INDEX CONCURRENTLY IF NOT EXISTS tb_customer_token_md5_idx ON tb_customer ('.Customer::TOKEN_EXPRESSION.')');
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }
        DB::statement('DROP INDEX CONCURRENTLY IF EXISTS tb_customer_token_md5_idx');
        DB::statement('DROP INDEX CONCURRENTLY IF EXISTS tb_raiten_rireki_user_cd_idx');
    }
};
