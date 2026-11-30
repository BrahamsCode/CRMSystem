<?php

namespace Database\Seeders\Aleatorio;

use App\Models\Operaciones\BelongPost;
use App\Models\Operaciones\Information;
use App\Models\Operaciones\KintaiConfig;
use App\Models\Operaciones\KintaiHiduke;
use App\Models\Operaciones\ShopWork;
use App\Models\Operaciones\StaffCard;
use App\Models\Operaciones\StaffGroup;
use App\Models\Operaciones\StaffShift;
use App\Models\Operaciones\StaffShiftKind;
use App\Models\Operaciones\WorkTime;
use App\Models\Shop;
use App\Models\Staff;
use App\Services\Nucleo\Hatuban;
use App\Services\Operaciones\KintaiService;
use App\Services\Operaciones\LegacyHolidays;
use App\Services\Operaciones\LegacyMonth;
use Carbon\CarbonImmutable;
use Database\Seeders\AleatorioSeeder;
use Faker\Factory;
use Faker\Generator;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Datos aleatorios de 業務支援管理 (fase de pruebas con datos aleatorios, Doc/planificacion/fase-pruebas-aleatorias.md).
 * Va encima de DemoSeeder y se puede repetir: cada ejecución añade filas nuevas (cd por hatuban o createHatsuban,
 * login_id único) y en las tablas por mes solo rellena días vacíos.
 *
 * Todo sale de mt_rand (y de un Faker ja_JP sembrado con él): con la misma semilla (AleatorioSeeder, CRM_SEED)
 * sale lo mismo. Genera:
 * - スタッフグループ: dos nuevas (una con nombre largo) y una borrada (disp_flg 9).
 * - シフト区分: una nueva con emoji y una borrada.
 * - Staff (STAFF_COUNT): en las tiendas activas y la de baja, con grupos de la demo (店長, スタッフ, QA部分権限) o
 *   los nuevos; 退職 (disp_flg 9), borrado y recuperado, campos opcionales vacíos, textos al máximo de la columna
 *   (varchar 255), kana de ancho completo y medio, kanji poco comunes, emoji, 29/2 y fin de año.
 * - Tarjetas FeliCa libres y asignadas.
 * - インフォメーション: por tienda o 全店舗, cargos, 所属, borradas, emoji y texto largo.
 * - 営業日 (tb_shop_work): meses pasados, el actual, futuros, febrero bisiesto y el cambio de año.
 * - Turnos (tb_staff_shift) y 勤怠 (tb_work_time y el terminal kintai) del staff nuevo: noches que cruzan el día,
 *   salidas sin fichar, vueltas sin fichar, 欠勤/有給 y el resto de 勤務状況, 休日出勤 en 祝日, el 29/2/2024 y
 *   el 31/12 → 1/1.
 */
class OperacionesAleatorioSeeder extends Seeder
{
    public const STAFF_COUNT = 24;

    /** Días de 勤怠 hacia atrás desde hoy, para los ATTENDANCE_STAFF primeros empleados nuevos activos */
    public const ATTENDANCE_DAYS = 40;

    /** Volumen moderado: cada jornada son ~10 consultas (turno, タイムカード, jornada y marcas del terminal) */
    public const ATTENDANCE_STAFF = 10;

    /** Turnos tipo: [hora inicio, minutos, duración en minutos]; los de noche cruzan la medianoche */
    private const SHIFTS = [
        ['早番', 7, 0, 480], ['日勤', 9, 30, 540], ['遅番', 13, 0, 480], ['夜勤', 22, 0, 480], ['締め', 18, 0, 420],
    ];

    /** Kanji poco comunes, kana de ancho medio y emoji para nombres y textos */
    private const RARE_NAMES = ['髙橋 﨑子', '齋藤 邊', '𠮷田 彅', '濵田 隆', '德永 凜'];

    private const HALF_KANA = ['ﾀﾅｶ ﾀﾛｳ', 'ｻｲﾄｳ ﾊﾅｺ', 'ﾔﾏﾀﾞ ｼﾞﾛｳ'];

    private const EMOJI = ['🍜', '🎉', '👍', '🌸', '⚠️'];

    private const EMPLOYMENT = ['正社員', 'アルバイト', 'パート', '契約社員', '派遣社員', ''];

    private const POSITIONS = ['係員', '主任', '店長', '部長', ''];

    private const STATUSES = ['出勤', '遅刻', '早退', '出張', '半有給', '直行', '直帰', 'その他勤務'];

