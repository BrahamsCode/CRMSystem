<?php

namespace Database\Seeders\Volumen;

use App\Models\Customers\CustomerSub;
use App\Models\Reservations\Reservation;
use App\Models\Shop;
use App\Services\Reservations\ReservationFlowService;
use App\Services\Sales\SaleService;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Datos de VOLUMEN para medir rendimiento (fase de endurecimiento, Tarea B). No lo llama DemoSeeder: solo a mano
 * y nunca en producción:
 *
 *   bash scripts/en-docker.sh php artisan db:seed --class='Database\Seeders\Volumen\VolumenSeeder'
 *
 * Siembra, con los formatos del legacy (mismos que Demo/Clientes):
 * - 4 tiendas activas (usa las que haya y crea 「ボリューム店舗N」 hasta 4) con al menos 4 empleados cada una
 *   (crea `vol<tienda>_<n>` si faltan).
 * - 50.000 socios (`tb_customer`, email1 = vol{n}@example.com, móvil 0901xxxxxxx sin guiones, como replace_tel), altas en los últimos 5 años.
 * - 500.000 visitas (`tb_raiten_rireki`, 0–20 por socio en los últimos 3 años) con su venta (`tb_customer_sub`
 *   -1: スタッフ, メニュー, 手動割引 y 合計, como SaleService::store) y ~300.000 ポイント (`tb_point_log`, el 60 %
 *   de las visitas) con el saldo en `tb_customer_point`; resúmenes del socio (last_raiten_date, shuki_heikin).
 * - 20.000 reservas (`tb_yoyaku`, 70 % socios, ~10 % canceladas) en franjas propias (`tb_yoyaku_uketsuke_day`)
 *   de los últimos 2 años y el próximo mes, sin pisarse dentro de cada franja.
 *
 * Inserciones por lotes con `DB::table()->insert()` en una sola transacción (si falla, no queda nada a medias);
 * sin Faker ni modelos por fila: tarda minutos. Semilla fija (mt_srand): resultado reproducible.
 * Idempotente: si existe el socio marcador (vol1@example.com) no hace nada. Nunca borra ni toca datos ajenos.
 * Escala: `VolumenSeeder::$factor` (1 = volumen de producción; las pruebas usan uno pequeño).
 */
class VolumenSeeder extends Seeder
{
    public const MARKER_EMAIL = 'vol1@example.com';

    public const SHOPS = 4;

    public const STAFF_PER_SHOP = 4;

    public const CUSTOMERS = 50000;

    /** Visitas máximas por socio (0..MAX al azar: media 10 → 500.000) */
    public const MAX_VISITS = 20;

    /** % de visitas con ポイント (→ ~300.000) */
    public const POINT_PERCENT = 60;

    public const RESERVATIONS = 20000;

    /** Multiplicador de socios y reservas */
    public static float $factor = 1.0;

    private const SEED = 20261130;

    /** Parámetros por sentencia: PostgreSQL admite 65.535 */
    private const MAX_PARAMS = 60000;

    private const LAST_NAMES = [['佐藤', 'サトウ'], ['鈴木', 'スズキ'], ['高橋', 'タカハシ'], ['田中', 'タナカ'], ['伊藤', 'イトウ'],
        ['渡辺', 'ワタナベ'], ['山本', 'ヤマモト'], ['中村', 'ナカムラ'], ['小林', 'コバヤシ'], ['加藤', 'カトウ'], ['吉田', 'ヨシダ'],
        ['山田', 'ヤマダ'], ['佐々木', 'ササキ'], ['山口', 'ヤマグチ'], ['松本', 'マツモト'], ['井上', 'イノウエ'], ['木村', 'キムラ'], ['林', 'ハヤシ']];

    private const FIRST_NAMES = [['陽子', 'ヨウコ', '女性'], ['美咲', 'ミサキ', '女性'], ['さくら', 'サクラ', '女性'], ['花子', 'ハナコ', '女性'],
        ['結衣', 'ユイ', '女性'], ['葵', 'アオイ', '女性'], ['彩', 'アヤ', '女性'], ['優子', 'ユウコ', '女性'], ['翔太', 'ショウタ', '男性'],
        ['大輔', 'ダイスケ', '男性'], ['健一', 'ケンイチ', '男性'], ['拓也', 'タクヤ', '男性'], ['蓮', 'レン', '男性']];

