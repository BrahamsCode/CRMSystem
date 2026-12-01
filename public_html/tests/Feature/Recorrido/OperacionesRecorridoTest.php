<?php

use App\Models\Operaciones\KintaiHiduke;
use App\Models\Operaciones\ShopWork;
use App\Models\Operaciones\WorkTime;
use App\Models\Staff;
use App\Services\Operaciones\KintaiService;
use App\Services\Operaciones\LegacyMonth;
use Carbon\CarbonImmutable;
use Database\Seeders\Aleatorio\OperacionesAleatorioSeeder;
use Database\Seeders\Demo\NucleoDemoSeeder;
use Database\Seeders\Demo\Operaciones\IntegracionesDemoSeeder;
use Database\Seeders\Demo\Operaciones\PersonalDemoSeeder;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;

require_once __DIR__.'/helpers.php';
require_once __DIR__.'/../Nucleo/helpers.php'; // loginAs()

/*
 * Fase de pruebas con datos aleatorios, tarea B de S5 (Doc/planificacion/fase-pruebas-aleatorias.md): núcleo y
 * operaciones de DemoSeeder y encima OperacionesAleatorioSeeder con una semilla al azar (CRM_SEED la repite; sale en
 * el mensaje de cada fallo). Recorre todas las rutas GET de 業務支援管理 como master, 店長 y staff limitado, y los POST
 * principales con datos válidos e inválidos. Criterio: ningún 500, nada en el log de errores y 403 donde el legacy
 * no deja entrar. Informe: Doc/qa/verificacion-operaciones.md.
 */

const RECORRIDO_OPERACIONES_NOW = '2026-11-30 10:00';

/** Siembra la base y los datos aleatorios; devuelve la semilla */
function sembrarRecorridoOperaciones(): int
{
    // CRM_NOW repite otra hora simulada (p. ej. «2026-12-01 04:59», antes del corte kijun de un día 1)
    test()->travelTo(CarbonImmutable::parse(getenv('CRM_NOW') ?: RECORRIDO_OPERACIONES_NOW, LegacyMonth::TIMEZONE));
    $seed = seedNucleoAleatorio();
    // Del demo de S5, personal e integraciones: su 勤怠 (92 días de todo el staff) tarda minutos y el aleatorio
    // ya cubre los mismos casos
    test()->seed([PersonalDemoSeeder::class, IntegracionesDemoSeeder::class]);
    mt_srand($seed); // misma secuencia para el seeder del grupo, consuma o no números el demo
    test()->seed(OperacionesAleatorioSeeder::class);

    return $seed;
}

/** Errores que llegan al log durante la prueba (excepciones reportadas) */
function vigilarLogOperaciones(): ArrayObject
{
    $errors = new ArrayObject;
    Event::listen(MessageLogged::class, function (MessageLogged $event) use ($errors) {
        if (in_array($event->level, ['error', 'critical', 'alert', 'emergency'], true)) {
            $errors[] = $event->message;
        }
    });

    return $errors;
}

/** Staff aleatorio activo de una tienda (el que crea OperacionesAleatorioSeeder) */
function staffAleatorio(int $shopCd): ?Staff
{
    return Staff::active()->where('email1', 'like', 'qa-operaciones-%')->where('shop_cd', $shopCd)->orderBy('cd')->first();
}

it('siembra staff, grupos, 勤怠 con noches, salidas sin fichar y festivos, y se puede repetir', function () {
    $seed = sembrarRecorridoOperaciones();
    $msg = "semilla {$seed}";
    $staffCount = Staff::withDeleted()->count();

    $new = Staff::withDeleted()->where('email1', 'like', 'qa-operaciones-%')->get();
    expect($new)->toHaveCount(OperacionesAleatorioSeeder::STAFF_COUNT, $msg)
        ->and($new->where('disp_flg', '9')->count())->toBeGreaterThan(0, $msg)
        ->and($new->max(fn ($s) => mb_strlen((string) $s->name)))->toBe(255, $msg)
        // Teléfonos como los deja replace_tel (el CTI compara el número exacto)
        ->and($new->filter(fn ($s) => preg_match('/[-ー*\/]/u', $s->tel.$s->fax.$s->mtel1.$s->mtel2))->count())->toBe(0, $msg)
        ->and(DB::table('tb_staff_group')->where('disp_flg', '9')->exists())->toBeTrue($msg)
        ->and(DB::table('tb_staff_shift_kind')->where('disp_flg', '9')->exists())->toBeTrue($msg)
        ->and(DB::table('tb_information')->where('comment', 'like', 'QA-operaciones%')->count())->toBeGreaterThan(5, $msg);

    // tb_work_time: noche que cruza el día (salida en otra fecha), salida sin fichar y 休日出勤 (el 29/2/2024 o el 1/1)
    $nights = $missing = 0;
    foreach (WorkTime::query()->whereIn('staff_cd', $new->pluck('cd'))->get() as $row) {
        foreach (range(1, $row->month()->daysInMonth()) as $day) {
            $in = (string) $row->getDayValue('syukkin_time', $day);
            $out = (string) $row->getDayValue('taikin_time', $day);
            if ($in === '') {
                continue;
            }
            $out === '' ? $missing++ : null;
            if ($out !== '' && date('Ymd', (int) $out + 9 * 3600) !== date('Ymd', (int) $in + 9 * 3600)) {
                $nights++;
            }
        }
    }
    expect($nights)->toBeGreaterThan(0, $msg)->and($missing)->toBeGreaterThan(0, $msg)
        ->and(KintaiHiduke::query()->where('bikou', '休日出勤')->exists())->toBeTrue($msg)
        ->and(KintaiHiduke::query()->whereIn('kintai_flg', ['欠勤', '有給休暇', '忌引休暇', '特別有給', 'シフト休'])->exists())->toBeTrue($msg)
        // 29/2/2024 en el 営業日設定 y en el 勤怠 o los turnos de algún empleado nuevo
        ->and(ShopWork::query()->get()->contains(fn (ShopWork $w) => $w->month()->slash() === LegacyMonth::of(2024, 2)->slash()
            && (string) $w->getDayValue('syukkin_time', 29) !== ''))->toBeTrue($msg)
        ->and(WorkTime::query()->where('syukkinbi', LegacyMonth::of(2024, 2)->epoch())->whereIn('staff_cd', $new->pluck('cd'))->exists())->toBeTrue($msg);

    // Segunda ejecución con otra semilla: añade sin chocar
    mt_srand($seed + 1);
    $this->seed(OperacionesAleatorioSeeder::class);
    expect(Staff::withDeleted()->count())->toBe($staffCount + OperacionesAleatorioSeeder::STAFF_COUNT, $msg)
        ->and(Staff::withDeleted()->select('login_id')->groupBy('login_id')->havingRaw('count(*) > 1')->count())->toBe(0, $msg)
        ->and(Staff::withDeleted()->select('cd')->groupBy('cd')->havingRaw('count(*) > 1')->count())->toBe(0, $msg);
});