    private const REST_STATUSES = ['欠勤', '有給休暇', '忌引休暇', '特別有給', 'シフト休'];

    private Generator $faker;

    private CarbonImmutable $now;

    /** Resumen de lo creado (lo leen las pruebas) */
    public array $created = [];

    public function __construct(private readonly Hatuban $hatuban) {}

    public function run(): void
    {
        AleatorioSeeder::ensureSeed(); // se niega en producción; fija la semilla si corre suelto
        $this->faker = Factory::create('ja_JP');
        $this->faker->seed(mt_rand());
        $this->now = CarbonImmutable::now(LegacyMonth::TIMEZONE);

        $shops = Shop::withDeleted()->orderBy('cd')->get();
        $active = $shops->where('disp_flg', '1')->values();
        if ($active->isEmpty()) {
            $this->command?->warn('OperacionesAleatorioSeeder: no hay tiendas activas, nada que sembrar.');

            return;
        }

        DB::transaction(function () use ($shops, $active) {
            $groups = $this->groups();
            $kinds = $this->shiftKinds();
            $staff = $this->staff($shops, $active, $groups);
            $this->cards($staff);
            $this->notices($active);
            foreach ($active as $shop) {
                KintaiConfig::query()->firstOrCreate(['tb_shop_cd' => $shop->cd], KintaiConfig::DEFAULTS);
                foreach ($this->months() as $month) {
                    $this->shopWork((int) $shop->cd, $month);
                }
            }
            $working = $staff->where('disp_flg', Staff::ACTIVE_FLAG)->whereIn('shop_cd', $active->pluck('cd'))->take(self::ATTENDANCE_STAFF)->values();
            foreach ($working as $member) {
                $this->shiftsAndAttendance($member, $active->firstWhere('cd', $member->shop_cd), $kinds);
            }
        });

        $this->command?->info(sprintf('OperacionesAleatorioSeeder: %d staff, %d インフォメーション, %d jornadas de 勤怠.',
            count($this->created['staff'] ?? []), $this->created['notices'] ?? 0, $this->created['kintai'] ?? 0));
    }

    /** Meses de 営業日: dos atrás, el actual, dos adelante, febrero bisiesto de 2024 y el cambio de año 2025/2026 */
    private function months(): array
    {
        $current = LegacyMonth::of($this->now->year, $this->now->month);
        $months = [$current->previous()->previous(), $current->previous(), $current, $current->next(), $current->next()->next(),
            LegacyMonth::of(2024, 2), LegacyMonth::of(2025, 12), LegacyMonth::of(2026, 1)];

        return collect($months)->unique(fn (LegacyMonth $m) => $m->epoch())->values()->all();
    }

    /** Dos grupos nuevos (uno con el nombre largo) y uno borrado; devuelve los cd de todos los grupos activos */
    private function groups(): array
    {
        $tag = strtoupper(base_convert((string) mt_rand(36 ** 3, 36 ** 4 - 1), 10, 36));
        $rank = (int) StaffGroup::query()->max('rank');
        $names = ["応援{$tag}", mb_substr(str_repeat("長名称スタッフグループ{$tag}", 30), 0, 255), "廃止{$tag}"];
        foreach ($names as $i => $name) {
            StaffGroup::create(['name' => $name, 'rank' => $rank + $i + 1, 'disp_flg' => $i === 2 ? '9' : '1']);
        }
        $this->created['groups'] = $names;

        return StaffGroup::query()->where('disp_flg', '1')->ordered()->pluck('cd')->map(fn ($cd) => (int) $cd)->all();
    }

    /** Una シフト区分 con emoji y una borrada; devuelve los cd activos */
    private function shiftKinds(): array
    {
        $rank = (int) StaffShiftKind::query()->max('rank');
        $emoji = self::EMOJI[mt_rand(0, count(self::EMOJI) - 1)];
        StaffShiftKind::create(['name' => "仕込み{$emoji}", 'color' => sprintf('#%06X', mt_rand(0, 0xFFFFFF)), 'rank' => $rank + 1, 'disp_flg' => '1']);
        StaffShiftKind::create(['name' => '旧区分', 'color' => '#CCCCCC', 'rank' => $rank + 2, 'disp_flg' => '9']);

        return StaffShiftKind::query()->where('disp_flg', '1')->ordered()->pluck('cd')->map(fn ($cd) => (int) $cd)->all();
    }

