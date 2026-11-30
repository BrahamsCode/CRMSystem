<?php

namespace App\Services\Promotions;

use App\Models\Shop;
use Illuminate\Support\Collection;

/**
 * Datos del personal conectado que usan las pantallas de promoción, como `$_SESSION['rank']`
 * y `$_SESSION['shop_cd']` del legacy. El login lo hace S1 (guard `admin`); sin usuario
 * (consola, pruebas) se comporta como master.
 */
class StaffContext
{
    public function user(): ?object
    {
        return auth('admin')->user();
    }

    /** `$_SESSION['rank'] == 'master'` */
    public function isMaster(): bool
    {
        $user = $this->user();

        return $user === null || (method_exists($user, 'isMaster') ? $user->isMaster() : (($user->rank ?? null) === 'master'));
    }

    /** `$_SESSION['shop_cd']` */
    public function shopCd(): ?int
    {
        $cd = $this->user()?->shop_cd ?? null;

        return $cd === null || $cd === '' ? null : (int) $cd;
    }

    /** Tiendas del selector (make_shop_options): todas para master, solo la propia para el resto */
    public function shops(): Collection
    {
        return Shop::query()
            ->when(! $this->isMaster(), fn ($q) => $q->where('cd', $this->shopCd()))
            ->orderBy('cd')
            ->get();
    }

    /**
     * Acceso a un envío (mailmag_master) por su cd: master, o la tienda del envío es la del personal, con el mismo
     * criterio que las listas (予定配信: 店id, リマインダ: «AND tb2.shop_cd = N» del 振分配信; 過去配信: 登録者).
     * Endurecimiento: el legacy solo filtraba las listas y abría cualquier cd escrito a mano en la URL.
     */
    public function canSeeMail(object $mail): bool
    {
        if ($this->isMaster()) {
            return true;
        }
        $shop = (string) $this->shopCd();
        $attr = fn (string $c) => (string) (method_exists($mail, 'getAttribute') ? $mail->getAttribute($c) : ($mail->{$c} ?? ''));

        return $shop !== '' && ($attr('店id') === $shop || $attr('登録者') === $shop
            || str_contains($attr('振分配信'), 'AND tb2.shop_cd = '.$shop));
    }

    /** Tienda que el personal puede usar en un formulario (master: cualquiera; resto: la suya) */
    public function canUseShop(mixed $shopCd): bool
    {
        return $this->isMaster() || (string) $shopCd === (string) $this->shopCd();
    }
}
