<?php

namespace Database\Seeders\Aleatorio;

use App\Models\ContentsMaster;
use App\Models\Customers\Customer;
use App\Models\Mypage\Recommendation;
use App\Models\Mypage\Recruit;
use App\Models\Mypage\RecruitCategory;
use App\Models\Senalizacion\SignageWebContact;
use App\Models\Senalizacion\SignageWebContent;
use App\Models\Senalizacion\SignageWebContentCategory;
use App\Models\Senalizacion\SignageWebCustomer;
use App\Models\Senalizacion\SignageWebCycle;
use App\Models\Senalizacion\SignageWebMovieContent;
use App\Models\Senalizacion\SignageWebMovieContentCategory;
use App\Models\Senalizacion\SignageWebPackage;
use App\Models\Senalizacion\SignageWebTerminal;
use App\Models\Shop;
use App\Models\Terminal;
use App\Models\Terminales\FelicaCard;
use App\Models\Terminales\PaperCard;
use App\Models\Terminales\SignageDisplay;
use App\Models\Terminales\SignageMaterial;
use App\Models\Terminales\SignageProgram;
use App\Services\Mypage\LotteryConfig;
use App\Services\Mypage\RecruitCategoryService;
use App\Services\Promotions\LotteryService;
use App\Services\Senalizacion\SignageContentService;
use App\Services\Terminales\FelicaCardService;
use App\Services\Terminales\PaperCardService;
use App\Services\Terminales\SignageFeedBuilder;
use App\Services\Terminales\SignageMaterialUploader;
use Database\Seeders\AleatorioSeeder;
use Faker\Generator;
use Illuminate\Database\Seeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * Datos aleatorios de S4 (Doc/planificacion/fase-pruebas-aleatorias.md, Tarea A): マイページ (オススメ, 求人 y
 * 職種, ガチャリン), 電子看板 (素材, プログラム, ディスプレイ), ペーパーサイネージ con accesos, ICカード, 端末 y
 * signage/ (BD `admin`).
 *
 * - Semilla: la de AleatorioSeeder (S1); `CRM_SEED=<n>` la repite y se imprime al empezar.
 * - Corre encima de DemoSeeder y se puede repetir: solo añade (numeración con hatuban vía los modelos), nunca
 *   borra ni cambia lo que ya hay. Las configuraciones únicas (ガチャリン) solo se crean si no existen.
 * - Variedad a propósito: bajas (disp_flg 9), todas las tiendas y 全店舗, opcionales vacíos, textos al máximo
 *   de la pantalla, kana de ancho completo y medio, kanji poco comunes, emoji, fechas de fin de mes, 29-02,
 *   cambio de año, pasadas y futuras.
 * - Nada externo: imágenes GD locales, sin red.
 */
class ContenidoAleatorioSeeder extends Seeder
{
    /** Textos difíciles para las columnas libres */
    private const RAROS = ['𠮷野家の髙橋さん', '﨑山と鷗外の𩸽定食', 'ﾊﾝｶｸ ｶﾅ ﾃｷｽﾄ', 'ゼンカクカタカナ', '🍣🎉😀 絵文字入り', '①②③ ㈱ ㍻ 〜 ～', '<b>タグ</b> & "引用" \'単\''];

    private Generator $faker;

    /** Tiendas activas (incluida la master); null = 全店舗 donde la pantalla lo admite */
    private Collection $shops;

    private int $seed;

    public function run(): void
    {
        // Semilla común del llamador (S1): la en curso, o CRM_SEED, o una al azar; se niega en producción
        $this->seed = AleatorioSeeder::ensureSeed();
        $this->command?->info("S4 aleatorio: semilla {$this->seed} (CRM_SEED={$this->seed} la repite)");
        $this->faker = \Faker\Factory::create('ja_JP');
        $this->faker->seed($this->seed);

        $this->shops = Shop::query()->where('disp_flg', '1')->orderBy('cd')->get();
        if ($this->shops->isEmpty()) {
            $this->command?->warn('S4 aleatorio: sin tiendas (corre antes DemoSeeder): saltado');

            return;
        }

        foreach ([
            'オススメ' => 'seedRecommendations',
            '求人' => 'seedRecruits',
            'ガチャリン' => 'seedLottery',
            '電子看板' => 'seedDigitalSignage',
            'ペーパーサイネージ' => 'seedPaperCards',
            'ICカード' => 'seedFelicaCards',
            '端末' => 'seedTerminals',
            'signage/' => 'seedSignageWeb',
        ] as $label => $method) {
            $this->command?->info("S4 aleatorio: {$label}");
            $this->{$method}();
        }
    }

