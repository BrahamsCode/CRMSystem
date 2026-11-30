<?php

namespace App\Jobs\Promotions;

use App\Services\Promotions\MailSender;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Envío inmediato de una お知らせ (el legacy lanzaba mail_mag/mailsoushin.php en segundo plano con exec).
 *
 * §13.10 (Doc/qa/rendimiento-promocion.md): 50.000 destinatarios tardan ~6 min. Con una cola real (`database` y
 * `queue:work`) el worker no debe cortarlo: $timeout de 1 h (DB_QUEUE_RETRY_AFTER debe ser mayor, p. ej. 3900).
 * Si el proceso muere, el reintento sigue donde se quedó (punto de control de MailSender) y el candado por cd
 * evita dos envíos a la vez: reintentar es seguro.
 */
class SendMailmagJob implements ShouldQueue
{
    use Queueable;

    public int $timeout = 3600;

    public int $tries = 3;

    public int $backoff = 60;

    public function __construct(public int $mailmagCd) {}

    public function handle(MailSender $sender): void
    {
        $sender->send($this->mailmagCd);
    }

    /**
     * Con QUEUE_CONNECTION=sync, después de responder (como el exec en segundo plano del legacy); con una cola
     * real, al worker (no se ata al proceso web ni a su max_execution_time).
     */
    public static function dispatchForSend(int $mailmagCd): void
    {
        if (config('queue.default') === 'sync') {
            self::dispatch($mailmagCd)->afterResponse();

            return;
        }
        self::dispatch($mailmagCd);
    }
}
