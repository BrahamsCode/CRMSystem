<?php

namespace App\Http\Controllers\Admin\Terminales\Concerns;

use Illuminate\Http\Exceptions\HttpResponseException;

/**
 * Edición de un 素材 / プログラム / ディスプレイ de otra tienda: como *_update.php del legacy
 * (`if ($data_array['tb_shop_cd'] != $_SESSION['shop_cd']) header("Location: ../index.php")`), vuelve a la
 * portada de 端末管理 en lugar de un 404. El detalle enseña 「編集する」 también en esos registros.
 * Si el registro no existe, 404.
 */
trait RejectsForeignShop
{
    /** @return never */
    protected function rejectForeignShop(?object $found): never
    {
        abort_if($found === null, 404);

        throw new HttpResponseException(redirect()->route('legacy.nucleo.category-top.7.index'));
    }
}
