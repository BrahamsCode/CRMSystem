<?php

namespace Database\Seeders\Aleatorio;

use App\Models\Customers\CustomerSub;
use App\Models\Customers\ServiceCategory;
use App\Models\Reservations\Facility;
use App\Models\Reservations\Reservation;
use App\Models\Reservations\ReservationConfig;
use App\Models\Reservations\ReservationMenu;
use App\Models\Reservations\ReservationSlot;
use App\Models\Reservations\SimpleReservation;
use App\Models\Reservations\StaffWork;
use App\Models\Sales\SalesItem;
use App\Models\Sales\ServiceMenu;
use App\Services\Customers\CustomerPhotoImageStore;
use App\Services\Reservations\ReservationFlowService;
use App\Services\Sales\ExpenseService;
use App\Services\Sales\SaleService;
use Carbon\CarbonImmutable;
use Database\Seeders\AleatorioSeeder;
use Faker\Factory as FakerFactory;
use Faker\Generator;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Datos ALEATORIOS de S2 (fase de pruebas con datos aleatorios, tarea A; Doc/planificacion/fase-pruebas-aleatorias.md).
 * Lo llama AleatorioSeeder (S1) encima de DemoSeeder; también se puede lanzar solo:
 *
 *   bash scripts/en-docker.sh env CRM_SEED=1234 php artisan db:seed --class='Database\Seeders\Aleatorio\ClientesAleatorioSeeder'
 *
 * Semilla: la de AleatorioSeeder::ensureSeed() (la del llamador, CRM_SEED o al azar); se imprime al empezar.
 * Con la misma semilla salen los mismos datos salvo los cd (llevan la hora, como createHatsuban) y la marca de ejecución de los correos.
 * Se puede repetir: cada ejecución AÑADE datos (cd de `hatuban` o de epoch + tienda + 6 cifras sin choques) y no toca
 * lo que ya hay, salvo dar `reserve_flg = 1` a 2 empleados por tienda si ninguno recibe reservas (como ReservasDemoSeeder).
 *
 * Qué siembra (volumen moderado, `$customers` socios), con variedad a propósito:
 * - Socios (`tb_customer`, email1 = rnd<n>.<ejecución>@example.com): 個人 y 法人, todas las tiendas activas, 指名担当者
 *   (también de baja), disp_flg 1/9, mailmaga_flg 0/1/9, touroku_kubun 0/1/2, 有料会員, グループ, 来店動機, レベル, 紹介者,
 *   campos vacíos, textos al largo máximo, kana de medio ancho, kanji raros (𠮷, 髙, 﨑) y emoji en 備考, cumpleaños 29/02,
 *   31/12 y 01/01. Los casos límite (CASES) salen al menos una vez en cada ejecución.
 * - Visitas (`tb_raiten_rireki`) en los últimos 3 años, con fin de mes, 29/02/2024, 31/12 y 01/01; su venta
 *   (`tb_customer_sub` -1, formato de SaleService::store) con importes 0 y 割引; ポイント (`tb_point_log`) y スタンプ
 *   (`tb_stamp_log`) con sus saldos; カルテ (algunas borradas); マイアルバム (algunas con imagen); 追加情報 de las
 *   categorías propias de texto u opciones; 経費 (-2).
 * - 商品 (`sales_items`): visibles u ocultos, con y sin canje de puntos, tiendas sueltas o todas, nombre largo.
 * - Reservas (`tb_yoyaku`) en franjas (`tb_yoyaku_uketsuke_day`, los 4 estados de franja, con y sin descanso) de
 *   -90 a +60 días con 31/12 y 01/01: socios y no socios, los 4 orígenes, canceladas, 2 personas, ダブルブッキング,
 *   nombre de 50 caracteres; 設備 por tienda si no tiene; reservas simples (`tb_reserve`) en los 3 estados y 来店.
 */
class ClientesAleatorioSeeder extends Seeder
{
    /** Socios por ejecución */
    public static int $customers = 400;

    /** Reservas de tb_yoyaku por ejecución (aprox.) */
    public static int $reservations = 300;

    /** Casos límite: cada uno sale al menos una vez (los primeros socios) y luego al azar */
    public const CASES = ['houjin', 'baja', 'provisional', 'provisional0', 'mailError', 'mailNo', 'paid', 'long', 'halfKana',
        'rareKanji', 'emoji', 'empty', 'leap', 'yearEnd', 'yearStart', 'oldStaff', 'monthEnds'];

    private const MAX_PARAMS = 60000;

    private const LAST_NAMES = [['佐藤', 'サトウ'], ['鈴木', 'スズキ'], ['高橋', 'タカハシ'], ['田中', 'タナカ'], ['伊藤', 'イトウ'],
        ['渡辺', 'ワタナベ'], ['山本', 'ヤマモト'], ['中村', 'ナカムラ'], ['小林', 'コバヤシ'], ['加藤', 'カトウ'], ['吉田', 'ヨシダ'],
        ['山田', 'ヤマダ'], ['佐々木', 'ササキ'], ['斎藤', 'サイトウ'], ['松本', 'マツモト'], ['井上', 'イノウエ'], ['長谷川', 'ハセガワ']];

    private const RARE_LAST_NAMES = [['𠮷田', 'ヨシダ'], ['髙橋', 'タカハシ'], ['山﨑', 'ヤマザキ'], ['渡邉', 'ワタナベ'], ['齋藤', 'サイトウ'], ['濵田', 'ハマダ']];

    private const FIRST_NAMES = [['陽子', 'ヨウコ', '女性'], ['美咲', 'ミサキ', '女性'], ['さくら', 'サクラ', '女性'], ['結衣', 'ユイ', '女性'],
        ['葵', 'アオイ', '女性'], ['彩', 'アヤ', '女性'], ['翔太', 'ショウタ', '男性'], ['大輔', 'ダイスケ', '男性'], ['健一', 'ケンイチ', '男性'],
        ['蓮', 'レン', '男性'], ['ひかる', 'ヒカル', '']];

    private const COMPANIES = [['株式会社ヴィヴァ美容', 'カブシキガイシャヴィヴァビヨウ'], ['有限会社さくら企画', 'ユウゲンガイシャサクラキカク'],
        ['合同会社ミナミ商事', 'ゴウドウガイシャミナミショウジ'], ['医療法人こころ会', 'イリョウホウジンココロカイ']];

    private const EMOJI = ['😊', '💇‍♀️', '✨', '🎉', '👍'];

    private const MENUS = [[null, 'カット', 4950, '1'], [null, 'カラー', 6600, '1'], [null, 'パーマ', 8800, '1'],
        [null, 'トリートメント', 3300, '1'], [null, 'シャンプー', 2200, '2']];

    private const EXPENSES = ['消耗品', '交通費', '雑費', '広告費', '水道光熱費'];

    private Generator $faker;

    private CarbonImmutable $now;

    private string $run;

    private array $buffers = [];

    private array $inserted = [];

    /** cd ya usados en esta ejecución (createHatsuban) */
    private array $usedCds = [];

    private int $nonMember = 0;