/** Rutas GET solo de master (can:nucleo.master): el legacy solo daba el menú o el botón al master */
const RECORRIDO_OPERACIONES_SOLO_MASTER = [
    'admin.operaciones.staff-groups.index', 'admin.operaciones.staff-groups.sort', 'admin.operaciones.shift-kinds.index',
    'admin.operaciones.shift-kinds.sort', 'admin.operaciones.kintai.edit', 'admin.operaciones.kintai.password.edit',
    'admin.operaciones.kintai.password.complete', 'admin.operaciones.kintai.config.edit', 'admin.operaciones.kintai.csv.monthly',
];

/** Rutas GET con permiso de スタッフ管理 que el staff limitado (QA部分権限: solo 閲覧) no tiene */
const RECORRIDO_OPERACIONES_SIN_PERMISO_LIMITADO = [
    'admin.operaciones.staff.create', 'admin.operaciones.staff.edit', 'admin.operaciones.staff.complete',
    'admin.operaciones.staff.restore-confirm', 'admin.operaciones.staff.photo.temp',
];

/** Estados esperados de una ruta GET sin parámetros de consulta, según el rol */
function estadoEsperadoOperaciones(string $name, string $role): array
{
    if ($role !== 'master' && in_array($name, RECORRIDO_OPERACIONES_SOLO_MASTER, true)) {
        return [403];
    }
    if ($role === 'limitado' && in_array($name, RECORRIDO_OPERACIONES_SIN_PERMISO_LIMITADO, true)) {
        return [403];
    }

    return match (true) {
        // Marcadores del legacy y ▲▼ sin parámetros: redirigen
        str_starts_with($name, 'legacy.operaciones.working-') && ! str_contains($name, 'csv'), str_ends_with($name, '.sort') => [302],
        // Alta, edición y CSV del terminal sin fecha ni tienda: a la lista, como el legacy
        in_array($name, ['admin.operaciones.kintai.create', 'admin.operaciones.kintai.edit', 'admin.operaciones.kintai.csv.daily', 'admin.operaciones.kintai.csv.monthly'], true) => [302],
        // Foto temporal inexistente
        $name === 'admin.operaciones.staff.photo.temp' => [404],
        // 削除を取り消す solo abre staff borrado: el del recorrido está activo
        $name === 'admin.operaciones.staff.restore-confirm' => [404],
        default => [200],
    };
}

dataset('roles de operaciones', [
    'master' => ['master', 'master', 'secreto1'],
    '店長' => ['店長', 'tencho_umeda', NucleoDemoSeeder::DEMO_PASSWORD],
    'staff limitado' => ['limitado', 'qa_partial', NucleoDemoSeeder::LIMITED_PASSWORD],
]);

it('recorre todas las rutas GET de operaciones sin 500 ni errores en el log, con 403 donde toca', function (string $role, string $login, string $password) {
    $seed = sembrarRecorridoOperaciones();
    config(['working.report_enabled' => true]);
    $errors = vigilarLogOperaciones();
    $user = Staff::query()->where('login_id', $login)->firstOrFail();
    $staff = staffAleatorio((int) $user->shop_cd) ?? Staff::active()->where('shop_cd', $user->shop_cd)->where('cd', '!=', $user->cd)->firstOrFail();
    $hiduke = KintaiHiduke::query()->orderBy('cd')->value('cd');
    loginAs($login, $password)->assertRedirect();

    $routes = collect(Route::getRoutes()->getRoutes())
        ->filter(fn ($r) => preg_match('/^(admin|legacy)\.operaciones\./', (string) $r->getName()) && in_array('GET', $r->methods(), true));
    expect($routes->count())->toBeGreaterThan(30);

    $wrong = [];
    foreach ($routes as $route) {
        $uri = '/'.strtr($route->uri(), ['{cd}' => $staff->cd, '{hiduke}' => $hiduke, '{token}' => '1']);
        $status = $this->get($uri)->getStatusCode();
        if (! in_array($status, estadoEsperadoOperaciones($route->getName(), $role), true)) {
            $wrong[] = "GET {$uri} ({$route->getName()}) → {$status}";
        }
    }
    expect($wrong)->toBe([], "semilla {$seed}, {$role}")
        ->and($errors->getArrayCopy())->toBe([], "semilla {$seed}, {$role}: errores en el log");
})->with('roles de operaciones');

/** Día de la jornada del terminal: antes del 基準時間 de la tienda es el día anterior (欠勤/有給 van al último segundo) */
function jornadaOperaciones(KintaiHiduke $hiduke, int $shopCd): CarbonImmutable
{
    [$hour, $minute] = App\Models\Operaciones\KintaiConfig::splitTime(App\Models\Operaciones\KintaiConfig::forShop($shopCd)->kijun_time);

    return CarbonImmutable::createFromTimestamp((int) $hiduke->hiduke - ($hour * 60 + $minute) * 60, LegacyMonth::TIMEZONE)->startOfDay();
}

/**
 * Una fila al azar que se repite con la semilla. inRandomOrder(mt_rand()) no sirve en PostgreSQL: es RANDOM() y
 * no usa la semilla.
 */
function alAzarOperaciones(Illuminate\Database\Eloquent\Builder $query): Illuminate\Database\Eloquent\Model
{
    $rows = $query->orderBy('cd')->get();
    expect($rows)->not->toBeEmpty('alAzarOperaciones: la consulta no devuelve filas');

    return $rows[mt_rand(0, $rows->count() - 1)];
}

/** Cuerpo de un CSV del legacy (Shift_JIS) en UTF-8; falla si no es Shift_JIS */
function csvOperaciones($response, string $msg): string
{
    $response->assertOk();
    $body = $response->streamedContent();
    expect(mb_check_encoding($body, 'SJIS-win'))->toBeTrue("{$msg}: el CSV no es Shift_JIS");

    return mb_convert_encoding($body, 'UTF-8', 'SJIS-win');
}

