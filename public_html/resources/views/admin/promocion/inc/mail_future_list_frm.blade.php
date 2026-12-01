{{--
	予約配信一覧 — legacy: system/category3/inc/mail_future_list_frm.php
	(mail_mag, decomail, follow y auto con 起動/停止)
	Variables: las comunes de MailController y $mails (paginador), $perPage, $pageTitle, $shopNames, $kengenNo, $statusUrl
	UI moderna (paso 1): x-ui.card/table/badge/pager; se conservan form_search (kensuSet), #kensu_act y setMailStatus().
--}}
@extends('layouts.legacy')

@section('menu', 'promocion')

@section('title', $pageTitle . '一覧' . ' - ' . $siteName)

@php
	$recurring = in_array($mailType, ['follow', 'followdeco', 'auto', 'autodeco'], true);
	$canEdit = $isMaster || Gate::allows('kengen.' . $kengenNo . '.3');
	$canStatus = $isMaster || Gate::allows('kengen.' . $kengenNo . '.4');
	$hasStatus = in_array($mailType, ['auto', 'follow', 'yoyaku'], true);
	$from = ($mails->currentPage() - 1) * $perPage;
@endphp

@section('css')
<style>
/* 予約配信一覧 (UI moderna) */
.naiyouPreviewArea { width: 16em; max-height: 150px; margin: 4px 0 0; padding: 6px 8px; overflow-y: auto; border: 1px solid var(--crm-line); border-radius: var(--crm-radius-ctl); background: var(--crm-surface-2); font-size: 12.5px; }
.naiyouPreviewArea span { white-space: normal !important; }
.mfl-text { width: 16em; min-height: 72px; margin-top: 4px; font-size: 12.5px; }
.mfl-clamp { display: -webkit-box; -webkit-box-orient: vertical; -webkit-line-clamp: 2; overflow: hidden; overflow-wrap: anywhere; }
.mfl-actions { display: flex; flex-direction: column; align-items: flex-start; gap: 6px; }
</style>
@endsection

@section('js')
<script type="text/javascript">
$(document).ready(function() {
	$("{{ $activeAc }}").accordion('option', 'active', 0);
	window.scroll(0,0);
});

// 起動 / 停止 (ajax_change_status.php)
function setMailStatus(cd, st) {
	if (confirm(st+"してもよろしいですか？")) {
		$.ajax({
			type: "POST",
			url: "{{ $statusUrl }}",
			data: { cd: cd, st: st, _token: "{{ csrf_token() }}" },
			success: function(msg){
				location.href = "{{ $routes['future'] }}";
			}
		});
	}
}

function kensuSet(parts){
	document.form_search.kensu.value = parts.value;
	document.form_search.submit();
}
</script>
@endsection

@section('content')
<form method="get" name="form_search" id="form_search" class="displayNone" action="{{ $routes['future'] }}">
<input type="hidden" name="kensu" id="kensu" value="{{ $perPage }}" />
<input type="hidden" name="page" id="page" value="{{ $mails->currentPage() }}" />
</form>

@if ($mails->total() > 0)
<x-ui.card :title="$pageTitle" :description="($from + 1) . '件～' . min($from + $perPage, $mails->total()) . '件目/' . $mails->total() . '件中'" flush>
<x-slot:actions>
<label for="kensu_act" class="text-[13px] text-muted">表示件数</label>
<select name="kensu_act" id="kensu_act" class="selectBox ui-select w-auto" onchange="kensuSet(this)">
@foreach ([10, 20, 30, 50, 100] as $n)
<option value="{{ $n }}" @selected($perPage === $n)>{{ $n }}件</option>
@endforeach
</select>
</x-slot:actions>
<x-ui.table>
<x-slot:head>
	<tr>
	<th scope="col">ID</th>
	<th scope="col">配信日時</th>
@if ($isMaster)
	<th scope="col">@if ($recurring)配信対象店舗 ／ @endif フッター表記店舗</th>