    public function run(): void
    {
        // Semilla en curso de AleatorioSeeder (S1) o una nueva (CRM_SEED o al azar); se niega en producción
        $seed = AleatorioSeeder::ensureSeed();
        $this->command?->info("ClientesAleatorioSeeder: semilla {$seed} (repetir con CRM_SEED={$seed})");
        $this->faker = FakerFactory::create('ja_JP');
        $this->faker->seed(mt_rand());
        $this->now = CarbonImmutable::now('Asia/Tokyo');
        $this->run = base_convert((string) (time() % 10_000_000), 10, 36) . mt_rand(10, 99);

        $photos = DB::transaction(function () {
            $shops = $this->shops();
            $staff = $this->staffByShop($shops);
            $masters = $this->masters();
            $customers = $this->seedCustomers($shops, $staff, $masters);
            $photos = $this->seedVisits($customers, $shops, $staff);
            $this->seedExpenses($shops);
            $this->seedProducts($shops);
            $this->flushAll();
            $this->seedReservations($shops, $staff, $customers);
            $this->seedSimpleReservations($shops, $staff, $customers);
            $this->flushAll();

            return $photos;
        });
        $this->storePhotoImages($photos);

        foreach ($this->inserted as $table => $count) {
            $this->command?->info(sprintf('ClientesAleatorioSeeder: %-24s %6d filas', $table, $count));
        }
    }

    // ---------------------------------------------------------------- utilidades

    private function chance(int $percent): bool
    {
        return mt_rand(1, 100) <= $percent;
    }

    private function pick(array $list): mixed
    {
        return $list[mt_rand(0, count($list) - 1)];
    }

    /** Texto repetido hasta exactamente $length caracteres */
    private function long(string $text, int $length = 255): string
    {
        return mb_substr(str_repeat($text, (int) ceil($length / mb_strlen($text)) + 1), 0, $length);
    }

    /** createHatsuban del legacy: epoch + tienda (3 cifras) + 6 cifras al azar, sin repetir en la ejecución ni en la tabla */
    private function legacyCd(int $epoch, int $shop, string $table): int
    {
        do {
            $cd = (int) ($epoch . sprintf('%03d', $shop % 1000) . sprintf('%06d', mt_rand(0, 999999)));
        } while (isset($this->usedCds[$cd]) || ($this->chance(2) && DB::table($table)->where('cd', $cd)->exists()));
        $this->usedCds[$cd] = true;

        return $cd;
    }

    /** Reserva un bloque de `hatuban` (como Hatuban::next, de una vez). Devuelve el primero */
    private function reserveCds(string $koumoku, int $count): int
    {
        $kazu = (int) DB::table('hatuban')->where('koumoku', $koumoku)->lockForUpdate()->pluck('kazu')->max();
        $first = max($kazu, 1);
        DB::table('hatuban')->where('koumoku', $koumoku)->delete();
        DB::table('hatuban')->insert(['koumoku' => $koumoku, 'kazu' => $first + max($count, 0)]);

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
        // Columnas iguales en todas las filas del insert (las que falten, null)
        $rows = $this->buffers[$table] ?? [];
        if ($rows) {
            $columns = array_keys(array_merge(...array_map(fn ($r) => array_fill_keys(array_keys($r), true), $rows)));
            $rows = array_map(fn ($r) => array_merge(array_fill_keys($columns, null), $r), $rows);
            // Trozos por parámetros con las columnas de la unión (PostgreSQL admite 65.535 por sentencia): las filas de
            // una misma tabla no traen todas las mismas columnas (ventas y 追加情報 en tb_customer_sub)
            foreach (array_chunk($rows, max(1, intdiv(self::MAX_PARAMS, count($columns)))) as $chunk) {
                DB::table($table)->insert($chunk);
            }
            $this->inserted[$table] = ($this->inserted[$table] ?? 0) + count($rows);
        }
        $this->buffers[$table] = [];
    }

    private function flushAll(): void
    {
        foreach (array_keys($this->buffers) as $table) {
            $this->flush($table);
        }
    }

    // ---------------------------------------------------------------- tiendas, personal y maestras

    /** Tiendas activas (las 4 de DemoSeeder y las que haya; la de baja no) */
    private function shops(): array
    {
        $cds = DB::table('tb_shop')->where('disp_flg', '1')->orderBy('cd')->pluck('cd')->map(fn ($cd) => (int) $cd)->all();
        if (! $cds) {
            throw new RuntimeException('ClientesAleatorioSeeder: no hay tiendas activas (lanzar antes DemoSeeder).');
        }

        return $cds;
    }

    /** [tienda => ['active' => [[cd, name, buai]…], 'old' => [...]]]; master cuenta como personal de su tienda */
    private function staffByShop(array $shops): array
    {
        $rows = DB::table('tb_staff')->orderBy('cd')->get(['cd', 'shop_cd', 'name', 'kingaku_buai', 'disp_flg', 'login_id']);
        $master = $rows->firstWhere('login_id', 'master') ?? $rows->first();
        $result = [];
        foreach ($shops as $shop) {
            $mine = $rows->where('shop_cd', $shop);
            $active = $mine->where('disp_flg', '1')->values()->all();
            $result[$shop] = [
                'active' => $active ?: [$master],
                'old' => $mine->where('disp_flg', '9')->values()->all(),
            ];
        }

        return $result;
    }

    private function masters(): array
    {
        $cds = fn (string $table) => DB::table($table)->whereRaw("coalesce(disp_flg, '') <> '9'")->pluck('cd')->map(fn ($cd) => (int) $cd)->all();
        $fields = DB::table('tb_search_form as f')->join('tb_search_cate as c', 'c.cd', '=', 'f.tb_search_cate_cd')
            ->where('c.category', 'category1')->where('c.disp_flg', '1')->where('f.disp_flg', '1')
            ->whereRaw("coalesce(c.record_type, '') = ''")
            ->whereIn('f.form_type', ['テキスト', 'テキストエリア', 'セレクト', 'ラジオボタン'])
            ->get(['f.cd', 'f.tb_search_cate_cd', 'f.name', 'f.form_type', 'f.data', 'c.name as category'])->all();
        // 施術カテゴリー (las カルテ y su detalle los necesitan): si no hay ninguno, los de todas las tiendas
        if (! $cds('tb_sejutsu_cate')) {
            foreach (['カット', 'カラー', 'パーマ'] as $name) {
                ServiceCategory::create(['name' => $name, 'tb_shop_cd' => null, 'disp_flg' => '1']);
            }
        }
        $sejutsu = $cds('tb_sejutsu_cate');

        return [
            'groups' => $cds('tb_customer_group'), 'motives' => $cds('tb_raiten_douki_master'), 'levels' => $cds('tb_customer_level'),
            'fields' => $fields, 'sejutsu' => $sejutsu ?: [null], 'stampMax' => (int) DB::table('tb_stamp_config')->orderBy('cd')->value('stamp_max') ?: 20,
            'pointDays' => $this->masterDays('point_shikkou_kikan'), 'stampDays' => $this->masterDays('stamp_shikkou_kikan'),
        ];
    }

    private function masterDays(string $column): int
    {
        $value = trim((string) DB::table('admin_master')->where('cd', 1)->value($column));

        return $value === '' ? 365 : (int) $value;
    }

    // ---------------------------------------------------------------- socios