    /**
     * Staff nuevo como スタッフ新規登録 (cd createHatsuban, ID createID, contador hatuban). El primero va al máximo
     * de cada varchar, el segundo con solo los campos obligatorios, y los siguientes al azar.
     */
    private function staff(Collection $shops, Collection $active, array $groups): Collection
    {
        $demoGroups = StaffGroup::query()->whereIn('name', ['店長', 'スタッフ', 'QA部分権限'])->pluck('cd')->map(fn ($cd) => (int) $cd)->all();
        $pool = $demoGroups === [] ? $groups : array_merge($demoGroups, $demoGroups, $groups);
        $deletedShop = $shops->firstWhere('disp_flg', '9');
        $posts = BelongPost::query()->pluck('belongpost')->all() ?: ['ホール'];
        $cds = [];

        for ($i = 0; $i < self::STAFF_COUNT; $i++) {
            $shop = $i === 3 && $deletedShop ? $deletedShop : $active[mt_rand(0, $active->count() - 1)];
            $row = match ($i) {
                0 => $this->maxLengthStaff(),
                1 => [],
                default => $this->randomStaff($posts),
            };
            $cds[] = $cd = $this->insertStaff((int) $shop->cd, $row + ['tb_staff_group_cd' => $pool[mt_rand(0, count($pool) - 1)]]);
            // 退職 (como 削除する) y borrado y recuperado (削除を取り消す: vuelve a disp_flg 1)
            if ($i % 7 === 5) {
                DB::table('tb_staff')->where('cd', $cd)->update(['disp_flg' => '9', 'retirementday' => $this->now->subDays(mt_rand(1, 400))->format('Y/m/d')]);
            } elseif ($i % 7 === 6) {
                DB::table('tb_staff')->where('cd', $cd)->update(['disp_flg' => '9']);
                DB::table('tb_staff')->where('cd', $cd)->update(['disp_flg' => '1', 'update_date' => (string) $this->now->getTimestamp()]);
            }
        }

        $staff = Staff::withDeleted()->whereIn('cd', $cds)->orderBy('cd')->get();
        $this->created['staff'] = $staff->pluck('cd')->all();

        return $staff;
    }

    /** Todos los textos al máximo de la columna (varchar 255) */
    private function maxLengthStaff(): array
    {
        $long = fn (string $base) => mb_substr(str_repeat($base, 255), 0, 255);

        return [
            'name' => $long('寿限無寿限無五劫の擦り切れ'), 'name_kana' => $long('ジュゲムジュゲムゴコウノスリキレ'),
            'belongpost' => $long('営業推進部'), 'officialposition' => $long('主任'), 'employmentsystem' => '正社員',
            'add' => $long('大阪市北区梅田'), 'add_number' => $long('1-2-3'), 'add_build' => $long('長いビル名'),
            'remarks' => $long('備考🍜'), 'traf_remarks' => $long('定期券あり'), 'near_station1' => $long('梅田'),
            'email1' => 'qa-operaciones-'.str_repeat('a', 228).'@example.com', // 255
        ];
    }

    private function randomStaff(array $posts): array
    {
        $f = $this->faker;
        $roll = mt_rand(0, 99);
        $name = match (true) {
            $roll < 15 => self::RARE_NAMES[mt_rand(0, count(self::RARE_NAMES) - 1)],
            $roll < 22 => $f->lastName().' '.$f->firstName().self::EMOJI[mt_rand(0, count(self::EMOJI) - 1)],
            default => $f->lastName().' '.$f->firstName(),
        };
        $kana = mt_rand(0, 9) < 2 ? self::HALF_KANA[mt_rand(0, count(self::HALF_KANA) - 1)] : $f->lastKanaName().' '.$f->firstKanaName();
        $birthday = match (mt_rand(0, 9)) {
            0 => '2000/02/29',
            1 => '1999/12/31',
            2 => '',
            default => $f->dateTimeBetween('-65 years', '-16 years')->format('Y/m/d'),
        };
        $hourly = mt_rand(0, 1) === 1;

        return array_filter([
            'name' => $name,
            'name_kana' => $kana,
            'sex' => ['男性', '女性', ''][mt_rand(0, 2)],
            'bloodtype' => ['A', 'B', 'O', 'AB', ''][mt_rand(0, 4)],
            'birthday' => $birthday,
            'entranceday' => mt_rand(0, 9) === 0 ? $this->now->addDays(mt_rand(1, 60))->format('Y/m/d') : $f->dateTimeBetween('-15 years', '-1 week')->format('Y/m/d'),
            'employmentsystem' => self::EMPLOYMENT[mt_rand(0, count(self::EMPLOYMENT) - 1)],
            'officialposition' => self::POSITIONS[mt_rand(0, count(self::POSITIONS) - 1)],
            'belongpost' => mt_rand(0, 4) === 0 ? '' : $posts[mt_rand(0, count($posts) - 1)],
            'salary' => (string) ($hourly ? mt_rand(1000, 1600) : mt_rand(18, 45) * 10000),
            'paidholiday' => (string) mt_rand(0, 20),
            'zip' => mt_rand(0, 3) === 0 ? '' : str_replace('-', '', $f->postcode()),
            'pref' => $f->prefecture(),
            'add' => $f->city(),
            'add_number' => $f->streetAddress(),
            'mtel1' => mt_rand(0, 3) === 0 ? '' : '090'.sprintf('%08d', mt_rand(0, 99999999)),
            'traf_charge' => (string) (mt_rand(0, 4) === 0 ? 0 : mt_rand(120, 1200)),
            'remarks' => mt_rand(0, 2) === 0 ? $f->realText(60) : '',
            'reserve_flg' => (string) mt_rand(0, 1),
            'rank' => mt_rand(1, 50),
            'kingaku_buai' => mt_rand(0, 4) === 0 ? 0.0 : mt_rand(1, 20) + mt_rand(0, 1) * 0.5,
        ], fn ($v) => $v !== '');
    }

