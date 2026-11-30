<?php

namespace Database\Seeders\Volumen;

use App\Models\Operaciones\KintaiRecord;
use App\Models\Operaciones\StaffShift;
use App\Models\Operaciones\WorkTime;
use App\Models\Shop;
use App\Services\Operaciones\LegacyMonth;
use Carbon\CarbonImmutable;
use Database\Seeders\Demo\Operaciones\AsistenciaDemoSeeder;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Volumen de 業務支援管理 para medir rendimiento (fase de endurecimiento, tarea B de S5). Complementa el
 * VolumenSeeder de S2 (socios, visitas y reservas), que solo crea 4 empleados por tienda y nada de 勤怠.
 * No lo llama DemoSeeder: solo a mano y nunca en producción:
 *
 *   bash scripts/en-docker.sh php -d memory_limit=1G artisan db:seed --class='Database\Seeders\Volumen\OperacionesVolumenSeeder'
 *
 * Siembra, en las tiendas activas (hasta 4):
 * - STAFF_PER_SHOP empleados activos por tienda: crea `volk<tienda>_<n>` si faltan.
 * - DAYS días hacia atrás de 勤怠: cada empleado trabaja 5 de cada 7 días, en la jornada estándar de la tienda
 *   (AsistenciaDemoSeeder::standardDay). Sale con su variación de entrada y salida, descanso (外出/戻り) el 70 %
 *   de los días y un 3 % de 欠勤.
 * - Se guarda en el terminal (kintai_tb_hiduke + kintai_tb_kintai) y en la タイムカード (tb_work_time, una fila
 *   por empleado y mes).
 * - Turnos (tb_staff_shift) de esos mismos días.
 *
 * Con los valores por defecto: 100 empleados, ≈ 78.000 jornadas, ≈ 280.000 marcas y 3.600 filas mensuales de
 * cada tabla de días. Inserciones por lotes, empleado a empleado (poca memoria), con los `cd` reservados en
 * `hatuban` de una vez.
 *
 * Todo sale de crc32 por empleado, día y aspecto: reproducible. Idempotente: un empleado que ya tiene
 * jornadas no se vuelve a sembrar. Nunca borra ni toca datos ajenos.
 * Escala: `$factor` (1 = volumen de producción; la prueba usa uno pequeño).
 */
class OperacionesVolumenSeeder extends Seeder
{
    public const SHOPS = 4;

    public const STAFF_PER_SHOP = 25;

    public const DAYS = 1095;

    public static float $factor = 1.0;

    private const CHUNK = 1000;

    public function run(): void
    {
        $started = microtime(true);
        $today = CarbonImmutable::now(LegacyMonth::TIMEZONE)->startOfDay();
        $days = max(1, (int) round(self::DAYS * self::$factor));
        $perShop = max(1, (int) round(self::STAFF_PER_SHOP * self::$factor));
        $kinds = DB::table('tb_staff_shift_kind')->where('disp_flg', '1')->orderBy('rank')->pluck('cd')->map(fn ($cd) => (string) $cd)->all();

        $counts = ['kintai_tb_hiduke' => 0, 'kintai_tb_kintai' => 0, 'tb_work_time' => 0, 'tb_staff_shift' => 0];
        $shops = Shop::query()->where('disp_flg', '1')->orderBy('cd')->limit(self::SHOPS)->get();
        foreach ($shops as $shop) {
            foreach ($this->ensureStaff((int) $shop->cd, $perShop) as $staff) {
                if (DB::table('kintai_tb_hiduke')->where('tb_staff_cd', $staff->cd)->exists()) {
                    continue;
                }
                DB::transaction(function () use ($shop, $staff, $today, $days, $kinds, &$counts) {
                    foreach ($this->seedStaff($shop, $staff, $today, $days, $kinds) as $table => $n) {
                        $counts[$table] += $n;
                    }
                });
            }
        }

        foreach ($counts as $table => $n) {
            $this->command?->info(sprintf('OperacionesVolumenSeeder: %-18s %8d filas', $table, $n));
        }
        $this->command?->info(sprintf('OperacionesVolumenSeeder: terminado en %d s.', (int) (microtime(true) - $started)));
    }

