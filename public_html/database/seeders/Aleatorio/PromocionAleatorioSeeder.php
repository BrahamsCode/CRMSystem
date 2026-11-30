<?php

namespace Database\Seeders\Aleatorio;

use App\Services\Nucleo\Hatuban;
use App\Services\Promotions\LegacyTime;
use Database\Seeders\AleatorioSeeder;
use Faker\Factory as FakerFactory;
use Faker\Generator;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Datos aleatorios de 販売促進管理 (S3) para la fase de pruebas (Doc/planificacion/fase-pruebas-aleatorias.md, Tarea A).
 *
 * Corre encima de DemoSeeder (tiendas, staff y socios) y se puede repetir: cada ejecución AÑADE un lote numerado con
 * hatuban, sin tocar lo que ya hay. La semilla la fija el llamador (AleatorioSeeder de S1, `CRM_SEED`) con mt_srand,
 * o AleatorioSeeder::ensureSeed() si corre suelto; aquí Faker ja_JP se siembra con mt_rand(), así que la misma
 * semilla da los mismos datos. A mano: `bash scripts/en-docker.sh env CRM_SEED=<n> php artisan db:seed --class=AleatorioSeeder`.
 *
 * Genera: cupones (todas las 発行区分 y 期限, de baja y ocultos) entregados y usados; envíos de todas las familias
 * (メール, デコメール, cupón, アンケート, 自動, フォロー, リマインダ) enviados, programados y de baja, con destinatarios y
 * clics; push enviados con entregas y aperturas, y reglas de push (予定, フォロー, 自動) en 1/7/9; アンケート y
 * お客様アンケート con ítems de todos los tipos y respuestas; reglas de puntos y sellos de los 5 tipos; rangos; avisos
 * de caducidad; クーポンお知らせ; plantillas y sus categorías; direcciones de prueba y 新着情報. DM発行 y QR no tienen
 * datos propios (salen de los socios).
 *
 * Nada sale solo: los programados no llevan send_schedule (se programan al editarlos), y aunque haya reglas activas,
 * el correo va a Mailpit/log y el push no sale con CRM_GAPI_ENABLED=false.
 */
class PromocionAleatorioSeeder extends Seeder
{
    /** Marca en mailmag_master.備考 de los envíos de este seeder */
    public const MARK = '[aleatorio-promocion]';

    private Generator $faker;

    private Carbon $now;

    /** @var list<int> tiendas activas + 本部 (-1) */
    private array $shops = [];

    /** @var list<int> */
    private array $allShops = [];

    private int $shopCd = 1;

    /** @var array<string, bool> */
    private array $synced = [];

    /** @var array<string, bool> */
    private array $legacyCd = [];

    /** @var list<int> cupones de este lote */
    private array $coupons = [];

    /** @var list<int> envíos y push de este lote */
    private array $mailCds = [];

    private array $pushCds = [];

    /** @var array<string, list<int>> encuestas de este lote por familia */
    private array $surveys = ['anketo' => [], 'anketo2' => []];

    private const HATUBAN_MAX = 2147483647;

    /** Familias de mailmag_master.type_flg y su contenido */
    private const MAIL_TYPES = ['', 'deco', 'coupon', 'anketo', 'auto', 'autodeco', 'follow', 'followdeco', 'yoyaku', 'remdeco'];

    private const ANKETO_TYPES = ['テキスト', 'テキストエリア', 'ラジオボタン', 'チェックボックス', 'セレクト', '数値テキスト', 'メールアドレス', '半角英数テキスト', '年', '年月', '年月日', '月日'];

    public function run(): void
    {
        // Semilla del llamador (o CRM_SEED / al azar si corre suelto); se niega en producción
        AleatorioSeeder::ensureSeed();
        $this->faker = FakerFactory::create('ja_JP');
        $this->faker->seed(mt_rand());
        $this->now = Carbon::now(LegacyTime::ZONE)->startOfMinute();
        $active = DB::table('tb_shop')->where('disp_flg', '1')->orderBy('cd')->pluck('cd')->map(fn ($cd) => (int) $cd)->all() ?: [1];
        $this->shopCd = $active[0];
        $this->shops = [...$active, -1];
        $this->allShops = DB::table('tb_shop')->orderBy('cd')->pluck('cd')->map(fn ($cd) => (int) $cd)->all() ?: [1];

        DB::transaction(function () {
            $this->seedCoupons();
            $this->seedSurveys();
            $this->seedMails();
            $this->seedPushes();
            $this->seedRules();
            $this->seedConfigLists();
        });

        // Hasta 150 socios activos al azar (con array_rand, que sigue a mt_srand; RANDOM() de PG no se puede repetir)
        $customers = DB::table('tb_customer')->where('disp_flg', '1')->where('touroku_kubun', '2')->orderBy('cd')->limit(5000)
            ->get(['cd', 'email1', 'kojin_birth', 'kojin_sex', 'job', 'mailmaga_email_type']);
        $customers = $customers->count() > 150 ? $customers->random(150)->values() : $customers;
        if ($customers->isEmpty()) {
            $this->command?->warn('PromocionAleatorioSeeder: sin socios activos; solo configuración.');

            return;
        }
        DB::transaction(function () use ($customers) {
            $this->seedIssuedCoupons($customers);
            $this->seedRecipients($customers);
            $this->seedPushDeliveries($customers);
            $this->seedAnswers($customers);
        });
    }

