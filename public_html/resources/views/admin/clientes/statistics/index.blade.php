{{--
    Legacy: system/category1/customer/customer_sumup_list.php (+ inc/search_set1_sumup.php). Ventana emergente de 集計ツール.
    Variables: $total (breakdown() de todos los socios), $years (lista [label, stats] de los últimos 5 años),
    $searched (bool: act=up), $kind (種別: '業種別' | '県別' | ''), $result (breakdown() del 検索結果 o null),
    $groups (lista [label, stats] por prefectura u ocupación), $input (sumup_kind, touroku_date_1, touroku_date_2, kensu, coupon_cd).
--}}
@extends('layouts.legacy-popup')

@section('title', '顧客一覧・検索 - ' . $siteName)

@section('js')
<script type="text/javascript">


//表示件数の制御

function kensuSet(parts){
	document.form_search.kensu.value = parts.value;
	document.form_search.submit();
}


</script>
@endsection

@php
    // Colores del legacy por bloque (10代…80代)
    $maleColors = ['#D5EAFF', '#C0DDFB', '#ACD2FF', '#96C9FF', '#82BBFF', '#6BB3FD', '#52A8FD', '#4F9BEF'];
    $femaleColors = ['#FFD5D7', '#FFBEC4', '#FBACAF', '#FF949A', '#FF808B', '#FA6C78', '#F65A5D', '#EE5253'];
    $resultMaleLegend = ['#CCFFFF', '#D5EAFF', '#C0DDFB', '#ACD2FF', '#96C9FF', '#82BBFF', '#6BB3FD', '#52A8FD'];
    $resultFemaleColors = ['#FFD5D7', '#FFCCCC', '#FFD5D7', '#FFBEC4', '#FBACAF', '#FF949A', '#FF808B', '#FA6C78'];
    $prefFemaleColors = ['#FFD5D7', '#FFCCCC', '#FFBEC4', '#FBACAF', '#FF949A', '#FF808B', '#FA6C78', '#F65A5D'];
@endphp

@section('content')
<div class="space-y-4">

<h1 class="font-heading text-lg font-semibold text-ink">■顧客情報集計</h1>

<x-ui.card title="顧客数総計">
<div class="space-y-6">
<div>
<p class="mb-2 font-heading text-base font-semibold [&>span]:text-lg [&>span]:font-bold [&>span]:text-accent-fg">■総数：<span>{{ $total['all'] }}</span> 人</p>
@include('admin.clientes.statistics.partials.sex-bar', ['stats' => $total, 'small' => false])
</div>

<div>
<p class="mb-2 font-heading text-base font-semibold [&>span]:text-lg [&>span]:font-bold [&>span]:text-accent-fg">■男性：<span>{{ $total['male'] }}</span> 人</p>
@include('admin.clientes.statistics.partials.age-bar', ['ages' => $total['male_ages'], 'barColors' => $maleColors, 'legendColors' => $maleColors])
</div>

<div>
<p class="mb-2 font-heading text-base font-semibold [&>span]:text-lg [&>span]:font-bold [&>span]:text-accent-fg">■女性：<span>{{ $total['female'] }}</span> 人</p>
@include('admin.clientes.statistics.partials.age-bar', ['ages' => $total['female_ages'], 'barColors' => $femaleColors, 'legendColors' => $femaleColors])
</div>
</div>
</x-ui.card>


<x-ui.card title="過去5年の年間登録者数">
<div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-5">
@foreach ($years as $year)
<div class="min-w-0 rounded-card border border-line p-3">
<p class="mb-2 text-sm font-semibold tnum">{{ $year['label'] }}</p>

@include('admin.clientes.statistics.partials.cell', ['stats' => $year['stats'], 'totalLabel' => '総数', 'maleColors' => $maleColors, 'femaleColors' => $femaleColors])
</div>
@endforeach
</div>
</x-ui.card>

<div id="searchResult">
<x-ui.card title="■顧客検索条件">

<form method="post" name="form_search" id="form_search" class="form" action="{{ route('admin.clientes.statistics') }}#searchResult">
@csrf