it('usa cada pantalla de operaciones con los datos aleatorios (master)', function () {
    $seed = sembrarRecorridoOperaciones();
    config(['working.report_enabled' => true]);
    $errors = vigilarLogOperaciones();
    $msg = "semilla {$seed}";
    loginAs('master', 'secreto1')->assertRedirect();
    $new = Staff::withDeleted()->where('email1', 'like', 'qa-operaciones-%')->orderBy('cd')->get();

    // Menú lateral de category5 (left_navi5.php): cada enlace sale en la página y abre su pantalla
    $menuPage = $this->get('/admin/operaciones/staff')->assertOk()->getContent();
    foreach (config('menu.operaciones.blocks') as $block) {
        foreach ($block['links'] as $link) {
            expect(str_contains($menuPage, 'href="'.$link['url'].'"'))->toBeTrue("{$msg}: falta {$link['label']} en el menú");
            $this->get($link['url'])->assertOk();
        }
    }

    // Fichas: 詳細 (las tres pestañas), 修正 de los activos y 削除を取り消す de los borrados; lista completa y paginada
    foreach ($new as $s) {
        $show = $this->get("/admin/operaciones/staff/{$s->cd}")->assertOk()->getContent();
        expect(str_contains($show, '>'.$s->name.'</span>'))->toBeTrue("{$msg}: 詳細 de {$s->cd} sin su nombre «{$s->name}»: ".mb_substr(strip_tags($show), -1500));
        $this->get("/admin/operaciones/staff/{$s->cd}?tab=2")->assertOk();
        $this->get("/admin/operaciones/staff/{$s->cd}?tab=3")->assertOk();
        $s->disp_flg === '9'
            ? $this->get("/admin/operaciones/staff/{$s->cd}/restore")->assertOk()
            : $this->get("/admin/operaciones/staff/{$s->cd}/edit")->assertOk();
    }
    $this->get('/admin/operaciones/staff?kensu=1000')->assertOk();
    $this->get('/admin/operaciones/staff?kensu=5&page=3')->assertOk();

    // 勤怠 del terminal: lista del día y edición de jornadas al azar, CSV diario y mensual
    // Elección repetible con la semilla: inRandomOrder(mt_rand()) en PostgreSQL es RANDOM() y no usa la semilla,
    // así que cada corrida probaba jornadas distintas. shuffle() usa el mismo motor que mt_srand (PHP ≥ 8.2).
    $pool = KintaiHiduke::query()->whereIn('tb_staff_cd', $new->pluck('cd'))->orderBy('cd')->get()->all();
    expect($pool)->not->toBeEmpty($msg);
    shuffle($pool);
    $jornadas = collect($pool)->take(12);
    // Siempre una de descanso (欠勤, 有給…): el CSV no la escribe y su mes puede quedar solo con la cabecera
    $rest = collect($pool)->first(fn (KintaiHiduke $h) => KintaiService::isRestDay((string) $h->kintai_flg));
    if ($rest && ! $jornadas->contains('cd', $rest->cd)) {
        $jornadas->push($rest);
    }
    foreach ($jornadas as $j) {
        $member = $new->firstWhere('cd', $j->tb_staff_cd);
        $date = jornadaOperaciones($j, (int) $member->shop_cd);
        $q = "yy={$date->year}&mm={$date->month}&dd={$date->day}&shop={$member->shop_cd}";
        $this->get("/admin/operaciones/kintai?{$q}")->assertOk()->assertSee((string) $member->name);
        $this->get("/admin/operaciones/kintai/{$j->cd}/edit?{$q}&staff={$member->cd}")->assertOk();
        $daily = csvOperaciones($this->get("/admin/operaciones/kintai/csv?{$q}"), "{$msg} CSV diario {$q}");
        $monthly = csvOperaciones($this->get("/admin/operaciones/kintai/csv/monthly?yy={$date->year}&mm={$date->month}&staff={$member->cd}"), "{$msg} CSV mensual");
        // Diario: la jornada es de la tienda y del día, así que salen al menos el título y la cabecera. Mensual: las
        // jornadas de descanso no se escriben (como el legacy); una de trabajo da al menos cabecera y su fila.
        expect(substr_count($daily, "\n"))->toBeGreaterThan(1, "{$msg} CSV diario {$q}")->and($monthly)->toContain('年月日');
        if (! KintaiService::isRestDay((string) $j->kintai_flg)) {
            expect(substr_count($monthly, "\n"))->toBeGreaterThan(1, "{$msg} CSV mensual de la jornada {$j->cd} ({$j->kintai_flg})");
        }

        // 勤怠一覧 (working): día, variante y NG de esa fecha y tienda; CSV del día
        $dd = "{$date->year}/{$date->month}/{$date->day}";
        foreach (['day', 'day2', 'ng'] as $screen) {
            $this->get("/admin/operaciones/working/{$screen}?dd={$dd}&shop_cd={$member->shop_cd}")->assertOk();
        }
        csvOperaciones($this->get("/admin/operaciones/working/csv?dd={$dd}&shop_cd={$member->shop_cd}"), "{$msg} CSV 勤怠 {$dd}");

        // 帳票 del empleado y el mes; turnos del día y del mes
        $this->get("/admin/operaciones/working/report?shop_cd={$member->shop_cd}&staff_cd={$member->cd}&ym={$date->format('Y/m')}")->assertOk();
        $this->get("/admin/operaciones/shifts/day?shop_cd={$member->shop_cd}&d={$date->format('Ymd')}")->assertOk();
        $this->get("/admin/operaciones/shifts/month?shop_cd={$member->shop_cd}&staff_cd={$member->cd}&d={$date->format('Ym01')}")->assertOk();
    }

    // Calendario de 勤怠 y 営業日設定 en los meses límite (febrero bisiesto, cambio de año) y el actual
    foreach ([[2024, 2], [2025, 12], [2026, 1], [2026, 11], [2027, 1]] as [$year, $mon]) {
        $this->get("/admin/operaciones/working/calendar?year={$year}&mon={$mon}")->assertOk();
        $this->get("/admin/operaciones/shop-work?year={$year}&mon={$mon}")->assertOk();
    }
    $this->get('/admin/operaciones/working/monthly?kensu=1000')->assertOk();
    $this->get('/admin/operaciones/working/totals?kensu=1000')->assertOk();

    // インフォメーション: el formulario de cada una
    foreach (DB::table('tb_information')->where('disp_flg', '1')->pluck('cd') as $cd) {
        $this->get("/admin/operaciones/information?cd={$cd}")->assertOk();
    }

    expect($errors->getArrayCopy())->toBe([], "{$msg}: errores en el log");
});