    // ---------------------------------------------------------------------------------------------
    // Configuración
    // ---------------------------------------------------------------------------------------------

    /** 30 cupones: 発行区分 '' / 2 / 3 / 4 / 5 / 10, 期限 de los 5 tipos, de baja, ocultos, 0 y muchos puntos */
    private function seedCoupons(): void
    {
        $kubun = ['', '', '2', '3', '4', '5', '10'];
        for ($i = 0; $i < 30; $i++) {
            $k = $kubun[array_rand($kubun)];
            $limit = (string) mt_rand(1, 5);
            $timeLimit = match ($limit) {
                '4' => (string) $this->pick([1, 7, 30, 90, 365]),           // días desde la entrega
                '5' => (string) $this->specialDate()->endOfDay()->getTimestamp(), // fecha fija (pasada o futura)
                default => null,
            };
            $at = $this->randomPast(400);
            $cd = $this->nextCd('tb_mycoupon_master');
            $disp = $this->chance(15) ? '9' : '1';
            DB::table('tb_mycoupon_master')->insert([
                'cd' => $cd, 'tb_shop_cd' => $this->pick($this->shops), 'title' => $this->text(100, false), 'comment' => $this->text(400),
                'attention' => $this->chance(30) ? '' : implode('<>', array_map(fn () => $this->text(40, false), range(1, mt_rand(1, 3)))),
                'type_flg' => '', 'coupon_kubun' => $k, 'limit_flg' => $limit, 'time_limit' => $timeLimit,
                'touroku_date' => (string) $at->getTimestamp(), 'update_date' => (string) $at->copy()->addDays(mt_rand(0, 30))->getTimestamp(),
                'disp_flg' => $disp, 'hyouji_flg' => $this->chance(15) ? '' : '1',
                'other_use_flg' => $this->pick(['', '1']),
                'shouhi_point' => $k === '10' ? $this->pick([0, 1, 100, 999999, mt_rand(1, 5000)]) : null, 'saitouroku_flg' => '',
            ]);
            if ($disp === '1') {
                $this->coupons[] = (int) $cd;
            }
        }
    }

    /** 3 アンケート y 3 お客様アンケート: ítems de todos los tipos (uno sin ítems), vigentes, terminadas, futuras y de baja */
    private function seedSurveys(): void
    {
        foreach (['anketo' => 'tb_c3_anketo', 'anketo2' => 'tb_c3_anketo2'] as $family => $prefix) {
            for ($n = 0; $n < 3; $n++) {
                $start = $n === 2 ? $this->specialDate() : $this->randomPast(200);
                $end = $start->copy()->addDays(mt_rand(1, 400))->endOfDay();
                $cate = $this->nextCd("{$prefix}_cate");
                DB::table("{$prefix}_cate")->insert([
                    'cd' => $cate, 'rank' => mt_rand(1, 99), 'name' => $this->text(100, false), 'comment' => $this->text(200),
                    'disp_flg' => $this->chance(15) ? '9' : '1', 'hyouji_flg' => $family === 'anketo' ? $this->pick(['1', '', null]) : null,
                    'start_date' => $start->copy()->startOfDay()->getTimestamp(), 'end_date' => $end->getTimestamp(),
                    'touroku_date' => (string) $start->getTimestamp(),
                    'hakkou_date' => $family === 'anketo' && $this->chance(50) ? (string) $start->copy()->addDay()->getTimestamp() : null,
                    'attached_cd' => $family === 'anketo' && $this->coupons && $this->chance(50) ? $this->pick($this->coupons) : null,
                ]);
                $count = $n === 0 && $this->chance(30) ? 0 : mt_rand(3, 8);
                $types = $this->faker->randomElements(self::ANKETO_TYPES, min($count, count(self::ANKETO_TYPES)));
                foreach ($types as $k => $type) {
                    $choices = in_array($type, ['ラジオボタン', 'チェックボックス', 'セレクト'], true)
                        ? implode('<>', array_map(fn () => $this->text(20, false), range(1, mt_rand(2, 6)))) : '';
                    DB::table("{$prefix}_form")->insert([
                        'cd' => $this->nextCd("{$prefix}_form"), 'tb_c3_anketo_cate_cd' => $cate, 'rank' => $k + 1, 'name' => $this->text(100, false),
                        'form_type' => $type, 'flds_row' => $choices === '' ? null : mt_rand(1, 4), 'titles' => $choices, 'data' => $choices,
                        'hissu' => $this->pick(['1', '']), 'hyouji_flg' => '1', 'disp_flg' => $this->chance(10) ? '9' : '1',
                        'style_class' => $this->pick(['', 'checkBtn', 'writeArea', 'size_s', 'size_m']), 'unit' => $type === '数値テキスト' ? '円' : null,
                    ]);
                }
                $this->surveys[$family][] = (int) $cate;
            }
        }
    }

