{{-- Legacy: system/category1/customer/search_form_list.php (『カテゴリー』 検索フォーム部品設定一覧).
     Variables:
       $siteName    nombre del sitio (<title>)
       $category    CustomCategory (pcd); record_type '' muestra la columna メルマガ置き換え
       $items       campos de la página (CustomField, disp_flg = '1', ORDER BY rank)
       $total, $page, $kensu, $from, $maxPage   paginación como el legacy (10 por defecto)
       $kensuParam  kensu tal como llegó en la URL
       $menuItems   menús para la vista previa del tipo メニュー項目 (CustomerFormService::menuItems)
     Vista previa: partials/custom_field (createform_request) sin valores.
     Diferencias: el título lleva el nombre de la categoría (en el legacy PHP 8 salía 『』); ▲▼ por POST (#sort_row).
     UI moderna (préstamo S1, P3): mismos formularios (form_cnt, update_row, sort_row), campos y JS; la vista previa usa el parcial de S2 sin tocar. --}}
@extends('layouts.legacy')

@section('menu', 'clientes')

@php
    $categoryName = html_entity_decode((string) $category->name, ENT_COMPAT | ENT_HTML401, 'UTF-8');
    $pageTitle = '『' . $categoryName . '』 検索フォーム部品設定';
    $listUrl = fn (int $p) => route('admin.clientes.custom-fields', [$category->cd, 'page' => $p, 'pcd' => $category->cd, 'kensu' => $kensu]);
    $count = count($items);
    $recordTypeNormal = (string) $category->record_type === '';
@endphp

@section('title', $pageTitle . '一覧 - ' . $siteName)

@section('js')
<script type="text/javascript">
//表示件数
function kensuSet(parts){
location=parts.options[parts.selectedIndex].value;
}

// 並び順入れ替え (▲▼)
function sortRow(cd, rank, kind){
	var f = document.getElementById('sort_row');
	f.thisCd.value = cd;
	f.thisRow.value = rank;
	f.kind.value = kind;
	f.submit();
}
</script>
@endsection

@section('content')
<x-ui.tabs active="list" :tabs="['new' => ['label' => $pageTitle . '新規追加', 'href' => route('admin.clientes.custom-fields.create', $category->cd)], 'list' => ['label' => $pageTitle . '登録一覧', 'href' => route('admin.clientes.custom-fields', [$category->cd, 'page' => $page, 'kensu' => $kensu, 'se_flg' => 1, 'act' => 'up'])]]" />

<x-ui.card :title="$pageTitle . '一覧'" :description="$total > 0 ? ($from + 1) . '件～' . min($from + $kensu, $total) . '件目/' . $total . '件中' : null">
<x-slot:actions>
<x-ui.button size="sm" variant="ghost" icon="chevron-left" :href="route('admin.clientes.custom-categories')">カテゴリ登録一覧へ戻る</x-ui.button>
@if ($total > 0)
<form method="post" name="form_cnt" id="form_cnt" action="{{ route('admin.clientes.custom-fields', $category->cd) }}" class="flex items-center gap-2">
<label for="kensu_act" class="text-muted text-sm">表示件数</label>
<select name="kensu_act" id="kensu_act" class="ui-select w-auto" onchange="kensuSet(this)">
@for ($srow = 10; $srow < 60; $srow += 10)
<option value="{{ route('admin.clientes.custom-fields', [$category->cd, 'kensu' => $srow, 'pcd' => $category->cd, 'page' => $page]) }}"@if ($srow == $kensuParam) selected @endif>{{ $srow }}</option>
@endfor
</select>
</form>
@endif
</x-slot:actions>

@if ($total > 0)
<form method="post" name="update_row" id="update_row" action="{{ route('admin.clientes.custom-fields.flags', $category->cd) }}">
@csrf
<p class="crm-legend mb-3"><span class="crm-legend__item crm-col-hissu">■</span>…必須項目　<span class="crm-legend__item crm-col-search">■</span>…検索条件項目</p>

<x-ui.table>
<x-slot:head><tr>
<th scope="col"><span class="sr-only">No</span></th>
<th scope="col">検索カテゴリー名</th>
<th scope="col">フォームタイプ</th>
<th scope="col">プレビュー</th>
<th scope="col" class="crm-col-hissu">必須</th>
<th scope="col" class="crm-col-search">検索</th>
@if ($recordTypeNormal)
<th scope="col">メルマガ<br/>置き換え</th>
@endif
<th scope="col">表示</th>
<th scope="col">情報更新</th>
<th scope="col">並び</th>
</tr></x-slot:head>
@foreach ($items as $row => $field)
<tr>
<td class="tnum text-faint">{{ $from + 1 + $row }}<input type="hidden" name="cd{{ $row }}" value="{{ $field->cd }}"></td>
{{-- name/unit/comment guardados con get_form2(): se imprimen tal cual, como el legacy --}}
<td class="font-bold">{!! $field->name !!}</td>
<td class="whitespace-nowrap"><x-ui.badge plain>{{ $field->form_type }}</x-ui.badge></td>
<td class="crm-legacy-preview">
@if ($field->form_type === 'テーブル')<div class="max-w-[400px] overflow-x-auto">@endif
@include('admin.clientes.partials.custom_field', ['field' => $field->getAttributes(), 'values' => [], 'mode' => 'input', 'menuItems' => $menuItems])
@if ($field->form_type === 'テーブル')</div>@endif
@if ($field->unit)
@if ($field->form_type === '起算日')
<br />※検索は年数の範囲を指定します。（{!! $field->unit !!}）<br />
@elseif ($field->form_type !== 'テーブル')
{!! $field->unit !!}<br />
@endif
@endif
<span class="text-faint text-sm">{!! nl2br((string) $field->comment) !!}</span></td>
<td class="crm-col-hissu"><label class="ui-check"><input type="checkbox" name="hissu{{ $row }}" value="1"@if ($field->hissu) checked @endif><span class="sr-only">必須</span></label></td>
<td class="crm-col-search"><label class="ui-check"><input type="checkbox" name="serach_flg{{ $row }}" value="1"@if ($field->serach_flg) checked @endif><span class="sr-only">検索</span></label></td>
@if ($recordTypeNormal)
<td>
@if ($field->form_type !== 'テーブル' && $field->form_type !== 'メニュー項目')
<label class="ui-check"><input type="checkbox" name="mail_word_flg{{ $row }}" value="1"@if ($field->mail_word_flg == '1') checked @endif><span class="sr-only">メルマガ置き換え</span></label>
@endif
</td>
@endif
<td>
<label for="hyouji_flg{{ $row }}" class="sr-only">表示</label>
<select name="hyouji_flg{{ $row }}" id="hyouji_flg{{ $row }}" class="ui-select w-auto">
<option value="2"@if ($field->hyouji_flg == '2') selected @endif>管理画面のみ</option>
<option value="1"@if ($field->hyouji_flg == '1') selected @endif>管理・携帯 両画面</option>
<option value=""@if ($field->hyouji_flg == '') selected @endif>非表示</option>
</select>
</td>
<td><x-ui.button size="sm" variant="ghost" icon="pencil" :href="route('admin.clientes.custom-fields.edit', [$field->cd, 'page' => $page, 'pcd' => $category->cd, 'kensu' => $kensu])">詳細</x-ui.button></td>
<td>
<div class="crm-rank">
<span class="tnum">{{ $field->rank }}</span>
@if ($row > 0 || $page != 1)
<a href="#" class="crm-rank__btn" onclick="sortRow({{ $field->cd }}, {{ (int) $field->rank }}, 'up'); return false;" aria-label="上へ">▲</a>
@endif
@if ($page != $maxPage || $row < $count - 1)
<a href="#" class="crm-rank__btn" onclick="sortRow({{ $field->cd }}, {{ (int) $field->rank }}, 'down'); return false;" aria-label="下へ">▼</a>
@endif
</div>
</td>
</tr>
@endforeach
</x-ui.table>

<div class="ui-actions mt-4">
<input type="hidden" name="act" value="update">
<input type="hidden" name="update_max" value="{{ $count }}">
<input type="hidden" name="pcd" value="{{ $category->cd }}">
<input type="hidden" name="page" value="{{ $page }}">
<input type="hidden" name="kensu" value="{{ $kensuParam }}">
<x-ui.button variant="primary" type="submit" value="チェックした情報を更新する" icon="check">チェックした情報を更新する</x-ui.button>
</div>
</form><!--update_row-->

<ul class="btnBox2">
@include('admin.clientes.settings.pager', ['pageUrl' => $listUrl])
</ul>
@else
<x-ui.empty icon="layers" title="該当する情報がみつかりません。">
<x-ui.button variant="primary" icon="plus" :href="route('admin.clientes.custom-fields.create', $category->cd)">⇒新規追加する</x-ui.button>
</x-ui.empty>
@endif
</x-ui.card>

{{-- ▲▼: el legacy recargaba la lista por GET con thisCd/thisRow/kind; aquí va por POST --}}
<form method="post" name="sort_row" id="sort_row" action="{{ route('admin.clientes.custom-fields.sort', $category->cd) }}" class="displayNone">
@csrf
<input type="hidden" name="thisCd" value="">
<input type="hidden" name="thisRow" value="">
<input type="hidden" name="kind" value="">
<input type="hidden" name="page" value="{{ $page }}">
<input type="hidden" name="kensu" value="{{ $kensuParam }}">
</form>
@endsection