    // ------------------------------------------------------------------ マイページ

    /** オススメ: 40 en todas las tiendas y 全店舗, con fechas límite, sin imagen, ocultas en la app y bajas */
    private function seedRecommendations(): void
    {
        for ($i = 0; $i < 40; $i++) {
            Recommendation::create([
                'tb_shop_cd' => $this->chance(25) ? null : $this->shop()->cd,
                'disp_date' => $this->date()->format('Y/m/d'),
                'title' => $this->text(100, 20, false),
                'naiyou' => $this->text(1000, 200),
                'link' => $this->chance(30) ? $this->url() : '',
                'pic_link' => '', 'link_type' => '',
                'hyouji_flg' => $this->chance(20) ? Recommendation::HIDDEN_APP : '',
                'img_flg' => '', 'img_type' => '',
                'disp_flg' => $this->chance(15) ? '9' : '1',
            ]);
        }
    }

    /** 求人: 15 職種 (uno de 全店舗 por tanda, algunos de baja) y 50 求人 con opcionales vacíos y textos al máximo */
    private function seedRecruits(): void
    {
        $categories = collect();
        for ($i = 0; $i < 15; $i++) {
            $categories->push(RecruitCategory::create([
                'shokushu' => $this->text(50, 10, false),
                'tb_shop_cd' => $i === 0 ? (int) RecruitCategoryService::ALL_SHOPS : (int) $this->shop()->cd,
                'disp_flg' => $this->chance(15) ? '9' : '1',
            ]));
        }

        for ($i = 0; $i < 50; $i++) {
            $full = ! $this->chance(20);
            $opt = fn (int $max, int $typical = 30) => $full ? $this->text($max, $typical) : '';
            Recruit::create([
                'tb_shop_cd' => (int) $this->shop()->cd,
                'boshu_shokushu' => $this->pick($categories->all())->cd,
                'boshu_headline' => $this->text(100, 30, false),
                'shigoto_naiyou' => $this->text(400, 80, false),
                'koyou_keitai' => $full ? $this->faker->randomElement(['アルバイト・パート', '正社員', '契約社員', '業務委託']) : '',
                'oubo_shikaku' => $opt(400),
                'kinmu_chi' => $full ? $this->faker->prefecture.$this->faker->city : '',
                'kinmu_jikan' => $full ? sprintf('%d:00〜%d:00', mt_rand(0, 12), mt_rand(13, 23)) : '',
                'kyuyo' => $full ? '時給'.number_format(mt_rand(0, 3000)).'円〜' : '',
                'kyuka' => $opt(100), 'taigu' => $opt(400),
                'kaisha_name' => $full ? $this->faker->company : '',
                'add' => $opt(400),
                'tel' => $full ? $this->faker->phoneNumber : '', 'fax' => $this->chance(30) ? $this->faker->phoneNumber : '',
                'jigyou_naiyou' => $opt(400), 'oubo_houhou' => $opt(400), 'mensetsuchi' => $opt(400),
                'tantou' => $full ? $this->faker->name : '',
                'pic_flg1' => '', 'pic_flg2' => '',
                'disp_flg' => $this->chance(15) ? '9' : '1',
            ]);
        }

        app(SignageFeedBuilder::class)->writeFloormap();
    }

