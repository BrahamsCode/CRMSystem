{{--
	予定 / フォロー / 自動通知設定一覧 — legacy: system/category3/push/push_follow_list.php?type_flg=…
	Variables: $typeFlg, $rows (PushFollowMaster), $kensu, $page, $maxrows, $schedule (PushSchedule), $canEdit, $activeAc
	UI moderna (paso 1): x-ui.card/table/badge y _pager (x-ui.pager); se conservan form_search, #kensu_act y setMailStatus().
--}}
@php
	$pageTitle = ['scheduled' => '予定', 'auto' => '自動', 'follow' => 'フォロー'][$typeFlg] . '通知設定';
	$from = ($page - 1) * $kensu;
	$listUrl = route('admin.promocion.push.follow-list');
@endphp
@extends('layouts.legacy')

@section('menu', 'promocion')

@section('title', $pageTitle . '一覧 - ' . $siteName)

@section('css')
<style>
.pfl-text { width: 16em; min-height: 72px; font-size: 12.5px; }
</style>
@endsection

@section('js')
<script type="text/javascript">
function setMailStatus(cd, st) {
	$('<div id="confirmChange" class="p-2">' + st + 'してもよろしいですか？</div>').dialog({
		modal: true,
		title: '確認',
		buttons: {
			"OK": function() {
				$(this).dialog( "close" ).dialog('destroy');
				$('#confirmChange').remove();
				$.ajax({
					type: "POST",
					url: "{{ route('legacy.promocion.push.ajax-status') }}",
					data: "cd="+cd+"&st="+encodeURIComponent(st),
					dataType: "json",
					success: function(res) {
						if (res.status == "ok") {
							location.reload();
						} else {
							jAlert(res.errorMsg, "エラー");
						}
					},
					error: function() {
						jAlert("処理に失敗しました", "エラー");
					}
				});
			},
			"キャンセル": function() {
				$(this).dialog( "close" ).dialog('destroy');
				$('#confirmChange').remove();
			}
		}
	});
}

$(document).ready(function() {
	$.alerts.overlayOpacity = 0.5;
	$("{{ $activeAc }}").accordion('option', 'active', 0);
	window.scroll(0,0);
});

//表示件数の制御
function kensuSet(parts){
	document.form_search.kensu.value = parts.value;
	document.form_search.submit();
}
</script>
@endsection

@section('content')
<form method="post" name="form_search" id="form_search" class="displayNone" action="{{ $listUrl }}?type_flg={{ $typeFlg }}">
<input type="hidden" name="kensu" id="kensu" value="{{ $kensu }}" />
<input type="hidden" name="page" id="page" value="{{ $page }}" />
</form>

@if ($rows->isNotEmpty())
<x-ui.card :title="$pageTitle . '一覧'" :description="($from + 1) . '件～' . min($from + $kensu, $maxrows) . '件目/' . $maxrows . '件中'" flush>
<x-slot:actions>
<label for="kensu_act" class="text-[13px] text-muted">表示件数</label>
<select name="kensu_act" id="kensu_act" class="selectBox ui-select w-auto" onchange="kensuSet(this)">@include('admin.promocion.push._kensu')</select>
</x-slot:actions>
<x-ui.table>
<x-slot:head>
	<tr>
	<th scope="col">ID</th>
	<th scope="col">配信日時</th>
	<th scope="col">通知タイトル</th>
	<th scope="col">配信条件</th>
	<th scope="col">次回配信日時</th>
	<th scope="col"><span class="sr-only">操作</span></th>
	</tr>
</x-slot:head>
@foreach ($rows as $i => $row)
	<tr>
	<td class="text-muted">{{ $row->cd }}</td>
	<td class="whitespace-nowrap">
	@if ($row->type_flg === 'scheduled')
	{{ \App\Services\Promotions\PushSchedule::split($row->send_parameter)['send_date'] ?? '' }}<br/>{{ $row->send_time }}
	@else
	{{ $row->send_time }}
	@endif
	</td>
	<td class="font-semibold">{{ $row->title }}</td>
	<td>
		<textarea name="naiyou" class="ui-textarea pfl-text" rows="3" readonly="readonly" aria-label="配信条件">{{ $row->search_display }}</textarea>
@if ($row->type_flg === 'auto')
		<br/>{{ $schedule->describe($row->send_parameter) }}
@endif
	</td>

	<td class="whitespace-nowrap">
		@if ($row->next_send_date){{ \Illuminate\Support\Carbon::createFromTimestamp($row->next_send_date, \App\Services\Promotions\LegacyTime::ZONE)->format('Y-m-d H:i') }}@endif
	</td>

	<td>
	<div class="flex flex-col items-start gap-1.5">
	@if ((string) $row->disp_flg === '1')
		<x-ui.badge variant="success">起動中</x-ui.badge>
		@if ($canEdit)<x-ui.button size="sm" variant="danger" onclick="setMailStatus('{{ $row->cd }}', '停止')" value="停止する">停止する</x-ui.button>@endif
	@else
		<x-ui.badge variant="danger">停止中</x-ui.badge>
		@if ($canEdit)<x-ui.button size="sm" onclick="setMailStatus('{{ $row->cd }}', '起動')" value="起動する">起動する</x-ui.button>@endif
	@endif

	@if ($canEdit)
	<x-ui.button size="sm" icon="pencil" value="修正する" onclick="javascript:location.href='{{ route('admin.promocion.push.create', ['type_flg' => $row->type_flg, 'cd' => $row->cd]) }}';">修正する</x-ui.button>
	@endif
	</div>
	</td>

  </tr>
@endforeach
</x-ui.table>
<x-slot:footer>
@include('admin.promocion.push._pager', ['url' => $listUrl, 'params' => ['type_flg' => $typeFlg]])
</x-slot:footer>
</x-ui.card>
@else
<x-ui.card :title="$pageTitle . '一覧'"><x-ui.empty icon="inbox" :title="$pageTitle . 'はありません'" /></x-ui.card>
@endif
@endsection