/**
 * Port literal de working_list.php del legacy (utAfterKizamiTime, utBeforeKizamiTime y aTimeBetweenHours con kizami 15,
 * sin el `['kizami']` que daba fatal en PHP 8): [días, horas, minutos] de una entrada y salida.
 */
function legacyHorasTrabajadas(?string $in, ?string $out): array
{
    $after = function ($t) {
        if ($t == '') {
            return 0;
        }
        $min = (int) date('i', (int) $t);

        return $min % 15 == 0 ? (int) $t : (int) $t + (ceil($min / 15) * 15 - $min) * 60;
    };
    $before = function ($t) {
        if ($t == '') {
            return 0;
        }
        $min = (int) date('i', (int) $t);

        return $min % 15 == 0 ? (int) $t : (int) $t + (floor($min / 15) * 15 - $min) * 60;
    };
    $begin = $after($in);
    $end = $before($out);
    if ($begin < $end || trim((string) $begin) == '' || trim((string) $end) == '') {
        $secs = $end - $begin;
        $days = intval($secs / 86400);
        $secs -= $days * 86400;
        $hours = intval($secs / 3600);
        $secs -= $hours * 3600;

        return [$days, $hours, intval($secs / 60)];
    }

    return [0, 0, 0];
}

it('勤怠 contra la fórmula del legacy: 労働時間 por día (working_list) y 出勤/欠勤日数 del mes (working_total_list)', function () {
    $seed = sembrarRecorridoOperaciones();
    $msg = "semilla {$seed}";
    $new = Staff::withDeleted()->where('email1', 'like', 'qa-operaciones-%')->pluck('cd');
    $rows = WorkTime::query()->whereIn('staff_cd', $new)->get();
    expect($rows)->not->toBeEmpty($msg);

    // Cada día con entrada de cada タイムカード: mismas horas y minutos que el legacy (que separa los días)
    $checked = 0;
    foreach ($rows as $row) {
        foreach (range(1, $row->month()->daysInMonth()) as $day) {
            $in = $row->getDayValue('syukkin_time', $day);
            if ((string) $in === '') {
                continue;
            }
            [, $hours, $mins] = legacyHorasTrabajadas($in, $row->getDayValue('taikin_time', $day));
            $laravel = App\Services\Operaciones\Working\WorkingTotals::dayRow($row, $day);
            expect([$laravel['hours'], $laravel['mins']])->toBe([$hours, $mins], "{$msg}: staff {$row->staff_cd} día {$day} de {$row->month()->slash()}");
            $checked++;
        }
    }
    expect($checked)->toBeGreaterThan(50, $msg);

    // スタッフ勤怠集計一覧 del mes en curso: 出勤日数 (solo «出勤») y 欠勤日数 = días − 休日 de 営業日設定 − 出勤日数
    loginAs('master', 'secreto1')->assertRedirect();
    $page = $this->get('/admin/operaciones/working/totals?kensu=1000')->assertOk()->getContent();
    $month = LegacyMonth::of(2026, 11);
    foreach ($rows->filter(fn ($r) => $r->month()->slash() === $month->slash()) as $row) {
        $shopWork = ShopWork::query()->forMonth((int) $row->shop_cd, $month)->first();
        $attended = $closed = 0;
        foreach (range(1, $month->daysInMonth()) as $d) {
            $attended += $row->getDayValue('syukkin_flg', $d) === '出勤' ? 1 : 0;
            $closed += $shopWork?->getDayValue('syukkin_time', $d) === '0' ? 1 : 0;
        }
        $member = Staff::withDeleted()->find($row->staff_cd);
        if ($member->disp_flg !== '1') {
            continue;
        }
        $absence = $month->daysInMonth() - $closed - $attended;
        expect(str_contains($page, "<td>{$member->id}</td>"))->toBeTrue($msg)
            ->and(preg_match('#<td>'.preg_quote((string) $member->id, '#').'</td>.*?<td>(-?\d+)</td>.*?<td>(-?\d+)</td>#s', $page, $m))->toBe(1, $msg)
            ->and([(int) $m[1], (int) $m[2]])->toBe([$attended, $absence], "{$msg}: 集計 de {$member->id}");
    }
});

it('nombres con & < > " guardados como el legacy (get_form) salen una sola vez escapados en las listas de operaciones', function () {
    $seed = sembrarRecorridoOperaciones();
    $member = Staff::active()->where('email1', 'like', 'qa-operaciones-%')->whereIn('cd', KintaiHiduke::query()->select('tb_staff_cd'))->firstOrFail();
    DB::table('tb_staff')->where('cd', $member->cd)->update(['name' => App\Support\LegacyText::input('A&B <i>"QA"</i>')]);
    loginAs('master', 'secreto1')->assertRedirect();
    // También la tienda de la sesión: la barra superior la pinta en todas las páginas (antes solo se probaba cuando
    // el azar elegía staff de esa tienda, y el doble escape de la cabecera pasaba con otras semillas)
    DB::table('tb_shop')->whereIn('cd', array_filter([$member->shop_cd, session('shop_cd')]))->update(['kaishamei' => App\Support\LegacyText::input('S&T <店>')]);
    // Un día con jornada del terminal y タイムカード
    $day = jornadaOperaciones(KintaiHiduke::query()->where('tb_staff_cd', $member->cd)->firstOrFail(), (int) $member->shop_cd);
    $dd = "{$day->year}/{$day->month}/{$day->day}";

    $pages = [
        '/admin/operaciones/staff?kensu=1000',
        "/admin/operaciones/staff/{$member->cd}",
        '/admin/operaciones/working/monthly?kensu=1000',
        '/admin/operaciones/working/totals?kensu=1000',
        "/admin/operaciones/working/day?dd={$dd}&shop_cd={$member->shop_cd}&kensu=1000",
        "/admin/operaciones/working/day2?dd={$dd}&shop_cd={$member->shop_cd}&kensu=1000",
        "/admin/operaciones/working/ng?dd={$dd}&shop_cd={$member->shop_cd}&kensu=1000",
        "/admin/operaciones/working/calendar?year={$day->year}&mon={$day->month}",
        "/admin/operaciones/shifts/day?shop_cd={$member->shop_cd}&d={$day->format('Ymd')}",
        "/admin/operaciones/kintai?yy={$day->year}&mm={$day->month}&dd={$day->day}&shop={$member->shop_cd}",
        "/admin/operaciones/kintai/create?yy={$day->year}&mm={$day->month}&dd={$day->day}&shop={$member->shop_cd}",
        '/admin/operaciones/information',
    ];
    $wrong = [];
    foreach ($pages as $uri) {
        $html = $this->get($uri)->assertOk()->getContent();
        if (str_contains($html, '&amp;amp;') || str_contains($html, '&amp;lt;') || str_contains($html, '<i>"QA"</i>') || str_contains($html, 'S&T <店>')) {
            $wrong[] = $uri;
        }
    }
    expect($wrong)->toBe([], "semilla {$seed}: doble escape o sin escapar");
});