    /** INSERT como StaffEntryController::insert, con login_id/correo únicos (QA-operaciones) */
    private function insertStaff(int $shopCd, array $data): int
    {
        $this->hatuban->next('tb_staff');
        do {
            $cd = (int) ($this->now->getTimestamp().'000'.sprintf('%06d', mt_rand(0, 999999)));
        } while (DB::table('tb_staff')->where('cd', $cd)->exists());
        $count = DB::table('tb_staff')->count() + 1;
        do {
            $id = $shopCd.'1'.sprintf('%05d', $count++);
        } while (DB::table('tb_staff')->where('id', $id)->orWhere('login_id', $id)->exists());
        $now = (string) $this->now->getTimestamp();

        DB::table('tb_staff')->insert($data + [
            'cd' => $cd,
            'office_cd' => 1,
            'shop_cd' => $shopCd,
            'id' => $id,
            'login_id' => $id,
            'login_pass' => 'qa'.mt_rand(100000, 999999),
            'rank_pass' => '',
            'name' => 'QA-operaciones '.$id,
            'email1' => "qa-operaciones-{$id}@example.com",
            'pos_rank' => 10,
            'synchronize_flg' => '',
            'felica_no' => '',
            'touroku_date' => $now,
            'update_date' => $now,
            'disp_flg' => Staff::ACTIVE_FLAG,
        ]);

        return $cd;
    }

    /** Tarjetas: unas asignadas al staff nuevo activo (con felica_no en la ficha) y otras libres */
    private function cards(Collection $staff): void
    {
        $assignable = $staff->where('disp_flg', Staff::ACTIVE_FLAG)->shuffle(mt_rand())->take(4)->values();
        foreach (range(0, 5) as $n) {
            do {
                $felicaNo = sprintf('0114QA%010d', mt_rand(0, 2147483647));
            } while (StaffCard::query()->where('felica_no', $felicaNo)->exists());
            $member = $assignable[$n] ?? null;
            StaffCard::create([
                'card_no' => sprintf('%04d', mt_rand(1, 9999)),
                'felica_no' => $felicaNo,
                'staff_cd' => $member ? (string) $member->cd : '',
                'card_flg' => $member ? StaffCard::ASSIGNED : StaffCard::UNASSIGNED,
            ]);
            if ($member) {
                DB::table('tb_staff')->where('cd', $member->cd)->update(['felica_no' => $felicaNo]);
                $member->felica_no = $felicaNo;
            }
        }
    }

