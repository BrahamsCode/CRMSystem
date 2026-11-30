-- Índices de la BD del legacy que la app Laravel necesita en producción (aplicar a mano: en producción no se corre
-- `migrate`; Doc/contratos/DESPLIEGUE.md §9). Idempotente: se puede volver a lanzar sin efecto.
-- Uso: psql -d <bd> -f database/sql/indices-produccion.sql   (fuera de una transacción: CONCURRENTLY no la admite)
--
-- Cada bloque: quién lo pidió, qué consulta acelera y la medición (Doc/qa/rendimiento-*.md).

-- S2 (aprobado por S0, 2026-12-01). Doc/qa/rendimiento-clientes.md, «Índices».
-- 来店回数 del 顧客検索 y las consultas de visitas de un socio (ficha, 来店処理, CSV).
CREATE INDEX CONCURRENTLY IF NOT EXISTS tb_raiten_rireki_user_cd_idx ON tb_raiten_rireki (user_cd);
-- Token de マイコレ en r/index.php y ajax_reserveRegister.php (r/ y reserve/). La expresión es la misma que
-- usa la consulta (App\Models\Customers\Customer::TOKEN_EXPRESSION): si cambia una, cambiar la otra.
CREATE INDEX CONCURRENTLY IF NOT EXISTS tb_customer_token_md5_idx ON tb_customer (md5(cd || ':' || touroku_date));

-- Si un CREATE INDEX CONCURRENTLY se corta, el índice queda INVALID (\d+ <tabla>): borrarlo con
-- DROP INDEX CONCURRENTLY <nombre>; y volver a lanzar este archivo.
