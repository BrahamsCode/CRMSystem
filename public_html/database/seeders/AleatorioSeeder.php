<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * Datos ALEATORIOS para probar cada función con datos variados (fase de pruebas aleatorias,
 * Doc/planificacion/fase-pruebas-aleatorias.md, Tarea A). Corre ENCIMA de DemoSeeder y se puede repetir: cada
 * ejecución añade filas nuevas numeradas con hatuban, sin chocar con lo que ya hay.
 *
 * Uso (BD de la web, desde CRMSystem/):
 *   bash scripts/en-docker.sh php artisan db:seed --class=DemoSeeder
 *   bash scripts/en-docker.sh php artisan db:seed --class=AleatorioSeeder
 *   bash scripts/en-docker.sh env CRM_SEED=123456 php artisan db:seed --class=AleatorioSeeder   # repite una semilla
 *
 * La semilla se imprime al empezar. Con la misma semilla salen los mismos datos (Faker ja_JP y mt_rand). Lo único
 * que cambia son los números de hatuban, que siguen al último usado.
 *
 * Cada módulo pone su seeder en database/seeders/Aleatorio/<Grupo>AleatorioSeeder.php. Aquí solo se llaman en orden
 * de dependencias, y los que aún no existen se saltan. Un seeder de módulo que corra suelto (p. ej. en su prueba de
 * recorrido) llama a AleatorioSeeder::ensureSeed() al empezar: fija la semilla si nadie la fijó antes.
 */
class AleatorioSeeder extends Seeder
{
    /** Mismo orden que DemoSeeder */
    private const SEEDERS = [
        Aleatorio\NucleoAleatorioSeeder::class,       // S1: tiendas, grupos de staff y permisos, staff, 機能設定, ショートカット, エリア
        Aleatorio\ClientesAleatorioSeeder::class,     // S2
        Aleatorio\PromocionAleatorioSeeder::class,    // S3
        Aleatorio\ContenidoAleatorioSeeder::class,    // S4
        Aleatorio\OperacionesAleatorioSeeder::class,  // S5
    ];

    /** Semilla de la ejecución en curso (null = aún sin fijar) */
    public static ?int $seed = null;

    public function run(): void
    {
        self::refuseInProduction();

        $seed = self::useSeed(self::requestedSeed());
        $this->command?->info("AleatorioSeeder: semilla {$seed} (para repetirla: CRM_SEED={$seed})");

        foreach ($this->seeders() as $seeder) {
            if (! class_exists($seeder)) {
                $this->command?->warn("Saltado (aún no existe): {$seeder}");

                continue;
            }
            $this->call($seeder);
        }
    }

    /** @return list<class-string> seeders de módulo en orden (las pruebas lo acotan) */
    protected function seeders(): array
    {
        return self::SEEDERS;
    }

    /**
     * Fija la semilla en mt_rand y en Faker, con Faker en ja_JP también para fake() sin locale. Devuelve la semilla.
     */
    public static function useSeed(int $seed): int
    {
        self::$seed = $seed;
        config(['app.faker_locale' => 'ja_JP']);
        mt_srand($seed);
        fake('ja_JP')->seed($seed);

        return $seed;
    }

    /** Para los seeders de módulo: usa la semilla en curso o fija una (CRM_SEED o al azar) */
    public static function ensureSeed(): int
    {
        self::refuseInProduction();

        return self::$seed ?? self::useSeed(self::requestedSeed());
    }

    /** CRM_SEED si viene (número entero positivo); si no, una al azar */
    public static function requestedSeed(): int
    {
        $env = env('CRM_SEED');

        return is_numeric($env) && (int) $env > 0 ? (int) $env : random_int(1, 999_999_999);
    }

    public static function refuseInProduction(): void
    {
        if (app()->environment('production')) {
            throw new RuntimeException('AleatorioSeeder no se ejecuta en producción.');
        }
    }
}
