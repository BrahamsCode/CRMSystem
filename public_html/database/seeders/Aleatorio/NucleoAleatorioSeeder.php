<?php

namespace Database\Seeders\Aleatorio;

use App\Models\Operaciones\StaffGroup;
use App\Models\Shop;
use App\Models\Staff;
use App\Services\Base\FeatureSettingsService;
use App\Services\Nucleo\Hatuban;
use Database\Seeders\AleatorioSeeder;
use Database\Seeders\Demo\NucleoDemoSeeder;
use Illuminate\Database\Seeder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Datos aleatorios del núcleo (fase de pruebas aleatorias, Tarea A). Cada ejecución AÑADE:
 * - エリア: una rama nueva (raíz, 3 hijas y a veces una nieta). Alguna está borrada (disp_flg 9), y hay nombres
 *   largos, kanji poco comunes y emoji en el comentario.
 * - Tiendas: una completa (algún campo al máximo de 255), una con solo lo que pide el alta y, a veces, una de baja.
 *   Cuelgan de las áreas nuevas o de ninguna.
 * - Grupos de staff con su matriz de tb_kengen: permisos al azar, 閲覧のみ, 削除以外 y uno DESACTIVADO (disp_flg 9,
 *   como el borrado de スタッフグループ, con staff activo dentro: cKengen le da todos los permisos, ver para-japon §2).
 * - Staff: STAFF por ejecución en las tiendas activas (también la master) y en todos los grupos. Hay 退職 (disp_flg 9),
 *   kana de ancho completo y medio, kanji poco comunes, 29 de febrero y fin de año, y opcionales vacíos.
 *   login_id `r<n>` (n de hatuban tb_staff), clave NucleoDemoSeeder::DEMO_PASSWORD.
 * Y RECOLOCA (son ajustes globales, no filas):
 * - ショートカット: si tb_bookmark está vacía, la siembra con el 初期化 del legacy. Después marca al azar qué atajos
 *   salen en la cabecera (bookmark_flg) y su orden (user_rank).
 * - 機能設定: valores al azar por FeatureSettingsService::apply, lo mismo que guarda la pantalla. No toca SMTP,
 *   el filtro de envío, パスコード de モバイルショップ, ID来店 ni 送信ログ: cambian envíos o integraciones de otras
 *   sesiones.
 * お問い合わせ no tiene tabla (solo envía un correo): no hay nada que sembrar. Se prueba en el recorrido.
 *
 * Nunca borra ni modifica filas ajenas (salvo los dos ajustes globales de arriba). Nada hacia fuera: correos
 *
 * @example.com y teléfonos 0900000xxxx (sin guiones, como replace_tel).
 */
class NucleoAleatorioSeeder extends Seeder
{
    public const STAFF = 12;

    /** Prefijos de los grupos que crea (con el cd detrás) */
    public const GROUP_RANDOM = 'ランダム権限';

    public const GROUP_VIEW_ONLY = '閲覧のみ';

    public const GROUP_NO_DELETE = '削除以外';

    public const GROUP_DISABLED = '無効グループ';

    private const RARE_KANJI = ['髙橋', '﨑山', '𠮷田', '齋藤', '邉見', '櫻井', '鷗外', '濵田', '辻󠄀本'];

    private const EMOJI = ['😀', '🍣', '🌸', '🗾', '👍🏻', '👨‍👩‍👧'];

    private const EMPLOYMENT = ['正社員', '契約社員', 'アルバイト', 'パート', ''];

    public function __construct(private readonly Hatuban $hatuban) {}

    public function run(): void
    {
        AleatorioSeeder::ensureSeed();

        DB::transaction(function () {
            $areas = $this->areas();
            $this->shops($areas);
            $groups = $this->staffGroups();
            $this->staff($groups);
            $this->bookmarks();
        });
        // Fuera de la transacción: cada bloque abre la suya, como la pantalla
        $this->features();
    }

    // ---------------------------------------------------------------- エリア

    /** @return list<int> cd de las áreas nuevas activas */
    private function areas(): array
    {
        $root = $this->area(null, fake()->prefecture().'エリア');
        $active = [$root];
        // Tres hijas: una normal, una con kanji poco común y una de nombre largo, borrada (disp_flg 9)
        for ($i = 0; $i < 3; $i++) {
            $name = match ($i) {
                0 => fake()->city(),
                1 => self::pick(self::RARE_KANJI).'ブロック',
                default => mb_substr(str_repeat(fake()->city().fake()->ward(), 100), 0, 100), // nombre largo
            };
            $cd = $this->area($root, $name, $i === 2 ? '9' : '1');
            if ($i < 2) {
                $active[] = $cd;
            }
        }
        if (mt_rand(0, 1)) {
            $active[] = $this->area($active[1], fake()->streetName());
        }

        return $active;
    }

