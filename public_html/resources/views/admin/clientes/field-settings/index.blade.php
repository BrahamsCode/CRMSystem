{{-- Legacy: system/category1/customer/form_config.php (表示・検索・CSV項目設定) + system/inc/check_select.php.
     Variables:
       $siteName           nombre del sitio (<title>)
       $koumokuItems       filas de tb_koumoku (tb_name = 'tb_customer', ORDER BY rank, cd): cd, tb_koumoku_name,
                           koumoku_disp (表示), koumoku_check (必須), mail_mag_select (検索), koumoku_select (CSV)
       $applicationUseFlg  bool: admin_master.application_use_flg = 1 (muestra マイコレ使用, ポイント失効日, 失効ポイント)
       $customCategories   colección de ['category' => CustomCategory, 'fields' => colección de CustomField]: categorías de
                           clientes visibles (hyouji_flg = '1') de un solo registro, con sus campos (disp_flg <> '9', ORDER BY rank)
     UI moderna (S4 en préstamo de S2): una fila por 項目 con las 4 columnas de la leyenda (antes rejilla de 3 por fila con
     bgcolor); mismos names, ids y valores (item_cd1..4_N, item_cd_N, tb_search_form_*_N, item_max_no, send_search_form_max). --}}
@extends('layouts.legacy')

@section('menu', 'clientes')
@section('title', '表示・検索・CSV項目設定 - ' . $siteName)

@php
    // El legacy compara con == 1 (cadena numérica)
    $on = fn ($v) => is_numeric($v) && $v == 1;
    $fixedItems = ['顧客番号', '登録店舗', '情報変更日', '会員登録日', '顧客グループ', '年齢', '登録区分', '端末登録', '端末機ID',
        'スタンプ数', '不達配信数', 'ポイント', '金額ランク（今回）', '金額ランク（前回）', '来店ランク（今回）', '来店ランク（前回）'];
    $appItems = ['ポイント失効日', '失効ポイント', 'マイコレ使用'];
    $itemMax = count($koumokuItems);
    $searchFormNum = 0;
@endphp

@section('content')
@php
    // Casilla dentro de .ui-check (mismo name/id/value que el legacy; el texto solo para lectores de pantalla)
    $check = fn (string $name, string $id, bool $checked, string $label) => '<label class="ui-check m-0"><input type="checkbox" name="' . e($name) . '" id="' . e($id) . '" value="1"' . ($checked ? ' checked="checked"' : '') . ' /><span class="sr-only">' . e($label) . '</span></label>';
    $legendHead = fn (string $variant, string $text) => '<span class="ui-badge ui-badge--' . $variant . ' whitespace-nowrap">' . e($text) . '</span>';
@endphp
<form method="post" name="form1" id="form1" class="form" action="{{ route('admin.clientes.field-settings.update') }}">
@csrf
<x-ui.card title="表示・検索・CSV項目設定" description="顧客情報">

<p class="mb-3 text-sm text-muted"><em>※</em>登録時表示項目を数多く設定すると、携帯機種によっては表示がおかしくなることがあるので、ご注意ください。</p>

<h3 class="mt-2 mb-2 font-semibold">基本情報</h3>
<x-ui.table class="mb-6">
<x-slot:head><tr>
	<th scope="col"><span class="sr-only">項目</span></th>
	<th scope="col" class="text-center">{!! $legendHead('info', '携帯登録時表示項目') !!}</th>
	<th scope="col" class="text-center">{!! $legendHead('danger', '携帯登録時必須項目') !!}</th>
	<th scope="col" class="text-center">{!! $legendHead('success', '検索条件項目') !!}</th>
	<th scope="col" class="text-center">{!! $legendHead('warning', 'CSV出力項目') !!}</th>
</tr></x-slot:head>
@foreach ($koumokuItems as $x => $item)
@php
    $no = $x + 1;
    $name = (string) $item->tb_koumoku_name;
    $isApp = in_array($name, $appItems, true);
@endphp
{{-- Sin application_use_flg el legacy ocultaba las casillas de ポイント失効日, 失効ポイント y マイコレ使用 (los campos se envían igual) --}}
<tr @if ($isApp && ! $applicationUseFlg) class="hidden" @endif>
	<th scope="row" class="font-normal">{{ $name }}</th>
@if ($name === 'メルマガ区分')
	<td class="text-center">{!! $check('item_cd1_' . $no, 'item_cd1_' . $no, $on($item->koumoku_disp), $name . ' 携帯登録時表示項目') !!}</td>
	<td colspan="2" class="text-center">必須<input type="hidden" name="item_cd2_{{ $no }}" id="item_cd2_{{ $no }}" value="1" /><input type="hidden" name="item_cd3_{{ $no }}" id="name_kana" value="1" /></td>
	<td class="text-center">{!! $check('item_cd4_' . $no, 'item_cd4_' . $no, $on($item->koumoku_select), $name . ' CSV出力項目') !!}<input type="hidden" name="item_cd_{{ $no }}" value="{{ $item->cd }}" /></td>
