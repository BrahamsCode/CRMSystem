{{-- Legacy: system/category5/kintai/index.php (日付別勤怠データ一覧). UI moderna (x-ui.*, 2026-12-01): mismos ids, nombres y JS; jquery.alerts para jConfirm
     (en la UI clásica el legacy no lo cargaba y 削除 fallaba). Cambios: textos escapados, 削除 por POST con CSRF,
     sin el botón Flash del cliente AIR, ステータス sin las marcas borradas.
     Variables: $isMaster, $shopCd, $shopName, $shops, $yy/$mm/$dd (int), $day (CarbonImmutable),
     $entries (KintaiService::dayEntries + 'current'), $query (yy/mm/dd/shop de los enlaces) --}}
@extends('layouts.legacy')

@section('menu', 'operaciones')

@section('title', '日付別勤怠データ一覧 - '.($siteName ?? '').' - ')

@section('body_class', 'kintaiList')

@section('js')
<script type="text/javascript" src="/system/js/jquery.alerts.js"></script>{{-- jConfirm de 削除 (el layout moderno también lo carga) --}}
<script type="text/javascript">
$(document).ready(function() {
	$(".ac2").accordion('option', 'active', 0);
});

// =============================================================================
// レコード編集
// =============================================================================

function recordUpdate( url ){

	location.href = url;

} // END --- function recordUpdate( url )

// =============================================================================
// レコード削除
// =============================================================================

function recordDelete( url, staffCd ){

	jConfirm("この勤怠データを削除します。\nよろしいですか？", "削除確認", function(ret){

		if(ret == false){
			return false;
		}else{

			var form = document.createElement('form');
			form.method = 'post';
			form.action = url;
			var fields = { _method: 'DELETE', staff: staffCd, yy: '{{ $query['yy'] }}', mm: '{{ $query['mm'] }}', dd: '{{ $query['dd'] }}', shop: '{{ $query['shop'] }}' };
			for (var name in fields) {
				var input = document.createElement('input');
				input.type = 'hidden'; input.name = name; input.value = fields[name];
				form.appendChild(input);
			}
			document.body.appendChild(form);
			form.submit();

		} // if(ret == false) --- END

	});

} // END --- function recordDelete( url, staffCd )
</script>
@endsection

@section('content')
<x-ui.page-header title="日付別勤怠データ一覧" />

<form class="form" method="get" action="{{ route('admin.operaciones.kintai.index') }}">
<x-ui.card title="勤怠データ検索条件" class="mb-5">
<div class="flex flex-wrap items-end gap-x-6 gap-y-4">
<x-ui.field label="店舗選択" :for="$isMaster ? 'shop' : null" class="mb-0">
@if (! $isMaster)
<p class="m-0 font-bold">{!! e($shopName, false) !!}<input type="hidden" name="shop" id="shop" value="{{ $shopCd }}" /></p>
@else
<select name="shop" id="shop" class="ui-select w-auto min-w-48">
@include('admin.operaciones.partials.options', ['placeholder' => '▼店舗選択', 'options' => $shops, 'selected' => $shopCd])
</select>
@endif
</x-ui.field>
<x-ui.field label="勤怠データ表示日付選択" class="mb-0">
@include('admin.operaciones.kintai.partials.date-selects')
</x-ui.field>
<x-ui.button variant="primary" type="submit" name="act" id="act" value="この条件で検索" icon="search">この条件で検索</x-ui.button>
</div>
</x-ui.card>
</form>

<x-ui.card :title="$day->format('Y/m/d') . ' 勤怠データ'" flush>
<x-slot:actions>
<x-ui.button :href="route('admin.operaciones.kintai.create', $query)" icon="plus" size="sm">勤怠データを追加する</x-ui.button>
<x-ui.button :href="route('admin.operaciones.kintai.csv.daily', $query)" icon="download" size="sm">CSVとして出力する</x-ui.button>
</x-slot:actions>
<div class="ui-table-wrap rounded-none border-0 shadow-none">
<table id="scheduleTbl" class="ui-table">
<thead>
<tr>
<th scope="col">名前</th>
<th scope="col">勤務状況</th>
<th scope="col">ステータス</th>
<th scope="col">出勤</th>
<th scope="col">外出</th>
<th scope="col">戻り</th>
<th scope="col">退勤</th>
<th scope="col">備考</th>
<th scope="col"><span class="sr-only">操作</span></th>
</tr>
</thead>
<tbody>
@forelse ($entries as $i => $entry)
@php
    $times = fn (string $flag) => array_map(fn ($r) => \App\Services\Operaciones\KintaiService::displayTime((int) $r->kintai_time, $day->day), $entry['records'][$flag] ?? []);
@endphp
<tr>
<td class="font-bold whitespace-nowrap">{!! e($entry['name'], false) !!}</td>
<td class="whitespace-nowrap">{{ $entry['status'] }}</td>
@if (\App\Services\Operaciones\KintaiService::isRestDay($entry['status']))
<td colspan="5" class="text-center text-faint">---</td>
@else
<td class="whitespace-nowrap"><x-ui.badge :variant="$entry['current'] === '退勤' ? 'neutral' : 'accent'">{{ $entry['current'] }}</x-ui.badge></td>
<td>{{ implode('', $times('1')) }}</td>
<td>@foreach ($times('3') as $time){{ $time }}<br />
@endforeach</td>
<td>@foreach ($times('4') as $time){{ $time }}<br />
@endforeach</td>
<td>@foreach ($times('2') as $time){{ $time }}<br />
@endforeach</td>
@endif
<td class="min-w-40">{!! nl2br(e($entry['bikou'])) !!}</td>
<td class="whitespace-nowrap text-right">
@if ($isMaster)
<span class="inline-flex gap-2">
<input type="button" id="update_{{ $entry['staff_cd'] }}" class="ui-btn ui-btn--sm" name="update_{{ $entry['staff_cd'] }}" value="編集" onclick="recordUpdate('{{ route('admin.operaciones.kintai.edit', ['hiduke' => $entry['hiduke_cd'], 'staff' => $entry['staff_cd']] + $query) }}');" />
<input type="button" id="delete_{{ $entry['staff_cd'] }}" class="ui-btn ui-btn--sm ui-btn--danger" name="delete_{{ $entry['staff_cd'] }}" value="削除" onclick="recordDelete('{{ route('admin.operaciones.kintai.destroy', $entry['hiduke_cd']) }}','{{ $entry['staff_cd'] }}');" />
</span>
@endif
</td>
</tr>
@empty
<tr>
<td colspan="9"><x-ui.empty icon="inbox" title="勤怠データがありません。" /></td>
</tr>
@endforelse
</tbody>
</table>
</div>
</x-ui.card>
@endsection
