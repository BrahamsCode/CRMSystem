{{--
	アンケート一覧 / 過去アンケート配信一覧 / お客様アンケート一覧 — legacy: category3/anketo(2)/anketo_cate_list.php (+ inc/page.php)
	Variables: $family (AnketoFamily), $pageTitle, $sended, $which, $cates, $extra (cd => respondents, total, display),
	  $total, $page, $kensu, $maxPage, $from, $activeCd (お客様アンケート «選択»)
	name/comment se guardan con get_form (texto plano): se imprimen escapados.
	UI moderna (paso 1): x-ui.card/table/pager/button; mismos form_cnt (kensuSet), .setAnketo y enlaces 詳細/解析/回答.
--}}
@extends('layouts.legacy')

@section('menu', 'promocion')

@section('title', $pageTitle . '一覧 - ' . $siteName)

@php
	$listUrl = fn (array $q) => $family->route('index', array_filter($q + ['which' => $which], fn ($v) => (string) $v !== ''));
@endphp

@section('js')
<script type="text/javascript">
$(document).ready(function() {
	$("{{ $family->ac() }}").accordion('option', 'active', 0);
	window.scroll(0,0);
@if ($family->isCustomer())

	// アンケート選択 =========================================================================

	$('input.setAnketo').bind('click',function(){

		var thisElm = $(this)
		  , thisVal = thisElm.val();

		$('input.setAnketo').attr('checked',false);

		$.ajax({

			type: "POST",
			url: "/system/category3/anketo2/ajax_set_anketo.php",
			data: "anketo_cd="+thisVal,

			success: function(data){
				if (data == 'success') thisElm.attr('checked',true);
			},
			complete: function(){}

		});

	});
@endif
});

// 表示件数
function kensuSet(parts){
	location=parts.options[parts.selectedIndex].value;
}
</script>
@endsection

@section('content')
<x-ui.card :title="$pageTitle . '一覧'" flush>
@if (! $family->isCustomer() && ! $sended)
<x-slot:actions>
<x-ui.button variant="primary" size="sm" :href="$family->route('create')" icon="plus">{{ $pageTitle }}新規追加</x-ui.button>
</x-slot:actions>
@endif

@if ($family->isCustomer())
<div class="px-5 pt-4">
<x-ui.alert variant="info"><p class="m-0">一覧で「選択」にチェックをいれたアンケートは、「<span class="attention">{{ $toolNames['magazine'] }}管理</span>」「<span class="attention">デコメール管理</span>」「<span class="attention">フォロー{{ $toolNames['mail'] }}管理</span>」「<span class="attention">自動{{ $toolNames['mail'] }}管理</span>」の各<strong class="text-accent-fg">新規{{ $toolNames['mail'] }}作成画面</strong>にて<span class="attention">「お客様アンケートのURL」が挿入出来る</span>ようになります。本文に貼り付けてご利用ください。</p></x-ui.alert>
</div>
@endif

@if ($total > 0)
<div id="form" class="flex flex-wrap items-center justify-between gap-3 px-5 py-3">
<p class="m-0 text-[13px] text-muted">{{ $from + 1 }}件～{{ min($from + $kensu, $total) }}件目/{{ $total }}件中</p>
<form method="post" name="form_cnt" id="form_cnt" class="form" action="{{ $family->route('index') }}">
<p class="maxListLength m-0 flex items-center gap-2"><label for="kensu_act" class="text-[13px] text-muted">表示件数</label>
<select name="kensu_act" id="kensu_act" class="selectBox ui-select w-auto" onchange="kensuSet(this)">
@for ($srow = 10; $srow < 60; $srow += 10)
<option value="{{ $listUrl(['kensu' => $srow, 'page' => $page]) }}"@if ($srow == $kensu) selected @endif>{{ $srow }}</option>
@endfor
</select>
</p>
</form>
</div>

<x-ui.table>
<x-slot:head>
  <tr>
    <th scope="col">ID</th>
    <th scope="col">アンケート名</th>
    <th scope="col">コメント</th>
@if ($sended)
    <th scope="col">振分配信</th>
    <th scope="col">回答数<br />配信数</th>
@endif
@if ($family->isCustomer())
    <th scope="col">選択</th>
    <th scope="col"><span class="sr-only">詳細・解析・回答</span></th>
@else
    <th scope="col"><span class="sr-only">詳細</span></th>
@endif
 </tr>
</x-slot:head>
@foreach ($cates as $row => $cate)
@php
	$detailUrl = $family->route('forms.index', array_filter(['pcd' => $cate->cd, 'kensu' => $kensu, 'page' => $page, 'which' => $which], fn ($v) => (string) $v !== ''));
	$analyzeUrl = $family->route('analyze', array_filter(['pcd' => $cate->cd, 'kensu' => $kensu, 'page' => $page, 'which' => $which], fn ($v) => (string) $v !== ''));
@endphp
  <tr>
    <td class="text-muted">{{ $cate->cd }}</td>
    <td class="font-semibold">{{ $cate->name }}</td>
    <td class="text-[13px]">{!! nl2br(e($cate->comment)) !!}</td>
@if ($sended)
    <td class="text-[13px]">{{ $extra[$cate->cd]['display'] }}</td>
    <td class="whitespace-nowrap">{{ $extra[$cate->cd]['respondents'] }} / {{ $extra[$cate->cd]['total'] }} <small>(人)</small></td>
@endif
@if ($family->isCustomer())
    <td><input type="checkbox" name="set_anketo" value="{{ $cate->cd }}" aria-label="選択" id="setAnketo_{{ $cate->cd }}" class="setAnketo"@if ($activeCd !== null && (int) $activeCd === (int) $cate->cd) checked="checked"@endif /></td>
    <td><div class="flex gap-1">
    <x-ui.button size="sm" :href="$detailUrl">詳細</x-ui.button>
    <x-ui.button size="sm" :href="$analyzeUrl">解析</x-ui.button>
    <x-ui.button size="sm" :href="$family->route('answers', ['pcd' => $cate->cd, 'kensu2' => $kensu, 'page2' => $page, 'which' => 'sended'])">回答</x-ui.button>
    </div></td>
@else
    <td><div class="flex gap-1">
    <x-ui.button size="sm" :href="$detailUrl">詳細</x-ui.button>
@if ((string) $cate->hyouji_flg === '1')<x-ui.button size="sm" :href="$analyzeUrl">解析</x-ui.button>@endif
    </div></td>
@endif
  </tr>
@endforeach
</x-ui.table>

@else
<x-ui.empty icon="inbox" title="該当する情報がみつかりません。">
@if (! $family->isCustomer())
<x-ui.button :href="$family->route('create')" icon="plus">新規追加する</x-ui.button>
@endif
</x-ui.empty>
@endif

@if ($cates->count() > 0 && $maxPage > 1)
<x-slot:footer><x-ui.pager :page="(int) $page" :last="(int) $maxPage" :url="fn ($l) => $listUrl(['page' => $l, 'kensu' => $kensu])" class="m-0" /></x-slot:footer>
@endif
</x-ui.card>
@endsection