    /** 70 envíos: todas las familias; enviados (2), programados (1), reglas activas/停止/de baja; de las tiendas y de 本部 */
    private function seedMails(): void
    {
        $where = "WHERE disp_flg = '1' AND touroku_kubun = '2'";
        for ($i = 0; $i < 70; $i++) {
            $type = self::MAIL_TYPES[$i % count(self::MAIL_TYPES)];
            $isRule = in_array($type, ['auto', 'autodeco', 'follow', 'followdeco', 'yoyaku', 'remdeco'], true);
            $status = $isRule ? '1' : ($this->chance(25) ? '1' : '2');
            $at = $status === '1' && ! $isRule ? $this->randomFuture(400) : ($this->chance(20) ? $this->specialDate() : $this->randomPast(500));
            if ($status === '2' && $at->greaterThan($this->now)) {
                $at = $this->randomPast(500);
            }
            $shop = $this->pick($this->shops);
            $title = $this->text(100, false);
            $html = in_array($type, ['deco', 'autodeco', 'followdeco', 'remdeco'], true);
            $body = '%name%様'."\n\n".$this->text(mt_rand(10, 2000));
            if ($html) {
                $body = '<p style="color:#cc0000"><b>'.e($title).'</b></p><p>'.nl2br(e($body)).'</p>';
            }
            [$parameter, $display, $time] = match ($type) {
                'auto', 'autodeco' => [mt_rand(1, 2).'<>'.implode(',', $this->faker->randomElements(range(1, 12), mt_rand(1, 12))).'<>'.mt_rand(1, 31), '全員', sprintf('%02d:%02d', mt_rand(0, 23), $this->pick([0, 30]))],
                'follow', 'followdeco' => ['-1<>'.mt_rand(1, 3).'<>'.mt_rand(0, 365), '最終来店日から'.mt_rand(1, 90).'日後', sprintf('%02d:00', mt_rand(0, 23))],
                'yoyaku', 'remdeco' => [mt_rand(0, 7).'<>'.sprintf('%02d:00', mt_rand(0, 23)), '予約日の前日', sprintf('%02d:00', mt_rand(0, 23))],
                default => [null, $this->chance(70) ? '全員' : '性別：女性', null],
            };
            $cd = $this->nextCd('mailmag', 'mailmag_master');
            if ($status === '2') {
                $this->mailCds[] = $cd;
            }
            DB::table('mailmag_master')->insert([
                'cd' => $cd, '店id' => (string) $shop,
                '投稿日時' => $at->copy()->subDay()->format('Y/m/d H:i:s'), '投稿日' => $at->copy()->subDay()->format('Y/m/d'), '投稿時間' => $at->format('H:i:s'),
                'タイトル' => $title, 'pc内容' => $body,
                '配信日時' => $time && $isRule ? $time : $at->format('Y/m/d H:i:s'), '配信日' => $isRule ? null : $at->format('Y/m/d'), '配信時間' => $time ?? $at->format('H:i:s'),
                'pc配信数' => 0, 'docomo配信数' => 0, 'au配信数' => 0, 'vodafone配信数' => 0, 'その他配信数' => 0, '配信総数' => 0,
                '登録者' => (string) $shop, '備考' => self::MARK, '受付メールアドレス' => $this->chance(80) ? 'なし' : $this->faker->safeEmail(),
                '配信状況' => $status, '画像有無' => '0', 'type_flg' => $type,
                'type_data_cd' => match ($type) {
                    'coupon' => $this->coupons ? $this->pick($this->coupons) : null,
                    'anketo' => $this->surveys['anketo'] ? $this->pick($this->surveys['anketo']) : null,
                    default => $isRule && $this->coupons && $this->chance(30) ? $this->pick($this->coupons) : null,
                },
                'send_parameter' => $parameter, 'search_display' => $display, '振分配信' => $where, '振分条件' => $this->chance(10) ? 'ご来店回数 100回以上' : '',
                'disp_flg' => $isRule ? $this->pick(['', '7', '9']) : ($this->chance(10) ? '9' : ''),
                'send_count' => $isRule ? mt_rand(0, 50) : null,
            ]);
        }
    }