    private const PREFS = [['大阪府', '大阪市北区梅田', '530-0001'], ['東京都', '渋谷区神南', '150-0041'], ['兵庫県', '神戸市中央区三宮町', '650-0021'],
        ['京都府', '京都市下京区四条通', '600-8001'], ['神奈川県', '横浜市西区みなとみらい', '220-0012']];

    /** Menús de venta si la tienda no tiene catálogo (`tb_karute_menu`): [cd, nombre, precio, type] */
    private const FALLBACK_MENUS = [[null, 'カット', 4950, '1'], [null, 'カラー', 6600, '1'], [null, 'パーマ', 8800, '1'],
        [null, 'トリートメント', 3300, '1'], [null, 'ヘッドスパ', 4400, '1'], [null, 'シャンプー', 2200, '2']];

    private CarbonImmutable $now;

    /** Filas pendientes por tabla y número de filas insertadas */
    private array $buffers = [];

    private array $inserted = [];

    private int $saleSequence = 0;

    public function run(): void
    {
        if (DB::table('tb_customer')->where('email1', self::MARKER_EMAIL)->exists()) {
            $this->command?->info('VolumenSeeder: ya sembrado (marcador vol1@example.com), se omite.');

            return;
        }

        mt_srand(self::SEED);
        DB::disableQueryLog();
        $this->now = CarbonImmutable::now('Asia/Tokyo');
        $started = microtime(true);

        DB::transaction(function () {
            $shops = $this->ensureShops();
            $staff = $this->ensureStaff($shops);
            $memberCds = $this->seedCustomers($shops, $staff);
            $this->seedReservations($staff, $memberCds);
            $this->flushAll();
        });

        $seconds = round(microtime(true) - $started);
        foreach ($this->inserted as $table => $count) {
            $this->command?->info(sprintf('VolumenSeeder: %-24s %9d filas', $table, $count));
        }
        $this->command?->info("VolumenSeeder: terminado en {$seconds} s.");
    }

    private function scaled(int $value): int
    {
        return max(1, (int) round($value * self::$factor));
    }

    // ---------------------------------------------------------------- tiendas y personal

    /** cd de las 4 tiendas: las activas que haya y, si faltan, nuevas 「ボリューム店舗N」 */
    private function ensureShops(): array
    {
        $cds = DB::table('tb_shop')->where('disp_flg', '1')->orderBy('cd')->limit(self::SHOPS)->pluck('cd')
            ->map(fn ($cd) => (int) $cd)->all();
        for ($n = count($cds) + 1; $n <= self::SHOPS; $n++) {
            $shop = Shop::create([
                'master_cd' => 1, 'kaishamei' => "ボリューム店舗{$n}", 'kaishamei_kana' => "ボリュームテンポ{$n}",
                'zip' => '', 'pref' => '', 'add' => '', 'add_kana' => '', 'add_number' => '', 'add_build' => '', 'add_build_kana' => '',
                'tel' => sprintf('060000%04d', $n), 'fax' => '', 'email' => "vol-shop{$n}@example.com", 'shop_url' => '',
                'kyuyo_marume' => '15', 'start_work_time' => '10<>00', 'break_time' => '60',
                'is_closed' => 0, 'is_new_store' => 0, 'beacon_visiting_area' => 0, 'beacon_accounting_area' => 0, 'disp_flg' => '1',
            ]);
            $cds[] = (int) $shop->cd;
        }

        return $cds;
    }