    /** インフォメーション: 全店舗 o una tienda, con cargos y 所属 al azar; algunas borradas, una con emoji y una larga */
    private function notices(Collection $active): void
    {
        $count = mt_rand(12, 20);
        for ($i = 0; $i < $count; $i++) {
            $comment = match ($i) {
                0 => mb_substr(str_repeat('【長文】'.$this->faker->realText(200), 20), 0, 2000),
                1 => 'QA-operaciones '.self::EMOJI[mt_rand(0, count(self::EMOJI) - 1)].' 本日の目標達成！',
                2 => 'ﾃｽﾄ <b>タグ</b> & "引用" \'単引用\'',
                default => 'QA-operaciones '.$this->faker->realText(mt_rand(20, 120)),
            };
            Information::withoutTimestamps(fn () => Information::create([
                'shop_cd' => mt_rand(0, 2) === 0 ? null : (int) $active[mt_rand(0, $active->count() - 1)]->cd,
                'comment' => $comment,
                'belongpost' => mt_rand(0, 3) === 0 ? 'ホール' : '',
                'employmentsystem' => '',
                'officialposition' => implode(' ', array_filter([mt_rand(0, 2) === 0 ? '主任' : '', mt_rand(0, 3) === 0 ? '係員' : ''])),
                'staff_name' => mt_rand(0, 1) ? '店長' : 'QA-operaciones',
                'update' => (string) $this->now->subMinutes(mt_rand(0, 400 * 24 * 60))->getTimestamp(),
                'disp_flg' => mt_rand(0, 5) === 0 ? '9' : '1',
            ]));
        }
        $this->created['notices'] = $count;
    }

    /** 営業日設定: los días vacíos, con 祝日 y un día fijo de la semana cerrados y algún cierre suelto */
    private function shopWork(int $shopCd, LegacyMonth $month): void
    {
        $closedWeekday = mt_rand(0, 6);
        $row = ShopWork::forMonthOrNew($shopCd, $month);
        foreach (range(1, $month->daysInMonth()) as $day) {
            if ((string) $row->getDayValue('syukkin_time', $day) !== '') {
                continue;
            }
            $date = $month->day($day);
            $closed = $date->dayOfWeek === $closedWeekday || self::isHoliday($date) || mt_rand(0, 19) === 0;
            $row->setOpen($day, ! $closed);
        }
        if ($row->isDirty()) {
            $row->save();
        }
    }

    private static function isHoliday(CarbonImmutable $date): bool
    {
        return LegacyHolidays::code($date->year, $date->month, $date->day) > 0;
    }

    /**
     * Turnos y 勤怠 del empleado: los últimos ATTENDANCE_DAYS días más el 28/2-1/3/2024 y el 30/12/2025-2/1/2026.
     * Cada día trabajado lleva su turno en tb_staff_shift, la タイムカード de working (tb_work_time) y la jornada del
     * terminal kintai.
     */
    private function shiftsAndAttendance(Staff $member, Shop $shop, array $kinds): void
    {
        $today = $this->now->startOfDay();
        $days = [];
        for ($back = self::ATTENDANCE_DAYS; $back >= 1; $back--) {
            $days[] = $today->subDays($back);
        }
        foreach (['2024-02-28', '2024-02-29', '2024-03-01', '2025-12-30', '2025-12-31', '2026-01-01', '2026-01-02'] as $edge) {
            $days[] = CarbonImmutable::parse($edge, LegacyMonth::TIMEZONE);
        }
        $shiftType = self::SHIFTS[mt_rand(0, count(self::SHIFTS) - 1)];
        $config = KintaiConfig::forShop((int) $shop->cd);
        $kintai = app(KintaiService::class);
        $shiftRows = [];
        $workRows = [];

        foreach ($days as $date) {
            $holiday = self::isHoliday($date);
            // Libra 2 de cada 7 días; en 祝日 trabaja solo a veces (休日出勤)
            if (mt_rand(0, 6) < 2 || ($holiday && mt_rand(0, 2) > 0)) {
                continue;
            }
            $type = mt_rand(0, 9) === 0 ? self::SHIFTS[mt_rand(0, count(self::SHIFTS) - 1)] : $shiftType;
            [$name, $hour, $minute, $length] = $type;
            $start = KintaiService::at($date, $hour, $minute);
            $end = $start + $length * 60;
            $month = LegacyMonth::of($date->year, $date->month);

            $shift = $shiftRows[$month->epoch()] ??= StaffShift::query()->where('shop_cd', $member->shop_cd)->where('staff_cd', $member->cd)->forMonth($month)->first()
                ?? new StaffShift(['shop_cd' => $member->shop_cd, 'staff_cd' => $member->cd, 'syukkinbi' => $month->epoch()]);
            if ($shift->shifts($date->day) === []) {
                $shift->setShifts($date->day, [['start' => $start, 'end' => $end, 'kind_cd' => $kinds === [] ? '' : $kinds[mt_rand(0, count($kinds) - 1)], 'comment' => $holiday ? '休日出勤' : $name]]);
            }

            $day = $this->workedDay($start, $end, $holiday);
            $work = $workRows[$month->epoch()] ??= WorkTime::query()->where('shop_cd', $member->shop_cd)->where('staff_cd', $member->cd)->forMonth($month)->first()
                ?? new WorkTime(['shop_cd' => $member->shop_cd, 'staff_cd' => $member->cd, 'syukkinbi' => $month->epoch(), 'felica_no' => (string) $member->felica_no]);
            if ($day['in'] !== null && (string) $work->getDayValue('syukkin_time', $date->day) === '') {
                $work->setDayValue('syukkin_time', $date->day, (string) $day['in'])
                    ->setDayValue('taikin_time', $date->day, (string) $day['out'])
                    ->setDayValue('gaisyutu_time', $date->day, (string) $day['break'][0])
                    ->setDayValue('kisha_time', $date->day, (string) $day['break'][1])
                    ->setDayValue('syukkin_flg', $date->day, $day['flg'])
                    ->setDayValue('syukkin_kubun', $date->day, $day['out'] === null ? '' : $day['kubun']);
            }

            [$from, $to] = KintaiService::window($config, $date);
            $exists = KintaiHiduke::query()->where('tb_staff_cd', $member->cd)
                ->where('hiduke', '>=', (string) $from)->where('hiduke', '<', (string) $to)->exists();
            if (! $exists) {
                $times = $day['in'] === null
                    ? ['shukkin' => $to - 1] // 欠勤/有給 sin hora: como kintai_new.php, al final de la jornada
                    : array_filter(['shukkin' => $day['in'], 'gaishutu' => $day['break'][0], 'modori' => $day['break'][1], 'taikin' => $day['out']]);
                $kintai->create($member, $day['status'], $day['bikou'], $times);
                $this->created['kintai'] = ($this->created['kintai'] ?? 0) + 1;
            }
        }

        foreach ([...$shiftRows, ...$workRows] as $row) {
            if ($row->isDirty()) {
                $row->save();
            }
        }
    }

