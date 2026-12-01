<?php

namespace App\Services\Customers;

/**
 * Texto plano de columnas que el legacy guarda con get_form2() (htmlspecialchars), como tb_shop.kaishamei.
 * Las vistas de clientes, ventas y reservas pintan esos nombres con {{ }}: sin decodificar antes saldrían
 * escapados dos veces («S&amp;amp;T»). Igual que LegacyUi::currentShopName() y Staff::loginUserName() (S5, 7aba4f1).
 * Con un valor ya plano no cambia nada (salvo un «&amp;» escrito a mano, que el legacy tampoco distinguía).
 */
class LegacyPlain
{
    public static function text(mixed $value): string
    {
        if (is_array($value) || is_object($value) || $value === null) {
            return '';
        }

        return html_entity_decode((string) $value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }
}