    /** Como area_register.php (alta): hatuban, row_lis = máx. del padre + 1 */
    private function area(?int $pid, string $name, string $dispFlg = '1'): int
    {
        $now = (string) time();
        $maxRow = DB::table('tb_area')->when($pid, fn ($q) => $q->where('pid', $pid))->max('row_lis');
        $cd = $this->hatuban->next('tb_area');
        DB::table('tb_area')->insert([
            'cd' => $cd,
            'pid' => $pid,
            'name' => $name,
            'comment' => mt_rand(0, 2) ? fake()->realText(40).self::pick(self::EMOJI) : '',
            'flg' => '1',
            'disp_flg' => $dispFlg,
            'row_lis' => $maxRow !== null ? $maxRow + 1 : 1,
            'touroku_date' => $now,
            'update_date' => $now,
        ]);

        return $cd;
    }

    // ---------------------------------------------------------------- Tiendas

    private function shops(array $areas): void
    {
        $categories = DB::table('tb_shop_category')->where('flg', 1)->pluck('cd')->all();

        // Completa, con add_build y tantou al máximo de la columna (255)
        $this->shop([
            'zip' => str_replace('-', '', fake()->postcode()),
            'pref' => fake()->prefecture(),
            'add' => fake()->city().fake()->ward(),
            'add_kana' => self::katakana(12),
            'add_number' => mt_rand(1, 9).'-'.mt_rand(1, 30).'-'.mt_rand(1, 20),
            'add_build' => mb_substr(str_repeat(fake()->lastName().'ビル', 255), 0, 255),
            'add_build_kana' => self::katakana(10),
            'tel' => sprintf('0900000%04d', mt_rand(3000, 3999)),
            'fax' => mt_rand(0, 1) ? sprintf('0600000%04d', mt_rand(0, 9999)) : '',
            'email' => 'shop'.mt_rand(1000, 9999).'@example.com',
            'shop_url' => 'https://example.com/shop/'.mt_rand(1, 999),
            'tantou' => mb_substr(str_repeat(fake()->name(), 255), 0, 255),
            'tantou_kana' => fake()->kanaName(),
            'shop_category_cd' => $categories ? self::pick($categories) : null,
            'area_cd' => self::pick($areas),
            'latitude' => fake()->latitude(33, 36),
            'longitude' => fake()->longitude(132, 140),
        ]);
        // Solo lo que pide el alta (nombre y kana), sin área ni grupo; kana de ancho medio
        $this->shop(['kaishamei_kana' => mb_convert_kana(self::katakana(6), 'k')]);

        // A veces una de baja (como shop_delete_register.php)
        if (mt_rand(0, 1)) {
            $this->shop(['area_cd' => self::pick($areas), 'disp_flg' => '9']);
        }
    }

    /** Alta como shop_new_register.php: cd con hatuban tb_shop; el cd va en el nombre para que no se repita */
    private function shop(array $data): Shop
    {
        $cd = $this->hatuban->next('tb_shop');
        $name = fake()->city().self::pick(['店', '本店', '駅前店', '営業所', 'ﾃﾝ']).$cd;

        return Shop::create($data + [
            'cd' => $cd,
            'master_cd' => 1,
            'kaishamei' => $name,
            'kaishamei_kana' => self::katakana(8),
            'zip' => '', 'pref' => '', 'add' => '', 'add_kana' => '', 'add_number' => '', 'add_build' => '',
            'add_build_kana' => '', 'tel' => '', 'fax' => '', 'email' => '', 'shop_url' => '', 'tantou' => '', 'tantou_kana' => '',
            'mycolle_tel' => $data['tel'] ?? '',
            'kyuyo_marume' => self::pick(['1', '5', '10', '15', '30']),
            'start_work_time' => sprintf('%02d<>%02d', mt_rand(6, 11), self::pick([0, 15, 30, 45])),
            'break_time' => (string) self::pick([0, 45, 60, 90]),
            'shop_category_cd' => null,
            'area_cd' => null,
            'is_closed' => 0,
            'is_new_store' => 0,
            'beacon_visiting_area' => 0,
            'beacon_accounting_area' => 0,
            'disp_flg' => '1',
        ]);
    }

    // ---------------------------------------------------------------- Grupos y permisos