    /** 25 push enviados (de texto y de puntos 0..99999) y 9 reglas de push 予定/フォロー/自動 en 1, 7 y 9 */
    private function seedPushes(): void
    {
        for ($i = 0; $i < 25; $i++) {
            $at = $this->chance(20) ? $this->specialDate()->min($this->now) : $this->randomPast(500);
            $point = $this->chance(30) ? $this->pick([0, 1, 50, 99999]) : null;
            $ts = $at->getTimestamp();
            $cd = $this->nextCd('push_master');
            $disp = $this->chance(10) ? '9' : '1';
            if ($disp === '1') {
                $this->pushCds[] = $cd;
            }
            DB::table('push_master')->insert([
                'cd' => $cd, 'tb_shop_cd' => $this->pick($this->shops), 'title' => $this->text(100, false),
                'message' => serialize([$this->text(500, false)]), 'img_flg' => '', 'wherestr' => "WHERE disp_flg = '1' AND touroku_kubun = '2'",
                'search_display' => $this->chance(80) ? '全員' : '性別：男性', 'disp_flg' => $disp,
                'touroku_date' => $ts, 'update_date' => $ts, 'pos_search' => '', 'pos_tb_shop_cd' => 0, 'version' => 2,
                'post_type' => $point === null ? '1' : '2', 'post_point' => $point, 'point_expiration_date' => $point === null ? null : $ts + mt_rand(1, 365) * 86400,
                'extra_data' => null, 'type_flg' => null, 'pic_link' => serialize([]),
            ]);
        }
        foreach (['scheduled', 'follow', 'auto'] as $type) {
            foreach (['1', '7', '9'] as $disp) {
                $at = $this->randomPast(200)->getTimestamp();
                $next = $type === 'scheduled' ? $this->randomFuture(300)->getTimestamp() : null;
                DB::table('push_follow_master')->insert([
                    'cd' => $this->nextCd('push_follow_master'), 'tb_shop_cd' => $this->pick($this->shops), 'title' => $this->text(100, false),
                    'message' => serialize([$this->text(300, false)]), 'wherestr' => "WHERE disp_flg = '1' AND touroku_kubun = '2'", 'search_display' => '全員',
                    'disp_flg' => $disp, 'post_point' => $this->chance(30) ? mt_rand(0, 500) : null, 'point_expiration_days' => $this->chance(30) ? mt_rand(1, 365) : null,
                    'type_flg' => $type, 'send_time' => sprintf('%02d:00', mt_rand(0, 23)),
                    'send_parameter' => match ($type) {
                        'follow' => '-1<>1<>'.mt_rand(1, 60), 'auto' => '2<>'.mt_rand(0, 6), default => ''
                    },
                    'next_send_date' => $next, 'touroku_date' => $at, 'update_date' => $at, 'pos_search' => '', 'pos_tb_shop_cd' => 0, 'pic_link' => serialize([]),
                ]);
            }
        }
    }

    /** Reglas de puntos y sellos de los 5 tipos (incluido fin de mes = 32), ocultas, por tienda y de 全店舗; 2 rangos más */
    private function seedRules(): void
    {
        foreach (['tb_point_rules' => 'point_count', 'tb_stamp_rules' => 'stamp_count'] as $table => $column) {
            for ($i = 0; $i < 12; $i++) {
                $type = (string) (($i % 5) + 1);
                [$start, $end, $dow] = $this->ruleWindow($type);
                $at = $this->randomPast(300)->getTimestamp();
                $row = [
                    'cd' => $this->nextCd($table), 'tb_shop_cd' => $this->pick($this->shops), 'type_flg' => $type, 'start_time' => $start, 'end_time' => $end,
                    'day_of_week' => $dow, $column => $this->pick([0, 1, 2, 3, 5, 10]), 'touroku_date' => $at, 'update_date' => $at + mt_rand(0, 86400),
                    'hyouji_flg' => $this->chance(15) ? '9' : '1',
                ];
                DB::table($table)->insert($row);
            }
        }

        foreach (['tb_kingaku_rank_master' => [0, 2000000], 'tb_raiten_rank_master' => [0, 300]] as $table => [$min, $max]) {
            $from = mt_rand($min, $max);
            $at = (string) $this->randomPast(300)->getTimestamp();
            DB::table($table)->insert([
                'cd' => $this->nextCd($table), 'name' => $this->text(100, false), 'jyouken1' => $from, 'jyouken2' => $this->chance(30) ? null : $from + mt_rand(1, $max),
                'disp_flg' => $this->chance(20) ? '9' : '1', 'hyouji_flg' => $this->chance(20) ? '9' : '1', 'touroku_date' => $at, 'update_date' => $at,
                'rank' => mt_rand(1, 50),
            ]);
        }
    }