    /** [shop_cd => [[cd, name, kingaku_buai]…]] con al menos STAFF_PER_SHOP empleados activos (sin el master) */
    private function ensureStaff(array $shops): array
    {
        $group = DB::table('tb_staff')->where('disp_flg', '1')->where('login_id', '<>', 'master')
            ->whereNotNull('tb_staff_group_cd')->value('tb_staff_group_cd')
            ?? DB::table('tb_staff')->where('login_id', 'master')->value('tb_staff_group_cd');
        $result = [];
        foreach ($shops as $shop) {
            $existing = DB::table('tb_staff')->where('shop_cd', $shop)->where('disp_flg', '1')->where('login_id', '<>', 'master')
                ->orderBy('cd')->count();
            for ($i = $existing + 1; $i <= self::STAFF_PER_SHOP; $i++) {
                [$last] = self::LAST_NAMES[mt_rand(0, count(self::LAST_NAMES) - 1)];
                [$first, , $sex] = self::FIRST_NAMES[mt_rand(0, count(self::FIRST_NAMES) - 1)];
                $now = (string) $this->now->getTimestamp();
                DB::table('tb_staff')->insert([
                    'cd' => (int) ($now . sprintf('%03d', $shop % 1000) . sprintf('%06d', 990000 + $i)),
                    'office_cd' => 1, 'shop_cd' => $shop, 'id' => $shop . '9' . sprintf('%05d', $i),
                    'login_id' => "vol{$shop}_{$i}", 'login_pass' => bin2hex(random_bytes(8)), 'rank_pass' => '',
                    'name' => "{$last} {$first}", 'name_kana' => '', 'sex' => $sex, 'email1' => "vol{$shop}_{$i}@example.com",
                    'mtel1' => sprintf('0900001%04d', $shop * 10 + $i), 'reserve_flg' => '1', 'tb_staff_group_cd' => $group,
                    'pos_rank' => 10, 'kingaku_buai' => 10, 'synchronize_flg' => '', 'touroku_date' => $now, 'update_date' => $now,
                    'disp_flg' => '1',
                ]);
            }
            $result[$shop] = DB::table('tb_staff')->where('shop_cd', $shop)->where('disp_flg', '1')->where('login_id', '<>', 'master')
                ->orderBy('cd')->get(['cd', 'name', 'kingaku_buai'])->all();
        }

        return $result;
    }

    // ---------------------------------------------------------------- socios, visitas, puntos y ventas