    /** Inserta los socios; devuelve [n => ['cd', 'id', 'shop', 'staff', 'registered', 'birth', 'sex', 'job', 'case', 'name', 'tel']] */
    private function seedCustomers(array $shops, array $staff, array $masters): array
    {
        $f = $this->faker;
        $baseCount = DB::table('tb_customer')->count();
        $customers = [];
        $total = max(self::$customers, count(self::CASES));

        for ($n = 1; $n <= $total; $n++) {
            $case = $n <= count(self::CASES) ? self::CASES[$n - 1] : ($this->chance(25) ? $this->pick(self::CASES) : 'normal');
            $shop = $n <= count($shops) ? $shops[$n - 1] : $this->pick($shops);
            $registered = $this->now->subSeconds(mt_rand(3600, 4 * 365 * 86400));
            if (in_array($case, ['monthEnds', 'leap'], true)) {
                $registered = CarbonImmutable::create(2023, mt_rand(1, 12), mt_rand(1, 28), mt_rand(10, 19), 0, 0, 'Asia/Tokyo');
            }
            [$last, $lastKana] = $case === 'rareKanji' || $this->chance(3) ? $this->pick(self::RARE_LAST_NAMES) : $this->pick(self::LAST_NAMES);
            [$first, $firstKana, $sex] = $this->pick(self::FIRST_NAMES);
            $birth = CarbonImmutable::create($this->now->year - mt_rand(16, 85), mt_rand(1, 12), 1, 0, 0, 0, 'Asia/Tokyo');
            $birth = $birth->setDay(mt_rand(1, $birth->daysInMonth));
            $birth = match ($case) {
                'leap' => CarbonImmutable::create($this->pick([1988, 1996, 2000, 2004]), 2, 29, 0, 0, 0, 'Asia/Tokyo'),
                'yearEnd' => $birth->setDate($birth->year, 12, 31),
                'yearStart' => $birth->setDate($birth->year, 1, 1),
                default => $birth,
            };
            $active = $staff[$shop]['active'];
            $nominated = $case === 'oldStaff' && $staff[$shop]['old'] ? $this->pick($staff[$shop]['old'])
                : ($this->chance(60) ? $this->pick($active) : null);
            $cd = $this->legacyCd($registered->getTimestamp(), $shop, 'tb_customer');
            $id = $shop . '1' . sprintf('%05d', $baseCount + $n);
            // Teléfonos del socio sin guiones, como los deja replace_tel en el alta del legacy (el CTI busca el número exacto)
            $mobile = sprintf('090%04d%04d', mt_rand(1000, 9999), mt_rand(0, 9999));
            $job = $this->pick(['会社員', '公務員', '自営業', '学生', '主婦', 'パート・アルバイト', 'その他']);
            $paid = $case === 'paid' || $this->chance(4);

            $row = [
                'cd' => $cd, 'id' => $id, 'login_id' => $id, 'login_pass' => sprintf('%04d', mt_rand(0, 9999)), 'tb_shop_cd' => $shop,
                'type' => '個人', 'name' => "{$last} {$first}", 'name_kana' => "{$lastKana} {$firstKana}",
                'zip' => sprintf('%03d-%04d', mt_rand(100, 999), mt_rand(0, 9999)), 'pref' => $f->prefecture(), 'add' => $f->city() . $f->streetName(),
                'add_kana' => '', 'add_number' => mt_rand(1, 5) . '-' . mt_rand(1, 30) . '-' . mt_rand(1, 20),
                'add_build' => $this->chance(30) ? 'メゾン' . $this->pick(['桜', '緑', '青葉']) . ' ' . mt_rand(101, 905) : '',
                'email1' => "rnd{$n}.{$this->run}@example.com", 'email2' => $this->chance(10) ? "rnd{$n}b.{$this->run}@example.com" : '',
                'tel' => $this->chance(30) ? sprintf('06%04d%04d', mt_rand(1000, 9999), mt_rand(0, 9999)) : '',
                'kojin_mobile' => $mobile, 'kojin_birth' => $birth->format('Y/m/d'), 'kojin_birth_date' => $birth->getTimestamp(),
                'kojin_sex' => $sex, 'kojin_bloodtype' => $this->pick(['A', 'O', 'B', 'AB', '']), 'job' => $job,
                'mailmaga_flg' => $this->chance(80) ? '1' : '0', 'mailmaga_email_type' => $this->pick(['パソコン', 'DoCoMo', 'AU', 'Softbank', 'その他']),
                'touroku_kubun' => '2', 'disp_flg' => $this->chance(3) ? '9' : '1',
                'touroku_date' => (string) $registered->getTimestamp(), 'update_date' => (string) $registered->getTimestamp(),
                'tb_staff_cd' => $nominated?->cd, 'tb_customer_group_cd' => $masters['groups'] && $this->chance(50) ? $this->pick($masters['groups']) : null,
                'tb_raiten_douki_master_cd' => $masters['motives'] && $this->chance(60) ? $this->pick($masters['motives']) : null,
                'tb_customer_level_cd' => $masters['levels'] && $this->chance(30) ? $this->pick($masters['levels']) : null,
                'shoukai_tb_customer_cd' => $customers && $this->chance(8) ? $this->pick(array_values($customers))['cd'] : null,
                'bikou' => $this->chance(25) ? $f->realText(60) : '', 'kinmusaki_name' => '', 'kinmusaki_name_kana' => '', 'hobby' => '',
                'error_send_cnt' => 0, 'stamp_count' => 0, 'paid_member_flg' => $paid ? 2 : null,
                'paid_member_service_start_date' => $paid ? $this->now->subDays(mt_rand(1, 400))->startOfDay()->getTimestamp() : null,
                'synchronize_flg' => '', 'local_dl_sync_flg' => '',
            ];
            $this->applyCase($case, $row, $n);
            $customers[$n] = [
                'cd' => $cd, 'id' => $id, 'shop' => $shop, 'staff' => $nominated, 'registered' => $registered,
                'birth' => $row['kojin_birth_date'] ? $birth : null, 'sex' => (string) $row['kojin_sex'], 'job' => (string) $row['job'],
                'case' => $case, 'name' => $row['name'], 'kana' => $row['name_kana'], 'tel' => $row['kojin_mobile'] ?: $row['tel'],
                'email' => $row['email1'], 'row' => $row,
            ];
        }

        return $customers;
    }