    /** @return array<string, int> clave => cd de los grupos nuevos */
    private function staffGroups(): array
    {
        $contents = DB::table('tb_kengen_contents')->where('hyouji_flg', '1')->orderBy('cd')->pluck('cd')->map(fn ($cd) => (int) $cd)->all();
        $patterns = [
            'random' => [self::GROUP_RANDOM, '1', fn () => [mt_rand(0, 1), mt_rand(0, 1), mt_rand(0, 1), mt_rand(0, 1)]],
            'view' => [self::GROUP_VIEW_ONLY, '1', fn () => [1, 0, 0, 0]],
            'nodelete' => [self::GROUP_NO_DELETE, '1', fn () => [1, 1, 1, 0]],
            // Desactivado con una matriz parcial: con disp_flg 9 cKengen no la lee y da todo
            'disabled' => [self::GROUP_DISABLED, '9', fn () => [mt_rand(0, 1), 0, 0, 0]],
        ];

        $cds = [];
        foreach ($patterns as $key => [$prefix, $dispFlg, $flags]) {
            $cd = $this->hatuban->next('tb_staff_group');
            StaffGroup::create([
                'cd' => $cd,
                'name' => $prefix.$cd,
                'rank' => (int) StaffGroup::withDeleted()->max('rank') + 1,
                'disp_flg' => $dispFlg,
            ]);
            $now = (string) time();
            foreach ($contents as $contentsCd) {
                $f = $flags();
                DB::table('tb_kengen')->insert([
                    'cd' => $this->hatuban->next('tb_kengen'),
                    'tb_staff_group_cd' => $cd,
                    'tb_kengen_contents_cd' => $contentsCd,
                    'etsuran_flg' => (string) $f[0],
                    'shinki_flg' => (string) $f[1],
                    'shusei_flg' => (string) $f[2],
                    'sakujo_flg' => (string) $f[3],
                    'touroku_date' => $now,
                    'update_date' => $now,
                ]);
            }
            $cds[$key] = $cd;
        }

        return $cds;
    }

    // ---------------------------------------------------------------- Staff

    /** Como スタッフ新規登録: cd createHatsuban, スタッフID createID, contador hatuban tb_staff */
    private function staff(array $newGroups): void
    {
        $shops = DB::table('tb_shop')->where('disp_flg', '1')->orderBy('cd')->pluck('cd')->map(fn ($cd) => (int) $cd)->all();
        $allGroups = DB::table('tb_staff_group')->orderBy('cd')->pluck('cd')->map(fn ($cd) => (int) $cd)->all();
        // Los primeros van a los grupos nuevos (al menos uno en cada uno, también el desactivado); el resto al azar
        $fixed = array_values($newGroups);

        for ($i = 0; $i < self::STAFF; $i++) {
            $n = $this->hatuban->next('tb_staff');
            $sex = self::pick(['男性', '女性']);
            $last = mt_rand(0, 4) ? fake()->lastName() : self::pick(self::RARE_KANJI);
            $first = $sex === '男性' ? fake()->firstNameMale() : fake()->firstNameFemale();
            $kana = fake()->lastKanaName().' '.($sex === '男性' ? fake()->firstKanaNameMale() : fake()->firstKanaNameFemale());
            $now = (string) time();
            $shopCd = self::pick($shops);
            $optional = mt_rand(0, 3) > 0; // 1 de cada 4 sin opcionales

            DB::table('tb_staff')->insert([
                'cd' => (int) (time().'000'.sprintf('%06d', $n % 1_000_000)),
                'office_cd' => 1,
                'shop_cd' => $shopCd,
                'id' => $shopCd.'1'.sprintf('%05d', DB::table('tb_staff')->count() + 1),
                'login_id' => 'r'.$n,
                'login_pass' => NucleoDemoSeeder::DEMO_PASSWORD,
                'rank_pass' => '',
                'name' => $last.' '.$first.($i === 5 ? self::pick(self::EMOJI) : ''),
                'name_kana' => mt_rand(0, 2) ? $kana : mb_convert_kana($kana, 'k'),
                'sex' => $sex,
                'birthday' => $optional ? self::date(1955, 2006) : '',
                'entranceday' => $optional ? self::date(2000, 2027) : '',
                'employmentsystem' => self::pick(self::EMPLOYMENT),
                'email1' => $optional ? 'r'.$n.'@example.com' : '',
                'mtel1' => $optional ? sprintf('0900000%04d', 5000 + $n % 5000) : '', // sin guiones (replace_tel)
                'reserve_flg' => (string) mt_rand(0, 1),
                'tb_staff_group_cd' => $fixed[$i] ?? self::pick($allGroups),
                'pos_rank' => 10,
                'kingaku_buai' => self::pick([0, 5, 10, 12.5, 15, 100]),
                'synchronize_flg' => '',
                'touroku_date' => $now,
                'update_date' => $now,
                // 退職 nunca en los 4 primeros: el del grupo desactivado sigue activo
                'disp_flg' => $i >= count($fixed) && mt_rand(0, 5) === 0 ? '9' : Staff::ACTIVE_FLAG,
            ]);
        }
    }

