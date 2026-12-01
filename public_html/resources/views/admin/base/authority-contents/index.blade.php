{{-- 権限項目管理 (lista): system/category0/config/authority_contents_list.php
     UI moderna (x-ui.*, 2026-12-01; S5 en préstamo): lista en tarjeta con ui-table; mismo popup popInline
     (authority_contents.php), mismo formulario hyouji_flg y textos. --}}
@extends('layouts.legacy')

@section('title', '権限項目管理 - ' . $siteName)

@section('menu', 'base')

@section('css')
<link rel="stylesheet" type="text/css" href="/system/css/popInline.css">
@endsection

@section('js')
<script type="text/javascript" src="/system/js/popInline.js"></script>
<script type="text/javascript">
$(document).ready(function() {
	$(".ac1").accordion('option', 'active', 0);

	//ポップアップ用
	popIni();
});
</script>
@endsection

@section('content')
<x-ui.page-header title="権限項目一覧">
<x-slot:actions>
<a href="javascript:openPopWindow('authority_contents.php', '600', '500');" class="ui-btn ui-btn--primary"><x-ui.icon name="plus" :size="16" />新規登録</a>
</x-slot:actions>
</x-ui.page-header>

<x-ui.card title="権限項目一覧" flush>
		@if ($rows->isNotEmpty())
		<div class="form">
			<form name="hyouji_flg" method="post" action="/system/category0/config/authority_contents_list.php">
				<div class="ui-table-wrap rounded-none border-0 shadow-none">
				<table class="ui-table">
				<thead>
					<tr>
						<th scope="col">No</th>
						<th scope="col">項目名</th>
						<th scope="col">大カテゴリー</th>
						<th scope="col">説明</th>
						<th scope="col" class="text-center">表示</th>
						<th scope="col" class="text-center">修正</th>
					</tr>
				</thead>
				<tbody>
					@foreach ($rows as $i => $row)
					<tr>
						<td class="text-muted">{{ $row->cd }}</td>

						<td class="font-bold">
							{{ $row->name }}
						</td>

						<td>{{ $baseSystems[$row->tb_base_system_cd] ?? '' }}</td>

						<td class="text-sm">
							{!! nl2br(e((string) $row->comment)) !!}
						</td>

						<td class="text-center">
							<input type="checkbox" name="hyouji_flg_array[{{ $row->cd }}]" value="1" {!! $row->hyouji_flg === '1' ? ' checked="checked"' : '' !!} aria-label="表示" />
							<input type="hidden" name="update_cd[]" value="{{ $row->cd }}" />
						</td>

						<td class="text-center">
							<a href="javascript:openPopWindow('authority_contents.php?cd={{ $row->cd }}', '600', '');" class="ui-btn ui-btn--sm">修正</a>
						</td>
					</tr>
					@endforeach
				</tbody>
				</table>
				</div>
				<div class="flex justify-end border-t border-line px-5 py-4">
					<input type="submit" class="ui-btn ui-btn--primary" value="表示情報を更新"/>
				</div>

				<input type="hidden" name="update_hyouji_flg" id="update_hyouji_flg" value="update" />
			</form>
		<!--/.form--></div>
		@else
		<x-ui.empty icon="inbox" title="データがありません。" />
		@endif
</x-ui.card>
@endsection