    /** @return array<string, int> filas insertadas por tabla */
    private function seedStaff(Shop $shop, object $staff, CarbonImmutable $today, int $days, array $kinds): array
    {
        $journeys = [];
        $workTimes = [];
        $shifts = [];
        for ($back = $days; $back >= 1; $back--) {
            $date = $today->subDays($back);
            if ($this->roll($staff->cd, $date, 'off', 7) < 2) {
                continue;
            }
            $plan = AsistenciaDemoSeeder::standardDay($shop, $date);
            $day = $this->workedDay((int) $staff->cd, $date, $plan);
            $journeys[] = $day;

            $month = LegacyMonth::of($date->year, $date->month);
            $key = $month->epoch();
            $workTimes[$key] ??= new WorkTime(['shop_cd' => $shop->cd, 'staff_cd' => $staff->cd, 'syukkinbi' => $key, 'felica_no' => '']);
            $shifts[$key] ??= new StaffShift(['shop_cd' => $shop->cd, 'staff_cd' => $staff->cd, 'syukkinbi' => $key]);
            if ($day['in'] !== null) {
                $workTimes[$key]->setDayValue('syukkin_time', $date->day, (string) $day['in'])
                    ->setDayValue('taikin_time', $date->day, (string) $day['out'])
                    ->setDayValue('gaisyutu_time', $date->day, (string) $day['break'][0])
                    ->setDayValue('kisha_time', $date->day, (string) $day['break'][1])
                    ->setDayValue('syukkin_flg', $date->day, $day['flg'])
                    ->setDayValue('syukkin_kubun', $date->day, $day['kubun']);
            }
            $kind = $kinds === [] ? '' : $kinds[$this->roll($staff->cd, $date, 'kind', count($kinds))];
            $shifts[$key]->setShifts($date->day, [['start' => $plan['start'], 'end' => $plan['end'], 'kind_cd' => $kind, 'comment' => '']]);
        }

        // 勤怠 del terminal: una jornada y sus marcas
        $hidukeCd = $this->reserveCds('kintai_tb_hiduke', count($journeys));
        $marks = array_sum(array_map(fn ($d) => count($d['marks']), $journeys));
        $markCd = $this->reserveCds('kintai_tb_kintai', $marks);
        $hidukeRows = [];
        $markRows = [];
        foreach ($journeys as $day) {
            $hidukeRows[] = ['cd' => $hidukeCd, 'hiduke' => (string) $day['marks'][0][1], 'kintai_flg' => $day['status'], 'felica_no' => '',
                'tb_staff_cd' => $staff->cd, 'disp_flg' => '1', 'hyouji_flg' => '1', 'bikou' => $day['bikou']];
            foreach ($day['marks'] as [$flag, $time]) {
                $markRows[] = ['cd' => $markCd++, 'kintai_flg' => $flag, 'kintai_time' => $time, 'felica_no' => '',
                    'tb_staff_cd' => $staff->cd, 'disp_flg' => '1', 'hyouji_flg' => '1', 'kintai_tb_hiduke_cd' => $hidukeCd];
            }
            $hidukeCd++;
        }
        $this->insert('kintai_tb_hiduke', $hidukeRows);
        $this->insert('kintai_tb_kintai', $markRows);

        // Filas mensuales con sus columnas por día
        foreach (['tb_work_time' => $workTimes, 'tb_staff_shift' => $shifts] as $table => $models) {
            $cd = $this->reserveCds($table, count($models));
            $this->insert($table, array_map(fn ($model) => ['cd' => $cd++] + $model->getAttributes(), array_values($models)));
        }

        return ['kintai_tb_hiduke' => count($hidukeRows), 'kintai_tb_kintai' => count($markRows),
            'tb_work_time' => count($workTimes), 'tb_staff_shift' => count($shifts)];
    }

