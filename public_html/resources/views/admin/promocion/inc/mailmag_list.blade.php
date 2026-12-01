{{--
	過去配信一覧 — legacy: system/category3/inc/mailmag_list.php (mail_mag/mail_past.php, decomail/mail_past.php)
	Variables: $mailType, $toolName, $pageTitle, $mails (paginador), $perPage, $filters (from, to, texto), $minYear, $maxYear,
	  $isMaster, $canDelete, $shopNames, $clicks [cd => n], $appEnabled, $pushStats [cd => {nobe, real, total}], $routes
	UI moderna (paso 1): x-ui.card/table/pager; se conservan last_search, form_search, #kensu_act, #checkAll, .delCheckbox, deleteChk/deleteMulti.
--}}
@extends('layouts.legacy')

@section('menu', 'promocion')

@section('title', $pageTitle . '一覧' . ' - ' . $siteName)

@php
	[$fy, $fm, $fd] = array_pad(explode('/', (string) $filters['from']), 3, '');
	[$ty, $tm, $td] = array_pad(explode('/', (string) $filters['to']), 3, '');
	$from = ($mails->currentPage() - 1) * $perPage;
	$query = array_filter(['from' => $filters['from'], 'to' => $filters['to'], 'texto' => $filters['texto']], fn ($v) => (string) $v !== '');
	$options = function (int $min, int $max, string $selected) {
		$html = '';
		for ($i = $min; $i <= $max; $i++) {
			$num = sprintf('%02d', $i);
			$html .= '<option value="' . $num . '"' . ($selected !== '' && (int) $selected === $i ? ' selected="selected"' : '') . '>' . $num . '</option>' . "\n";
		}
		return $html;
	};
	$pageLink = fn (int $p) => $routes['past'] . '?' . http_build_query(array_merge($query, ['kensu' => $perPage, 'page' => $p]));
@endphp

@section('css')
<style>
.ml-dates { display: flex; flex-wrap: wrap; align-items: center; gap: 6px; }
.ml-dates .ui-select { width: auto; }
.ml-clamp { display: -webkit-box; -webkit-box-orient: vertical; -webkit-line-clamp: 2; overflow: hidden; overflow-wrap: anywhere; }
</style>
@endsection

@section('js')
<script type="text/javascript">
$(document).ready(function() {
	$("{{ \App\Http\Controllers\Admin\Promotions\MailController::activeAc($mailType) }}").accordion('option', 'active', 0);
	window.scroll(0,0);

	$("#checkAll").click(function(e) {
		var c = $(this).prop('checked');
		$(".delCheckbox").prop('checked', c);
	});
});

function kensuSet(parts){
	document.last_search.kensu.value = parts.value;
	document.last_search.submit();
}

function deleteChk(val) {
	var flg = confirm ( "選択した{{ $toolName }}を削除してもよろしいですか？\n\n削除しない場合は['キャンセル']ボタンを押して下さい");
	if (flg) {
		$.ajax({
			type: "POST",
			url: "{{ $routes['delete'] }}",
			data: "dataCd="+val,
			success: function(msg){
				document.last_search.submit();
			}
		});
	} else {
		return false;
	}
}

function deleteMulti() {
	var temp = '';
	$(".delCheckbox").each(function(index, value){
		if ($(this).prop('checked')) {
			temp += (temp == '') ? $(this).val() : ',' + $(this).val();
		}
	});
	if (temp == '') {
		alert("削除する{{ $toolName }}をチェックして下さい。");
	} else {
		deleteChk(temp);
	}
}
</script>
@endsection

@section('content')
<form method="get" name="last_search" id="last_search" class="displayNone" action="{{ $routes['past'] }}">
<input type="hidden" name="from_year" value="{{ $fy }}" />
<input type="hidden" name="from_month" value="{{ $fm }}" />
<input type="hidden" name="from_day" value="{{ $fd }}" />
<input type="hidden" name="to_year" value="{{ $ty }}" />
<input type="hidden" name="to_month" value="{{ $tm }}" />
<input type="hidden" name="to_day" value="{{ $td }}" />
<input type="hidden" name="texto" value="{{ $filters['texto'] }}" />
<input type="hidden" name="kensu" value="{{ $perPage }}" />
<input type="hidden" name="page" value="{{ $mails->currentPage() }}" />
</form>

<x-ui.card :title="$toolName . '配信検索'">
<form method="get" name="form_search" id="form_search" class="form" action="{{ $routes['past'] }}">
<div class="flex flex-wrap items-end gap-4">
	<x-ui.field label="配信日時" class="mb-0">
	<div class="ml-dates">
		<select name="from_year" id="from_year" class="ui-select" aria-label="開始 年"><option value="">&nbsp;</option>{!! $options($minYear, $maxYear, $fy) !!}</select>年
		<select name="from_month" id="from_month" class="ui-select" aria-label="開始 月"><option value="">&nbsp;</option>{!! $options(1, 12, $fm) !!}</select>月
		<select name="from_day" id="from_day" class="ui-select" aria-label="開始 日"><option value="">&nbsp;</option>{!! $options(1, 31, $fd) !!}</select>日
		<span class="px-1">～</span>
		<select name="to_year" id="to_year" class="ui-select" aria-label="終了 年"><option value="">&nbsp;</option>{!! $options($minYear, $maxYear, $ty) !!}</select>年
		<select name="to_month" id="to_month" class="ui-select" aria-label="終了 月"><option value="">&nbsp;</option>{!! $options(1, 12, $tm) !!}</select>月
		<select name="to_day" id="to_day" class="ui-select" aria-label="終了 日"><option value="">&nbsp;</option>{!! $options(1, 31, $td) !!}</select>日
	</div>
	</x-ui.field>
	<x-ui.input name="texto" id="texto" label="キーワード" :value="$filters['texto']" class="min-w-[220px]" />
	<x-ui.button variant="primary" type="submit" name="act" value="検索する" icon="search">検索する</x-ui.button>