    /** [start_time, end_time, day_of_week] como los guarda PointRuleController::register */
    private function ruleWindow(string $type): array
    {
        $from = mt_rand(0, 22);

        return match ($type) {
            '1' => [$from * 100, mt_rand($from + 1, 24) * 100, null],
            '2' => [$from * 100, mt_rand($from + 1, 24) * 100, mt_rand(0, 6)],
            '3' => (function () {
                $start = $this->chance(50) ? $this->randomPast(60) : $this->specialDate();

                return [$start->getTimestamp(), $start->copy()->addDays(mt_rand(1, 90))->getTimestamp(), null];
            })(),
            '4' => [$this->pick([1, 15, 28, 29, 30, 31, 32]), null, null],
            default => (function () {
                $day = $this->chance(50) ? $this->now->copy()->addDays(mt_rand(-30, 30)) : $this->specialDate();

                return [$day->copy()->startOfDay()->getTimestamp(), $day->copy()->setTime(23, 59, 59)->getTimestamp(), null];
            })(),
        };
    }

    /** Avisos de caducidad, クーポンお知らせ, plantillas, direcciones de prueba y 新着情報 */
    private function seedConfigLists(): void
    {
        $at = $this->randomPast(100);
        for ($i = 0; $i < 2; $i++) {
            DB::table('point_shikkou_alert')->insert([
                'cd' => Hatuban::legacyCd($this->shopCd), 'tb_shop_cd' => $this->shopCd, 'flg' => $this->pick(['1', '']), 'title' => $this->text(100, false),
                'message' => $this->text(500, false), 'alert_day' => (string) $this->pick([1, 7, 30, 90]), 'alert_time' => sprintf('%02d:00', mt_rand(0, 23)),
                'touroku_date' => $at->getTimestamp(), 'sort' => mt_rand(0, 9),
            ]);
        }
        if ($this->coupons) {
            DB::table('tb_stamp_oshirase_coupon')->insert([
                'cd' => $this->nextCd('tb_stamp_oshirase_coupon'), 'hyouji_flg' => '1', 'disp_flg' => $this->pick(['1', '9']),
                'touroku_date' => (string) $at->getTimestamp(), 'update_date' => (string) $at->getTimestamp(), 'rank' => mt_rand(1, 20),
                'tb_shop_cd' => $this->shopCd, 'stamp_count' => mt_rand(1, 50), 'tb_mycoupon_master_cd' => (string) $this->pick($this->coupons),
                'naiyou' => $this->text(200, false),
            ]);
        }

        $categories = [];
        for ($i = 0; $i < 2; $i++) {
            $cd = $this->nextCd('tb_mail_template_category');
            DB::table('tb_mail_template_category')->insert([
                'cd' => $cd, 'hyouji_flg' => '1', 'disp_flg' => $i === 1 && $this->chance(30) ? '9' : '1', 'touroku_date' => (string) $at->getTimestamp(),
                'update_date' => (string) $at->getTimestamp(), 'name' => $this->text(50, false), 'rank' => mt_rand(1, 99),
            ]);
            $categories[] = $cd;
        }
        for ($i = 0; $i < 6; $i++) {
            DB::table('tb_mail_template')->insert([
                'cd' => $this->nextCd('tb_mail_template'), 'tb_mail_template_category_cd' => $this->pick($categories), 'title' => $this->text(100, false),
                'naiyou' => $this->text(1000), 'hyouji_flg' => '1', 'disp_flg' => $this->chance(15) ? '9' : '1',
                'touroku_date' => (string) $at->getTimestamp(), 'update_date' => (string) $at->getTimestamp(),
                'mail_type' => $this->pick(['', 'deco']), 'rank' => mt_rand(1, 99),
            ]);
        }

        for ($i = 0; $i < 3; $i++) {
            DB::table('tb_test_mail_address')->insert([
                'cd' => $this->nextCd('tb_test_mail_address'), 'tb_shop_cd' => $this->pick($this->allShops), 'name' => $this->text(30, false),
                'email' => 'qa-aleatorio'.mt_rand(1, 999999).'@example.com', 'disp_flg' => $this->chance(20) ? '9' : '1',
                'touroku_date' => (string) $at->getTimestamp(), 'update_date' => (string) $at->getTimestamp(), 'rank' => mt_rand(1, 99),
            ]);
        }

        for ($i = 0; $i < 4; $i++) {
            DB::table('tb_digital_signage')->insert([
                'cd' => $this->nextCd('tb_digital_signage'), 'title' => $this->text(100, false), 'play_time' => $this->pick([0, 5, 15, 60]),
                'rank' => mt_rand(1, 99), 'update' => (string) ($this->chance(20) ? $this->specialDate() : $this->randomPast(300))->getTimestamp(),
                'disp_flg' => $this->chance(20) ? '9' : '1',
            ]);
        }
    }

