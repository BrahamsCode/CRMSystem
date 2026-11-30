<?php

use App\Services\Nucleo\Hatuban;
use Database\Seeders\Aleatorio\NucleoAleatorioSeeder;
use Database\Seeders\AleatorioSeeder;
use Database\Seeders\Demo\NucleoDemoSeeder;
use Illuminate\Support\Facades\DB;

/*
 * Base común de las pruebas de recorrido (fase de pruebas aleatorias, Tarea B): la BD como la deja el backup del
 * legacy (empresa, master, tienda 1 y catálogos de permisos y módulos), luego DemoSeeder del núcleo y, encima, los
 * datos aleatorios. Cada grupo añade después su DemoSeeder y su AleatorioSeeder.
 */

/** Catálogos del backup (tests/Fixtures/legacy/catalogo-nucleo.sql): tb_kengen_contents y tb_base_system* */
function loadLegacyCatalog(): void
{
    DB::unprepared((string) file_get_contents(base_path('tests/Fixtures/legacy/catalogo-nucleo.sql')));
}

/** Lo mínimo del backup: empresa, admin_master (UI 2), tienda 1, master (clave secreto1) y catálogos */
function seedLegacyBase(): void
{
    DB::table('tb_office')->insert(['cd' => 1, 'kaishamei' => 'テスト株式会社', 'hp_hyouji_name' => 'shop']);
    DB::table('admin_master')->insert(['cd' => 1, 'base_system_version_flg' => '2', 'seller_id' => 2]);
    DB::table('tb_shop')->insert(['cd' => 1, 'master_cd' => 1, 'kaishamei' => '本店', 'kaishamei_kana' => 'ホンテン', 'disp_flg' => '1']);
    DB::table('tb_staff')->insert([
        'cd' => 1, 'office_cd' => 1, 'shop_cd' => 1, 'login_id' => 'master', 'login_pass' => 'secreto1',
        'name' => '管理者', 'disp_flg' => '1',
    ]);
    loadLegacyCatalog();
    Hatuban::fixCounters(['tb_shop' => 2, 'tb_login_rireki' => 1]);
}

/**
 * Backup + DemoSeeder del núcleo + NucleoAleatorioSeeder con una semilla al azar (o la de CRM_SEED). Devuelve la
 * semilla: la prueba la imprime si falla.
 */
function seedNucleoAleatorio(?int $seed = null): int
{
    seedLegacyBase();
    test()->seed(NucleoDemoSeeder::class);
    AleatorioSeeder::$seed = null;
    $seed = AleatorioSeeder::useSeed($seed ?? AleatorioSeeder::requestedSeed());
    test()->seed(NucleoAleatorioSeeder::class);

    return $seed;
}