</div>
<input type="hidden" name="kensu" value="{{ $perPage }}" />
</form>
</x-ui.card>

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
	@if ($canDelete)
	<th scope="col"><input type="checkbox" id="checkAll" value="1" aria-label="すべて選択" /></th>
	@endif
	<th scope="col">ID</th>
	<th scope="col">配信日時</th>
@if ($isMaster)
	<th scope="col">フッター表記店舗</th>
@endif
	<th scope="col">タイトル</th>
	<th scope="col">抽出条件</th>
@if ($mailType === 'mycoupon')
	<th scope="col">ｸｰﾎﾟﾝ</th>
@endif
	<th scope="col" class="is-num">ﾒﾙﾏｶﾞｸﾘｯｸｶｳﾝﾄ率<br /><small class="font-normal">(ﾒﾙﾏｶﾞｸﾘｯｸｶｳﾝﾄ/総配信数)</small></th>
	@if ($appEnabled)
		<th scope="col" class="is-num">ﾌﾟｯｼｭｸﾘｯｸｶｳﾝﾄ率<br /><small class="font-normal">(ﾌﾟｯｼｭｸﾘｯｸｶｳﾝﾄ/総配信数)</small></th>
	@endif
	<th scope="col"><span class="sr-only">操作</span></th>
  </tr>
</x-slot:head>
@foreach ($mails as $row => $mail)
@php
	$m = fn (string $c) => $mail->getAttribute($c);
	$display = (string) $m('search_display');
	if (mb_strwidth($display) > 50) $display = mb_strimwidth($display, 0, 50) . '...';
	$clickCount = (int) ($clicks[$mail->cd] ?? 0);
	$total = (int) $m('配信総数');
	$link = array_merge($query, ['mailmagcd' => $mail->cd, 'page' => $mails->currentPage()]);
	$push = $pushStats[$mail->cd] ?? null;
	$pushReal = $push && $push->real && $push->total ? (int) ceil($push->real / $push->total * 100) : 0;
	$shopCell = $shopNames[$m('登録者')] ?? '';
@endphp
  <tr>
	@if ($canDelete)
	<td><input type="checkbox" class="delCheckbox" value="{{ $mail->cd }}" aria-label="選択 {{ $mail->cd }}" /></td>
	@endif
	<td class="text-muted">{{ $mail->cd }}</td>
	<td class="whitespace-nowrap">{{ $m('配信日') }}<br />
      {{ $m('配信時間') }}@if ((string) $m('画像有無') === '1') <span class="text-muted" title="画像"><x-ui.icon name="layers" :size="14" /><span class="sr-only">画像</span></span>@endif</td>
@if ($isMaster)
	<td class="max-w-[14em]"><span class="ml-clamp" title="{{ $shopCell }}">{{ $shopCell }}</span></td>
@endif
	<td class="font-semibold">{{ $m('タイトル') }}</td>
	<td class="text-[13px] text-muted">
	{{ $display }}
    </td>
@if ($mailType === 'mycoupon')
    <td>{{ $mail->type_data_cd ? ($couponTitles[$mail->type_data_cd] ?? '') : '' }}</td>
@endif
    <td class="is-num align-top">
		<x-ui.button size="sm" :href="$routes['recipients'] . '?' . http_build_query($link)">クリック詳細</x-ui.button>
		@if ($total !== 0)
		<div class="mt-1 font-bold">{{ \App\Services\Promotions\ClickStats::rate($clickCount, $total) }}</div><span class="text-[12px] text-muted">({{ $clickCount }}件/{{ $total }}件)</span>
		@endif
    </td>
    @if ($appEnabled)
    <td class="is-num align-top">
		{{-- push espejo de la お知らせ: push_past_shousai.php?data_type=mailmaga (S4) --}}
		<x-ui.button size="sm" :href="route('admin.promocion.push.show', array_merge($query, ['pushcd' => $mail->cd, 'page' => $mails->currentPage(), 'data_type' => 'mailmaga']))">クリック詳細</x-ui.button>
		<div class="mt-1 text-[12px] text-muted">
		<span class="text-[16px] font-bold text-ink">{{ $pushReal }}%</span><br>
		総配信数:{{ $push->total ?? 0 }}<br>
		閲覧のべ人数:{{ $push->nobe ?? 0 }}<br>
		閲覧実人数:{{ $push->real ?? 0 }}<br>
		</div>
    </td>
    @endif
	<td>
	<div class="flex flex-col items-start gap-1.5">
	<x-ui.button size="sm" :href="$routes['show'] . '?' . http_build_query($link)">詳細</x-ui.button>
	@if ($canDelete)
	<x-ui.button size="sm" variant="danger" href="javascript:void(0)" onclick="deleteChk({{ $mail->cd }}); return false;">削除</x-ui.button>
	@endif
	</div>
    </td>
  </tr>
@endforeach
</x-ui.table>
<x-slot:footer>
@if ($canDelete)
<x-ui.button variant="danger" size="sm" name="delMultiBtn" onclick="deleteMulti();" :value="'チェックした' . $toolName . 'を削除する'" icon="trash" class="mr-auto">チェックした{{ $toolName }}を削除する</x-ui.button>
@endif
<x-ui.pager :page="$mails->currentPage()" :last="$mails->lastPage()" :url="$pageLink" class="m-0" />
</x-slot:footer>
</x-ui.card>
@else
<x-ui.card :title="$pageTitle"><x-ui.empty icon="inbox" :title="'現在過去' . $toolName . '配信はありません'" /></x-ui.card>
@endif
@endsection