/**
 * Socios aleatorios mínimos para las integraciones (ClientesAleatorioSeeder de S2 aún no está): nombres con kanji
 * poco comunes, kana de ancho medio y emoji, 29/2, borrados y sin registro (touroku_kubun ≠ 2).
 *
 * @return \Illuminate\Support\Collection<int, object>
 */
function sociosAleatoriosOperaciones(int $count): \Illuminate\Support\Collection
{
    $faker = fake('ja_JP');
    $shops = DB::table('tb_shop')->where('disp_flg', '1')->pluck('cd')->all();
    $names = ['髙橋 﨑子', '𠮷田 太郎🍣', 'ﾔﾏﾀﾞ ﾊﾅｺ', '<b>齋藤</b> & "邊"'];
    for ($i = 0; $i < $count; $i++) {
        $cd = (int) App\Services\Nucleo\Hatuban::legacyCd();
        DB::table('tb_customer')->insert([
            'cd' => $cd, 'id' => (string) mt_rand(10000000, 99999999), 'kanri_id' => 'K'.mt_rand(1000, 9999),
            'tb_shop_cd' => $shops[mt_rand(0, count($shops) - 1)],
            'name' => $names[$i] ?? $faker->lastName().' '.$faker->firstName(),
            'name_kana' => $faker->lastKanaName().' '.$faker->firstKanaName(),
            'kojin_sex' => ['男性', '女性', ''][mt_rand(0, 2)],
            'kojin_birth' => $i === 0 ? '2000/02/29' : $faker->dateTimeBetween('-80 years', '-10 years')->format('Y/m/d'),
            'kojin_mobile' => '090'.sprintf('%08d', mt_rand(0, 99999999)),
            'tel' => '06'.sprintf('%08d', mt_rand(0, 99999999)),
            'email1' => "qa-operaciones-{$cd}@example.com",
            'login_id' => (string) mt_rand(1000000, 9999999), 'login_pass' => sprintf('%04d', mt_rand(0, 9999)),
            'touroku_kubun' => $i % 9 === 8 ? '1' : '2',
            'disp_flg' => $i % 7 === 6 ? '9' : '1',
            'touroku_date' => (string) time(), 'update_date' => (string) time(),
        ]);
    }

    return DB::table('tb_customer')->where('email1', 'like', 'qa-operaciones-%')->orderBy('cd')->get();
}

