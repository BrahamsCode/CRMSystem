{{--
	DM発行 — legacy: system/category3/dm/customer_list.php
	Variables: las de CustomerSearchForm::viewData() (parcial search_set1 de S2) + $kensu, $searchUniqid,
	$result (null o DmCustomerList::page(): total, maxPage, page, from, last, rows)
	UI moderna (paso 1): x-ui.card/table/pager; mismos form_search, kensuSet y form1 (target=_blank).
	La búsqueda viaja como `search_uniqid` (antes `wherestr` con SQL en la sesión y en el formulario).
--}}
@extends('layouts.legacy')

@section('menu', 'promocion')

@section('title', 'DM発行 - ' . $siteName)

@section('css')
<link rel="stylesheet" type="text/css" href="{{ asset('legacy/system/plugin/ui-datepicker/ui.datepicker.css') }}" />
<link rel="stylesheet" type="text/css" href="{{ asset('legacy/system/plugin/myflexselect/myFlexSelect.css') }}" />
<style>
.dm-result .attention { color: var(--crm-accent-soft-fg); font-size: 26px; font-weight: 800; font-variant-numeric: tabular-nums; }
/* Los <select> de tienda del buscador de S2 (nombres largos) no deben ensanchar la página */
#form_search select { max-width: 100%; }
</style>
@endsection

@section('js')
{{-- El buscador de clientes (search_set1) usa datepicker y myFlexSelect (en el legacy venían de inc/head.php) --}}
<script type="text/javascript" src="{{ asset('legacy/system/plugin/ui-datepicker/ui.datepicker-ja.js') }}"></script>
<script type="text/javascript" src="{{ asset('legacy/system/plugin/ui-datepicker/gcalendar-holidays.js') }}"></script>
<script type="text/javascript" src="{{ asset('legacy/system/plugin/myflexselect/myFlexSelect.js') }}"></script>
<script type="text/javascript">
//表示件数の制御
function kensuSet(parts){
	document.form_search.kensu.value = parts.value;
	document.form_search.submit();
}

$(document).ready(function() {
	$(".ac3").accordion('option', 'active', 0);
});
</script>
@endsection

@section('content')
@php
	$self = route('admin.promocion.dm.index');
	$pageUrl = fn ($p) => $self.'?'.http_build_query(['page' => $p, 'kensu' => $kensu, 'se_flg' => 1, 'act' => 'up', 'search_uniqid' => $searchUniqid]);
@endphp
<x-ui.card title="DM発行顧客検索条件">
<form method="post" name="form_search" id="form_search" class="form" action="{{ $self }}">

@include('admin.clientes.partials.search_set1')

<div class="mt-5 flex justify-end border-t border-line pt-4">
<input type="hidden" name="act" value="up" id="act" />
<input type="hidden" name="kensu" id="kensu" value="{{ $kensu }}" />
<input type="hidden" name="se_flg" value="1" />
<x-ui.button variant="primary" type="submit" name="enter" id="enter" value="この条件で検索する" icon="search">この条件で検索する</x-ui.button>
</div>

</form>
</x-ui.card>

@if ($result !== null)
<x-ui.card>
<div class="dm-result flex flex-wrap items-center justify-between gap-3">
<p class="m-0"><span class="text3L attention">{{ $result['total'] }}</span>件見つかりました。</p>
<form method="post" name="form1" id="form1" class="form" action="{{ route('admin.promocion.dm.labels') }}" target="_blank">
<x-ui.button variant="primary" type="submit" name="dm_submit" id="dm_submit" value="この内容で宛名出力する" icon="download">この内容で宛名出力する</x-ui.button>
<input type="hidden" name="search_uniqid" id="search_uniqid" value="{{ $searchUniqid }}" />
</form>
</div>
</x-ui.card>

@if ($result['total'] > 0)
<x-ui.card title="顧客一覧" :description="($result['from'] + 1) . '件～' . $result['last'] . '件目/' . $result['total'] . '件中'" flush>
<x-slot:actions>
<div id="form" class="flex items-center gap-2"><label for="kensu_act" class="text-[13px] text-muted">表示件数</label><select name="kensu_act" id="kensu_act" class="selectBox ui-select w-auto" onchange="kensuSet(this)">
<option value="{{ $kensu }}" selected>{{ $kensu }}</option>
<option value="" ></option>
@for ($i = 1; $i <= $result['maxPage']; $i++)
<option value="{{ $i * 10 }}" @selected($kensu === $i * 10)>{{ $i * 10 }}</option>
@endfor
</select></div>
</x-slot:actions>

<x-ui.table>
<x-slot:head>
  <tr>
    <th scope="col"><span class="sr-only">No.</span></th>
    <th scope="col">ID</th>
    <th scope="col">名前<br />生年月日</th>
    <th scope="col">郵便番号<br />住所</th>
    <th scope="col">電話番号<br />メールアドレス</th>
    <th scope="col">メールマガジン配信有無</th>
  </tr>
</x-slot:head>
@foreach ($result['rows'] as $n => $row)
  <tr>
<td class="text-muted">{{ $result['from'] + 1 + $n }}</td>
    <td>{{ $row->id }}</td>

    <td>{{ $row->name }}<br />
    @if ($row->kojin_birth)<small class="text-muted">{{ $row->kojin_birth }}</small>@else---@endif</td>

    <td class="min-w-[12em]">{{ $row->zip }}<br />{{ $row->add }}</td>

    <td>@if ($row->tel){{ $row->tel }}@else---@endif<br />
    {{ explode('@', (string) $row->email1)[0] }}@...</td>

    <td class="whitespace-nowrap">{{ $row->mailmaga_flg == '1' ? '○' : '×' }}<br /><span class="text-[12px] text-muted">送信エラー：{{ $row->error_send_cnt }}回</span></td>
  </tr>
@endforeach
</x-ui.table>
@if ($result['maxPage'] > 1)
<x-slot:footer><x-ui.pager :page="(int) $result['page']" :last="(int) $result['maxPage']" :url="$pageUrl" class="m-0" /></x-slot:footer>
@endif
</x-ui.card>
@else
<x-ui.card title="顧客一覧"><x-ui.empty icon="users" title="該当する顧客がみつかりません。" /></x-ui.card>
@endif
@endif
@endsection
