{{-- Legacy: system/category1/customer/point_history.php (ポイント利用一覧 / ポイント利用検索).
     Variables:
       $filters   array: filtros del buscador (PointHistoryService::FILTERS; search_type '1' por defecto)
       $rows      colección de filas de la página (login_id, customer_name, customer_tel, shop_name, touroku_date (epoch),
                  shori_mae_point, sounyu_point, shori_ato_point, point_reason, use_point)
       $total     int: filas en total
       $page      int: página actual
       $maxPage   int: nº de páginas
       $kensu     int: 表示件数 (20 por defecto)
       $from      int: desplazamiento de la página
       $shops     colección tb_shop (cd, kaishamei) para 登録店舗
       $yearFrom, $yearTo  int: rango del selector de años (hace 2 años … el año que viene)
     Diferencias: kensuSet() no existía en el legacy (el selector de 表示件数 no hacía nada); el CSV y la paginación
     conservan todos los filtros (el legacy olvidaba 付与ポイント y 利用ポイント). --}}
@extends('layouts.legacy')

@section('menu', 'clientes')
@section('title', 'ポイント利用一覧 - ' . app(\App\Services\Nucleo\LegacyUi::class)->siteName())

@php
    $searchType = (string) ($filters['search_type'] ?? '');
    $params = array_filter($filters, fn ($v) => $v !== '');
    $pageUrl = fn (int $p) => route('admin.clientes.point-history', array_merge(['page' => $p], $params, ['kensu' => $kensu]));
    // create_num_options(): valores con 2 cifras
    $numOptions = function (int $min, int $max, ?string $selected) {
        $html = '';
        for ($i = $min; $i <= $max; $i++) {
            $num = $i < 10 ? '0' . $i : (string) $i;
            $html .= '<option value="' . $num . '"' . ($selected !== null && $selected !== '' && $num == $selected ? ' selected' : '') . '>' . $num . "</option>\n";
        }

        return $html;
    };
    $fmtDate = fn ($epoch) => is_numeric($epoch) ? \Illuminate\Support\Carbon::createFromTimestamp((int) $epoch, 'Asia/Tokyo')->format('Ymd') : '';
@endphp

@section('js')
<script type="text/javascript">
$(document).ready(function() {
	window.scroll(0,0);

	$("#checkAll").click(function(e) {
		var c = $(this).attr('checked');
		$(".delCheckbox").attr('checked', c);
	});

	$('#clearForm').bind('click', function(){
		$("#form_search").find("input[type=text]").val("");
		$("#form_search").find("select").val("");
		//return false;
	});

	var searchTypeToggle = function() {
		var search_type = $("input[name=search_type]:checked").val();
		$(".tr_point_1, .tr_point_2, .tr_point_3").hide();
		$(".tr_point_" + search_type).show();
	};

	searchTypeToggle();
	$("input[name=search_type]").click(function(){
		searchTypeToggle();
	});

});

//表示件数
function kensuSet(parts){
	location = {!! json_encode(route('admin.clientes.point-history', $params)) !!} + ({!! json_encode($params === [] ? '?' : '&') !!}) + 'kensu=' + parts.options[parts.selectedIndex].value;
}
</script>
@endsection

