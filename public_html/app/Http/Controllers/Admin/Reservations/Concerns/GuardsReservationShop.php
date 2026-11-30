<?php

namespace App\Http\Controllers\Admin\Reservations\Concerns;

use Illuminate\Support\Facades\DB;

/**
 * Acceso entre tiendas en el 予約表 (endurecimiento S2): un no master solo toca reservas (`tb_yoyaku`) y personal
 * de su tienda. El legacy (ajax_yoyaku_register.php, ajax_move_objs.php, ajax_time_table.php,
 * ajax_related_customer.php…) leía y cambiaba por cd sin mirar la tienda, aunque sus pantallas solo mostraban la
 * de la sesión. La tienda de una reserva es la del empleado de su franja (`tb_yoyaku_uketsuke_day.tb_staff_cd`).
 * Requiere SelectsLegacyShop.
 */
trait GuardsReservationShop
{
    /** ¿La reserva es de otra tienda (o no existe) para un no master? */
    protected function reservationOutsideShop(int $reservationCd): bool
    {
        if ($this->isMasterUser()) {
            return false;
        }

        return ! DB::table('tb_yoyaku as tb1')
            ->join('tb_yoyaku_uketsuke_day as tb2', 'tb1.tb_yoyaku_uketsuke_day_cd', '=', 'tb2.cd')
            ->join('tb_staff as tb3', 'tb2.tb_staff_cd', '=', 'tb3.cd')
            ->where('tb1.cd', $reservationCd)
            ->where('tb3.shop_cd', (int) $this->sessionShopCd())
            ->exists();
    }

    /** ¿El empleado es de otra tienda (o no existe) para un no master? */
    protected function staffOutsideShop(int $staffCd): bool
    {
        return ! $this->isMasterUser()
            && ! DB::table('tb_staff')->where('cd', $staffCd)->where('shop_cd', (int) $this->sessionShopCd())->exists();
    }
}