    private function applyCase(string $case, array &$row, int $n): void
    {
        // Solo el caso baja va de baja: el disp_flg 9 al azar (3 %) de la fila base sacaba otros casos de listas y CSV
        if ($case !== 'baja') {
            $row['disp_flg'] = '1';
        }

        switch ($case) {
            case 'houjin':
                [$company, $kana] = $this->pick(self::COMPANIES);
                $row = array_merge($row, [
                    'type' => '法人', 'name' => $company, 'name_kana' => $kana, 'kojin_birth' => '', 'kojin_birth_date' => null,
                    'kojin_sex' => '', 'kojin_bloodtype' => '', 'kojin_mobile' => '', 'job' => '',
                    'tel' => sprintf('06%04d%04d', mt_rand(1000, 9999), mt_rand(0, 9999)), 'fax' => '0600000000',
                    'houjin_setsuritsu' => $this->now->subYears(mt_rand(1, 40))->format('Y/m/d'), 'houjin_shihon' => (string) (mt_rand(1, 500) * 100) . '万円',
                    'daihyousha_name' => '代表 太郎', 'daihyousha_name_kana' => 'ダイヒョウ タロウ', 'daihyousha_birth' => '1970/02/28',
                    'daihyousha_sex' => '男性', 'houjin_gyoushu' => $this->pick(['美容', '小売', 'サービス']), 'houjin_busho' => '総務部',
                    'tantou_name' => '担当 花子', 'tantou_name_kana' => 'タントウ ハナコ', 'tantou_tel' => '0611112222', 'tantou_fax' => '',
                    'tantou_mail' => "tantou{$n}.{$this->run}@example.com",
                ]);
                break;
            case 'baja':
                $row['disp_flg'] = '9';
                $row['update_date'] = (string) $this->now->getTimestamp();
                break;
            case 'provisional':
            case 'provisional0':
                $row['touroku_kubun'] = $case === 'provisional' ? '1' : '0';
                break;
            case 'mailError':
                $row['mailmaga_flg'] = '9';
                $row['error_send_cnt'] = mt_rand(1, 5);
                break;
            case 'mailNo':
                $row['mailmaga_flg'] = '0';
                break;
            case 'long':
                $row['name'] = '勅使河原 ' . $this->long('寿限無五劫の擦り切れ海砂利水魚', 60);
                $row['name_kana'] = 'テシガワラ ' . $this->long('ジュゲムゴコウノスリキレカイジャリスイギョ', 60);
                foreach (['add' => '大阪府大阪市中央区心斎橋筋二丁目', 'add_kana' => 'オオサカフオオサカシ', 'add_number' => '一丁目二番地三号',
                    'add_build' => 'グランドメゾン心斎橋ステーションタワー北棟', 'kinmusaki_name' => '株式会社日本美容総合研究開発センター',
                    'kinmusaki_name_kana' => 'カブシキガイシャニホンビヨウ', 'hobby' => '映画鑑賞・旅行・料理・'] as $column => $text) {
                    $row[$column] = $this->long($text);
                }
                $row['bikou'] = $this->long("初回来店時にカウンセリング長め希望。\n", 1000);
                break;
            case 'halfKana':
                $row['name_kana'] = mb_convert_kana($row['name_kana'], 'k');
                $row['add_kana'] = 'ｵｵｻｶｼｷﾀｸ';
                break;
            case 'emoji':
                $row['bikou'] = 'お誕生日月 ' . implode('', self::EMOJI) . ' ①②③ ㈱ ～ ― ∥';
                break;
            case 'empty':
                foreach (['tel', 'kojin_mobile', 'zip', 'pref', 'add', 'add_kana', 'add_number', 'add_build', 'kojin_sex',
                    'kojin_bloodtype', 'job', 'mailmaga_email_type', 'bikou', 'email2'] as $column) {
                    $row[$column] = '';
                }
                $row['kojin_birth'] = '//';
                $row['kojin_birth_date'] = null;
                foreach (['tb_staff_cd', 'tb_customer_group_cd', 'tb_raiten_douki_master_cd', 'tb_customer_level_cd', 'shoukai_tb_customer_cd'] as $column) {
                    $row[$column] = null;
                }
                break;
        }
    }

    // ---------------------------------------------------------------- visitas, ventas, puntos, sellos, カルテ y álbum

    /** Inserta socios, visitas y todo lo que cuelga de ellas; devuelve [álbum cd => color] para las imágenes */
    private function seedVisits(array &$customers, array $shops, array $staff): array
    {
        $plans = [];
        $total = 0;
        foreach ($customers as $n => $c) {
            $plans[$n] = $this->visitTimes($c);
            $total += count($plans[$n]);
        }
        $visitCd = $this->reserveCds('raiten_rireki', $total);
        $pointCd = $this->reserveCds('tb_point_log', $total);
        $stampCd = $this->reserveCds('tb_stamp_log', $total);
        $masters = $this->masters();
        $menus = $this->menusByShop($shops);
        $points = $this->pointSettings($shops);
        $kartes = $albums = [];

        foreach ($customers as $n => &$c) {
            $row = $c['row'];
            $balance = $stamps = 0;
            $dates = [];
            $sum = 0;
            foreach ($plans[$n] as $time) {
                $epoch = $time->getTimestamp();
                $shop = $this->chance(15) ? $this->pick($shops) : $c['shop'];
                $staffRow = $c['staff'] && $shop === $c['shop'] && $this->chance(70) ? $c['staff']
                    : ($staff[$shop]['old'] && $this->chance(5) ? $this->pick($staff[$shop]['old']) : $this->pick($staff[$shop]['active']));
                $group = count($dates) + 1;
                $kaikei = $this->addSale($c['cd'], $staffRow, $shop, $time->format('Y/m/d'), $epoch + 3600, $group, $menus[$shop]);
                $sum += $kaikei;

                $pointLog = null;
                if ($this->chance(70)) {
                    $s = $points[$shop];
                    $cash = $this->chance(55);
                    $use = $balance >= 100 && $kaikei > 0 && $this->chance(20) ? min($balance, $s['max'], $kaikei) : 0;
                    $percent = $cash ? $s['genkin'] : $s['card'];
                    $earned = (int) floor(($kaikei - $use) * $percent / 100);
                    $this->push('tb_point_log', [
                        'cd' => $pointCd, 'tb_shop_cd' => $shop, 'tb_staff_cd' => $staffRow->cd, 'tb_customer_cd' => $c['cd'],
                        'tb_terminal_cd' => -1, 'touroku_date' => $epoch, 'shori_mae_point' => $balance, 'kaikei' => $kaikei,
                        'sashihiki_kaikei' => $kaikei - $use, 'shiharai_houhou' => $cash ? '1' : '2', 'percentage' => $percent,
                        'shouhi_point' => $use, 'jidou_point' => $earned, 'sounyu_point' => 0, 'meisai_mail' => '', 'raiten_shori' => '1',
                    ]);
                    $balance += $earned - $use;
                    $pointLog = $pointCd++;
                }
                $stampLog = null;
                if ($stamps < $masters['stampMax'] && $this->chance(60)) {
                    $this->push('tb_stamp_log', [
                        'cd' => $stampCd, 'tb_shop_cd' => $shop, 'tb_staff_cd' => $staffRow->cd, 'tb_customer_cd' => $c['cd'],
                        'tb_terminal_cd' => null, 'touroku_date' => $epoch, 'shori_mae_stamp' => $stamps, 'sounyu_stamp' => 1,
                        'action_flg' => '1', 'raiten_shori' => '1',
                    ]);
                    $stamps++;
                    $stampLog = $stampCd++;
                }
                $this->push('tb_raiten_rireki', [
                    'cd' => $visitCd++, 'user_id' => $c['id'], 'user_cd' => $c['cd'], 'shop_cd' => $shop,
                    'raiten_time' => (string) $epoch, 'raiten_hiduke' => $time->format('Y/m/d'), 'stamp' => $stampLog ? 1 : 0,
                    'customer_age' => $c['birth'] ? (int) $c['birth']->diffInYears($time) : null, 'customer_sex' => $c['sex'],
                    'customer_job' => $c['job'], 'tb_point_log_cd' => $pointLog, 'tb_stamp_log_cd' => $stampLog,
                ]);
                if ($this->chance(30)) {
                    $kartes[] = [
                        'tb_customer_cd' => $c['cd'], 'tb_staff_cd' => $staffRow->cd, 'tb_shop_cd' => $shop,
                        'tb_sejutsu_cate_cd' => $this->pick($masters['sejutsu']),
                        'comment' => $this->chance(10) ? $this->long("施術メモ・薬剤 ✨\n", 2000) : $this->faker->realText(80),
                        'pic_flg' => '', 'uketsuke_date' => $time->startOfDay()->getTimestamp(), 'touroku_date' => $epoch,
                        'update_date' => $epoch, 'disp_flg' => $this->chance(10) ? '9' : '1',
                    ];
                }
                if ($this->chance(4)) {
                    $albums[] = [
                        'tb_customer_cd' => $c['cd'], 'comment' => $this->pick(['仕上がり（正面）', 'カラー後', 'ビフォー', '']) . ($this->chance(20) ? ' 😊' : ''),
                        'disp_date' => (string) $time->startOfDay()->getTimestamp(), 'pic_flg' => '1',
                        'hyouji_flg' => $this->chance(85) ? '1' : '0', 'disp_flg' => $this->chance(10) ? '9' : '1',
                        'touroku_date' => $epoch, 'update_date' => $epoch,
                    ];
                }
                $dates[] = $time;
            }

            $this->seedCustomFields($c, $masters['fields']);
            if ($dates) {
                $lastVisit = end($dates);
                if ($balance > 0) {
                    $this->push('tb_customer_point', [
                        'cd' => $c['cd'], 'tb_customer_cd' => $c['cd'], 'service_point' => $balance,
                        'point_yukoukigen' => $lastVisit->startOfDay()->addDays($masters['pointDays'])->getTimestamp() - 1,
                        'touroku_date' => (string) $dates[0]->getTimestamp(), 'update_date' => (string) $lastVisit->getTimestamp(),
                    ]);
                }
                $row['last_raiten_date'] = $lastVisit->format('Y/m/d');
                $row['shuki_heikin'] = $this->averageCycle($dates);
                if ($stamps) {
                    $row['stamp_count'] = $stamps;
                    $row['last_stamp_time'] = $lastVisit->getTimestamp();
                    $row['stamp_yukoukigen'] = $lastVisit->startOfDay()->addDays($masters['stampDays'])->getTimestamp() - 1;
                }
            }
            $c['visits'] = count($dates);
            $c['total'] = $sum;
            $this->push('tb_customer', $row);
        }
        unset($c);

        $cd = $this->reserveCds('tb_karute', count($kartes));
        foreach ($kartes as $karte) {
            $this->push('tb_karute', ['cd' => $cd++] + $karte);
        }
        $cd = $this->reserveCds('tb_photo_album', count($albums));
        $photos = [];
        foreach ($albums as $i => $album) {
            if ($i < 5) {
                $photos[$cd] = [mt_rand(90, 230), mt_rand(90, 230), mt_rand(90, 230)];
            }
            $this->push('tb_photo_album', ['cd' => $cd++] + $album);
        }

        return $photos;
    }

