{{--
	回答一覧 (respuestas de texto de un ítem, popup del 回答解析) — legacy: category3/anketo(2)/anketo_answer_shousai.php
	(+ ../inc/page_control.php). Variables: $family, $formCd, $pcd, $rows, $total, $page, $kensu, $maxPage, $from
	text_data se guarda como lo escribió el cliente: se imprime escapado.
	UI moderna (paso 1): x-ui.card/table/pager; mismos form_search (kensuSet) y parent.viewAnswerDetail.
--}}
@extends('layouts.legacy-popup')

@section('title', '')

@php
	$link = fn (int $p) => $family->route('answer', ['page' => $p, 'frmcd' => $formCd, 'pcd' => $pcd, 'kensu' => $kensu]);
@endphp

@section('js')
<script type="text/javascript">
//表示件数の制御

function kensuSet(parts){
	document.form_search.kensu.value = parts.value;
	document.form_search.submit();
}

</script>
@endsection

@section('content')
<form method="post" name="form_search" id="form_search" class="displayNone" action="{{ $family->route('answer') }}">
<input type="hidden" name="kensu" id="kensu" value="{{ $kensu }}" />
<input type="hidden" name="page" id="page" value="{{ $page }}" />
<input type="hidden" name="frmcd" id="frmcd" value="{{ $formCd }}" />
<input type="hidden" name="pcd" value="{{ $pcd }}" />
</form>

<x-ui.card title="回答一覧" flush class="mb-0">
@if ($total > 0)
<x-slot:actions>
<div id="form" class="flex items-center gap-2"><label for="kensu_act" class="text-[13px] text-muted">表示件数</label><select name="kensu_act" id="kensu_act" class="selectBox ui-select w-auto" onchange="kensuSet(this)">
@for ($i = 1; $i <= 5; $i++)
<option value="{{ $i * 10 }}" @if ($kensu == $i * 10) selected @endif>{{ $i * 10 }}</option>
@endfor
</select></div>
</x-slot:actions>

<p class="m-0 px-5 py-3 text-[13px] text-muted">{{ $from + 1 }}件～{{ min($from + $kensu, $total) }}件目/{{ $total }}件中</p>

<x-ui.table>
<x-slot:head>
  <tr>
    <th scope="col"><span class="sr-only">No.</span></th>
    <th scope="col">回答内容</th>
@if ($family->isCustomer())
    <th scope="col"><span class="sr-only">内訳</span></th>
@endif
  </tr>
</x-slot:head>
@foreach ($rows as $row => $answer)
  <tr>
	<td class="text-muted">{{ $from + 1 + $row }}</td>
	<td>{!! nl2br(e($answer->text_data)) !!}</td>
@if ($family->isCustomer())
	<td><button type="button" name="detailBtn" class="ui-btn ui-btn--sm" value="内訳" onclick="parent.viewAnswerDetail('{{ $formCd }}', {{ json_encode((string) $answer->text_data, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) }})">内訳</button></td>
@endif
  </tr>
@endforeach
</x-ui.table>

@if ($maxPage > 1)
<x-slot:footer><x-ui.pager :page="(int) $page" :last="(int) $maxPage" :url="$link" class="m-0" /></x-slot:footer>
@endif
@else
<x-ui.empty icon="inbox" title="データがありません。" />
@endif
</x-ui.card>
@endsection