    // ---------------------------------------------------------------------------------------------
    // Por socio
    // ---------------------------------------------------------------------------------------------

    /** Cupones entregados (vigentes, caducados, de cupones de baja) y usados (tb_mycoupon_used con tienda y fecha) */
    private function seedIssuedCoupons(Collection $customers): void
    {
        $masters = DB::table('tb_mycoupon_master')->where('disp_flg', '1')->orderByDesc('cd')->limit(60)->get(['cd', 'limit_flg', 'time_limit', 'coupon_kubun']);
        if ($masters->isEmpty()) {
            return;
        }
        foreach ($customers as $c) {
            for ($n = mt_rand(0, 4); $n > 0; $n--) {
                $m = $masters->random();
                $issued = $this->randomPast(400);
                $limit = match ((string) $m->limit_flg) {
                    '4' => $issued->copy()->addDays((int) $m->time_limit)->endOfDay()->getTimestamp(),
                    '5' => (int) $m->time_limit,
                    default => $issued->copy()->addDays(mt_rand(1, 120))->endOfDay()->getTimestamp(),
                };
                $row = [
                    'cd' => $this->nextCd('tb_mycoupon'), 'tb_mycoupon_master_cd' => $m->cd, 'tb_shop_cd' => -1, 'tb_customer_cd' => $c->cd,
                    'time_limit' => (string) $limit, 'used_flg' => null, 'touroku_date' => (string) $issued->getTimestamp(), 'used_date' => null,
                    'coupon_kubun' => (string) $m->coupon_kubun, 'print_flg' => null, 'kakunin_flg' => null,
                ];
                if ($this->chance(35)) {
                    $used = $issued->copy()->addMinutes(mt_rand(10, 60 * 24 * 60));
                    $row['used_date'] = (string) min($used->getTimestamp(), $this->now->getTimestamp());
                    $row['tb_shop_cd'] = $this->pick($this->allShops);
                    DB::table('tb_mycoupon_used')->insert($row);
                } else {
                    DB::table('tb_mycoupon')->insert($row);
                }
            }
        }
    }

    /** Destinatarios (mailmag_sended_log) y 配信数 por operador de los envíos de este lote, y clics (tb_mailmag_analyze) */
    private function seedRecipients(Collection $customers): void
    {
        $withEmail = $customers->filter(fn ($c) => (string) $c->email1 !== '')->values();
        $mails = DB::table('mailmag_master')->whereIn('cd', $this->mailCds)->get(['cd', 'type_flg', '配信日時', '振分条件']);
        foreach ($mails as $mail) {
            $recipients = $mail->{'振分条件'} !== '' ? collect() : $withEmail->random(mt_rand(0, $withEmail->count()))->values();
            DB::table('mailmag_sended_log')->insert($recipients->map(fn ($c) => ['mailmag_master_cd' => $mail->cd, 'tb_customer_cd' => $c->cd, 'email' => $c->email1])->all());
            $byCarrier = $recipients->countBy(fn ($c) => match ((string) $c->mailmaga_email_type) {
                'docomo', 'DoCoMo' => 'docomo', 'AU', 'au' => 'au', 'SoftBank', 'softbank' => 'vodafone', 'パソコン', '' => 'pc', default => 'その他',
            });
            DB::table('mailmag_master')->where('cd', $mail->cd)->update([
                'pc配信数' => $byCarrier['pc'] ?? 0, 'docomo配信数' => $byCarrier['docomo'] ?? 0, 'au配信数' => $byCarrier['au'] ?? 0,
                'vodafone配信数' => $byCarrier['vodafone'] ?? 0, 'その他配信数' => $byCarrier['その他'] ?? 0, '配信総数' => $recipients->count(),
            ]);

            $sentAt = Carbon::parse($mail->{'配信日時'}, LegacyTime::ZONE);
            foreach ($recipients as $c) {
                // Cada destinatario hace 0, 1 o varios clics en los días siguientes
                for ($k = $this->pick([0, 0, 0, 1, 1, 2, 3]); $k > 0; $k--) {
                    $clicked = $sentAt->copy()->addMinutes(mt_rand(1, 10 * 24 * 60));
                    if ($clicked->greaterThan($this->now)) {
                        continue;
                    }
                    DB::table('tb_mailmag_analyze')->insert([
                        'cd' => $this->nextCd('tb_mailmag_analyze'), 'mailmag_master_cd' => $mail->cd, 'tb_customer_cd' => $c->cd,
                        'touroku_date' => $clicked->getTimestamp(), 'customer_age' => $this->age($c->kojin_birth, $clicked),
                        'customer_sex' => (string) $c->kojin_sex, 'customer_job' => (string) $c->job, 'mailmag_type' => (string) $mail->type_flg,
                    ]);
                }
            }
        }
    }

