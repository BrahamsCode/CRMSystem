{{-- エリア管理: system/category0/config/area.php
     UI moderna (x-ui.*, 2026-12-01; S5 en préstamo): árbol dTree en tarjeta a la izquierda (arriba en móvil) y el
     contenido en otra; mismos formularios, nombres, URL del legacy (area*.php) y textos. --}}
@extends('layouts.legacy')

@section('title', 'エリア管理一覧 - ' . $siteName)

@section('menu', 'base')

@section('css')
<link rel="stylesheet" href="/system/category0/config/css/dtree.css" type="text/css" />
<link href="/system/category0/config/css/fukidashi.css" rel="stylesheet" type="text/css" media="all" />
@endsection

@section('js')
<script type="text/javascript" src="/system/category0/config/js/dtree.js"></script>
<script type="text/javascript" src="/system/category0/config/js/jquery.betterTooltip.js"></script>
<script type="text/javascript">
$(document).ready(function() {
	$(".ac1").accordion('option', 'active', 0);
	$('.tTip').betterTooltip({speed: 150, delay: 300});
});
</script>
@endsection

@section('content')
<x-ui.page-header title="エリア管理" />

<div class="op-area m-0">
		@include('admin.base.areas._tree', ['treeUrl' => 'area.php'])
		<x-ui.card class="min-w-0">
			@if ($above && $above->name)
			<x-slot:actions>
				<a href="area.php?pid={{ $above->pid }}" class="ui-btn ui-btn--sm ui-btn--ghost" title="上の階層へ">
					<img src="/system/category0/config/img/folderopen.gif" alt="" border="0" style="vertical-align:middle">
				</a>
			</x-slot:actions>
			@endif
			@if ($above && $above->name)
			<h3 class="m-0 mb-3 text-base font-bold">{{ $above->name }}</h3>
			@endif
			<p class="m-0 mb-4"><a href="area_edit.php?pid={{ $pid ?: '' }}" class="ui-btn ui-btn--primary"><x-ui.icon name="plus" :size="16" />この階層にエリアを追加する</a></p>
			@if ($max > 0)
			<!-- フォーム -->
			{{-- Sin .btnBox: el puente pone sus form en inline-block y la tabla ensanchaba la página a 390 px --}}
			<div>
				<form action="area.php" method="post" class="form">
					<div class="ui-table-wrap">
					<table class="ui-table">
						<thead>
							<tr>
								<th scope="col" class="text-center">ID</th>
								<th scope="col">エリア名</th>
								<th scope="col" class="text-center">更新</th>
								<th scope="col" class="text-center">並び</th>
								<th scope="col" class="text-center">削除</th>
								<th scope="col" class="text-center">表示</th>
							</tr>
						</thead>
						<tbody>
							@foreach ($rows as $i => $row)
							<tr @class(['op-off' => (string) $row->flg !== '1'])>
								<td class="text-center text-muted">{{ $row->cd }}</td>
								<td>
									<div class="tTip inline-flex items-center gap-2" id="cloud1" title="「{{ $row->name }}」に登録されているカテゴリ一覧へ">
										<img src="/system/category0/config/img/folder.gif" alt="">
										<a href="area.php?pid={{ $row->cd }}" class="font-bold">{{ $row->name }}</a>
									</div>
								</td>
								<td class="text-center">
									<a href="area_edit.php?area_cd={{ $row->cd }}&page={{ $page }}&pid={{ $pid ?: '' }}" class="ui-btn ui-btn--sm">詳細</a>
								</td>
								<td class="whitespace-nowrap text-center">
									<span class="op-sort">
									<input type="text" name="narabi{{ $i }}" class="input3S ui-input w-14 text-center" value="{{ $row->row_lis }}" aria-label="並び" />
										@if ($i > 0 || $page !== 1)
											<a href="#" class="ui-btn ui-btn--sm ui-btn--ghost" aria-label="上へ" onclick="location.href='area.php?page={{ $page }}&kensu=&thisCd={{ $row->cd }}&thisRow={{ $row->row_lis }}&kind=up&page={{ $page }}&pid={{ $pid ?: '' }}'; return false;">▲</a>
										@endif
										@if ($page !== $maxpage || $i < $rows->count() - 1)
											<a href="#" class="ui-btn ui-btn--sm ui-btn--ghost" aria-label="下へ" onclick="location.href='area.php?page={{ $page }}&kensu=&thisCd={{ $row->cd }}&thisRow={{ $row->row_lis }}&kind=down&page={{ $page }}&pid={{ $pid ?: '' }}'; return false;">▼</a>
										@endif
									</span>
								</td>
								<td class="text-center">
									<a href="area_confirm.php?del_cd={{ $row->cd }}&page={{ $page }}&pid={{ $pid ?: '' }}" class="ui-btn ui-btn--sm ui-btn--danger">削除</a>
								</td>
								<td class="text-center">
									<input type="checkbox" name="flg{{ $i }}" value="1"@if ((string) $row->flg === '1') checked @endif aria-label="表示">
									<input type="hidden" name="cd{{ $i }}" value="{{ $row->cd }}" >
								</td>
							</tr>
							@endforeach
						</tbody>
					</table>
					</div>
					<input type="hidden" name="pid" value="{{ $pid ?: '' }}" >
					<input type="hidden" name="page" value="{{ $page }}" >
					<input type="hidden" name="update" value="update" >
					<input type="hidden" name="update_max" value="{{ $rows->count() }}" >
					<div class="mt-4 flex flex-wrap items-center justify-between gap-3">
					<div class="flex flex-wrap items-center gap-3">
					@if ($page !== 1 || $page !== $maxpage)
					<nav class="ui-pager" aria-label="ページ">
						@if ($page !== 1)
						<a href="area.php?page={{ $page - 1 }}" rel="prev"><x-ui.icon name="chevron-left" :size="16" />前へ</a>
						@endif
						@if ($page !== $maxpage)
						<a href="area.php?page={{ $page + 1 }}" rel="next">次へ<x-ui.icon name="chevron-right" :size="16" /></a>
						@endif
					</nav>
					@endif
					<strong class="text-sm text-muted">{{ $max }}件ヒット {{ $from + 1 }}件目～{{ $from + $rows->count() }}件目表示</strong>
					</div>
					<input type="submit" value="更新する" class="tTip ui-btn ui-btn--primary" id="cloud1" title="「並び順」と「表示」(ホームページ)を更新します。" />
					</div>
				</form>
			</div>
			@else
			<x-ui.empty icon="inbox" title="登録されているデータはありません" />
			@endif
			@if ($pid > 0)
			<x-slot:footer>
			<form action="area.php" method="post" enctype="multipart/form-data">
				<input type="hidden" name="pid" value="{{ $above?->pid }}" />
				<input type="submit" class="ui-btn" value="上の階層へ" />
			</form>
			</x-slot:footer>
			@endif
		</x-ui.card>
</div>
@endsection
