{{-- 店舗一覧: system/category0/shop/shop_list.php
     UI moderna (x-ui.*, 2026-12-01; S5 en préstamo): búsqueda en tarjeta con rejilla de campos (エリア con el
     acordeón de AreaTree::checkUi), lista en ui-table y paginador LegacyHtml::pager (puente); mismos nombres y URL. --}}
@extends('layouts.legacy')

@section('title', '店舗一覧 -総合業務管理システム-')

@section('menu', 'base')

@section('jquery', 'jquery-1.11.2.min.js')
@section('jquery_ui', 'jquery-ui-1.11.4.min.js')

@section('js')
<script type="text/javascript">
$(document).ready(function() {
	$(".accordionBlock").each(function(i, elm){
		$(elm).accordion({ active: 1 })
	});
	$(".ac2").accordion({ active: 0 });
});
</script>

<script type="text/javascript">
//表示件数の制御
function kensuSet(parts){
	document.form_search.kensu.value = parts.value;
	document.form_search.submit();
}
</script>
@endsection

@section('content')
<x-ui.page-header title="店舗一覧" />

		<form method="get" name="form_search" id="form_search" class="form" action="">
		<x-ui.card title="店舗検索" class="mb-5">
			<div class="ui-grid op-form">
			@if ($isDevelop)
			<div class="ui-field op-form__wide">
				<span class="ui-field__label">検索対象</span>
				<div class="op-form__ctl">
					<ul class="textBox">
						<li>
							<input type="radio" name="disp_flg" id="disp_flg1" class="checkBtn" value="1" checked /><label for="disp_flg1">登録済み</label>
						</li>
						<li>
							<input type="radio" name="disp_flg" id="disp_flg2" class="checkBtn" value="9"@if (request('disp_flg') === '9') checked="checked"@endif /><label for="disp_flg2">削除済み</label>
						</li>
						<li>
							<input type="radio" name="disp_flg" id="disp_flg3" class="checkBtn" value="all"@if (request('disp_flg') === 'all') checked="checked"@endif /><label for="disp_flg3">全て</label>
						</li>
					</ul>
				</div>
			</div>
			@endif
			<div class="ui-field">
				<label class="ui-field__label" for="kaishamei">会社名/屋号</label>
				<input type="text" name="kaishamei" id="kaishamei" class="writeArea" value="{{ request('kaishamei') }}" />
			</div>
			<div class="ui-field">
				<label class="ui-field__label" for="tantou">責任者</label>
				<input type="text" name="tantou" id="tantou" class="inputL" value="{{ request('tantou') }}" />
			</div>
			<div class="ui-field">
				<label class="ui-field__label" for="mail">メールアドレス</label>
				<input type="text" name="mail" id="mail" class="inputL" value="{{ request('mail') }}" />
			</div>
			<div class="ui-field op-form__wide">
				<span class="ui-field__label">エリア</span>
				<div class="max-h-[200px] overflow-y-auto">
					{!! app(\App\Services\Nucleo\AreaTree::class)->checkUi($treeShops, $selected) !!}
				</div>
			</div>
			</div>

			<x-slot:footer>
			<div class="btnBox">
				<input type="submit" name="act" id="act" class="btn ui-btn ui-btn--primary" value="検索する" />
				<input type="hidden" name="se_flg" id="se_flg" value="1" />
				<input type="hidden" name="kensu" id="kensu" value="{{ $kensu }}" />
				<input type="hidden" name="page" id="page" value="1" />
			</div>
			</x-slot:footer>
		</x-ui.card>
		</form>

<x-ui.card title="店舗一覧" flush>
	@if ($rows->isNotEmpty())
	<div class="flex flex-wrap items-center justify-between gap-3 px-5 pt-4">
	<p class="m-0 text-sm"><span class="attention">{{ $maxrows }}件</span>の該当結果がありました。</p>
	<div id="form">
		<label class="maxListLength m-0 inline-flex items-center gap-2 text-sm">
			表示件数
			<select name="kensu_act" id="kensu_act" class="selectBox" onchange="kensuSet(this)">{!! \App\Support\LegacyHtml::kensuOptions($kensu) !!}</select>
		</label>
	</div>
	</div>

	<form method="post" name="form1" id="form1" class="form" action="">

		<div class="ui-table-wrap mt-3 rounded-none border-x-0 border-b-0 shadow-none">
		<table class="ui-table elipsisTable">
			<thead>
			<tr>
				<th scope="col" class="w-16 text-center">No</th>
				<th scope="col">店舗グループ<br />会社名/屋号<br />責任者</th>
				<th scope="col">郵便番号<br />住所</th>
				<th scope="col">電話番号<br />メールアドレス</th>
				<th scope="col" class="btn3"><span class="sr-only">詳細</span></th>
			</tr>
			</thead>
			<tbody>
			@foreach ($rows as $i => $row)
			<tr>
				<td class="text-center text-muted">
				{{ $row->cd }}<br />
				@if ((string) $row->pos_domain !== '')<x-ui.badge variant="warning" plain>POS</x-ui.badge>@else&emsp;@endif
				</td>
				<td>
					@if (isset($row->shop_category_cd, $categories[$row->shop_category_cd]))
						<span class="text-xs text-muted">{{ $categories[$row->shop_category_cd] }}</span>
					@else
						<span class="text-xs text-faint">未設定</span>
					@endif<br>
					<span class="font-bold">{{ $row->kaishamei }}</span><br /><small><span title="{{ $row->tantou_kana }}">{{ $row->tantou }}</span></small>
				</td>
				<td>{{ $row->zip }}<br /><span title="{{ $row->add_kana }}">{{ $row->add }}</span></td>
				<td>@if ($row->tel){{ $row->tel }}@else---@endif<br />{{ explode('@', (string) $row->email)[0] }}@...</td>
				<td class="text-right">
					<a href="shop_detail.php?shop_cd={{ $row->cd }}&page={{ $page }}&kensu={{ $kensu }}" class="ui-btn ui-btn--sm">詳細</a>
				</td>
			</tr>
			@endforeach
			</tbody>
		</table>
		</div>

	</form>
	@else
	<x-ui.empty icon="search" title="検索条件に合った店舗は、見つかりませんでした。再度検索してください" />
	@endif

	@if ($maxrows)
	<div class="border-t border-line px-5 py-4">
	<ul class="btnBox2">
	{!! \App\Support\LegacyHtml::pager($pagerBase, $page, $kensu, $maxrows) !!}
	</ul>
	</div>
	@endif
</x-ui.card>
@endsection