    /** ガチャリン: configuración si no existe y tiradas de socios en fechas variadas (premios vigentes y caducados) */
    private function seedLottery(): void
    {
        if (! ContentsMaster::query()->where('category', LotteryConfig::CATEGORY)->exists()) {
            $config = app(LotteryConfig::class);
            $config->saveEnabled('1');
            $config->saveDailyMax(mt_rand(1, 5));
            $config->saveLimit('2', null);
            $config->saveRates([
                'ダイヤ'.$this->faker->randomElement(['', '💎']) => ['rate' => mt_rand(0, 5), 'num' => mt_rand(0, 2)],
                'ゴールド' => ['rate' => mt_rand(5, 15), 'num' => mt_rand(1, 10)],
                'シルバー' => ['rate' => mt_rand(10, 30), 'num' => mt_rand(5, 50)],
                'ﾌﾞﾛﾝｽﾞ' => ['rate' => mt_rand(20, 50), 'num' => 0],   // num 0: sin stock
            ]);
        }

        $members = $this->members(30);
        if ($members->isEmpty()) {
            $this->command?->warn('  sin socios: tiradas de ガチャリン saltadas');

            return;
        }
        $lottery = app(LotteryService::class)->useRandom(fn (int $min, int $max) => mt_rand($min, $max));
        foreach ($members as $member) {
            for ($n = mt_rand(0, 4); $n > 0; $n--) {
                try {
                    $lottery->draw((int) $member->cd, Carbon::instance($this->date())->setTime(mt_rand(0, 23), mt_rand(0, 59)));
                } catch (Throwable $e) {
                    $this->command?->warn('  tirada no hecha: '.$e->getMessage());
                }
            }
        }
    }

    // ------------------------------------------------------------------ 端末管理

    /** 電子看板: 30 素材, 15 プログラム (archivos o システム内蔵, cupones si los hay) y 15 ディスプレイ */
    private function seedDigitalSignage(): void
    {
        $displays = SignageDisplay::query()->where('disp_flg', '1')->pluck('cd');
        $uploader = app(SignageMaterialUploader::class);
        $materials = [];
        for ($i = 0; $i < 30; $i++) {
            $material = SignageMaterial::create([
                'tb_shop_cd' => $this->shop()->cd,
                'tb_display_cd' => $displays->isEmpty() || $this->chance(20) ? null : $this->pick($displays->all()),
                'title' => $this->text(100, 20, false),
                'comment' => $this->text(100, 20, false),
                'categorize_value_0' => $this->faker->randomElement(['メニュー', 'お知らせ', 'ｸｰﾎﾟﾝ', '求人🍣', 'あいうえおかきくけこ']),
                'play_frame_sec' => $this->faker->randomElement(['', '1', '5', '10', '999']),
                'filetype' => SignageMaterial::FILETYPE_IMAGE, 'rank' => mt_rand(0, 99),
                'disp_flg' => $this->chance(15) ? '9' : '1',
            ]);
            if (! $this->chance(15)) {
                $uploader->apply($material, [], [], ['photo0' => $this->upload(mt_rand(320, 1280), mt_rand(240, 720), 'R'.$material->cd)]);
            }
            $materials[] = $material->cd;
        }

        $coupons = Schema::hasTable('tb_mycoupon_master') ? DB::table('tb_mycoupon_master')->where('disp_flg', '1')->pluck('cd')->all() : [];
        $feed = app(SignageFeedBuilder::class);
        for ($i = 0; $i < 15; $i++) {
            $system = $this->chance(20);
            $program = new SignageProgram([
                'tb_shop_cd' => $this->shop()->cd,
                'name' => $this->text(100, 20, false),
                'comment' => $this->text(100, 20),
                'terminal_id' => '', 'terminal_type' => '', 'rank' => mt_rand(0, 99),
                'disp_conf' => $system ? SignageProgram::CONF_SYSTEM : SignageProgram::CONF_FILES,
                'act_flg' => $coupons && $this->chance(40) ? '1' : '',
                'feli_act_flg' => '', 'mypage_act_flg' => $coupons && $this->chance(30) ? '1' : '',
                'telop_comment' => $this->text(200, 40),
                'vertical_setting' => $this->faker->randomElement(['landscape', 'portrait']),
                'disp_flg' => $this->chance(15) ? '9' : '1',
            ]);
            $program->setMaterialCds($system ? [] : $this->faker->randomElements($materials, mt_rand(0, 8)));
            if ($coupons) {
                $program->setLegacyList('tb_mycoupon_master_cds', $this->faker->randomElements($coupons, min(3, count($coupons))));
                $program->setLegacyList('mypage_tb_mycoupon_master_cds', $this->faker->randomElements($coupons, 1));
            }
            $program->save();
            if (! $system && $program->disp_flg === '1') {
                $feed->writeProgram($program->cd);
            }

            SignageDisplay::create([
                'tb_shop_cd' => $program->tb_shop_cd,
                'name' => $this->text(100, 20, false),
                'comment' => $this->text(100, 20),
                'terminal_id' => '', 'terminal_type' => '', 'rank' => mt_rand(0, 99),
                'tb_c7_movie_program_cds' => $this->chance(15) ? '' : (string) $program->cd,
                'disp_flg' => $this->chance(15) ? '9' : '1',
            ]);
        }
    }