@section('content')
<form method="post" name="form_search" id="form_search" class="form" action="{{ route('admin.clientes.point-history') }}">
@csrf
<x-ui.card title="ポイント利用検索">
	<x-ui.field label="検索種別">
		<div class="flex flex-wrap gap-x-5 gap-y-2 py-1">
			<x-ui.radio name="search_type" value="1" label="全顧客表示" :checked="$searchType == '1'" />
			<x-ui.radio name="search_type" value="2" label="ポイント加算日ごとに表示" :checked="$searchType == '2'" />
			<x-ui.radio name="search_type" value="3" label="ポイント利用日ごとに表示" :checked="$searchType == '3'" />
		</div>
	</x-ui.field>

	<div class="grid gap-x-5 md:grid-cols-2">
	<x-ui.field label="登録店舗" for="shop_cd">
		<select name="shop_cd" id="shop_cd" class="ui-select">
			<option value="">---</option>
			@foreach ($shops as $shop)
					<option value="{{ $shop->cd }}" @selected((string) $shop->cd === ($filters['shop_cd'] ?? ''))>{{ $shop->kaishamei }}</option>
			@endforeach
		</select>
	</x-ui.field>

	<x-ui.field label="ポイント利用種別" for="texto">
		<input type="text" name="texto" id="texto" class="ui-input" value="{{ $filters['texto'] }}" />
	</x-ui.field>
	</div>

	<div class="ui-field">
		<label class="ui-field__label" for="from_point_year">
			<span class="tr_point_1 tr_point_3">ポイント利用日</span>
			<span class="tr_point_2">ポイント付与日</span>
		</label>
		{{-- $numOptions: <option> numéricos generados aquí --}}
		<div class="flex flex-wrap items-center gap-2 [&_select]:w-auto">
			<select name="from_point_year" id="from_point_year" class="ui-select" aria-label="年">
			<option value="">&nbsp;</option>
			{!! $numOptions($yearFrom, $yearTo, $filters['from_point_year'] ?? '') !!}
			</select>年
			<select name="from_point_month" id="from_point_month" class="ui-select" aria-label="月">
			<option value="">&nbsp;</option>
			{!! $numOptions(1, 12, $filters['from_point_month'] ?? '') !!}
			</select>月
			<select name="from_point_day" id="from_point_day" class="ui-select" aria-label="日">
			<option value="">&nbsp;</option>
			{!! $numOptions(1, 31, $filters['from_point_day'] ?? '') !!}
			</select>日
			<span class="px-1">～</span>
			<select name="to_point_year" id="to_point_year" class="ui-select" aria-label="年">
			<option value="">&nbsp;</option>
			{!! $numOptions($yearFrom, $yearTo, $filters['to_point_year'] ?? '') !!}
			</select>年
			<select name="to_point_month" id="to_point_month" class="ui-select" aria-label="月">
			<option value="">&nbsp;</option>
			{!! $numOptions(1, 12, $filters['to_point_month'] ?? '') !!}
			</select>月
			<select name="to_point_day" id="to_point_day" class="ui-select" aria-label="日">
			<option value="">&nbsp;</option>
			{!! $numOptions(1, 31, $filters['to_point_day'] ?? '') !!}
			</select>日
		</div>
	</div>

	<div class="grid gap-x-5 md:grid-cols-2">
	<div class="ui-field tr_point_1 tr_point_3">
		<label class="ui-field__label" for="before_point_from">利用前ポイント</label>
		<div class="flex items-center gap-2"><input type="text" name="before_point_from" id="before_point_from" class="ui-input max-w-32" inputmode="numeric" value="{{ $filters['before_point_from'] }}" /> ～
		<input type="text" name="before_point_to" id="before_point_to" class="ui-input max-w-32" inputmode="numeric" value="{{ $filters['before_point_to'] }}" aria-label="利用前ポイント (まで)" /> pt</div>
	</div>
	<div class="ui-field tr_point_2">
		<label class="ui-field__label" for="add_point_from">付与ポイント数</label>
		<div class="flex items-center gap-2"><input type="text" name="add_point_from" id="add_point_from" class="ui-input max-w-32" inputmode="numeric" value="{{ $filters['add_point_from'] }}" /> ～
		<input type="text" name="add_point_to" id="add_point_to" class="ui-input max-w-32" inputmode="numeric" value="{{ $filters['add_point_to'] }}" aria-label="付与ポイント数 (まで)" /> pt</div>
	</div>
	<div class="ui-field">
		<label class="ui-field__label" for="after_point_from">
			<span class="tr_point_1 tr_point_3">利用後ポイント</span>
			<span class="tr_point_2">合計ポイント数</span>
		</label>
		<div class="flex items-center gap-2"><input type="text" name="after_point_from" id="after_point_from" class="ui-input max-w-32" inputmode="numeric" value="{{ $filters['after_point_from'] }}" /> ～
		<input type="text" name="after_point_to" id="after_point_to" class="ui-input max-w-32" inputmode="numeric" value="{{ $filters['after_point_to'] }}" aria-label="(まで)" /> pt</div>
	</div>
	<div class="ui-field">
		<label class="ui-field__label" for="use_point_from">利用ポイント</label>
		<div class="flex items-center gap-2"><input type="text" name="use_point_from" id="use_point_from" class="ui-input max-w-32" inputmode="numeric" value="{{ $filters['use_point_from'] }}" /> ～
		<input type="text" name="use_point_to" id="use_point_to" class="ui-input max-w-32" inputmode="numeric" value="{{ $filters['use_point_to'] }}" aria-label="利用ポイント (まで)" /> pt</div>
	</div>
	</div>

	<x-slot:footer>
		<input type="hidden" name="kensu" value="{{ $kensu }}" />
		{{-- Como el legacy: <button> sin type dentro del form → vacía los campos y envía --}}
		<x-ui.button variant="ghost" type="submit" id="clearForm">クリア</x-ui.button>
		<x-ui.button variant="primary" type="submit" name="act" value="検索する" icon="search">検索する</x-ui.button>
	</x-slot:footer>
</x-ui.card>
</form>

