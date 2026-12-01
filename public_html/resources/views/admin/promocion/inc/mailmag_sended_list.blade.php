{{--
	配信先一覧 (クリック詳細) — legacy: system/category3/inc/mailmag_sended_list.php
	UI moderna (paso 1): x-ui.card/table/pager; mismo formulario CSV (csvFlg) y enlace 一覧へ戻る.
	Variables: $mailType, $toolName, $pageTitle, $mail, $rows (paginador de 50), $backQuery, $routes
--}}
@extends('layouts.legacy')

@section('menu', 'promocion')

@section('title', $pageTitle . '詳細' . ' - ' . $siteName)

@php
	$from = ($rows->currentPage() - 1) * 50;
	$pageLink = fn (int $p) => $routes['recipients'] . '?' . http_build_query(array_merge($backQuery, ['mailmagcd' => $mail->cd, 'page' => $p]));
@endphp

@section('css')
<style>
.sl-head { display: grid; grid-template-columns: auto auto minmax(0, 1fr); gap: 12px 28px; margin: 0; }
.sl-head dt { font-size: 12px; color: var(--crm-muted); }
.sl-head dd { margin: 2px 0 0; font-weight: 600; }
.sl-head__title dd { overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
@media (max-width: 640px) { .sl-head { grid-template-columns: 1fr 1fr; } .sl-head__title { grid-column: 1 / -1; } }
</style>
@endsection

@section('js')
<script type="text/javascript">
$(document).ready(function() {
	$("{{ \App\Http\Controllers\Admin\Promotions\MailController::activeAc($mailType) }}").accordion('option', 'active', 0);
	window.scroll(0,0);
});
</script>
@endsection

@section('content')
<x-ui.card :title="$pageTitle">
<dl class="sl-head">
	<div><dt>ID</dt><dd>{{ $mail->cd }}</dd></div>
	<div><dt>配信時間</dt><dd>{{ $mail->getAttribute('配信日時') }}</dd></div>
	<div class="sl-head__title"><dt>{{ $toolName }}タイトル</dt><dd title="{{ $mail->getAttribute('タイトル') }}">{{ $mail->getAttribute('タイトル') }}</dd></div>
</dl>
</x-ui.card>

<x-ui.card title="配信先一覧" :description="$rows->total() > 0 ? ($from + 1) . '件～' . min($from + 50, $rows->total()) . '件目/' . $rows->total() . '件中' : null" flush>
@if ($rows->total() > 0)
<x-slot:actions>
	<form method="post" action="{{ $routes['recipients'] }}">
		@csrf
		<input name="mailmagcd" type="hidden" value="{{ $mail->cd }}" />
		<input type="hidden" name="csvFlg" value="1" />
		<x-ui.button size="sm" type="submit" name="enter" value="CSV出力する" icon="download">CSV出力する</x-ui.button>
	</form>
</x-slot:actions>
<x-ui.table>
<x-slot:head>
	<tr>
		<th scope="col">顧客ID</th>
		<th scope="col">管理番号</th>
		<th scope="col">顧客名</th>
		<th scope="col">配信先メールアドレス</th>
		<th scope="col">生年月日</th>
		<th scope="col">開封</th>
	</tr>
</x-slot:head>
	@foreach ($rows as $i => $row)
	<tr>
		<td>{{ $row->id }}</td>
		<td>{{ $row->kanri_id }}</td>
		<td>{{ $row->name }}</td>
		<td class="[overflow-wrap:anywhere]">{{ $row->email }}</td>
		<td class="whitespace-nowrap">{{ $row->kojin_birth }}</td>
		<td class="text-center">{{ $row->click_time ? '○' : '' }}</td>
	</tr>
	@endforeach
</x-ui.table>
@else
<x-ui.empty icon="inbox" title="データがありません" />
@endif
<x-slot:footer>
	<x-ui.button :href="$routes['past'] . '?' . http_build_query($backQuery)" icon="chevron-left" class="backBtnStyle mr-auto">一覧へ戻る</x-ui.button>
	@if ($rows->lastPage() > 1)
	<x-ui.pager :page="$rows->currentPage()" :last="$rows->lastPage()" :url="$pageLink" class="m-0" />
	@endif
</x-slot:footer>
</x-ui.card>
@endsection