it('integraciones con los datos aleatorios: tool/api, CTI, API JWT de la tienda móvil y appview, sin 500', function () {
    $seed = sembrarRecorridoOperaciones();
    $errors = vigilarLogOperaciones();
    $msg = "semilla {$seed}";
    $keys = realpath(base_path('tests/Fixtures/integraciones/keys'));
    config([
        'services.crm.api_key' => 'qa-key',
        'services.mobileshop.private_key_path' => $keys.'/test-only-private.pem',
        'services.mobileshop.public_key_path' => $keys.'/test-only-public.pem',
        'services.mobileshop.api_user' => 'qa-user', 'services.mobileshop.api_pass' => 'qa-pass',
        'services.mobileshop.domain_list' => 'test', 'services.mobileshop.extlink_enabled' => false,
    ]);
    \Illuminate\Support\Facades\Http::fake(['*' => \Illuminate\Support\Facades\Http::failedConnection()]);
    $socios = sociosAleatoriosOperaciones(14);
    $activos = $socios->where('disp_flg', '1')->where('touroku_kubun', '2');

    // tool/api getStaffList: cada tienda lista su staff activo (los nombres raros salen tal cual en el JSON)
    foreach (DB::table('tb_shop')->where('disp_flg', '1')->pluck('cd') as $shopCd) {
        $response = $this->get("/system/tool/api/category5/getStaffList.php?key=qa-key&shop={$shopCd}&limit=500")->assertOk();
        $listed = collect(json_decode($response->getContent(), true, flags: JSON_THROW_ON_ERROR)['data'] ?? [])->pluck('cd')->map(fn ($cd) => (string) $cd);
        $expected = Staff::active()->where('shop_cd', $shopCd)->pluck('cd')->map(fn ($cd) => (string) $cd);
        expect($listed->diff($expected)->all())->toBe([], "{$msg}: staff ajeno o inactivo en la tienda {$shopCd}");
    }
    $this->get('/system/tool/api/category5/getStaffList.php?key=qa-key&offset=3&limit=4&data_type=jsonp&callback=cb')->assertOk();

    // tool/api de socios y CTI: ficha, búsqueda por kana y por teléfono, ventana CTI
    foreach ($activos as $socio) {
        $body = $this->get("/system/tool/api/category1/getCustomerDetail.php?key=qa-key&cd={$socio->cd}")->assertOk()->getContent();
        // El legacy arma el JSON concatenando sin escapar: unas comillas crudas en el nombre lo rompen igual que en el
        // legacy (contrato; por las pantallas se guardan como &quot;). Ver para-japon.md
        str_contains((string) $socio->name, '"')
            ? expect($body)->toStartWith('{ "status":"SUCCESS"')
            : expect(json_decode($body, true))->toBeArray("{$msg}: getCustomerDetail de {$socio->name}: ".mb_substr($body, 0, 300));
        $this->get('/system/tool/api/category1/searchCustomerList.php?key=qa-key&keyword='.urlencode(explode(' ', $socio->name_kana)[0]))->assertOk();
        $this->get("/system/tool/api/category1/getRaitenList.php?key=qa-key&cd={$socio->cd}")->assertOk();
        $this->get("/system/desktop_request/customerDetailHtml.php?cd={$socio->cd}")->assertOk()->assertDontSee('<b>齋藤</b>', false);
        expect(str_contains($this->get("/system/desktop_request/jGetCustomerData.php?tel={$socio->kojin_mobile}")->assertOk()->getContent(), (string) $socio->cd))->toBeTrue($msg);
        $this->get("/system/desktop_request/ctiWindow.php?tel={$socio->kojin_mobile}")->assertRedirect();
    }
    foreach ($socios->reject(fn ($s) => $s->disp_flg === '1' && $s->touroku_kubun === '2') as $socio) {
        expect(str_contains($this->get("/system/desktop_request/jGetCustomerData.php?cd={$socio->cd}")->getContent(), (string) $socio->cd))->toBeFalse($msg);
    }

    // API JWT: auth, passcode de cada tienda (bueno y malo) y ficha del socio
    $json = fn (string $method, string $uri, array $body, ?string $jwt = null) => $this->call($method, $uri, [], [], [],
        array_filter(['CONTENT_TYPE' => 'application/json', 'HTTP_AUTHORIZATION' => $jwt ? "Bearer {$jwt}" : null]), json_encode($body));
    $jwt = json_decode($json('POST', '/api/auth', ['user_id' => 'qa-user', 'password' => 'qa-pass'])->getContent())->jwt ?? null;
    expect($jwt)->toBeString($msg);
    foreach (DB::table('contents_master')->where('field', 'mobileshop_auth_passcode')->get() as $passcode) {
        $ok = json_decode($json('POST', '/api/mobile_shop/passcode', ['shop_cd' => (string) $passcode->int_data, 'passcode' => $passcode->text_data], $jwt)->getContent(), true);
        $bad = json_decode($json('POST', '/api/mobile_shop/passcode', ['shop_cd' => (string) $passcode->int_data, 'passcode' => 'x'.$passcode->text_data], $jwt)->getContent(), true);
        expect($ok)->not->toBe($bad, "{$msg}: passcode de la tienda {$passcode->int_data}");
    }
    foreach ($activos->take(5) as $socio) {
        $response = $json('GET', "/api/mobile_shop/customer/{$socio->cd}", [], $jwt);
        expect($response->getStatusCode())->toBe(200, $msg)->and(json_decode($response->getContent()))->not->toBeNull($msg);
    }

    // appview: login del socio (clave buena y mala) y páginas de socio
    $socio = $activos->first();
    $good = $this->post('/appview/member_login.php', ['login_id' => $socio->id, 'login_pass' => $socio->login_pass]);
    $bad = $this->post('/appview/member_login.php', ['login_id' => $socio->id, 'login_pass' => 'zz']);
    expect($good->getStatusCode())->toBeLessThan(500, $msg)->and($bad->getStatusCode())->toBeLessThan(500, $msg)
        ->and($good->getContent())->not->toBe($bad->getContent());
    foreach (['memberId.php', 'qr_code.php', 'coupon.php', 'stamp.php', 'used_coupon_list.php', 'privacyPage.php'] as $page) {
        expect($this->get("/appview/{$page}?cd={$socio->cd}&id={$socio->cd}&customer_cd={$socio->cd}")->getStatusCode())->toBeLessThan(500, "{$msg}: appview/{$page}");
    }

    expect($errors->getArrayCopy())->toBe([], "{$msg}: errores en el log");
});