    // ---------------------------------------------------------------- ショートカット y 機能設定

    /** Atajos de la cabecera: 初期化 si no hay ninguno; después bookmark_flg y user_rank al azar */
    private function bookmarks(): void
    {
        if (! DB::table('tb_bookmark')->exists()) {
            DB::unprepared((string) file_get_contents(database_path('sql/nucleo/bookmark_reset.sql')));
        }

        $rank = 1;
        foreach (DB::table('tb_bookmark')->orderBy('cd')->pluck('cd')->unique() as $cd) {
            $on = mt_rand(0, 2) === 0;
            DB::table('tb_bookmark')->where('cd', $cd)->update([
                'bookmark_flg' => $on ? '1' : '',
                'user_rank' => $on ? $rank++ : null,
            ]);
        }
    }

    /** Ajustes de 機能設定 por la misma vía que la pantalla */
    private function features(): void
    {
        $service = app(FeatureSettingsService::class);
        $footer = array_filter([0 => '1', 1 => '1', 2 => '1', 3 => '1'], fn () => mt_rand(0, 1) === 1);
        $privacy = match (mt_rand(0, 2)) {
            0 => '',
            1 => fake()->realText(200).self::pick(self::EMOJI),
            default => str_repeat(fake()->realText(200)."\n", 20), // largo, con saltos de línea
        };
        $sound = [mt_rand(0, 5), mt_rand(0, 5), 4];

        $acts = [
            'change_name_input_mode_flg' => ['name_input_mode_flg' => self::pick(['', '1'])],
            'change_reserve_button_position' => ['reserve_button_position' => self::pick(['', '1'])],
            'change_shop_category_flg' => ['shop_category_flg' => (string) mt_rand(0, 1)],
            'change_terminal_sound' => ['sound_select' => $sound],
            'change_mail_footer' => ['mail_footer' => $footer],
            'change_shuki_limit' => ['shuki_limit1' => (string) self::pick([0, 1, 20, 45]), 'shuki_limit2' => (string) self::pick([0, 60, 100, 365])],
            'change_terminal_logout_time' => ['terminal_logout_time' => (string) self::pick([1, 30, 60, 1440])],
            'privacy_policy_flg' => ['privacy_policy_text' => $privacy],
            'mail_send_status' => ['mail_send_status' => self::pick(['1', '2'])],
            'disabled_push_title_flg' => ['disabled_push_title_flg' => self::pick(['1', '2'])],
        ];
        foreach ($acts as $act => $input) {
            $service->apply($act, Request::create('/system/category0/config/features_config.php', 'POST', $input + ['act' => $act]));
        }
    }

    // ---------------------------------------------------------------- Utilidades

    /** Fecha Y/m/d con casos límite: 29 de febrero, fin de mes y fin/principio de año */
    private static function date(int $from, int $to): string
    {
        return match (mt_rand(0, 5)) {
            0 => self::pick(array_filter(range($from, $to), fn ($y) => $y % 4 === 0 && ($y % 100 !== 0 || $y % 400 === 0))).'/02/29',
            1 => mt_rand($from, $to).'/12/31',
            2 => mt_rand($from, $to).'/01/01',
            3 => sprintf('%d/%02d/%02d', mt_rand($from, $to), self::pick([4, 6, 9, 11]), 30),
            default => sprintf('%d/%02d/%02d', mt_rand($from, $to), mt_rand(1, 12), mt_rand(1, 28)),
        };
    }

    private static function katakana(int $length): string
    {
        $chars = mb_str_split('アイウエオカキクケコサシスセソタチツテトナニヌネノハヒフヘホマミムメモヤユヨラリルレロワンガギグゲゴザジズゼゾダデドバビブベボパピプペポ');

        return implode('', array_map(fn () => $chars[mt_rand(0, count($chars) - 1)], range(1, $length)));
    }

    /** Elemento al azar con mt_rand (repetible con la semilla) */
    private static function pick(array $items): mixed
    {
        $items = array_values($items);

        return $items[mt_rand(0, count($items) - 1)];
    }
}
