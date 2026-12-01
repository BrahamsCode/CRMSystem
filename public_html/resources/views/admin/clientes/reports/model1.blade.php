{{-- Legacy: system/category1/shukei/model1.php (+ model1_search.php): 【<campo>】集計, ventana sin cabecera ni menú.
     Variables: $form (CustomField: cd, name, titles), $graphType ('pie' | 'bar'), $meta (CustomerReportService::applyVisitFilters:
       field, title, titleB, rirekiTitle, addRirekiStr), $blocks (list: key, value, total, counts [opción => veces]),
       + las de partials/visit-search-form ($in, $shops, $isMaster, $staffShopCd, $staffShopName, $selfUrl, $years).
     メール: el legacy ponía el SQL en los ocultos mail_where*; aquí van `field=…&value=…[&option=…]` y el servidor arma el
     filtro (model1_select.php). Tras guardarlo, la ventana de origen pasa a 内容設定 de メール配信 (S3). --}}
@extends('layouts.legacy-popup')

@section('title', 'トップ -総合業務管理システム-')

@section('css')
@include('admin.clientes.reports.partials.head')
@endsection

@section('js')
<script type="text/javascript">

function sendMailConfirm(target) {

	var conf = confirm("起動元の管理画面をメール作成画面に切り替えます。\nよろしいですか？");

	if (conf) {

		var where = $("#mail_where"+target).val();
		var cond = $("#mail_cond"+target).val();

		document.mailForm.conditionText.value = cond;
		document.mailForm.otherCondition.value = where;

		var sendData = $("#mailForm").serialize();
		$.ajax({
			type: "POST",
			url: "{{ route('legacy.clientes.reports.model1-select') }}",
			data: sendData,
			success: function(resp){
				window.opener.location.href = "{{ route('admin.promocion.mail.create') }}?search_uniqid="+resp;
			}
		});

	} else {

		return false;

	}
}

</script>
@endsection

@php
	$alpha = range('A', 'Z');
	$cond = (string) ($in['cond'] ?? '');
@endphp

@section('content')
<div class="space-y-4">

<h1 class="font-heading text-lg font-semibold text-ink">【{{ $form->name }}】集計</h1>

@include('admin.clientes.reports.partials.visit-search-form', ['formCd' => $form->cd])

<p class="text-sm text-muted">※本集計は、カルテツールにより入力されたデータを元に算出しています。</p>
<h2 class="font-heading text-base font-semibold text-ink">【{{ $form->name }}】{{ $meta['rirekiTitle'] . $meta['title'] . $meta['titleB'] }}集計</h2>
@if (count($blocks) > 0)
@foreach ($blocks as $n => $block)
@php
	$resultNum = $n + 1;
	$mainToken = $meta['field'] !== '' ? http_build_query(['field' => $meta['field'], 'value' => $block['value']]) : '';
	$mailCond = '【' . $form->name . '】' . $meta['rirekiTitle'] . $meta['title'] . ($cond !== '' ? $block['key'] : '全て');
	$mailJs = 'sendMailConfirm(' . \Illuminate\Support\Js::from((string) $resultNum) . ');';
	$total = array_sum($block['counts']);
	$pie = [];
	$letters = [];
	$values = [];
@endphp
<x-ui.card :title="$cond !== '' ? (string) $block['key'] : null">
<x-slot:actions>
@include('admin.clientes.reports.partials.type-links')
<input type="hidden" id="mail_where{{ $resultNum }}" value="{{ $mainToken }}" />
<input type="hidden" id="mail_cond{{ $resultNum }}" value="{{ $mailCond }}" />
<x-ui.button size="sm" icon="mail" :value="$mailCond . 'の人にメールを送信する'" :onclick="$mailJs">{{ $mailCond }}の人にメールを送信する</x-ui.button>
</x-slot:actions>

<p class="mb-3 font-heading text-lg font-semibold tnum">述べ人数：{{ $block['total'] }}人</p>
<div class="grid grid-cols-1 items-center gap-4 lg:grid-cols-[minmax(0,1fr)_auto] [&_div]:m-0">
<div class="ui-table-wrap min-w-0">
<table class="ui-table">
<thead><tr><th scope="col">回答</th><th scope="col" class="is-num">人数</th><th scope="col" class="is-num">割合</th></tr></thead>
<tbody>
@foreach (array_keys($block['counts']) as $i => $option)
@php
	$count = $block['counts'][$option];
	$letter = $graphType === 'pie' ? '' : ($alpha[$i] ?? '') . '： ';
	$percent = $total > 0 ? $count * 100 / $total : 0;
	$subToken = ltrim($mainToken . '&' . http_build_query(['option' => (string) $option]), '&');
	if ($graphType === 'pie') {
		$pie[] = $option . ',' . $count;
	} else {
		$letters[] = $alpha[$i] ?? '';
		$values[] = $count;
	}
@endphp
<tr>
<td><input type="hidden" id="mail_where{{ $resultNum . $i }}" value="{{ $subToken }}" /><input type="hidden" id="mail_cond{{ $resultNum . $i }}" value="{{ $mailCond }}・{{ $option }}" />{{ $letter }}@if ($count > 0)<a href="javascript:void(0);" onclick="sendMailConfirm('{{ $resultNum . $i }}');" class="font-medium text-accent-fg underline">{{ $option }}</a>@else{{ $option }}@endif</td>
<td class="is-num tnum"><strong>{{ $count }}</strong>人</td>
<td class="is-num tnum">{{ number_format($percent, 1) }}%</td>
</tr>
@endforeach
</tbody>
</table>
</div>
@if ($graphType === 'pie')
<iframe src="/system/inc/graph_pie.php?w=500&amp;h=200&amp;v={{ rawurlencode(implode('|', $pie)) }}" frameborder="0" width="500" height="220" scrolling="no" class="max-w-full overflow-hidden"></iframe>
@else
<iframe src="/system/inc/graph_bar.php?b=FFFFFF&amp;gb=CCCCCC&amp;lc=000000&amp;gtype=cylinder&amp;l=false&amp;w=500&amp;h=200&amp;x={{ rawurlencode(',' . implode(',', $letters)) }}&amp;y={{ rawurlencode('回答数') }}&amp;bc=005DFF&amp;v={{ rawurlencode(',' . implode(',', $values)) }}" frameborder="0" width="550" height="220" scrolling="no" class="max-w-full overflow-hidden"></iframe>
@endif
</div>
</x-ui.card>
@endforeach
@include('admin.clientes.reports.partials.mail-form')
@else
<x-ui.empty icon="inbox" title="該当データがありません。" />
@endif

</div>
@endsection
