{{-- Legacy: bloque repetido en system/category1/inc/detail_tab9.php y detail_tabcustom.php
     (filas <tr>/<th>/<td> de los campos de tb_search_form de una categoría, con disp_column columnas).
     UI moderna: rejilla <dl> con disp_column columnas (máx. 3) desde sm; en el móvil, una columna.
     El campo テーブル ocupa toda la fila y se desplaza dentro de su caja.
     Variables:
       $fields   (lista de campos tb_search_form con hyouji_flg IN ('1','2') ordenados por rank; claves: name, form_type, unit, comment,
                  html = salida de createform_confirm() del legacy con el valor de tb_customer_sub ya cargado)
       $baseCnt  (int: tb_search_cate.disp_column) --}}
@php
    // Clases literales para que Tailwind las genere
    $gridCols = match (true) {
        (int) $baseCnt >= 3 => 'sm:grid-cols-2 lg:grid-cols-3',
        (int) $baseCnt == 2 => 'sm:grid-cols-2',
        default => '',
    };
@endphp
<dl class="grid grid-cols-1 gap-x-6 gap-y-4 {{ $gridCols }}">
@foreach ($fields as $field)
	<div class="min-w-0{{ $field['form_type'] == 'テーブル' ? ' col-span-full' : '' }}">
		<dt class="text-xs font-medium text-muted">{{ $field['name'] }}</dt>
		<dd class="mt-0.5 break-words{{ $field['form_type'] == 'テーブル' ? ' max-w-full overflow-x-auto' : '' }}">
{{-- createform_confirm(): HTML generado por el sistema que el legacy imprimía sin escapar --}}
{!! $field['html'] !!}
@if ($field['unit'])
@if ($field['form_type'] == '起算日')
<br />※検索は年数の範囲を指定します。（{{ $field['unit'] }}）<br />
@elseif ($field['form_type'] == 'テーブル')
{{-- テーブルの場合は単位を出さない。 --}}
@else
{{ $field['unit'] }}<br />
@endif
@endif
	<!--{!! nl2br(e($field['comment'])) !!}-->
		</dd>
	</div>
@endforeach
</dl>