    /** Devuelve los cd de los socios (para las reservas) */
    private function seedCustomers(array $shops, array $staff): array
    {
        $total = $this->scaled(self::CUSTOMERS);
        $plans = [];
        $visitTotal = 0;
        for ($n = 1; $n <= $total; $n++) {
            $plans[$n] = mt_rand(0, self::MAX_VISITS);
            $visitTotal += $plans[$n];
        }
        $visitCd = $this->reserveCds('raiten_rireki', $visitTotal);
        $pointCd = $this->reserveCds('tb_point_log', $visitTotal);
        $menus = $this->menusByShop($shops);
        $settings = $this->pointSettings($shops);
        $pointDays = 365;
        $baseCount = DB::table('tb_customer')->count();
        $memberCds = [];

        for ($n = 1; $n <= $total; $n++) {
            $shop = $shops[mt_rand(0, 99) < 40 ? 0 : mt_rand(0, count($shops) - 1)];
            $registered = $this->now->subSeconds(mt_rand(86400, 5 * 365 * 86400));
            [$last, $lastKana] = self::LAST_NAMES[mt_rand(0, count(self::LAST_NAMES) - 1)];
            [$first, $firstKana, $sex] = self::FIRST_NAMES[mt_rand(0, count(self::FIRST_NAMES) - 1)];
            [$pref, $add, $zip] = self::PREFS[mt_rand(0, count(self::PREFS) - 1)];
            $birth = CarbonImmutable::create($this->now->year - mt_rand(18, 75), mt_rand(1, 12), mt_rand(1, 28), 0, 0, 0, 'Asia/Tokyo');
            $cd = (int) ($registered->getTimestamp() . sprintf('%03d', $shop % 1000) . sprintf('%06d', $n));
            $id = $shop . '1' . sprintf('%05d', $baseCount + $n);
            $mobile = sprintf('0901%03d%04d', intdiv($n, 10000), $n % 10000); // sin guiones (replace_tel)
            $staffCd = mt_rand(0, 99) < 60 ? $staff[$shop][mt_rand(0, count($staff[$shop]) - 1)]->cd : null;
            $memberCds[] = $cd;

            // Visitas en días distintos desde el alta (como mucho 3 años atrás) hasta ayer
            $from = max($registered->startOfDay()->addDay()->getTimestamp(), $this->now->subYears(3)->startOfDay()->getTimestamp());
            $days = intdiv($this->now->startOfDay()->getTimestamp() - $from, 86400);
            $count = min($plans[$n], max($days, 0));
            $offsets = [];
            while (count($offsets) < $count) {
                $offsets[mt_rand(0, $days - 1)] = true;
            }
            $offsets = array_keys($offsets);
            sort($offsets);

            $balance = 0;
            $dates = [];
            foreach ($offsets as $offset) {
                $epoch = $from + $offset * 86400 + mt_rand(10, 19) * 3600 + mt_rand(0, 3) * 900;
                $date = date('Y/m/d', $epoch);
                $visitShop = mt_rand(0, 99) < 10 ? $shops[mt_rand(0, count($shops) - 1)] : $shop;
                $saleStaff = $visitShop === $shop && $staffCd && mt_rand(0, 99) < 80
                    ? $this->staffByCd($staff[$shop], $staffCd) : $staff[$visitShop][mt_rand(0, count($staff[$visitShop]) - 1)];
                $kaikei = $this->addSale($cd, $saleStaff, $visitShop, $date, $epoch + 3600, count($dates) + 1, $menus[$visitShop]);

                $pointLog = null;
                if (mt_rand(0, 99) < self::POINT_PERCENT) {
                    $s = $settings[$visitShop];
                    $cash = mt_rand(0, 99) < 55;
                    $use = $balance >= 300 && mt_rand(0, 99) < 20 ? min($balance, $s['max'], $kaikei) : 0;
                    $percent = $cash ? $s['genkin'] : $s['card'];
                    $earned = (int) floor(($kaikei - $use) * $percent / 100);
                    $this->push('tb_point_log', [
                        'cd' => $pointCd, 'tb_shop_cd' => $visitShop, 'tb_staff_cd' => $saleStaff->cd, 'tb_customer_cd' => $cd,
                        'tb_terminal_cd' => -1, 'touroku_date' => $epoch, 'shori_mae_point' => $balance, 'kaikei' => $kaikei,
                        'sashihiki_kaikei' => $kaikei - $use, 'shiharai_houhou' => $cash ? '1' : '2', 'percentage' => $percent,
                        'shouhi_point' => $use, 'jidou_point' => $earned, 'sounyu_point' => 0, 'meisai_mail' => '', 'raiten_shori' => '1',
                    ]);
                    $balance += $earned - $use;
                    $pointLog = $pointCd++;
                }

                $this->push('tb_raiten_rireki', [
                    'cd' => $visitCd++, 'user_id' => $id, 'user_cd' => $cd, 'shop_cd' => $visitShop,
                    'raiten_time' => (string) $epoch, 'raiten_hiduke' => $date, 'stamp' => 0,
                    'customer_age' => (int) date('Y', $epoch) - $birth->year, 'customer_sex' => $sex,
                    'customer_job' => '会社員', 'tb_point_log_cd' => $pointLog, 'tb_stamp_log_cd' => null,
                ]);
                $dates[] = [$date, $epoch];
            }

            if ($balance > 0 && $dates) {
                $lastEpoch = end($dates)[1];
                $this->push('tb_customer_point', [
                    'cd' => $cd, 'tb_customer_cd' => $cd, 'service_point' => $balance,
                    'point_yukoukigen' => CarbonImmutable::createFromTimestamp($lastEpoch, 'Asia/Tokyo')->startOfDay()->addDays($pointDays)->getTimestamp() - 1,
                    'touroku_date' => (string) $dates[0][1], 'update_date' => (string) $lastEpoch,
                ]);
            }

            $this->push('tb_customer', [
                'cd' => $cd, 'id' => $id, 'login_id' => $id, 'login_pass' => sprintf('%04d', mt_rand(0, 9999)),
                'tb_shop_cd' => $shop, 'type' => '個人', 'name' => "{$last} {$first}", 'name_kana' => "{$lastKana} {$firstKana}",
                'zip' => $zip, 'pref' => $pref, 'add' => $add, 'add_kana' => '', 'add_number' => mt_rand(1, 5) . '-' . mt_rand(1, 30),
                'add_build' => '', 'email1' => "vol{$n}@example.com", 'tel' => '', 'kojin_mobile' => $mobile,
                'kojin_birth' => $birth->format('Y/m/d'), 'kojin_birth_date' => $birth->getTimestamp(), 'kojin_sex' => $sex,
                'job' => '会社員', 'mailmaga_flg' => mt_rand(0, 99) < 80 ? '1' : '0', 'mailmaga_email_type' => 'パソコン',
                // ~2 % de baja
                'touroku_kubun' => '2', 'disp_flg' => mt_rand(0, 99) < 2 ? '9' : '1',
                'touroku_date' => (string) $registered->getTimestamp(), 'update_date' => (string) $registered->getTimestamp(),
                'tb_staff_cd' => $staffCd, 'bikou' => '', 'kinmusaki_name' => '', 'kinmusaki_name_kana' => '', 'hobby' => '',
                'error_send_cnt' => 0, 'stamp_count' => 0,
                'last_raiten_date' => $dates ? end($dates)[0] : null, 'shuki_heikin' => $this->averageCycle($dates),
                'synchronize_flg' => '', 'local_dl_sync_flg' => '',
            ]);
        }

        return $memberCds;
    }