it('POST principales con datos aleatorios válidos e inválidos: staff, grupos, インフォメーション, 勤怠, turnos y 営業日', function () {
    $seed = sembrarRecorridoOperaciones();
    $errors = vigilarLogOperaciones();
    $msg = "semilla {$seed}";
    $faker = fake('ja_JP');
    $shopCd = (int) Staff::query()->where('login_id', 'tencho_umeda')->value('shop_cd');
    loginAs('tencho_umeda', NucleoDemoSeeder::DEMO_PASSWORD)->assertRedirect();

    // スタッフ新規登録: inválido (sin nombre ni contraseña, correo roto) vuelve con errores; válido registra en su tienda
    $name = $faker->lastName().' '.$faker->firstName().mt_rand(10, 99);
    $base = ['act' => 'new', 'id' => '9'.mt_rand(100000, 999999), 'shop_cd' => (string) $shopCd, 'name' => $name, 'name_kana' => 'テスト タロウ', 'sex' => '女性',
        'tel' => '06'.mt_rand(10000000, 99999999), 'login_pass' => 'p'.mt_rand(10000, 99999), 'reserve_flg' => '0', 'common_flg' => '',
        'kingaku_buai' => '', 'rank' => '', 'tb_staff_group_cd' => '', 'pic_name' => '', 'remarks' => '🍜 <b>'.$faker->realText(40).'</b>'];
    $this->post('/admin/operaciones/staff/confirm', ['name' => '', 'login_pass' => '', 'email1' => 'roto@'] + $base)->assertOk()->assertSee('class="Ng"', false);
    $this->post('/admin/operaciones/staff/confirm', $base)->assertOk()->assertDontSee('class="Ng"', false)->assertSee('この内容で登録する');
    $this->post('/admin/operaciones/staff/store', $base)->assertRedirect();
    $created = Staff::query()->where('name', $name)->firstOrFail();
    expect($created->shop_cd)->toBe($shopCd, $msg);
    $this->get("/admin/operaciones/staff/{$created->cd}/complete")->assertOk();

    // 修正 y 削除 / 削除を取り消す de un empleado aleatorio de su tienda
    $member = staffAleatorio($shopCd) ?? $created;
    $this->post('/admin/operaciones/staff/store', ['act' => 'up', 'cd' => (string) $member->cd, 'id' => (string) $member->id, 'name' => '改'.$name] + $base)->assertRedirect();
    expect(Staff::withDeleted()->find($member->cd)->name)->toBe('改'.$name, $msg);
    $this->delete("/admin/operaciones/staff/{$member->cd}")->assertRedirect();
    expect(Staff::withDeleted()->find($member->cd)->disp_flg)->toBe('9', $msg);
    $this->get("/admin/operaciones/staff/{$member->cd}/restore")->assertOk();
    $this->post("/admin/operaciones/staff/{$member->cd}/restore")->assertRedirect();
    expect(Staff::withDeleted()->find($member->cd)->disp_flg)->toBe('1', $msg);

    // スタッフ検索: condiciones al azar (con una columna secreta, que se ignora) y CSV solo master (403)
    $this->post('/admin/operaciones/staff/search', ['search_staff' => '1', 'name' => mb_substr($name, 0, 1), 'login_pass' => 'x', 'kensu' => '50'])->assertRedirect();
    $this->get('/admin/operaciones/staff?act=up')->assertOk();
    $this->post('/admin/operaciones/staff/csv')->assertForbidden();

    // インフォメーション: alta (la tienda es la suya aunque pida 全店舗), edición y baja
    $comment = 'QA-operaciones '.$faker->realText(50).' 👍';
    $this->post('/admin/operaciones/information', ['shop_cd' => '', 'comment' => $comment, 'staff_name' => '店長', 'officialposition' => ['主任'], 'employmentsystem' => '', 'belongpost' => ''])->assertRedirect();
    $info = DB::table('tb_information')->where('comment', 'like', 'QA-operaciones%👍')->orderByDesc('cd')->first();
    expect($info->shop_cd)->toBe($shopCd, $msg);
    $this->put("/admin/operaciones/information/{$info->cd}", ['comment' => $comment.'改', 'staff_name' => '店長'])->assertRedirect();
    $this->delete("/admin/operaciones/information/{$info->cd}")->assertRedirect();
    expect(DB::table('tb_information')->where('cd', $info->cd)->value('disp_flg'))->toBe('9', $msg);

    // 勤怠データ新規追加: inválido (salida antes de la entrada) y válido con noche que cruza el día
    $day = CarbonImmutable::parse(RECORRIDO_OPERACIONES_NOW, LegacyMonth::TIMEZONE)->subDays(mt_rand(50, 80));
    $q = ['yy' => (string) $day->year, 'mm' => (string) $day->month, 'dd' => (string) $day->day, 'shop' => (string) $shopCd];
    $entry = $q + ['user' => (string) $created->cd, 'status' => '出勤', 'shukkin_h' => '22', 'shukkin_m' => '15', 'gaishutu_h' => '', 'gaishutu_m' => '',
        'modori_h' => '', 'modori_m' => '', 'taikin_h' => '21', 'taikin_m' => '00', 'bikou' => '', 'act' => '登録'];
    $this->post('/admin/operaciones/kintai', $entry)->assertOk()->assertSee('不正な値です');
    $this->post('/admin/operaciones/kintai', ['taikin_h' => '26', 'taikin_m' => '30'] + $entry)->assertOk()->assertSee('勤怠データを新規追加しました。');
    expect(KintaiHiduke::query()->where('tb_staff_cd', $created->cd)->exists())->toBeTrue($msg);
    $this->get('/admin/operaciones/kintai?'.http_build_query($q))->assertOk()->assertSee($name);

    // 日別シフト: turno nocturno del empleado nuevo; el de otra tienda se ignora
    $start = $day->setTime(23, 0)->getTimestamp();
    $other = Staff::active()->where('shop_cd', '!=', $shopCd)->value('cd');
    $this->post('/admin/operaciones/shifts/day', ['mode' => 'update', 'shop_cd' => (string) $shopCd, 'd' => $day->format('Ymd'),
        'sch' => ["{$created->cd}_{$start}_".($start + 6 * 3600).'_0_夜勤', "{$other}_{$start}_".($start + 3600).'_0_改ざん']])->assertRedirect();
    expect(DB::table('tb_staff_shift')->where('staff_cd', $created->cd)->exists())->toBeTrue($msg)
        ->and(DB::table('tb_staff_shift')->where('staff_cd', $other)->where('shop_cd', $shopCd)->exists())->toBeFalse($msg);

    // 営業日設定 de febrero de 2028 (futuro, con 29)
    $this->put('/admin/operaciones/shop-work', ['year' => '2028', 'mon' => '2', '29' => '0', '1' => '0'])->assertRedirect();

    // Solo master: 403 para el 店長
    $this->post('/admin/operaciones/staff-groups', ['name' => 'x'])->assertForbidden();
    $this->post('/admin/operaciones/kintai/config', ['shop' => $shopCd])->assertForbidden();

    // Como master: grupo con nombre largo y emoji, ▲▼ y baja; シフト区分
    $this->get('/system/logout.php');
    loginAs('master', 'secreto1')->assertRedirect();
    $group = mb_substr(str_repeat('応援🌸', 100), 0, 200);
    $this->post('/admin/operaciones/staff-groups', ['name' => $group])->assertRedirect();
    $cd = DB::table('tb_staff_group')->where('name', $group)->value('cd');
    expect($cd)->not->toBeNull($msg);
    $this->get("/admin/operaciones/staff-groups/sort?thisCd={$cd}&kind=up")->assertRedirect();
    $this->delete("/admin/operaciones/staff-groups/{$cd}")->assertRedirect();
    $this->post('/admin/operaciones/shift-kinds', ['name' => '仕込み'.mt_rand(1, 99), 'color' => '#FF0000'])->assertRedirect();

    // 勤怠一覧: corrección de un día de una タイムカード aleatoria (noche: 22:30 → 2:15 del día siguiente) y 出勤区分 por
    // AJAX. Como el legacy, solo actualiza filas de tb_work_time que ya existen (las crea el terminal)
    $work = alAzarOperaciones(WorkTime::query()->whereIn('staff_cd', Staff::withDeleted()->where('email1', 'like', 'qa-operaciones-%')->pluck('cd')));
    $wd = $work->month()->day(mt_rand(1, $work->month()->daysInMonth()));
    $dd = "{$wd->year}/{$wd->month}/{$wd->day}";
    $this->post("/admin/operaciones/working/update?shop_cd={$work->shop_cd}&dd={$dd}&scd={$work->staff_cd}&sh=22&sm=30&th=02&tm=15&sf=出勤&sk=退社")->assertOk();
    $saved = WorkTime::query()->where('staff_cd', $work->staff_cd)->where('syukkinbi', $work->syukkinbi)->first();
    expect($saved->getDayValue('syukkin_time', $wd->day))->toBe((string) $wd->setTime(22, 30)->getTimestamp(), $msg)
        ->and($saved->getDayValue('taikin_time', $wd->day))->toBe((string) $wd->addDay()->setTime(2, 15)->getTimestamp(), $msg);
    $this->post('/system/category5/working/change_syukkin.php', ['staff_cd' => (string) $work->staff_cd, 'nengappi' => $dd, 'syukkin_flg' => '遅刻', 'syukkin_kubun' => '残業'])
        ->assertExactJson(['shukkin_flg' => '遅刻', 'shukkin_kubun' => '残業']);
    // 営業日 desde el calendario de 勤怠 (shop_work_flg=up)
    $this->post('/admin/operaciones/working/calendar', ['year' => (string) $wd->year, 'mon' => (string) $wd->month, 'shop_work_flg' => 'up', (string) $wd->day => '0'])->assertRedirect();

    // 勤怠データ編集 de una jornada aleatoria con entrada y salida: nueva salida pasada la medianoche; borrar un 外出 y la jornada
    $hiduke = alAzarOperaciones(KintaiHiduke::query()->whereIn('tb_staff_cd', Staff::withDeleted()->where('email1', 'like', 'qa-operaciones-%')->pluck('cd'))
        ->whereIn('cd', DB::table('kintai_tb_kintai')->where('kintai_flg', '2')->select('kintai_tb_hiduke_cd')));
    $records = DB::table('kintai_tb_kintai')->where('kintai_tb_hiduke_cd', $hiduke->cd)->where('disp_flg', '1')->get()->keyBy('kintai_flg');
    $hd = jornadaOperaciones($hiduke, (int) Staff::withDeleted()->find($hiduke->tb_staff_cd)->shop_cd);
    $kq = ['yy' => (string) $hd->year, 'mm' => (string) $hd->month, 'dd' => (string) $hd->day, 'shop' => (string) Staff::withDeleted()->find($hiduke->tb_staff_cd)->shop_cd, 'staff' => (string) $hiduke->tb_staff_cd];
    $this->get('/admin/operaciones/kintai/'.$hiduke->cd.'/edit?'.http_build_query($kq))->assertOk();
    $in = CarbonImmutable::createFromTimestamp((int) $records['1']->kintai_time, LegacyMonth::TIMEZONE);
    $this->put("/admin/operaciones/kintai/{$hiduke->cd}", $kq + ['act' => 'up', 'status' => '出勤', 'bikou' => '修正🌸',
        'shukkin_h' => $in->format('H'), 'shukkin_m' => $in->format('i'), 'shukkin_cd' => (string) $records['1']->cd,
        'taikin_h' => '27', 'taikin_m' => '45', 'taikin_cd' => (string) $records['2']->cd,
        'gaishutu_h_new' => '', 'gaishutu_m_new' => '', 'modori_h_new' => '', 'modori_m_new' => ''])->assertOk();
    if (isset($records['3'])) {
        $this->delete("/admin/operaciones/kintai/{$hiduke->cd}/records", $kq + ['cd' => [(string) $records['3']->cd]])->assertRedirect();
        expect(DB::table('kintai_tb_kintai')->where('cd', $records['3']->cd)->value('disp_flg'))->toBe('9', $msg);
    }
    $this->delete("/admin/operaciones/kintai/{$hiduke->cd}", $kq)->assertRedirect();
    expect(DB::table('kintai_tb_hiduke')->where('cd', $hiduke->cd)->value('disp_flg'))->toBe('9', $msg);

    // 端末パスワード変更 (inválido y válido) y 各種設定
    $config = DB::table('kintai_tb_config')->orderBy('cd')->first();
    $this->post('/admin/operaciones/kintai/password', ['shop' => (string) $config->tb_shop_cd, 'passBefore' => 'あ'])->assertOk()->assertSee('半角英数字');
    $this->post('/admin/operaciones/kintai/password', ['shop' => (string) $config->tb_shop_cd, 'passBefore' => $config->password, 'passAfter' => 'qa'.mt_rand(100, 999)])->assertRedirect();
    $status = $this->post('/admin/operaciones/kintai/config', ['shop' => (string) $config->tb_shop_cd, 'kijun_time_h' => '04', 'kijun_time_m' => '30',
        'start_time_h' => '07', 'start_time_m' => '00', 'end_time_h' => '03', 'end_time_m' => '00'])->getStatusCode();
    expect($status)->toBeLessThan(400, $msg);

    // シフト区分: edición, ▲▼ y baja; スタッフ検索項目設定; 関連付けを解除する; 月別シフト
    $kind = DB::table('tb_staff_shift_kind')->where('disp_flg', '1')->orderByDesc('cd')->first();
    $this->put("/admin/operaciones/shift-kinds/{$kind->cd}", ['name' => '改'.$kind->name, 'color' => '#00FF00'])->assertRedirect();
    $this->get("/admin/operaciones/shift-kinds/sort?thisCd={$kind->cd}&kind=up")->assertRedirect();
    $this->delete("/admin/operaciones/shift-kinds/{$kind->cd}")->assertRedirect();
    $field = DB::table('tb_koumoku')->where('tb_name', 'tb_staff')->orderBy('cd')->first();
    if ($field) {
        $this->put('/admin/operaciones/staff-fields', ['item_max_no' => 1, 'item_cd1' => $field->cd, 'item_cd3_1' => '1', 'item_cd4_1' => '1'])->assertRedirect();
    }
    $carded = Staff::active()->where('email1', 'like', 'qa-operaciones-%')->where('felica_no', 'like', '0114QA%')->first();
    if ($carded) {
        $this->delete("/admin/operaciones/staff/{$carded->cd}/card")->assertRedirect();
        expect((string) Staff::query()->find($carded->cd)->felica_no)->toBe('', $msg);
    }
    $start = $wd->setTime(22, 0)->getTimestamp();
    $this->post('/admin/operaciones/shifts/month', ['mode' => 'update', 'shop_cd' => (string) $work->shop_cd, 'staff_cd' => (string) $work->staff_cd,
        'd' => $wd->format('Ym01'), 'sch' => ["{$work->staff_cd}_{$start}_".($start + 7 * 3600).'__夜勤']])->assertRedirect();

    // CSV de staff (solo master): Shift_JIS con una línea por empleado activo encontrado
    $csv = csvOperaciones($this->post('/admin/operaciones/staff/csv'), "{$msg} CSV staff");
    expect(substr_count($csv, "\n"))->toBeGreaterThan(Staff::active()->where('email1', 'like', 'qa-operaciones-%')->count(), $msg);

    expect($errors->getArrayCopy())->toBe([], "{$msg}: errores en el log");
});
