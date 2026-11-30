<?php

use App\Jobs\Promotions\SendMailmagJob;
use App\Mail\Promotions\PromotionMail;
use App\Services\Promotions\CouponService;
use App\Services\Promotions\MailRenderer;
use App\Services\Promotions\MailSender;
use App\Services\Promotions\PosGateway;
use App\Services\Promotions\PushTrigger;
use App\Services\Promotions\SystemDomain;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;

/*
 * §13.10 (Doc/qa/rendimiento-promocion.md): envío masivo por lotes, sin envíos dobles (candado por cd) y
 * reanudación si el proceso se corta a la mitad.
 */
beforeEach(function () {
    Mail::fake();
    Http::fake();
    config(['crm.gapi.enabled' => false]);
    $this->travelTo(Carbon::parse('2026-11-30 10:00:00', 'Asia/Tokyo'));

    DB::table('admin_master')->insert(['cd' => 1, 'domain' => 'shop.crm-s.net', 'mail_footer' => '', 'mail_send_filter' => '', 'mailmag_sended_log' => '1<>1000']);
    DB::table('tb_office')->insert(['cd' => 1, 'kaishamei' => '本社']);
    DB::table('tb_shop')->insert(['cd' => 1, 'kaishamei' => '本店', 'disp_flg' => '1']);
    DB::table('tb_customer')->insert(collect(range(1, 1200))->map(fn ($cd) => [
        'cd' => $cd, 'id' => 'V'.$cd, 'name' => '会員'.$cd, 'email1' => "v$cd@example.com", 'mailmaga_flg' => '1',
        'mailmaga_email_type' => 'パソコン', 'touroku_date' => (string) (1000 + $cd % 7), 'disp_flg' => '1', 'error_send_cnt' => 0,
    ])->all());
    DB::table('mailmag_master')->insert([
        'cd' => 300, '店id' => '1', '登録者' => '1', 'タイトル' => '{名前}様', 'pc内容' => '本文', '配信日' => '2026/11/30', '配信日時' => '2026/11/30 10:00',
        '配信状況' => '1', '画像有無' => '0', '振分配信' => "WHERE disp_flg = '1'", 'type_flg' => '', 'search_display' => '全員',
    ]);
});

/** MailSender que falla (como un proceso que muere) al llegar a $cutAt correos */
function cortarEn(int $cutAt): MailSender
{
    return new class(app(MailRenderer::class), app(SystemDomain::class), app(CouponService::class), app(PosGateway::class), app(PushTrigger::class), $cutAt) extends MailSender
    {
        private int $sent = 0;

        public function __construct($r, $d, $c, $p, $t, private int $cutAt)
        {
            parent::__construct($r, $d, $c, $p, $t);
        }

        protected function deliver(PromotionMail $mail, string $to): bool
        {
            if ($this->cutAt > 0 && $this->sent >= $this->cutAt) {
                throw new RuntimeException('corte simulado');
            }
            $this->sent++;

            return parent::deliver($mail, $to);
        }
    };
}

function destinatarios(): array
{
    $to = [];
    Mail::assertSent(PromotionMail::class, function (PromotionMail $m) use (&$to) {
        $to[] = $m->to[0]['address'];

        return true;
    });

    return $to;
}

it('envía por lotes en el orden del legacy, una vez a cada socio, con pocas consultas', function () {
    DB::enableQueryLog();
    $counts = app(MailSender::class)->send(300);

    $to = destinatarios();
    expect($counts['total'])->toBe(1200)->and(count($to))->toBe(1200)->and(count(array_unique($to)))->toBe(1200)
        // touroku_date DESC, cd DESC
        ->and($to[0])->toBe('v1196@example.com')
        // 1 lista de cd + 3 lotes de 500 + log de enviados: sin consultas por correo a admin_master
        ->and(collect(DB::getQueryLog())->filter(fn ($q) => str_contains($q['query'], 'admin_master'))->count())->toBeLessThan(5)
        ->and(DB::table('mailmag_master')->where('cd', 300)->value('配信総数'))->toBe(1200)
        ->and(Cache::has('promocion:send-progress:300'))->toBeFalse();
});

it('si se corta a la mitad, volver a enviarlo sigue donde se quedó sin repetir a nadie', function () {
    expect(fn () => cortarEn(700)->send(300))->toThrow(RuntimeException::class, 'corte simulado');
    expect(count(destinatarios()))->toBe(700)
        ->and(Cache::get('promocion:send-progress:300')['done'])->toBe(700);

    // `php artisan promocion:send-mail 300` o el reintento de la cola
    $this->artisan('promocion:send-mail', ['cd' => 300])->assertSuccessful();

    $to = destinatarios();
    expect(count($to))->toBe(1200)->and(count(array_unique($to)))->toBe(1200)
        ->and(DB::table('mailmag_master')->where('cd', 300)->value('配信総数'))->toBe(1200)
        ->and(DB::table('mailmag_master')->where('cd', 300)->value('send_count'))->toBe(1)
        ->and(Cache::has('promocion:send-progress:300'))->toBeFalse();
});

it('no manda el mismo envío dos veces a la vez', function () {
    $lock = Cache::lock('promocion:send-mail:300', 60);
    $lock->get();

    expect(app(MailSender::class)->send(300))->toBeFalse();
    Mail::assertNothingSent();
    $lock->release();
});

it('si el proceso murió con el candado tomado, reanuda cuando su punto de control lleva 5 min parado', function () {
    expect(fn () => cortarEn(300)->send(300))->toThrow(RuntimeException::class);
    // Como un kill: el candado no se soltó
    Cache::lock('promocion:send-mail:300', 6 * 3600)->get();

    expect(app(MailSender::class)->send(300))->toBeFalse();
    expect(count(destinatarios()))->toBe(300);

    $this->travel(6)->minutes();
    expect(app(MailSender::class)->send(300)['total'])->toBe(1200);
    $to = destinatarios();
    expect(count($to))->toBe(1200)->and(count(array_unique($to)))->toBe(1200);
});

it('despacha el envío inmediato después de responder con sync y a la cola si hay worker', function () {
    Bus::fake();
    SendMailmagJob::dispatchForSend(300);
    Bus::assertDispatchedAfterResponse(SendMailmagJob::class);

    config(['queue.default' => 'database']);
    Bus::fake();
    SendMailmagJob::dispatchForSend(300);
    Bus::assertDispatched(SendMailmagJob::class);
    Bus::assertNotDispatchedAfterResponse(SendMailmagJob::class);
    expect((new SendMailmagJob(300))->timeout)->toBe(3600);
});