    /** ペーパーサイネージ: 20 tarjetas (停止 y bajas) y sus accesos /ptag/ de socios, no socios y visitantes */
    private function seedPaperCards(): void
    {
        $service = app(PaperCardService::class);
        $customers = Customer::query()->withoutGlobalScopes()->orderBy('cd')->limit(200)->pluck('cd')->all();
        $rows = [];
        for ($i = 0; $i < 20; $i++) {
            $id = sprintf('r%d-%02d-%s', $this->seed % 100000, $i, $this->faker->lexify('????'));
            if (PaperCard::query()->withDeleted()->where('id', $id)->exists()) {
                continue;
            }
            $service->handle(['type' => 'new', 'id' => $id, 'url' => $this->url(), 'title' => $this->text(100, 20)]);
            $card = PaperCard::query()->where('id', $id)->first();
            if ($card === null) {
                continue;
            }

            for ($n = mt_rand(0, 150); $n > 0; $n--) {
                $rows[] = [
                    'access' => $this->dateTime()->format('Y-m-d H:i:s'),
                    'tb_customer_cd' => $customers && $this->chance(60) ? $this->pick($customers) : null,
                    'data_id' => (string) $card->id,
                ];
            }
            match (true) {
                $this->chance(15) => $card->update(['hyouji_flg' => PaperCard::STOPPED]),
                $this->chance(10) => $card->delete(),
                default => null,
            };
        }
        foreach (array_chunk($rows, 500) as $chunk) {
            DB::table('url_transfer_data')->insert($chunk);
        }
    }

    /** ICカード: 30 tarjetas (bajas, perdidas, tipo oculto, puntos 0 y altos) y algunas asignadas a socios libres */
    private function seedFelicaCards(): void
    {
        $free = $this->members(60)->filter(fn (Customer $c) => (string) $c->felica_no === '')->take(8)->values();
        $service = app(FelicaCardService::class);
        for ($i = 0; $i < 30; $i++) {
            $card = FelicaCard::create([
                'tb_shop_cd' => $this->shop()->cd,
                'cid' => strtoupper(sprintf('R%05X%010X', $this->seed % 0xFFFFF, mt_rand(0, 0xFFFFFFF) * 16 + $i)),
                'typ' => '1',
                'typ_exp' => $this->chance(10) ? 'Mifare Ultralight' : $this->faker->randomElement(FelicaCard::VISIBLE_TYPES),
                'type' => 'FeliCa', 'flg' => $this->chance(10) ? FelicaCard::FLG_HIDDEN : '1',
                'point' => $this->faker->randomElement([0, 0, mt_rand(1, 500), 99999]),
                'lost' => $this->chance(10) ? 1 : 0,
                'comment' => $this->text(100, 20),
            ]);
            if ($member = $free->shift()) {
                try {
                    $service->assign($card, $member);
                } catch (Throwable $e) {
                    $this->command?->warn('  ICカード no asignada: '.$e->getMessage());
                }
            }
        }
    }