    /** Instantes de visita (0–12, días distintos, desde el alta y como mucho 3 años atrás, hasta ayer) y los de los casos de fecha */
    private function visitTimes(array $c): array
    {
        if (in_array($c['case'], ['provisional', 'provisional0', 'empty'], true)) {
            return [];
        }
        $from = max($c['registered']->startOfDay()->addDay()->getTimestamp(), $this->now->subYears(3)->startOfDay()->getTimestamp());
        $days = intdiv($this->now->startOfDay()->getTimestamp() - $from, 86400);
        $count = min(mt_rand(0, 100) < 15 ? 0 : mt_rand(1, 12), max($days, 0));
        $times = [];
        while (count($times) < $count) {
            $day = CarbonImmutable::createFromTimestamp($from, 'Asia/Tokyo')->addDays(mt_rand(0, $days - 1));
            $times[$day->format('Y/m/d')] = $day->setTime(mt_rand(10, 19), $this->pick([0, 15, 30, 45]), mt_rand(0, 59));
        }
        if ($c['case'] === 'monthEnds' || $c['case'] === 'leap') {
            foreach (['2024-02-29 17:30', '2024-12-31 18:00', '2025-01-01 11:00', '2025-04-30 10:00', '2025-12-31 19:45', '2026-01-01 10:15'] as $text) {
                $time = CarbonImmutable::parse($text, 'Asia/Tokyo');
                if ($time > $c['registered'] && $time < $this->now->startOfDay()) {
                    $times[$time->format('Y/m/d')] = $time;
                }
            }
        }
        ksort($times);

        return array_values($times);
    }

    /** 周期 medio (días) de las últimas 11 visitas, como SociosDemoSeeder */
    private function averageCycle(array $dates): ?int
    {
        $recent = array_slice($dates, -11);
        if (count($recent) < 2) {
            return null;
        }

        return (int) round(($recent[count($recent) - 1]->getTimestamp() - $recent[0]->getTimestamp()) / 86400 / (count($recent) - 1));
    }

