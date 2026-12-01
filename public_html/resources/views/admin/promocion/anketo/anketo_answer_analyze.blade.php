{{--
	回答解析 — legacy: category3/anketo(2)/anketo_answer_analyze.php
	Variables: $family, $cate, $items (form + stats de AnketoAnswerService::itemStats), $respondents (null = sin 回答状況),
	  $delivered (配信数; null en お客様アンケート), $isMaster (CSV), $listQuery
	Gráficos en <iframe> de /system/inc/graph_pie.php y graph_bar.php (núcleo), como el legacy.
	お客様アンケート: botón «内訳» → 回答一覧 filtrado por la respuesta.
	UI moderna (paso 1): x-ui.card/button; el 詳細 de las respuestas de texto abre el mismo iframe en x-ui.modal «aa-detail»
	(antes $pop de popupwindow-1.8.js y su hoja del legacy). viewAnswerDetail se conserva (la llama también el iframe).
--}}
@extends('layouts.legacy')

@section('menu', 'promocion')

@php
	$customer = $family->isCustomer();
	$title = '『' . $cate->name . '』 回答解析';
	$letters = range('A', 'Z');
@endphp

@section('title', $title . ' ')

@section('css')
@include('admin.promocion.inc._estilos_form')
<style>
.aa-opts { display: inline-block; min-width: 150px; margin: 0; padding: 0; list-style: none; vertical-align: middle; }
.aa-opts li { display: flex; flex-wrap: wrap; align-items: center; gap: 6px; margin-bottom: 4px; font-size: 14px; }
.aa-opts strong { font-variant-numeric: tabular-nums; }
.aa-graph { display: inline-block; max-width: 100%; margin-left: 30px; overflow: hidden; vertical-align: middle; border: 0; }
.aa-big { font-size: 26px; font-weight: 800; color: var(--crm-accent-soft-fg); font-variant-numeric: tabular-nums; }
.aa-frame { display: block; width: 100%; height: min(70vh, 650px); border: 0; border-radius: var(--crm-radius-ctl); background: var(--crm-surface); }
@media (max-width: 640px) { .aa-graph { margin-left: 0; } }
</style>
@endsection

@section('js')
<script type="text/javascript">
$(document).ready(function() {
	$("{{ $family->ac() }}").accordion('option', 'active', 0);
	window.scroll(0,0);
});
@if ($customer)

// 回答内訳ボタン =======================================================================

function viewAnswerDetail( formCD, answer ) {

	location.href = '{{ $family->route('answers', ['pcd' => $cate->cd, 'kensu2' => $listQuery['kensu'] ?? '', 'page2' => $listQuery['page'] ?? '', 'which' => 'sended']) }}&fcd='+ formCD +'&answer='+ encodeURIComponent(answer);

}

// ======================================================================================
@endif
</script>
<script type="text/javascript">
// 詳細 (texto libre): antes ventana $pop de popupwindow-1.8.js; ahora x-ui.modal «aa-detail» con el mismo iframe
function openAnswerList(url, title) {
	var f = document.getElementById('aa-detail-frame');
	f.src = url;
	document.getElementById('modal-aa-detail-title').textContent = title;
	window.dispatchEvent(new CustomEvent('open-modal', { detail: 'aa-detail' }));
	return false;
}
</script>
@endsection

@section('content')
<x-ui.card :title="$title">

<table class="tableBox fm-table">
<tr>
<th>回答状況</th>
<td>
@if ($customer)
<span class="aa-big">{{ $respondents }}</span>件の回答がありました。
@else
<span class="aa-big">{{ $delivered }}</span>人に配信して
<span class="aa-big">{{ $respondents }}</span>人が回答しました。
@endif
</td>
@foreach ($items as $item)
@php
	$form = $item['form'];
	$s = $item['stats'];
@endphp
<tr>
<th>{{ $form->name }}</th>
<td>

@if ($s['type'] === 'array')
@if (count($s['titles']) === 0)
回答はありません。
@endif
<ul class="aa-opts">
@foreach ($s['titles'] as $i => $optionTitle)
<li>
@if ($customer)
<button type="button" name="detailBtn" class="ui-btn ui-btn--sm" value="内訳" onclick="viewAnswerDetail('{{ $form->cd }}', {{ json_encode((string) $optionTitle, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) }})">内訳</button>
@endif
@if ($form->form_type === 'チェックボックス'){{ $letters[$i] ?? '' }}： @endif
<span>[{{ $optionTitle }}]</span>
<strong>{{ $s['counts'][$i] }}</strong>人
@if ($form->form_type !== 'チェックボックス')
({{ number_format($s['total'] > 0 ? $s['counts'][$i] * 100 / $s['total'] : 0, 1) }}%)
@endif
</li>
@endforeach
</ul>
@else
<button type="button" class="ui-btn ui-btn--sm" value="詳細" onclick="return openAnswerList('{{ $family->route('answer', ['pcd' => $cate->cd, 'frmcd' => $form->cd]) }}', {{ json_encode($form->name . '（詳細）', JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) }});">詳細</button>
@endif
@if (in_array($form->form_type, ['セレクト', 'ラジオボタン'], true))
<iframe src="/system/inc/graph_pie.php?w=500&amp;h=150&amp;v={{ rawurlencode(collect($s['titles'])->map(fn ($t, $i) => $t . ',' . $s['counts'][$i])->implode('|')) }}" title="{{ $form->name }}" frameborder="0" width="500" height="170" scrolling="no" class="aa-graph"></iframe>
@elseif ($form->form_type === 'チェックボックス')
<iframe src="/system/inc/graph_bar.php?b=FFFFFF&amp;gb=CCCCCC&amp;lc=000000&amp;gtype=cylinder&amp;l=false&amp;w=500&amp;h=150&amp;x={{ rawurlencode(',' . implode(',', array_slice($letters, 0, count($s['titles'])))) }}&amp;y={{ rawurlencode('回答数') }}&amp;bc=005DFF&amp;v={{ rawurlencode(',' . implode(',', $s['counts'])) }}" title="{{ $form->name }}" frameborder="0" width="550" height="170" scrolling="no" class="aa-graph"></iframe>
@endif

</td>
</tr>
@endforeach
</table>

<x-slot:footer>
<x-ui.button :href="$family->route('index', $listQuery)" icon="chevron-left" class="mr-auto">一覧へ戻る</x-ui.button>
@if ($isMaster)
<form method="post" action="{{ $family->route('csv') }}">
	<input name="pcd" type="hidden" value="{{ $cate->cd }}" />
	<x-ui.button type="submit" name="enter" value="CSV出力する" icon="download">CSV出力する</x-ui.button>
</form>
@endif
</x-slot:footer>
</x-ui.card>

<x-ui.modal name="aa-detail" title="" size="lg">
<iframe id="aa-detail-frame" class="aa-frame" title="回答一覧"></iframe>
</x-ui.modal>
@endsection