    /** 端末 (felica/terminal_list): 10, ピットタッチスリム (端末番号) y ビズ (MAC), alguno de baja */
    private function seedTerminals(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $slim = $this->chance(50);
            Terminal::create([
                'tb_shop_cd' => $this->shop()->cd, 'rank' => mt_rand(0, 99),
                'name' => $this->text(40, 10, false),
                'comment' => $this->text(100, 20),
                'type' => $slim ? 'ピットタッチスリム' : 'ピットタッチビズ',
                'terminal_no' => $slim ? sprintf('PTS%07d', mt_rand(0, 9_999_999)) : '',
                'mac_address' => $slim ? '' : implode(':', array_map(fn () => sprintf('%02X', mt_rand(0, 255)), range(1, 6))),
                'flg' => $this->chance(10) ? '9' : '1',
            ]);
        }
    }

    // ------------------------------------------------------------------ signage/ (BD `admin`, esquema provisional)

    private function seedSignageWeb(): void
    {
        try {
            $ready = Schema::connection('signage')->hasTable('packages');
        } catch (Throwable) {
            $ready = false;
        }
        if (! $ready) {
            $this->command?->warn('  sin el esquema de signage/ (bd-legacy.sh): saltado');

            return;
        }

        $contents = app(SignageContentService::class);
        $cds = [];
        foreach ([[1920, 1080], [1080, 1920], [800, 600]] as [$w, $h]) {
            $category = SignageWebContentCategory::create(['name' => $this->text(30, 8, false), 'width' => $w, 'height' => $h, 'flg' => $this->chance(10) ? 0 : 1]);
            for ($n = mt_rand(1, 4); $n > 0; $n--) {
                $cds[] = $contents->save('image', $category, ['name' => $this->text(50, 10, false)], $this->upload(intdiv($w, 4), intdiv($h, 4), 'WEB'))->cd;
            }
        }
        // Vídeos: filas sin archivo (no se generan vídeos); la pantalla tiene que soportar el archivo ausente
        $movieCategory = SignageWebMovieContentCategory::create(['name' => $this->text(30, 8, false), 'width' => 1920, 'height' => 1080, 'flg' => 1]);
        for ($n = mt_rand(1, 3); $n > 0; $n--) {
            SignageWebMovieContent::create(['contents_category_cd' => $movieCategory->cd, 'name' => $this->text(50, 10, false), 'movie_path' => '', 'flg' => 1]);
        }

        for ($p = 0; $p < 4; $p++) {
            $cycles = mt_rand(1, 5);
            $package = SignageWebPackage::create([
                'name' => $this->text(50, 10, false), 'flg' => $this->chance(15) ? 0 : 1, 'cycle' => $cycles,
                'display_direction' => '横', 'display_number' => 1, 'display_type' => 'h_1_1',
            ]);
            for ($c = 0; $c < $cycles; $c++) {
                $type = $this->faker->randomElement([SignageWebCycle::ALWAYS, SignageWebCycle::DAILY, SignageWebCycle::PERIOD]);
                $start = Carbon::instance($this->date());
                SignageWebCycle::create([
                    'packages_cd' => $package->cd, 'flg' => 1, 'status' => mt_rand(0, 1), 'flame_cd' => 1,
                    'schedule_repeat_type' => $type,
                    'schedule_start_time' => $type === SignageWebCycle::ALWAYS ? null : $start,
                    'schedule_end_time' => $type === SignageWebCycle::ALWAYS ? null : (clone $start)->addDays(mt_rand(0, 90))->endOfDay(),
                    'img_path_ary' => serialize([[0 => $cds ? (string) $this->faker->randomElement($cds) : 'blank', 1 => 'blank']]),
                    'action_ary' => serialize([['action' => (string) mt_rand(1, 3)]]),
                ]);
            }
            for ($t = mt_rand(0, 3); $t > 0; $t--) {
                SignageWebTerminal::create([
                    'name' => $this->text(30, 8, false), 'flg' => $this->chance(10) ? 0 : 1, 'packages_cd' => $package->cd,
                    'display_direction' => '横', 'display_number' => 1, 'display_type' => 'h_1_1',
                ]);
            }
        }

        SignageWebCustomer::create(['name' => $this->faker->company, 'flg' => 1]);
        for ($n = mt_rand(2, 6); $n > 0; $n--) {
            SignageWebContact::create(['subject' => '【お問い合わせ】'.$this->text(50, 10), 'name' => $this->text(30, 6), 'message' => $this->text(1000, 100)]);
        }
    }

    // ------------------------------------------------------------------ apoyo

    private function chance(int $percent): bool
    {
        return mt_rand(1, 100) <= $percent;
    }

    private function shop(): Shop
    {
        return $this->shops->get(mt_rand(0, $this->shops->count() - 1));
    }

    /**
     * Texto aleatorio: vacío (si es opcional), corto, al máximo exacto o con caracteres difíciles
     * (medio ancho, kanji raros, emoji, HTML).
     */
    private function text(int $max, int $typical, bool $optional = true): string
    {
        $roll = mt_rand(1, 100);
        $text = match (true) {
            $optional && $roll <= 15 => '',
            $roll <= 30 => $this->repeatTo($this->faker->randomElement(self::RAROS), min($max, $typical)),
            $roll <= 40 => $this->repeatTo($this->faker->realText(max(10, min(200, $max))), $max),
            default => $this->faker->realText(max(10, min(200, $typical))),
        };

        return mb_substr($text, 0, $max);
    }

    private function repeatTo(string $seed, int $length): string
    {
        return mb_substr(str_repeat($seed, intdiv($length, max(1, mb_strlen($seed))) + 1), 0, $length);
    }

    /** Fecha variada: pasada o futura, fin de mes, 29-02, cambio de año */
    private function date(): \DateTimeInterface
    {
        return match (mt_rand(1, 8)) {
            1 => now()->subMonths(mt_rand(0, 24))->endOfMonth(),
            2 => Carbon::create($this->faker->randomElement([2024, 2028]), 2, 29),
            3 => Carbon::create(now()->year - mt_rand(0, 1), 12, 31),
            4 => Carbon::create(now()->year + mt_rand(0, 1), 1, 1),
            5 => now()->addDays(mt_rand(1, 120)),
            default => now()->subDays(mt_rand(0, 400)),
        };
    }

    private function dateTime(): Carbon
    {
        return Carbon::instance($this->date())->setTime(mt_rand(0, 23), mt_rand(0, 59), mt_rand(0, 59));
    }

    private function url(): string
    {
        return $this->chance(10)
            ? 'https://example.com/'.str_repeat('long-path/', 15).'?q='.urlencode('日本語')
            : 'https://example.com/'.$this->faker->slug(2);
    }

    /** Socios activos (本登録) al azar, reproducible con la semilla (sin ORDER BY random() de la BD) */
    private function members(int $limit): Collection
    {
        $cds = Customer::query()->members()->where('disp_flg', '1')->orderBy('cd')->limit(2000)->pluck('cd')->all();
        $picked = [];
        while ($cds !== [] && count($picked) < $limit) {
            $picked[] = array_splice($cds, mt_rand(0, count($cds) - 1), 1)[0];
        }

        return Customer::query()->whereIn('cd', $picked)->get()->sortBy(fn (Customer $c) => array_search($c->cd, $picked))->values();
    }

    /** Elemento al azar con mt_rand (Collection::random no sigue la semilla) */
    private function pick(array $items): mixed
    {
        return array_values($items)[mt_rand(0, count($items) - 1)];
    }

    /** JPEG de color liso con un rótulo (placeholder local, sin red) */
    private function upload(int $width, int $height, string $label): UploadedFile
    {
        $img = imagecreatetruecolor(max(16, $width), max(16, $height));
        imagefill($img, 0, 0, imagecolorallocate($img, mt_rand(0, 255), mt_rand(0, 255), mt_rand(0, 255)));
        imagestring($img, 5, 4, 4, $label, imagecolorallocate($img, 255, 255, 255));
        $path = tempnam(sys_get_temp_dir(), 'rnd').'.jpg';
        imagejpeg($img, $path, 80);

        return new UploadedFile($path, 'aleatorio.jpg', 'image/jpeg', null, true);
    }
}
