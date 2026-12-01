{{--
	カードリーダ設定 — legacy: system/category3/visit/touch_config.php
	UI moderna (paso 1): x-ui.card/section/field; las tiendas en una rejilla (en vez de 2 por fila de tabla); mismos #zen_kankaku,
	.kankaku y kankaku[cd].
	Variables: $shops (colección de ['cd', 'kaishamei', 'interval']), $options ([segundos => texto])
--}}
@extends('layouts.legacy')

@section('menu', 'promocion')

@section('title', 'カードリーダ設定 - ' . $siteName)

@section('css')
<style>
.tc-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(min(100%, 340px), 1fr)); gap: 8px 20px; }
.tc-row { display: flex; align-items: center; gap: 12px; padding: 8px 12px; border: 1px solid var(--crm-line); border-radius: var(--crm-radius-ctl); background: var(--crm-surface-2); }
.tc-name { flex: 1; min-width: 0; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; font-weight: 600; }
.tc-row .ui-select { width: auto; flex-shrink: 0; }
</style>
@endsection

@section('js')
<script type="text/javascript">
$(document).ready(function() {
	$(".ac4").accordion('option', 'active', 0);
	window.scroll(0,0);

	$("#zen_kankaku").change(function(){
		val = $("#zen_kankaku").val();
		if (val != "") $(".kankaku").val(val);
	});

	$(".kankaku").change(function(){
		$("#zen_kankaku").val("");
	});
});
</script>
@endsection

@section('content')
@php
	$count = $shops->count();
	$perLine = $count > 1 ? 2 : 1; // 一行で表示する店舗数
@endphp
<x-ui.card title="カードリーダ設定">
@if ($count > 0)
<form method="post" name="form1" id="form1" class="form" action="{{ route('admin.promocion.visit.touch-config.update') }}">

<x-ui.section title="カード重複読込時間間隔の設定" :level="3">

@if ($count > 1)
<x-ui.field label="全店舗" for="zen_kankaku" class="max-w-xs">
		<select id="zen_kankaku" class="ui-select">
			<option value=""></option>
@foreach ($options as $value => $label)
			<option value="{{ $value }}">{{ $label }}</option>
@endforeach
		</select>
</x-ui.field>
<x-ui.alert variant="warning" class="mb-4">※全店舗変更をすると以前の設定が消えてしまいますので、変更の際はご注意ください。</x-ui.alert>
@endif

<div class="tc-grid">
@foreach ($shops->values() as $i => $shop)
	<label class="tc-row">
		<span class="tc-name" title="{{ $shop['kaishamei'] }}">{{ $shop['kaishamei'] }}</span>
		<select name="kankaku[{{ $shop['cd'] }}]" class="kankaku ui-select" aria-label="間隔">
@foreach ($options as $value => $label)
			<option value="{{ $value }}" @selected($shop['interval'] === $value)>{{ $label }}</option>
@endforeach
		</select>
	</label>
@endforeach
</div>
</x-ui.section>

<div class="mt-5 flex justify-end border-t border-line pt-4">
<input type="hidden" name="act" id="act" value="up">
<x-ui.button variant="primary" type="submit" name="send" id="send" value="更新" icon="check">更新</x-ui.button>
</div>

</form>
@else
<x-ui.empty icon="inbox" title="スタンプ柄データはあかりません。" />
@endif
</x-ui.card>
@endsection
