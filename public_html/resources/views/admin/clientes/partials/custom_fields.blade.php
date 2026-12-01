{{-- Legacy: bloque "カスタマイズ" de system/category1/inc/customer_new.php (modo 'input')
     y de customer_new_confirm.php (modo 'confirm'): un <fieldset> por categoría (tb_search_cate) con sus campos (tb_search_form).
     Variables:
       $categories  colección de tb_search_cate (category='category1', disp_flg<>'9', hyouji_flg='1', record_type vacío, ORDER BY rank);
                    cada una con: cd, name, disp_column y 'forms' = sus tb_search_form (disp_flg<>'9', hyouji_flg IN ('1','2'), ORDER BY rank)
                    con: cd, name, hissu, form_type, style_class, flds_row, flds_col, titles, data, unit, comment
       $values      array de valores por nombre de campo (ver partials/custom_field)
       $mode        'input' | 'confirm'
       $menuItems   filas de tb_yoyaku_koumoku_master para form_type 'メニュー項目' (opcional)
     En modo 'input' muestra el error de validación de "form{cd}" como el legacy (<br /><font color=red>…</font>). --}}
@foreach ($categories as $category)
@php
    $forms = collect($category['forms'] ?? [])->values();
    $formMax = $forms->count();
    $baseCnt = (int) ($category['disp_column'] ?? 0);
    $cnt = 1;
@endphp
<!--カスタマイズ情報table start-->

<fieldset class="mb-6 min-w-0">
<legend class="mb-3 font-heading text-base font-semibold text-ink">{{ $category['name'] }}</legend>
<div class="grid grid-cols-1 gap-x-6 gap-y-4 sm:grid-cols-2">
@foreach ($forms as $row => $form)
@php
    // ラベルの値を設定
    $formLabelName = match (true) {
        in_array($form['form_type'], ['起算日', '年', '年月', '年月日'], true) => 'form'.$form['cd'].'yyy',
        $form['form_type'] === 'ラジオボタン' => 'form'.$form['cd'].'0',
        $form['form_type'] === 'チェックボックス' => 'form'.$form['cd'].'_0',
        default => 'form'.$form['cd'],
    };
@endphp
	<div class="min-w-0{{ in_array($form['form_type'], ['テーブル', 'メニュー項目', 'テキストエリア'], true) ? ' sm:col-span-2' : '' }}">
	<div class="mb-1 block text-xs font-medium text-muted"><label for="{{ $mode === 'input' ? $formLabelName : 'bikou' }}">{{ $form['name'] }}@if ($form['hissu'] == '1')<em>※</em>@endif</label></div>
	<div>
@include('admin.clientes.partials.custom_field', ['field' => $form, 'values' => $values, 'mode' => $mode, 'menuItems' => $menuItems ?? []])
@if ($form['unit'] ?? '')
@if ($form['form_type'] === '起算日')
<br />※検索は年数の範囲を指定します。（{{ $form['unit'] }}）<br />
@elseif ($form['form_type'] === 'テーブル')
{{-- テーブルの場合は単位を出さない。 --}}
@else
{{ $form['unit'] }}<br />
@endif
@endif
@if ($mode === 'input')
{{-- comment: texto configurado por el administrador; el legacy lo imprimía sin escapar (nl2br) --}}
{!! nl2br((string) ($form['comment'] ?? '')) !!}
@error('form'.$form['cd'])
<p class="ui-field__error" role="alert">{{ $message }}</p>
@enderror
@else
<!--{!! nl2br((string) ($form['comment'] ?? '')) !!}-->
@endif
	</div>
	</div>
@endforeach
</div>
</fieldset>

<!--カスタマイズ情報table end-->
@endforeach