    /** Entregas y aperturas de los push de este lote (push_notifications no tiene hatuban: se sigue el máximo) */
    private function seedPushDeliveries(Collection $customers): void
    {
        $cd = (int) DB::table('push_notifications')->max('cd');
        $pushes = DB::table('push_master')->whereIn('cd', $this->pushCds)->get(['cd', 'touroku_date']);
        foreach ($pushes as $push) {
            $rows = [];
            foreach ($customers->random(mt_rand(0, $customers->count())) as $c) {
                $opened = $this->chance(40) ? (int) $push->touroku_date + mt_rand(30, 7 * 86400) : null;
                $rows[] = [
                    'cd' => ++$cd, 'type' => 'push', 'type_master_cd' => $push->cd, 'tb_customer_cd' => $c->cd, 'registration_id' => 'qa-aleatorio-'.$c->cd,
                    'touroku_date' => (int) $push->touroku_date, 'open_cnt' => $opened ? mt_rand(1, 5) : null,
                    'open_date' => $opened !== null ? min($opened, $this->now->getTimestamp()) : null, 'extra_data' => null,
                ];
            }
            DB::table('push_notifications')->insert($rows);
        }
    }

    /** Respuestas a las encuestas de este lote (una 回答 = un category_inner_group con una fila por ítem) */
    private function seedAnswers(Collection $customers): void
    {
        foreach (['anketo' => 'tb_c3_anketo', 'anketo2' => 'tb_c3_anketo2'] as $family => $prefix) {
            $group = (int) DB::table("{$prefix}_sub")->max(DB::raw("CASE WHEN category_inner_group ~ '^[0-9]{1,18}$' THEN CAST(category_inner_group AS bigint) END"));
            foreach ($this->surveys[$family] as $cate) {
                $forms = DB::table("{$prefix}_form")->where('tb_c3_anketo_cate_cd', $cate)->orderBy('rank')->get(['cd', 'form_type', 'titles']);
                if ($forms->isEmpty()) {
                    continue;
                }
                foreach ($customers->random(mt_rand(0, min(40, $customers->count()))) as $c) {
                    $group++;
                    $at = (string) $this->randomPast(200)->getTimestamp();
                    foreach ($forms as $form) {
                        DB::table("{$prefix}_sub")->insert([
                            'cd' => $this->nextCd("{$prefix}_sub"), 'tb_customer_cd' => $c->cd, 'tb_c3_anketo_cate_cd' => $cate,
                            'tb_c3_anketo_form_cd' => $form->cd, 'text_data' => $this->answer((string) $form->form_type, (string) $form->titles),
                            'category_inner_group' => (string) $group, 'disp_flg' => '1', 'form_type' => '1', 'touroku_date' => $at,
                        ]);
                    }
                }
            }
        }
    }

    /** Respuesta válida (o vacía) según el tipo de ítem, en el formato que guarda AnketoAnswerService */
    private function answer(string $type, string $titles): string
    {
        if ($this->chance(10)) {
            return '';
        }
        $options = array_values(array_filter(explode('<>', $titles), fn ($o) => $o !== ''));
        $date = $this->chance(50) ? $this->specialDate() : $this->randomPast(20000);

        return match ($type) {
            'ラジオボタン', 'セレクト' => $options ? $this->pick($options) : '',
            'チェックボックス' => $options ? implode('<>', $this->faker->randomElements($options, mt_rand(1, count($options)))).'<>' : '',
            '数値テキスト' => (string) $this->pick([0, -1, 1, 999999, mt_rand(1, 10000)]),
            'メールアドレス' => $this->faker->safeEmail(),
            '半角英数テキスト' => $this->faker->bothify('??##??##'),
            '年' => $date->format('Y'),
            '年月' => $date->format('Y/m'),
            '年月日' => $date->format('Y/m/d'),
            '月日' => $date->format('m/d'),
            'テキストエリア' => $this->text(500),
            default => $this->text(100, false),
        };
    }