@if ($total == 0)
<x-ui.card><x-ui.empty icon="search" title="該当のデータはありません。" /></x-ui.card>
@else
<x-ui.card title="ポイント利用一覧" :description="($from + 1) . '件～' . min($from + $kensu, $total) . '件目/' . $total . '件中'" flush>
<x-slot:actions>
	<label for="kensu_act" class="text-sm text-muted">表示件数</label>
	<select name="kensu_act" id="kensu_act" class="ui-select w-auto" onchange="kensuSet(this)">
@for ($i = 1; $i <= 5; $i++)
<option value="{{ $i * 10 }}" {{ $kensu == $i * 10 ? 'selected' : '' }}>{{ $i * 10 }}</option>
@endfor
	</select>
	<form action="{{ route('admin.clientes.point-history.csv', array_merge($params, ['kensu' => $kensu])) }}" method="POST">
		@csrf
		<input type="hidden" name="csv_print" value="1">
		<x-ui.button type="submit" icon="download" value="CSV出力">CSV出力</x-ui.button>
	</form>
</x-slot:actions>
<x-ui.table>
	@if ($searchType == '2')
		<x-slot:head><tr>
			<th scope="col">ポイント付与日</th>
			<th scope="col">ID</th>
			<th scope="col">名前</th>
			<th scope="col">電話番号</th>
			<th scope="col">登録店舗</th>
			<th scope="col" class="is-num">付与ポイント</th>
			<th scope="col" class="is-num">合計ポイント</th>
			<th scope="col">ポイント利用種別</th>
			<th scope="col" class="is-num">利用ポイント数</th>
		</tr></x-slot:head>
		@foreach ($rows as $row)
			<tr>
				<td class="tnum whitespace-nowrap">{{ $fmtDate($row->touroku_date) }}</td>
				<td class="tnum whitespace-nowrap">{{ $row->login_id }}</td>
				<td class="whitespace-nowrap">{{ $row->customer_name }}</td>
				<td class="tnum whitespace-nowrap">{{ $row->customer_tel }}</td>
				<td>{{ $row->shop_name }}</td>
				<td class="is-num tnum">{{ number_format((float) $row->sounyu_point) }}</td>
				<td class="is-num tnum">{{ number_format((float) $row->shori_ato_point) }}</td>
				<td>{{ $row->point_reason }}</td>
				<td class="is-num tnum">{{ number_format((float) $row->use_point) }}</td>
			</tr>
		@endforeach
	@else
		<x-slot:head><tr>
			<th scope="col">ID</th>
			<th scope="col">名前</th>
			<th scope="col">電話番号</th>
			<th scope="col">登録店舗</th>
			<th scope="col">ポイント利用日</th>
			<th scope="col" class="is-num">利用前ポイント数</th>
			<th scope="col" class="is-num">利用後ポイント数</th>
			<th scope="col">ポイント利用種別</th>
			<th scope="col" class="is-num">利用ポイント数</th>
		</tr></x-slot:head>
		@foreach ($rows as $row)
			<tr>
				<td class="tnum whitespace-nowrap">{{ $row->login_id }}</td>
				<td class="whitespace-nowrap">{{ $row->customer_name }}</td>
				<td class="tnum whitespace-nowrap">{{ $row->customer_tel }}</td>
				<td>{{ $row->shop_name }}</td>
				<td class="tnum whitespace-nowrap">{{ $fmtDate($row->touroku_date) }}</td>
				<td class="is-num tnum">{{ number_format((float) $row->shori_mae_point) }}</td>
				<td class="is-num tnum">{{ number_format((float) $row->shori_ato_point) }}</td>
				<td>{{ $row->point_reason }}</td>
				<td class="is-num tnum">{{ number_format((float) $row->use_point) }}</td>
			</tr>
		@endforeach
	@endif
</x-ui.table>
</x-ui.card>

@if (($page != 1 && $kensu < $total) || $maxPage > 1)
<nav class="ui-pager" aria-label="ページ">
@if ($page != 1 && $kensu < $total)<a href="{{ $pageUrl($page - 1) }}" rel="prev"><x-ui.icon name="chevron-left" :size="16" />戻る</a>@endif
@if ($maxPage > 1)
@for ($l = max(1, $page - 2); $l <= min($maxPage, $page + 2); $l++)
@if ($l == $page)<span aria-current="page">{{ $l }}</span>@else<a href="{{ $pageUrl($l) }}">{{ $l }}</a>@endif
@endfor
@endif
@if ($page < $maxPage)<a href="{{ $pageUrl($page + 1) }}" rel="next">次へ<x-ui.icon name="chevron-right" :size="16" /></a>@endif
</nav>
@endif
@endif
@endsection
