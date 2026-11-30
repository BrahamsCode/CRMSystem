<?php

namespace App\Models\Sales;

use App\Models\Concerns\LegacyTimestamps;
use App\Models\LegacyModel;
use Illuminate\Database\Eloquent\Builder;

/**
 * Producto (商品管理, `sales_items`). A diferencia de las `tb_*`: `cd` es serial propio
 * (no `hatuban`), `touroku_date`/`update_date` son enteros y el borrado lógico es `disp_flg = 0`
 * (no 9). `available_shop_cds` es un `int[]` de PostgreSQL.
 */
class SalesItem extends LegacyModel
{
    use LegacyTimestamps;

    public $incrementing = true;

    protected $table = 'sales_items';

    protected $casts = [
        'cd' => 'integer',
        'disp_flg' => 'integer',
        'hyouji_flg' => 'integer',
        'is_exchangeable_of_point' => 'integer',
        'number_of_points_exchanged' => 'integer',
    ];

    protected $attributes = ['disp_flg' => 1];

    protected static function booted(): void
    {
        // Como SalesItem::getList() del legacy: solo disp_flg = 1
        static::addGlobalScope('visible', fn (Builder $query) => $query->where('sales_items.disp_flg', 1));
    }

    /**
     * Producto visible por su `cd` de la URL o del formulario. `sales_items.cd` es `integer`: un valor que no cabe
     * (o no es un número) no existe, en vez de un error de PostgreSQL (recorrido con datos aleatorios, S2).
     */
    public static function findByCd(mixed $cd): ?self
    {
        $cd = is_int($cd) ? (string) $cd : (is_string($cd) ? trim($cd) : '');
        if (! preg_match('/^\d{1,10}$/', $cd) || (int) $cd > 2147483647) {
            return null;
        }

        return static::query()->find((int) $cd);
    }

    /** Borrado lógico del legacy (`ajax_list_delete.php`): disp_flg = 0 */
    public function markDeleted(): bool
    {
        return $this->forceFill(['disp_flg' => 0])->save();
    }

    /** `available_shop_cds` ('{1,2}') como array de enteros */
    public function availableShopCds(): array
    {
        $raw = trim((string) $this->getRawOriginal('available_shop_cds', $this->attributes['available_shop_cds'] ?? ''), '{}');

        return $raw === '' ? [] : array_map('intval', explode(',', $raw));
    }

    public function setAvailableShopCds(array $cds): void
    {
        $this->attributes['available_shop_cds'] = '{' . implode(',', array_map('intval', $cds)) . '}';
    }
}