    private function staffByCd(array $list, int|string $cd): object
    {
        foreach ($list as $staff) {
            if ((string) $staff->cd === (string) $cd) {
                return $staff;
            }
        }

        return $list[0];
    }

    /** 周期 medio en días de las últimas 11 visitas (como SociosDemoSeeder) */
    private function averageCycle(array $dates): ?int
    {
        $recent = array_slice($dates, -11);
        if (count($recent) < 2) {
            return null;
        }

        return (int) round(($recent[count($recent) - 1][1] - $recent[0][1]) / 86400 / (count($recent) - 1));
    }

    /** Venta de una visita con el formato de SaleService::store (sin 割引 del catálogo); devuelve el total */
    private function addSale(int $customerCd, object $staff, int $shop, string $businessDay, int $epoch, int $group, array $menus): int
    {
        $picked = [$menus[mt_rand(0, count($menus) - 1)]];
        if (mt_rand(0, 99) < 35) {
            $picked[] = $menus[mt_rand(0, count($menus) - 1)];
        }
        $subtotal = array_sum(array_map(fn ($m) => $m[2], $picked));
        $other = mt_rand(0, 99) < 10 ? min(500, $subtotal) : 0;
        $total = $subtotal - $other;
        $rate = (float) $staff->kingaku_buai;

        $this->saleSequence += 10;
        $cd = (int) ($epoch . sprintf('%03d', $shop % 1000) . sprintf('%06d', $this->saleSequence % 1000000));
        $common = ['tb_customer_cd' => $customerCd, 'tb_search_cate_cd' => CustomerSub::SALE_CATEGORY, 'disp_flg' => '1',
            'category_inner_group' => (string) $group, 'touroku_date' => (string) $epoch, 'update_date' => $businessDay,
            'int_data' => $shop];
        $row = function (int $form, string $title, array $values) use (&$cd, $common) {
            $this->push('tb_customer_sub', ['cd' => $cd++, 'tb_search_form_cd' => $form, 'form_title' => $title] + $values + $common);
        };

        $row(SaleService::FORM_STAFF, 'スタッフ情報', ['rank' => (int) ($total * $rate / 100), 'float_data' => $rate,
            'text_data' => (string) $staff->name, 'array_data' => (string) $staff->cd, 'form_type' => '', 'pic_flg' => null]);
        foreach ($picked as [$menuCd, $name, $price, $type]) {
            $row(SaleService::FORM_MENU, 'メニュー情報', ['rank' => null, 'float_data' => (float) $price, 'text_data' => $name,
                'array_data' => (string) $menuCd, 'form_type' => ['1' => '技術', '2' => '物販'][$type] ?? 'その他', 'pic_flg' => null]);
        }
        if ($other) {
            $row(SaleService::FORM_OTHER_DISCOUNT, '手動割引情報', ['rank' => null, 'float_data' => $other, 'text_data' => '',
                'array_data' => '', 'form_type' => $other . '円', 'pic_flg' => '2']);
        }
        $row(SaleService::FORM_TOTAL, '合計', ['rank' => $total, 'float_data' => $total, 'text_data' => '', 'array_data' => '',
            'form_type' => '', 'pic_flg' => null]);

        return $total;
    }