<fieldset class="min-w-0">
<legend class="mb-3 text-sm text-muted">顧客情報項目</legend>

<div class="grid grid-cols-1 gap-x-6 gap-y-4 sm:grid-cols-2">
	<div class="min-w-0">
		<label for="sumup_kind" class="mb-1 block text-xs font-medium text-muted">種別</label>
		<select size="1" name="sumup_kind" id="sumup_kind" class="selectBox max-w-full">
		@if ($input['sumup_kind'] !== '')
		<option value="{{ $input['sumup_kind'] }}">{{ $input['sumup_kind'] }}</option>
		@endif
		<option value="業種別">業種別</option>
		<option value="県別">県別</option>
		</select>
	</div>

	<div class="min-w-0">
		<div class="flex flex-wrap items-center gap-2">
		<input type="text" name="touroku_date_1" id="touroku_date_1" value="{{ $input['touroku_date_1'] }}" class="inputS" /> ～
		<select size="1" name="touroku_date_2" class="selectBox max-w-full">
		@if ($input['touroku_date_2'] !== '')
		<option value="{{ $input['touroku_date_2'] }}">{{ $input['touroku_date_2'] }}</option>
		@endif
		<option value="">&nbsp;</option>
		<option value="一週間">一週間</option>
		<option value="一ヶ月間">一ヶ月間</option>
		</select>
		</div>
		<p class="mt-1 text-xs text-muted">例)2009/01/01　～　一週間</p>
	</div>
</div>
</fieldset>
<!--基本情報table end-->

<div class="mt-4 flex justify-center">
<input type="hidden" name="act" value="up" id="act" />
<input type="hidden" name="kensu" id="kensu" value="{{ $input['kensu'] }}" />
<input type="hidden" name="se_flg" value="1" />
<input type="hidden" name="coupon_cd" value="{{ $input['coupon_cd'] }}" />
<x-ui.button variant="primary" type="submit" name="enter" id="enter" value="この条件で検索する" icon="search">この条件で検索する</x-ui.button>
</div>

</form>
</x-ui.card>
</div>

@if ($searched && $result)

<x-ui.card title="検索結果">
<div class="space-y-6">
<div>
<p class="mb-2 font-heading text-base font-semibold [&>span]:text-lg [&>span]:font-bold [&>span]:text-accent-fg">■検索ヒット：<span>{{ $result['all'] }}</span> 人</p>
@include('admin.clientes.statistics.partials.sex-bar', ['stats' => $result, 'small' => false])
</div>

<div>
<p class="mb-2 font-heading text-base font-semibold [&>span]:text-lg [&>span]:font-bold [&>span]:text-accent-fg">■男性：<span>{{ $result['male'] }}</span> 人</p>
@include('admin.clientes.statistics.partials.age-bar', ['ages' => $result['male_ages'], 'barColors' => $maleColors, 'legendColors' => $resultMaleLegend])
</div>

<div>
<p class="mb-2 font-heading text-base font-semibold [&>span]:text-lg [&>span]:font-bold [&>span]:text-accent-fg">■女性：<span>{{ $result['female'] }}</span> 人</p>
@include('admin.clientes.statistics.partials.age-bar', ['ages' => $result['female_ages'], 'barColors' => $resultFemaleColors, 'legendColors' => $resultFemaleColors])
</div>
</div>
</x-ui.card>


<x-ui.card :title="$kind">
@if (count($groups) > 0)
<div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-5">
@foreach ($groups as $group)
<div class="min-w-0 rounded-card border border-line p-3">
<p class="mb-2 text-sm font-semibold">【{{ $group['label'] }}】</p>

@include('admin.clientes.statistics.partials.cell', ['stats' => $group['stats'], 'totalLabel' => '■計', 'maleColors' => $maleColors, 'femaleColors' => $kind === '県別' ? $prefFemaleColors : $resultFemaleColors])
</div>
@endforeach
</div>
@else
<x-ui.empty icon="inbox" title="該当データがありません。" />
@endif
</x-ui.card>

@endif
</div>
@endsection