@elseif (in_array($name, $fixedItems, true) || $isApp)
	<td class="text-center"><input type="hidden" name="item_cd1_{{ $no }}" id="item_cd1_{{ $no }}" value="" /><span class="text-muted" aria-hidden="true">—</span></td>
	<td class="text-center"><input type="hidden" name="item_cd2_{{ $no }}" id="item_cd2_{{ $no }}" value=""/><span class="text-muted" aria-hidden="true">—</span></td>
	<td class="text-center">{!! $check('item_cd3_' . $no, 'item_cd3_' . $no, $on($item->mail_mag_select), $name . ' 検索条件項目') !!}</td>
	<td class="text-center">{!! $check('item_cd4_' . $no, 'item_cd4_' . $no, $on($item->koumoku_select), $name . ' CSV出力項目') !!}<input type="hidden" name="item_cd_{{ $no }}" value="{{ $item->cd }}" /></td>
@else
	<td class="text-center">{!! $check('item_cd1_' . $no, 'item_cd1_' . $no, $on($item->koumoku_disp), $name . ' 携帯登録時表示項目') !!}</td>
	<td class="text-center">{!! $check('item_cd2_' . $no, 'item_cd2_' . $no, $on($item->koumoku_check), $name . ' 携帯登録時必須項目') !!}</td>
	<td class="text-center">{!! $check('item_cd3_' . $no, 'item_cd3_' . $no, $on($item->mail_mag_select), $name . ' 検索条件項目') !!}</td>
	<td class="text-center">{!! $check('item_cd4_' . $no, 'item_cd4_' . $no, $on($item->koumoku_select), $name . ' CSV出力項目') !!}<input type="hidden" name="item_cd_{{ $no }}" value="{{ $item->cd }}" /></td>
@endif
</tr>
@endforeach
</x-ui.table>

@foreach ($customCategories as $block)
{{-- name guardado con get_form2() (entidades ya escapadas): se imprime tal cual, como el legacy --}}
<h3 class="mt-2 mb-2 font-semibold">{!! $block['category']->name !!}</h3>
<x-ui.table class="mb-6">
<x-slot:head><tr>
	<th scope="col"><span class="sr-only">項目</span></th>
	<th scope="col" class="text-center">{!! $legendHead('info', '管理画面登録時表示項目') !!}</th>
	<th scope="col" class="text-center">{!! $legendHead('danger', '管理画面登録時必須項目') !!}</th>
	<th scope="col" class="text-center">{!! $legendHead('success', '検索条件項目') !!}</th>
	<th scope="col" class="text-center">{!! $legendHead('warning', 'CSV出力項目') !!}</th>
</tr></x-slot:head>
@foreach ($block['fields'] as $field)
<tr>
	<th scope="row" class="font-normal">
		{!! $field->name !!}
@if (in_array($field->form_type, ['画像とテキスト', '画像', 'テーブル'], true))
		<br /><span class="text-xs text-danger">PC版のみ編集可</span>
@endif
	</th>
	<td class="text-center">
		<select name="tb_search_form_disp_{{ $searchFormNum }}" id="tb_search_form_disp_{{ $searchFormNum }}" class="ui-select w-auto" aria-label="管理画面登録時表示項目">
			<option value="2"@if ($field->hyouji_flg == '2') selected @endif>管理画面のみ</option>
			<option value="1"@if ($field->hyouji_flg == '1') selected @endif>管理・携帯 両画面</option>
			<option value=""@if ($field->hyouji_flg == '') selected @endif>非表示</option>
		</select>
	</td>
	<td class="text-center"><label class="ui-check m-0"><input type="checkbox" name="tb_search_form_hissu_{{ $searchFormNum }}" id="tb_search_form_hissu_{{ $searchFormNum }}" value="1"@if ($on($field->hissu)) checked="checked"@endif /><span class="sr-only">管理画面登録時必須項目</span></label></td>
	<td class="text-center"><label class="ui-check m-0"><input type="checkbox" name="tb_search_form_search_{{ $searchFormNum }}" id="tb_search_form_search_{{ $searchFormNum }}" value="1"@if ($on($field->serach_flg)) checked="checked"@endif /><span class="sr-only">検索条件項目</span></label></td>
	<td class="text-center"><label class="ui-check m-0"><input type="checkbox" name="tb_search_form_csv_{{ $searchFormNum }}" id="tb_search_form_csv_{{ $searchFormNum }}" value="1"@if ($on($field->csv_flg)) checked="checked"@endif /><span class="sr-only">CSV出力項目</span></label>
		<input type="hidden" name="tb_search_form_cd_{{ $searchFormNum }}" id="tb_search_form_cd_{{ $searchFormNum }}" value="{{ $field->cd }}" />
	</td>
</tr>
@php $searchFormNum++; @endphp
@endforeach
</x-ui.table>
@endforeach
<input type="hidden" name="send_search_form_max" id="send_search_form_max" value="{{ $searchFormNum }}" />

<x-slot:footer>
<input type="hidden" name="item_max_no" value="{{ $itemMax }}">
<input type="hidden" name="act" value="up">
<x-ui.button variant="primary" type="submit" name="enter" id="enter" value="この内容で変更する">この内容で変更する</x-ui.button>
</x-slot:footer>
</x-ui.card>
</form>
@endsection