    /** Catálogo activo de cada tienda (`tb_karute_menu`) o los menús de respaldo */
    private function menusByShop(array $shops): array
    {
        $result = [];
        foreach ($shops as $shop) {
            $rows = DB::table('tb_karute_menu')->where('tb_shop_cd', $shop)->where('disp_flg', '1')->where('kingaku', '>', 0)
                ->orderBy('cd')->get(['cd', 'name', 'kingaku', 'type'])
                ->map(fn ($m) => [(int) $m->cd, (string) $m->name, (int) $m->kingaku, (string) $m->type])->all();
            $result[$shop] = $rows ?: self::FALLBACK_MENUS;
        }

        return $result;
    }

    /** Ajustes de puntos de cada tienda con los valores por defecto de kanren_record_register.php */
    private function pointSettings(array $shops): array
    {
        $settings = [];
        foreach ($shops as $shop) {
            $row = DB::table('tb_shop')->where('cd', $shop)->first(['shiyou_point_jyougen', 'point_percentage_genkin', 'point_percentage_card']);
            $settings[$shop] = [
                'max' => (int) ($row->shiyou_point_jyougen ?? 0) ?: 1000,
                'genkin' => (float) ($row->point_percentage_genkin ?? 0) ?: 1.0,
                'card' => (float) ($row->point_percentage_card ?? 0) ?: 1.0,
            ];
        }

        return $settings;
    }

    // ---------------------------------------------------------------- reservas