@endif
	<th scope="col">内容</th>
	<th scope="col">配信条件</th>
	<th scope="col"><span class="sr-only">操作</span></th>
	</tr>
</x-slot:head>
@foreach ($mails as $row => $mail)
@php $m = fn (string $c) => $mail->getAttribute($c); @endphp
	<tr>
	<td class="text-muted">{{ $mail->cd }}</td>
	<td class="whitespace-nowrap">{{ $m('配信日') }}<br>{{ $m('配信時間') }}</td>
@if ($isMaster)
	{{-- follow/auto: tienda destino del 振分配信 (« tb_shop_cd = N») o 全店舗 --}}
	@php $shopCell = ($recurring ? (preg_match('/ tb_shop_cd = ([0-9]+)/', (string) $m('振分配信'), $hit) ? ($shopNames[$hit[1]] ?? '') : '全店舗') . ' ／ ' : '') . ($shopNames[$m('登録者')] ?? ''); @endphp
	<td class="max-w-[16em]"><span class="mfl-clamp" title="{{ $shopCell }}">{{ $shopCell }}</span></td>
@endif
	<td>
	件名：<strong>{{ $m('タイトル') }}</strong><br />
	@if (in_array($mail->type_flg, ['deco', 'followdeco', 'autodeco', 'remdeco', 'posremdeco'], true))
	<div class="naiyouPreviewArea">{!! $m('pc内容') !!}</div>
	@else
	<textarea name="naiyou" class="ui-textarea mfl-text" rows="3" readonly="readonly" aria-label="内容">{{ $m('pc内容') }}</textarea>
	@endif
	</td>
	<td>
	<textarea name="naiyou" class="ui-textarea mfl-text" rows="3" readonly="readonly" aria-label="配信条件">{{ preg_match("/AND COALESCE\(s1.entry_type, ''\) IN \('1','2','3','4'/i", (string) $m('振分配信')) ? "※携帯予約の方にだけ配信する\n\n" : '' }}{{ $m('search_display') }}</textarea>
	@if (in_array($mailType, ['auto', 'autodeco'], true))
	@php $p = array_pad(explode('<>', (string) $m('send_parameter')), 3, ''); @endphp
	<br/>{!! \App\Http\Controllers\Admin\Promotions\MailController::autoParameters($p[0], $p[1], $p[2], $p[0] === '2' ? $p[1] : '', '&lt;&gt;') !!}
	@endif
	</td>
	<td>
	<div class="mfl-actions">
	@if ($hasStatus)
	@if ((string) $mail->disp_flg === '')
		<x-ui.badge variant="success">起動中</x-ui.badge>
		@if ($canStatus)<x-ui.button size="sm" variant="danger" onclick="setMailStatus('{{ $mail->cd }}', '停止')" value="停止する">停止する</x-ui.button>@endif
	@else
		<x-ui.badge variant="danger">停止中</x-ui.badge>
		@if ($canStatus)<x-ui.button size="sm" onclick="setMailStatus('{{ $mail->cd }}', '起動')" value="起動する">起動する</x-ui.button>@endif
	@endif
	@endif
	@if ($canEdit)
	<x-ui.button size="sm" icon="pencil" value="修正する" onclick="javascript:location.href='{{ $routes['edit'] }}?mailmagcd={{ $mail->cd }}';">修正する</x-ui.button>
	@endif
	</div>
	</td>
  </tr>
@endforeach
</x-ui.table>
@if ($mails->lastPage() > 1)
<x-slot:footer><x-ui.pager :page="$mails->currentPage()" :last="$mails->lastPage()" :url="fn ($p) => $routes['future'] . '?kensu=' . $perPage . '&page=' . $p" class="m-0" /></x-slot:footer>
@endif
</x-ui.card>
@else
<x-ui.card :title="$pageTitle"><x-ui.empty icon="inbox" :title="$pageTitle . 'はありません'" /></x-ui.card>
@endif
@endsection