    /** Venta de una visita con el formato de SaleService::store; a veces 割引 que la deja en 0. Devuelve el total */
    private function addSale(int $customerCd, object $staff, int $shop, string $businessDay, int $epoch, int $group, array $menus): int
    {
        $picked = [$this->pick($menus)];
        if ($this->chance(35)) {
            $picked[] = $this->pick($menus);
        }
        $subtotal = array_sum(array_map(fn ($m) => $m[2], $picked));
        $other = $this->chance(5) ? $subtotal : ($this->chance(10) ? min(500, $subtotal) : 0);
        $total = $subtotal - $other;
        $rate = (float) ($staff->kingaku_buai ?? 0);

        $common = ['tb_customer_cd' => $customerCd, 'tb_search_cate_cd' => CustomerSub::SALE_CATEGORY, 'disp_flg' => '1',
            'category_inner_group' => (string) $group, 'touroku_date' => (string) $epoch, 'update_date' => $businessDay, 'int_data' => $shop];
        $row = function (int $form, string $title, array $values) use ($common, $epoch, $shop) {
            $this->push('tb_customer_sub', ['cd' => $this->legacyCd($epoch, $shop, 'tb_customer_sub'), 'tb_search_form_cd' => $form,
                'form_title' => $title] + $values + $common);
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

    /** メニュー管理 de cada tienda; si una no tiene, se crean los de MENUS (uno de 0 円) para que 売上データ作成 los ofrezca */
    private function menusByShop(array $shops): array
    {
        $result = [];
        foreach ($shops as $shop) {
            $query = fn () => DB::table('tb_karute_menu')->where('tb_shop_cd', $shop)->where('disp_flg', '1')->orderBy('cd');
            if (! $query()->exists()) {
                foreach ([...self::MENUS, [null, 'サービス', 0, '1']] as $i => [, $name, $price, $type]) {
                    ServiceMenu::create(['tb_shop_cd' => $shop, 'name' => $name, 'kingaku' => $price, 'type' => $type, 'rank' => $i + 1,
                        'disp_flg' => '1', 'hyouji_flg' => '1']);
                }
            }
            $result[$shop] = $query()->get(['cd', 'name', 'kingaku', 'type'])
                ->map(fn ($m) => [(int) $m->cd, (string) $m->name, (int) $m->kingaku, (string) $m->type])->all();
        }

        return $result;
    }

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

    /** 追加情報 de las categorías propias (una fila por campo, como CustomerRegistrationService), a la mitad de los socios */
    private function seedCustomFields(array $c, array $fields): void
    {
        if (! $fields || $this->chance(50)) {
            return;
        }
        $epoch = $this->now->getTimestamp();
        foreach ($fields as $field) {
            if ($this->chance(20)) {
                continue; // campo vacío
            }
            $options = array_values(array_filter(explode('<>', (string) $field->data), fn ($o) => $o !== ''));
            $text = match (true) {
                in_array($field->form_type, ['セレクト', 'ラジオボタン'], true) && $options => $this->pick($options),
                $field->form_type === 'テキストエリア' => $this->chance(10) ? $this->long("長いメモ 😊\n", 1000) : $this->faker->realText(50),
                default => $this->chance(10) ? $this->long('ﾊﾝｶｸｶﾅ半角', 255) : $this->faker->realText(20),
            };
            $this->push('tb_customer_sub', [
                'cd' => $this->legacyCd($epoch, $c['shop'], 'tb_customer_sub'), 'tb_customer_cd' => $c['cd'],
                'tb_search_cate_cd' => (int) $field->tb_search_cate_cd, 'tb_search_form_cd' => (int) $field->cd, 'text_data' => $text,
                'form_type' => '1', 'form_title' => $field->category . '<>' . $field->name, 'disp_flg' => '1',
                'touroku_date' => (string) $epoch, 'update_date' => (string) $epoch, 'synchronize_flg' => '', 'local_sync_flg' => '',
            ]);
        }
    }

    /** 経費: 2–4 por mes y tienda en los últimos 6 meses, con importes 0 y fin de mes (cd de hatuban, como ExpenseService) */
    private function seedExpenses(array $shops): void
    {
        $rows = [];
        foreach ($shops as $shop) {
            for ($month = 5; $month >= 0; $month--) {
                $start = $this->now->startOfMonth()->subMonthsNoOverflow($month);
                $lastDay = $month === 0 ? $this->now->day : $start->daysInMonth;
                for ($k = mt_rand(2, 4); $k > 0; $k--) {
                    $day = $start->setDay($this->chance(20) ? $lastDay : mt_rand(1, $lastDay));
                    $rows[] = ['tb_search_cate_cd' => CustomerSub::EXPENSE_CATEGORY, 'tb_search_form_cd' => ExpenseService::FORM,
                        'float_data' => $this->chance(5) ? 0.0 : (float) (mt_rand(1, 500) * 100), 'text_data' => $this->pick(self::EXPENSES),
                        'touroku_date' => (string) $day->setTime(20, 0)->getTimestamp(), 'update_date' => $day->format('Y/m/d'),
                        'int_data' => $shop, 'disp_flg' => $this->chance(5) ? '9' : '1'];
                }
            }
        }
        $cd = $this->reserveCds('tb_customer_sub', count($rows));
        foreach ($rows as $row) {
            $this->push('tb_customer_sub', ['cd' => $cd++] + $row);
        }
    }

    /** 商品管理: 8 productos con variedad (visibles u ocultos, borrados, con y sin canje, tiendas sueltas, nombre largo) */
    private function seedProducts(array $shops): void
    {
        for ($i = 1; $i <= 8; $i++) {
            $points = $this->chance(50) ? mt_rand(1, 50) * 10 : 0;
            $name = $i === 1 ? $this->long('サロン専売シャンプー', 100) : $this->pick(['シャンプー', 'トリートメント', 'ヘアオイル', 'ワックス']) . " {$this->run}-{$i}";
            $item = new SalesItem;
            $item->forceFill([
                'disp_flg' => $this->chance(10) ? 9 : 1, 'hyouji_flg' => $this->chance(80) ? 1 : 0, 'name' => $name,
                'display_name' => $name, 'display_title' => $this->chance(20) ? '' : $name . ' ✨',
                'discription' => '<p>' . $this->faker->realText(40) . '</p>', 'discription_detail' => '<p>' . number_format(mt_rand(10, 100) * 100) . '円</p>',
                'is_exchangeable_of_point' => $points > 0 ? 1 : 0, 'number_of_points_exchanged' => $points ?: null,
            ]);
            $item->setAvailableShopCds($this->chance(40) ? $shops : [$this->pick($shops)]);
            $item->save();
            $this->inserted['sales_items'] = ($this->inserted['sales_items'] ?? 0) + 1;
        }
    }

    // ---------------------------------------------------------------- reservas (tb_yoyaku)

    private function seedReservations(array $shops, array $staff, array $customers): void
    {
        $members = array_values(array_filter($customers, fn ($c) => $c['row']['disp_flg'] === '1'));
        $perShop = (int) ceil(self::$reservations / count($shops));
        $free = app(ReservationFlowService::class)->encodeFreeFields([]);

        foreach ($shops as $shop) {
            $this->ensureFacilities($shop);
            $menus = $this->reservationMenus($shop);
            // Solo el personal de la tienda: si no tiene (tiendas aleatorias de S1), staffByShop pone al master de otra tienda,
            // que no puede tener franjas ni 施術 de los menús de esta (r/ no lo ofrecería; semilla 100303551)
            $own = array_values(array_filter($staff[$shop]['active'], fn ($s) => (int) $s->shop_cd === $shop));
            $slots = $own ? $this->slots($shop, $own) : [];
            if (! $slots || ! $menus['base']) {
                continue;
            }
            $this->ensureConfigAndWorks($shop, $slots, array_merge($menus['base'], $menus['option']));
            $occupied = [];
            $doubleBooked = false;
            for ($made = 0, $try = 0; $made < $perShop && $try < $perShop * 6; $try++) {
                $slot = $this->pick($slots);
                $base = $this->pick($menus['base']);
                $options = $menus['option'] && $this->chance(30) ? [$this->pick($menus['option'])] : [];
                $duration = max(30, (int) $base->shoyou_time + array_sum(array_map(fn ($o) => (int) $o->shoyou_time, $options))) * 60;
                $double = ! $doubleBooked && $made > 3;
                $start = $double && ! empty($occupied[$slot['cd']]) ? $occupied[$slot['cd']][0][0] : $this->freeStart($slot, $duration, $occupied);
                if ($start === null) {
                    continue;
                }
                $doubleBooked = $doubleBooked || $double;
                $entry = $this->pick([Reservation::ENTRY_ADMIN, Reservation::ENTRY_ADMIN, Reservation::ENTRY_PUBLIC_WEB,
                    Reservation::ENTRY_PUBLIC_WEB_FREE, Reservation::ENTRY_QUICK]);
                $isWeb = in_array($entry, [Reservation::ENTRY_PUBLIC_WEB, Reservation::ENTRY_PUBLIC_WEB_FREE], true);
                $member = $members && $this->chance(65) ? $this->pick($members) : null;
                $cancelled = $this->chance(12);
                $bookedAt = min($slot['day']->getTimestamp() + $start - mt_rand(3600, 30 * 86400), $this->now->getTimestamp() - mt_rand(60, 86400));

                $row = [
                    'tb_yoyaku_uketsuke_day_cd' => $slot['cd'], 'start_time' => $start, 'end_time' => $start + $duration,
                    'people' => $this->chance(8) ? 2 : 1, 'base_tb_yoyaku_koumoku_master_cd' => (string) $base->cd,
                    'option_tb_yoyaku_koumoku_master_cd' => implode(',', array_map(fn ($o) => $o->cd, $options)), 'free_koumoku' => $free,
                    'entry_type' => $entry, 'comment' => $isWeb ? '' : ($this->chance(30) ? $this->pick(['指名なし', "カラー相談あり\n駐車場利用 🚗", $this->long('要望メモ。', 300)]) : ''),
                    'mark' => $isWeb ? '' : ($this->chance(20) ? $this->pick(['◎', '★', '初']) : ''), 'hyouji_flg' => '1',
                    'disp_flg' => $cancelled ? Reservation::DELETED_FLAG : '1',
                    'touroku_date' => (string) $bookedAt, 'update_date' => (string) $bookedAt,
                    'tb_customer_cd' => null, 'name' => null, 'name_kana' => null, 'tel' => null, 'mail' => null,
                ];
                if ($member) {
                    $row['tb_customer_cd'] = $member['cd'];
                    $row['tel'] = $isWeb ? (string) $member['tel'] : null;
                } else {
                    $this->nonMember++;
                    $long = $this->chance(5);
                    [$last, $lastKana] = $this->pick(self::LAST_NAMES);
                    [$first, $firstKana] = $this->pick(self::FIRST_NAMES);
                    $row['name'] = $long ? mb_substr($this->long('寿限無寿限無五劫の擦り切れ'), 0, 50) : "{$last} {$first}";
                    $kana = $long ? mb_substr($this->long('ジュゲムジュゲムゴコウ'), 0, 50) : "{$lastKana} {$firstKana}";
                    $row['name_kana'] = $this->chance(30) ? mb_convert_kana($kana, 'ks') : $kana;
                    $row['tel'] = sprintf('080-%04d-%04d', mt_rand(1000, 9999), mt_rand(0, 9999));
                    $row['mail'] = "rnd-yoyaku{$this->nonMember}.{$this->run}@example.com";
                }
                $row['cd'] = $this->reserveCds('tb_yoyaku', 1);
                $this->push('tb_yoyaku', $row);
                if (! $cancelled) {
                    $occupied[$slot['cd']][] = [$start, $start + $duration];
                }
                $made++;
            }
        }
    }

    /**
     * 各店舗設定 (10:00–20:00) si la tienda no tiene y, a los empleados de las franjas sin ningún 施術, los menús de
     * la tienda (como ReservasDemoSeeder): sin ellos r/ y reserve/ no ofrecen al empleado.
     */
    private function ensureConfigAndWorks(int $shop, array $slots, array $menus): void
    {
        if (! ReservationConfig::query()->where('tb_shop_cd', $shop)->exists()) {
            ReservationConfig::create(['tb_shop_cd' => $shop, 'start_time' => '10:00', 'end_time' => '20:00', 'shimekiri' => '0',
                'shimekiri_time' => '1', 'automail' => '', 'automail_time' => ':', 'uketuke_type' => '', 'timeline_sort_type' => '1',
                // 店舗キャパ: vacío = 0 y r/ no ofrece ningún hueco (Timetable.php del legacy)
                'setsubi_capacity' => mt_rand(1, 5)]);
        }
        $staffCds = array_unique(array_map(fn ($s) => (int) DB::table('tb_yoyaku_uketsuke_day')->where('cd', $s['cd'])->value('tb_staff_cd'), $slots));
        foreach ($staffCds as $staffCd) {
            if (DB::table('tb_staff_works')->where('tb_staff_cd', $staffCd)->where('disp_flg', '1')->exists()) {
                continue;
            }
            foreach ($menus as $menu) {
                StaffWork::create(['tb_staff_cd' => $staffCd, 'tb_yoyaku_koumoku_master_cd' => $menu->cd, 'shoyou_time' => $menu->shoyou_time,
                    'hyouji_flg' => '1', 'disp_flg' => '1', 'mypage_flg' => '']);
            }
        }
    }

    private function ensureFacilities(int $shop): void
    {
        if (Facility::query()->where('tb_shop_cd', $shop)->whereRaw("coalesce(disp_flg, '') <> '9'")->exists()) {
            return;
        }
        foreach ([['シャンプー台', mt_rand(1, 3)], ['個室', 1]] as [$name, $quantity]) {
            Facility::create(['tb_shop_cd' => $shop, 'name' => $name, 'quantity' => $quantity, 'disp_flg' => '1']);
        }
    }

    /** Menús reservables de la tienda o de 全店舗; si no hay ninguno base, crea dos (uno con 設備) */
    private function reservationMenus(int $shop): array
    {
        $query = fn () => ReservationMenu::query()->whereIn('tb_shop_cd', [$shop, ReservationMenu::ALL_SHOPS])->where('disp_flg', '1');
        if (! $query()->where('type_flg', ReservationMenu::TYPE_BASE)->exists()) {
            $facility = Facility::query()->where('tb_shop_cd', $shop)->whereRaw("coalesce(disp_flg, '') <> '9'")->value('cd');
            foreach ([['カット', 60, null], ['個室ヘッドスパ', 90, $facility]] as $i => [$name, $minutes, $setsubi]) {
                ReservationMenu::create(['tb_shop_cd' => $shop, 'name' => $name, 'type_flg' => ReservationMenu::TYPE_BASE,
                    'shoyou_time' => $minutes, 'tb_setsubi_cd' => $setsubi, 'disp_flg' => '1', 'hyouji_flg' => '1', 'rank' => $i + 1]);
            }
        }
        $menus = $query()->orderBy('cd')->get(['cd', 'type_flg', 'shoyou_time']);

        return [
            'base' => $menus->where('type_flg', ReservationMenu::TYPE_BASE)->values()->all(),
            'option' => $menus->where('type_flg', ReservationMenu::TYPE_OPTION)->values()->all(),
        ];
    }

    /**
     * Franjas de los empleados que reciben reservas (2 como mucho; si ninguno, se les da reserve_flg 1) en ~25 días al azar
     * de -90 a +60, hoy, 31/12 y 01/01. Las que ya existen se usan tal cual (con sus reservas ocupando sitio).
     */
    private function slots(int $shop, array $active): array
    {
        $reservable = array_values(array_filter($active, fn ($s) => DB::table('tb_staff')->where('cd', $s->cd)->value('reserve_flg') === '1'));
        if (! $reservable) {
            $reservable = array_slice($active, 0, 2);
            DB::table('tb_staff')->whereIn('cd', array_map(fn ($s) => $s->cd, $reservable))->update(['reserve_flg' => '1']);
        }
        $days = [$this->now->startOfDay()];
        for ($i = 0; $i < 25; $i++) {
            $days[] = $this->now->startOfDay()->addDays(mt_rand(-90, 60));
        }
        foreach ([CarbonImmutable::create($this->now->year, 12, 31, 0, 0, 0, 'Asia/Tokyo'), CarbonImmutable::create($this->now->year + 1, 1, 1, 0, 0, 0, 'Asia/Tokyo')] as $day) {
            if ($day->diffInDays($this->now, true) <= 60) {
                $days[] = $day;
            }
        }

        $slots = [];
        foreach (array_slice($reservable, 0, 2) as $staff) {
            foreach ($days as $day) {
                $date = $day->format('Y/m/d');
                $key = $staff->cd . '|' . $date;
                if (isset($slots[$key])) {
                    continue;
                }
                $existing = ReservationSlot::query()->where('tb_staff_cd', $staff->cd)->where('moushikomi_date', $date)->first();
                if (! $existing) {
                    $open = $this->pick([9, 10, 10, 11]) * 3600;
                    $close = $this->pick([18, 19, 20, 21]) * 3600;
                    $break = $this->chance(50);
                    $existing = ReservationSlot::create([
                        'tb_staff_cd' => $staff->cd, 'moushikomi_date' => $date, 'start_time' => $open, 'end_time' => $close, 'people' => mt_rand(1, 2),
                        'start_break_time' => $break ? '13:00' : '', 'end_break_time' => $break ? '14:00' : '',
                        'status_flg' => $this->pick([ReservationSlot::STATUS_OPEN, ReservationSlot::STATUS_OPEN, ReservationSlot::STATUS_PHONE_ONLY,
                            ReservationSlot::STATUS_CLOSED, ReservationSlot::STATUS_CLOSING_SOON]),
                        'hyouji_flg' => '1', 'disp_flg' => '1',
                    ]);
                    $this->inserted['tb_yoyaku_uketsuke_day'] = ($this->inserted['tb_yoyaku_uketsuke_day'] ?? 0) + 1;
                }
                $slots[$key] = ['cd' => (int) $existing->cd, 'day' => $day, 'open' => (int) $existing->start_time, 'close' => (int) $existing->end_time,
                    'break' => [(string) $existing->start_break_time, (string) $existing->end_break_time]];
            }
        }

        return array_values($slots);
    }

    /** Inicio libre en rejilla de 30 min (sin descanso ni reservas vigentes, incluidas las que ya había) */
    private function freeStart(array $slot, int $duration, array &$occupied): ?int
    {
        $occupied[$slot['cd']] ??= DB::table('tb_yoyaku')->where('tb_yoyaku_uketsuke_day_cd', $slot['cd'])->where('disp_flg', '1')
            ->get(['start_time', 'end_time'])->map(fn ($r) => [(int) $r->start_time, (int) $r->end_time])->all();
        $busy = $occupied[$slot['cd']];
        if ($slot['break'][0] !== '' && preg_match('/^(\d+):(\d+)$/', $slot['break'][0], $a) && preg_match('/^(\d+):(\d+)$/', $slot['break'][1], $b)) {
            $busy[] = [$a[1] * 3600 + $a[2] * 60, $b[1] * 3600 + $b[2] * 60];
        }
        $starts = [];
        for ($t = $slot['open']; $t + $duration <= $slot['close']; $t += 1800) {
            if (! array_filter($busy, fn ($r) => $t < $r[1] && $t + $duration > $r[0])) {
                $starts[] = $t;
            }
        }

        return $starts ? $this->pick($starts) : null;
    }

    // ---------------------------------------------------------------- reservas simples (tb_reserve)

    private function seedSimpleReservations(array $shops, array $staff, array $customers): void
    {
        $members = array_values($customers);
        $rows = [];
        foreach ($shops as $shop) {
            $categories = DB::table('tb_reserve_name')->where('tb_shop_cd', $shop)->whereRaw("coalesce(disp_flg, '') <> '9'")->pluck('cd')->all();
            if (! $categories) {
                $cd = $this->reserveCds('tb_reserve_name', 2);
                foreach (['カット予約', '体験コース'] as $i => $name) {
                    DB::table('tb_reserve_name')->insert(['cd' => $cd + $i, 'reserve_cate_name' => $name, 'tb_shop_cd' => $shop, 'disp_flg' => '1']);
                    $categories[] = $cd + $i;
                }
            }
            for ($k = mt_rand(10, 20); $k > 0; $k--) {
                $when = $this->now->startOfDay()->addDays(mt_rand(-30, 30))->setTime(mt_rand(10, 19), $this->pick([0, 30]));
                $member = $this->chance(60) ? $this->pick($members) : null;
                $flag = $this->pick([SimpleReservation::FLG_PENDING, SimpleReservation::FLG_CONFIRMED, SimpleReservation::FLG_CONFIRMED, SimpleReservation::FLG_CANCELED]);
                $rows[] = [
                    'reserve_time' => (string) $when->getTimestamp(), 'reserve_cate' => (string) $this->pick($categories),
                    'reserve_people' => (string) mt_rand(1, 4), 'reserve_nomination' => $this->chance(50) ? (string) $this->pick($staff[$shop]['active'])->cd : '',
                    'user_cd' => $member ? (string) $member['cd'] : '', 'user_name' => $member ? $member['name'] : ($this->chance(10) ? 'ﾔﾏﾀﾞ ﾀﾛｳ' : $this->faker->name()),
                    'user_mail' => $member ? $member['email'] : "rnd-reserve{$k}.{$this->run}@example.com",
                    'user_tel' => $member ? (string) $member['tel'] : sprintf('090-%04d-%04d', mt_rand(1000, 9999), mt_rand(0, 9999)),
                    'shop_cd' => (string) $shop, 'update' => (string) $this->now->getTimestamp(), 'reserve_flg' => $flag,
                    'raiten_flg' => $flag === SimpleReservation::FLG_CONFIRMED && $when < $this->now && $this->chance(60) ? '1' : null,
                ];
            }
        }
        $cd = $this->reserveCds('tb_reserve', count($rows));
        foreach ($rows as $row) {
            $this->push('tb_reserve', ['cd' => $cd++] + $row);
        }
    }

    // ---------------------------------------------------------------- imágenes del álbum

    /** Imagen pequeña de los primeros álbumes (GD): temporal que CustomerPhotoImageStore pasa al álbum con sus tamaños */
    private function storePhotoImages(array $photos): void
    {
        if (! function_exists('imagecreatetruecolor')) {
            return;
        }
        $store = app(CustomerPhotoImageStore::class);
        foreach ($photos as $cd => [$r, $g, $b]) {
            $image = imagecreatetruecolor(320, 240);
            imagefill($image, 0, 0, imagecolorallocate($image, $r, $g, $b));
            imagefilledellipse($image, 160, 110, 120, 140, imagecolorallocate($image, min($r + 40, 255), min($g + 40, 255), min($b + 40, 255)));
            ob_start();
            imagejpeg($image, null, 70);
            $temp = "rnd_album_{$cd}.jpg";
            Storage::disk('public')->put(CustomerPhotoImageStore::TEMP_DIR . '/' . $temp, (string) ob_get_clean());
            $store->moveToAlbum($temp, (int) $cd, 0);
        }
    }
}