    /**
     * Franjas propias (10:00–20:00, 火曜定休) del personal de las 4 tiendas desde hace dos años hasta dentro de 30 días,
     * solo en los días en que el empleado no tenía franja; en cada una, reservas seguidas sin pisarse.
     */
    private function seedReservations(array $staff, array $memberCds): void
    {
        $target = $this->scaled(self::RESERVATIONS);
        $menu = DB::table('tb_yoyaku_koumoku_master')->where('disp_flg', '1')->orderBy('cd')->value('cd');
        $staffCds = array_merge(...array_map(fn ($list) => array_map(fn ($s) => (int) $s->cd, $list), array_values($staff)));
        $taken = DB::table('tb_yoyaku_uketsuke_day')->whereIn('tb_staff_cd', $staffCds)->get(['tb_staff_cd', 'moushikomi_date'])
            ->mapWithKeys(fn ($r) => [$r->tb_staff_cd . '|' . $r->moushikomi_date => true])->all();

        // Días del más reciente al más antiguo: con poco volumen (pruebas) las reservas caen alrededor de hoy
        $days = [];
        for ($i = 30; $i >= -730; $i--) {
            $day = $this->now->startOfDay()->addDays($i);
            if ($day->dayOfWeek !== CarbonImmutable::TUESDAY) {
                $days[] = $day;
            }
        }
        $perSlot = 4; // de media
        $slotsNeeded = (int) ceil($target / $perSlot);
        $slotCd = $this->reserveCds('tb_yoyaku_uketsuke_day', $slotsNeeded + count($staffCds));
        $yoyakuCd = $this->reserveCds('tb_yoyaku', $target);
        $made = 0;
        $nonMember = 0;
        $open = 10 * 3600;
        $close = 20 * 3600;

        foreach ($days as $day) {
            foreach ($staffCds as $staffCd) {
                if ($made >= $target) {
                    return;
                }
                $date = $day->format('Y/m/d');
                if (isset($taken[$staffCd . '|' . $date])) {
                    continue;
                }
                $slot = $slotCd++;
                $this->push('tb_yoyaku_uketsuke_day', [
                    'cd' => $slot, 'tb_staff_cd' => $staffCd, 'moushikomi_date' => $date, 'start_time' => $open, 'end_time' => $close,
                    'people' => 1, 'start_break_time' => '', 'end_break_time' => '', 'status_flg' => '', 'hyouji_flg' => '1', 'disp_flg' => '1',
                ]);

                $start = $open + mt_rand(0, 4) * 1800;
                for ($k = mt_rand(2, 6); $k > 0 && $made < $target; $k--) {
                    $duration = [3600, 5400, 7200][mt_rand(0, 2)];
                    if ($start + $duration > $close) {
                        break;
                    }
                    $booked = $day->getTimestamp() + $start - mt_rand(3600, 21 * 86400);
                    $member = mt_rand(0, 99) < 70;
                    $entry = [Reservation::ENTRY_ADMIN, Reservation::ENTRY_ADMIN, Reservation::ENTRY_PUBLIC_WEB, Reservation::ENTRY_QUICK][mt_rand(0, 3)];
                    if (! $member) {
                        $nonMember++;
                    }
                    [$last, $lastKana] = self::LAST_NAMES[mt_rand(0, count(self::LAST_NAMES) - 1)];
                    [$first, $firstKana] = self::FIRST_NAMES[mt_rand(0, count(self::FIRST_NAMES) - 1)];
                    $this->push('tb_yoyaku', [
                        'cd' => $yoyakuCd++, 'tb_yoyaku_uketsuke_day_cd' => $slot,
                        'tb_customer_cd' => $member ? $memberCds[mt_rand(0, count($memberCds) - 1)] : null,
                        'start_time' => $start, 'end_time' => $start + $duration, 'hyouji_flg' => '1',
                        'disp_flg' => mt_rand(0, 99) < 10 ? Reservation::DELETED_FLAG : '1',
                        'touroku_date' => (string) $booked, 'update_date' => (string) $booked,
                        'name' => $member ? null : "{$last} {$first}", 'name_kana' => $member ? null : "{$lastKana} {$firstKana}",
                        'tel' => $member ? null : sprintf('090-2%03d-%04d', intdiv($nonMember, 10000), $nonMember % 10000),
                        'mail' => $member ? null : "vol-yoyaku{$nonMember}@example.com",
                        'people' => 1, 'base_tb_yoyaku_koumoku_master_cd' => $menu ? (string) $menu : '',
                        'option_tb_yoyaku_koumoku_master_cd' => '', 'free_koumoku' => app(ReservationFlowService::class)->encodeFreeFields([]), 'comment' => '', 'mark' => '',
                        'entry_type' => $entry,
                    ]);
                    $made++;
                    $start += $duration + mt_rand(0, 2) * 1800;
                }
            }
        }
    }

    // ---------------------------------------------------------------- lotes

    /** Reserva un bloque de `hatuban` (como Hatuban::next, de una vez). Devuelve el primero */
    private function reserveCds(string $koumoku, int $count): int
    {
        $kazu = (int) DB::table('hatuban')->where('koumoku', $koumoku)->lockForUpdate()->pluck('kazu')->max();
        $first = max($kazu, 1);
        DB::table('hatuban')->where('koumoku', $koumoku)->delete();
        DB::table('hatuban')->insert(['koumoku' => $koumoku, 'kazu' => $first + $count]);

        return $first;
    }

    private function push(string $table, array $row): void
    {
        $this->buffers[$table][] = $row;
        if (count($this->buffers[$table]) * count($row) >= self::MAX_PARAMS) {
            $this->flush($table);
        }
    }

    private function flush(string $table): void
    {
        if (! empty($this->buffers[$table])) {
            DB::table($table)->insert($this->buffers[$table]);
            $this->inserted[$table] = ($this->inserted[$table] ?? 0) + count($this->buffers[$table]);
        }
        $this->buffers[$table] = [];
    }

    private function flushAll(): void
    {
        foreach (array_keys($this->buffers) as $table) {
            $this->flush($table);
        }
    }
}