    /**
     * Un día al azar: descanso (欠勤, 有給…), o entrada (a tiempo, 遅刻 o 早出), descanso a media jornada (a veces sin
     * vuelta) y salida (退社, 残業 hasta pasada la medianoche, 早退 o sin fichar).
     *
     * @return array{in: ?int, out: ?int, break: array{0: ?int, 1: ?int}, flg: string, kubun: string, status: string, bikou: string}
     */
    private function workedDay(int $start, int $end, bool $holiday): array
    {
        if (mt_rand(0, 99) < 8) {
            return ['in' => null, 'out' => null, 'break' => [null, null], 'flg' => '', 'kubun' => '',
                'status' => self::REST_STATUSES[mt_rand(0, count(self::REST_STATUSES) - 1)], 'bikou' => mt_rand(0, 1) ? '' : $this->faker->realText(20)];
        }
        $m = 60;
        $arrival = mt_rand(0, 99);
        [$in, $flg, $status] = match (true) {
            $arrival < 12 => [$start + mt_rand(1, 45) * $m, '遅刻', '遅刻'],
            $arrival < 25 => [$start - mt_rand(15, 60) * $m, '早出', '出勤'],
            default => [$start - mt_rand(0, 10) * $m, '出勤', self::STATUSES[mt_rand(0, 9) === 0 ? mt_rand(0, count(self::STATUSES) - 1) : 0]],
        };
        $leave = mt_rand(0, 99);
        [$out, $kubun] = match (true) {
            $leave < 10 => [null, '退社'], // olvidó fichar la salida
            $leave < 18 => [$end + mt_rand(300, 480) * $m, '残業'], // muy tarde: pasa la medianoche si el turno es de tarde
            $leave < 35 => [$end + mt_rand(15, 150) * $m, '残業'],
            $leave < 43 => [$end - mt_rand(30, 180) * $m, '早退'],
            default => [$end + mt_rand(0, 10) * $m, '退社'],
        };
        $bikou = $holiday ? '休日出勤' : (mt_rand(0, 9) === 0 ? $this->faker->realText(30) : '');
        $goOut = $in + mt_rand(180, 300) * $m;
        $back = mt_rand(0, 19) === 0 ? null : $goOut + mt_rand(30, 75) * $m;
        $break = ($out !== null && $goOut >= $out) || mt_rand(0, 4) === 0 ? [null, null] : [$goOut, $back];

        return ['in' => $in, 'out' => $out, 'break' => $break, 'flg' => $flg, 'kubun' => $kubun, 'status' => $status, 'bikou' => $bikou];
    }
}