    /**
     * Lo que pasó ese día: 欠勤 (una marca de 出勤 al final de la jornada, como kintai_new.php sin hora) o
     * entrada, descanso y salida.
     *
     * @return array{in: ?int, out: ?int, break: array{0: ?int, 1: ?int}, flg: string, kubun: string, status: string, bikou: string, marks: list<array{0: string, 1: int}>}
     */
    private function workedDay(int $staffCd, CarbonImmutable $date, array $plan): array
    {
        $roll = fn (string $aspect, int $max) => $this->roll($staffCd, $date, $aspect, $max);
        if ($roll('absence', 100) < 3) {
            return ['in' => null, 'out' => null, 'break' => [null, null], 'flg' => '', 'kubun' => '', 'status' => '欠勤',
                'bikou' => '体調不良のため', 'marks' => [[KintaiRecord::CLOCK_IN, $plan['end']]]];
        }

        $late = $roll('late', 100) < 10;
        $in = $late ? $plan['start'] + (3 + $roll('lateMin', 23)) * 60 : $plan['start'] - (1 + $roll('early', 20)) * 60;
        $over = $roll('over', 100) < 20;
        $out = $over ? $plan['end'] + (30 + $roll('overMin', 150)) * 60 : $plan['end'] + $roll('exit', 11) * 60;
        $break = $roll('break', 100) < 70 ? [$in + (240 + $roll('goOut', 31)) * 60, null] : [null, null];
        if ($break[0] !== null) {
            $break[1] = $break[0] + (45 + $roll('back', 16)) * 60;
        }

        $marks = [[KintaiRecord::CLOCK_IN, $in]];
        if ($break[0] !== null) {
            $marks[] = [KintaiRecord::GO_OUT, $break[0]];
            $marks[] = [KintaiRecord::RETURN, $break[1]];
        }
        $marks[] = [KintaiRecord::CLOCK_OUT, $out];

        return ['in' => $in, 'out' => $out, 'break' => $break, 'flg' => $late ? '遅刻' : '出勤', 'kubun' => $over ? '残業' : '退社',
            'status' => $late ? '遅刻' : '出勤', 'bikou' => $late ? '電車遅延' : '', 'marks' => $marks];
    }

    /** Empleados activos de la tienda (sin el master), creando `volk<tienda>_<n>` hasta tener $perShop */
    private function ensureStaff(int $shop, int $perShop): array
    {
        $group = DB::table('tb_staff')->where('disp_flg', '1')->where('login_id', '<>', 'master')
            ->whereNotNull('tb_staff_group_cd')->value('tb_staff_group_cd');
        $existing = DB::table('tb_staff')->where('shop_cd', $shop)->where('disp_flg', '1')->where('login_id', '<>', 'master')->count();
        $now = (string) CarbonImmutable::now()->getTimestamp();
        for ($i = $existing + 1; $i <= $perShop; $i++) {
            DB::table('tb_staff')->insert([
                'cd' => (int) ($now.sprintf('%03d', $shop % 1000).sprintf('%06d', 980000 + $i)),
                'office_cd' => 1, 'shop_cd' => $shop, 'id' => $shop.'8'.sprintf('%05d', $i),
                'login_id' => "volk{$shop}_{$i}", 'login_pass' => bin2hex(random_bytes(8)), 'rank_pass' => '',
                'name' => "勤怠 {$shop}-{$i}", 'name_kana' => '', 'email1' => "volk{$shop}_{$i}@example.com",
                'tb_staff_group_cd' => $group, 'synchronize_flg' => '', 'touroku_date' => $now, 'update_date' => $now, 'disp_flg' => '1',
            ]);
        }

        return DB::table('tb_staff')->where('shop_cd', $shop)->where('disp_flg', '1')->where('login_id', '<>', 'master')
            ->orderBy('cd')->limit($perShop)->get(['cd'])->all();
    }

    /** Reserva un bloque de `hatuban` (por encima del mayor cd que ya exista). Devuelve el primero */
    private function reserveCds(string $table, int $count): int
    {
        $kazu = (int) DB::table('hatuban')->where('koumoku', $table)->lockForUpdate()->pluck('kazu')->max();
        $first = max($kazu, 1, (int) DB::table($table)->max('cd') + 1);
        DB::table('hatuban')->where('koumoku', $table)->delete();
        DB::table('hatuban')->insert(['koumoku' => $table, 'kazu' => $first + $count]);

        return $first;
    }

    /**
     * Inserta por lotes. Todas las filas con las mismas columnas (las mensuales solo traen los días tocados) y
     * lotes por debajo del tope de 65.535 parámetros de PostgreSQL (tb_work_time tiene ≈ 190 columnas).
     */
    private function insert(string $table, array $rows): void
    {
        if ($rows === []) {
            return;
        }
        $columns = array_fill_keys(array_keys(array_merge(...$rows)), null);
        $rows = array_map(fn ($row) => array_merge($columns, $row), $rows);
        $size = max(1, min(self::CHUNK, intdiv(60000, count($columns))));
        foreach (array_chunk($rows, $size) as $chunk) {
            DB::table($table)->insert($chunk);
        }
    }

    private function roll(int|string $staffCd, CarbonImmutable $date, string $aspect, int $max): int
    {
        return crc32("{$staffCd}|{$date->toDateString()}|{$aspect}") % $max;
    }
}