    // ---------------------------------------------------------------------------------------------
    // Valores aleatorios
    // ---------------------------------------------------------------------------------------------

    /**
     * Texto japonés de hasta $max caracteres: a veces exactamente $max, a veces vacío (si $allowEmpty), con kana de ancho
     * completo y medio, kanji poco comunes, emoji y caracteres especiales de HTML.
     */
    private function text(int $max, bool $allowEmpty = true): string
    {
        if ($allowEmpty && $this->chance(10)) {
            return '';
        }
        $pieces = [
            fn () => $this->faker->realText(max(10, min(200, $max))),
            fn () => 'ｶﾀｶﾅﾊﾝｶｸ ﾃｽﾄ',
            fn () => 'カタカナゼンカク',
            fn () => '𠮷野家・髙橋・﨑・鷗外・〆',
            fn () => '🎉🍣✨',
            fn () => '<b>&"\'</b>',
            fn () => '①②③㈱～－',
            fn () => $this->faker->name(),
        ];
        $text = '';
        $target = $this->chance(25) ? $max : mt_rand(1, $max);
        while (mb_strlen($text) < $target) {
            $text .= $this->pick($pieces)();
        }

        return mb_substr(str_replace(["\r\n", "\r"], "\n", $text), 0, $target);
    }

    /** Fechas límite: 29/02 (pasado y futuro), fin de mes, 31/12 → 1/1 y hoy */
    private function specialDate(): Carbon
    {
        $y = $this->now->year;

        return $this->pick([
            fn () => Carbon::create(2024, 2, 29, 10, 0, 0, LegacyTime::ZONE),
            fn () => Carbon::create(2028, 2, 29, 23, 59, 0, LegacyTime::ZONE),
            fn () => $this->now->copy()->subMonthsNoOverflow(mt_rand(0, 12))->endOfMonth()->setTime(23, 59, 0),
            fn () => Carbon::create($y - 1, 12, 31, 23, 59, 0, LegacyTime::ZONE),
            fn () => Carbon::create($y, 1, 1, 0, 0, 0, LegacyTime::ZONE),
            fn () => Carbon::create($y, 12, 31, 23, 59, 0, LegacyTime::ZONE),
            fn () => $this->now->copy(),
        ])();
    }

    private function randomPast(int $days): Carbon
    {
        return $this->now->copy()->subMinutes(mt_rand(1, $days * 24 * 60));
    }

    private function randomFuture(int $days): Carbon
    {
        return $this->now->copy()->addMinutes(mt_rand(60, $days * 24 * 60));
    }

    private function chance(int $percent): bool
    {
        return mt_rand(1, 100) <= $percent;
    }

    /**
     * @template T
     *
     * @param  array<T>  $items
     * @return T
     */
    private function pick(array $items): mixed
    {
        return $items[array_rand($items)];
    }

    private function age(?string $birth, Carbon $at): ?int
    {
        if (! preg_match('#^(\d{4})/(\d{1,2})/(\d{1,2})$#', (string) $birth, $m) || ! checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
            return null;
        }

        return (int) Carbon::create((int) $m[1], (int) $m[2], (int) $m[3], 0, 0, 0, LegacyTime::ZONE)->diffInYears($at, true);
    }

    /** Código de hatuban, adelantando antes el contador por encima del cd máximo (como PromocionDemoSeeder::nextCd) */
    private function nextCd(string $koumoku, ?string $table = null): int|string
    {
        $table ??= $koumoku;
        if ($this->legacyCd[$table] ?? false) {
            return Hatuban::legacyCd($this->shopCd);
        }
        if (! isset($this->synced[$koumoku])) {
            $max = (string) (DB::table($table)->max('cd') ?? '0');
            if (strlen($max) > 9 && (float) $max > self::HATUBAN_MAX) {
                $this->legacyCd[$table] = true;

                return Hatuban::legacyCd($this->shopCd);
            }
            $kazu = (int) DB::table('hatuban')->where('koumoku', $koumoku)->value('kazu');
            if ($kazu <= (int) $max) {
                DB::table('hatuban')->updateOrInsert(['koumoku' => $koumoku], ['kazu' => (int) $max + 1]);
            }
            $this->synced[$koumoku] = true;
        }

        return app(Hatuban::class)->next($koumoku);
    }
}
