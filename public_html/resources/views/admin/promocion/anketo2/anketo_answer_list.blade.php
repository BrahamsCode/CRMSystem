{{--
	お客様アンケート回答検索 / 回答一覧 — legacy: category3/anketo2/anketo_answer_list.php (+ inc/page.php)
	Variables: $family, $pcd, $in (parámetros, con el periodo completado), $items (ítems con «回答一覧に表示»), $answers
	  (página actual: cd, tb_customer_cd, category_inner_group, touroku_date, data[form_cd]), $customers (cd => id, name, email1,
	  kojin_sex, disp_flg, age, raiten_cnt, answer_cnt), $total, $page, $kensu, $maxPage, $from, $carry ($add_getstr / $add_poststr),
	  $checked (cd de sub marcados para 返信), $minYear, $thisYear
	UI moderna (paso 1): x-ui.card/table/pager/button; mismos form_search, form_cnt (kensuSet), mail_send_form, #check_all y
	  ventanas window.open. Fechas del buscador con selects ui-select.
	Datos del cliente y respuestas: texto plano, se imprimen escapados.
--}}
@extends('layouts.legacy')

@section('menu', 'promocion')

@section('title', 'お客様アンケート回答一覧 - ' . $siteName)

@php
	$v = fn (string $k) => (string) ($in[$k] ?? '');
	$listUrl = fn (array $q) => $family->route('answers', $q + ['pcd' => $pcd] + $carry);
	$options = function (int $min, int $max, string $selected) {
		$html = '';
		for ($i = $min; $i <= $max; $i++) {
			$num = $i < 10 ? '0' . $i : (string) $i;
			$html .= '<option value="' . $num . '"' . ($selected !== '' && $num == $selected ? ' selected' : '') . '>' . $num . "</option>\n";
		}
		return new \Illuminate\Support\HtmlString($html);
	};
	$popup = fn (string $url) => "javascript:window.open('" . $url . "', 'mywindow1', 'width=970, height=550, menubar=no, toolbar=no, scrollbars=yes'); $('#yoyakuCustomerPopCloseBtn').click();";
@endphp

@section('css')
<style>
.an-form { width: 100%; table-layout: fixed; }
.an-form > tbody > tr > th { width: 160px; }
.an-form select { display: inline-block; width: auto !important; min-width: 4.5em; margin: 2px 0; }
</style>
@endsection

@section('js')
<script type="text/javascript">
$(document).ready(function() {

	$(".ac109").accordion('option', 'active', 0);
	window.scroll(0,0);


	// 全チェック =============================================================================

	$("#check_all").click(function(e) {

		var check = $(this).attr('checked');

		$(".reply_mail_check").attr('checked', check);

	});


	// 返信メール作成ボタン ===================================================================

	$('#enter').bind('click', function(e){

		if ($('.reply_mail_check:checked').length > 0) {
			$('#mail_send_form').submit();
		} else {
			jAlert("メールを返信したいお客様の左側にあるチェックボックスにチェックを入れてください。","確認");
		}

	});


	// ========================================================================================


});

// 表示件数
function kensuSet(parts){

	location.href = parts.options[parts.selectedIndex].value;

}
</script>
@endsection

@section('content')
<x-ui.card title="お客様アンケート回答検索">

<form method="post" name="form_search" id="form_search" class="form" action="{{ $family->route('answers') }}">

<table class="tableBox an-form">
  <tr>
    <th><label for="send_date">アンケート登録日</label></th>
    <td>

      <select name="from_year" id="from_year" class="ui-select w-auto">
      <option value="">&nbsp;</option>
      {{ $options($minYear, $thisYear, $v('from_year')) }}
      </select>年
      <select name="from_month" id="from_month" class="ui-select w-auto">
      <option value="">&nbsp;</option>
      {{ $options(1, 12, $v('from_month')) }}
      </select>月
      <select name="from_day" id="from_day" class="ui-select w-auto">
      <option value="">&nbsp;</option>
      {{ $options(1, 31, $v('from_day')) }}
      </select>日&nbsp;

      <select name="from_h" id="from_h" class="ui-select w-auto">
      <option value="">&nbsp;</option>
      {{ $options(0, 23, $v('from_h')) }}
      </select>時
      <select name="from_i" id="from_i" class="ui-select w-auto">
      <option value="">&nbsp;</option>
      {{ $options(0, 59, $v('from_i')) }}
      </select>分

      &emsp;～&emsp;

      <select name="to_year" id="to_year" class="ui-select w-auto">
      <option value="">&nbsp;</option>
      {{ $options($minYear, $thisYear, $v('to_year')) }}
      </select>年
      <select name="to_month" id="to_month" class="ui-select w-auto">
      <option value="">&nbsp;</option>
      {{ $options(1, 12, $v('to_month')) }}
      </select>月
      <select name="to_day" id="to_day" class="ui-select w-auto">
      <option value="">&nbsp;</option>
      {{ $options(1, 31, $v('to_day')) }}
      </select>日&nbsp;

      <select name="to_h" id="to_h" class="ui-select w-auto">
      <option value="">&nbsp;</option>
      {{ $options(0, 23, $v('to_h')) }}
      </select>時
      <select name="to_i" id="to_i" class="ui-select w-auto">
      <option value="">&nbsp;</option>
      {{ $options(0, 59, $v('to_i')) }}
      </select>分

    </td>
  </tr>
</table>

<div class="mt-5 flex justify-end border-t border-line pt-4">
<x-ui.button variant="primary" type="submit" name="act" value="検索する" icon="search">検索する</x-ui.button>
<input type="hidden" name="pcd" value="{{ $pcd }}" />
<input type="hidden" name="which" value="{{ $v('which') }}" />
<input type="hidden" name="page" value="{{ $v('page') }}" />
<input type="hidden" name="kensu" value="{{ $v('kensu') }}" />
<input type="hidden" name="page2" value="{{ $v('page2') }}" />
<input type="hidden" name="kensu2" value="{{ $v('kensu2') }}" />
<input type="hidden" name="fcd" value="{{ $v('fcd') }}" />
<input type="hidden" name="answer" value="{{ $v('answer') }}" />
</div>

</form>
</x-ui.card>

<x-ui.card title="お客様アンケート回答一覧" flush>
<div class="px-5 pt-4">
<x-ui.alert variant="info"><p>個別返信メールは同一文章で複数のお客様に返信をすることができます。<br />
メールを返信したいお客様の左側にあるチェックボックスにチェックを入れてから「返信メール作成」ボタンを押してください。文章を作成する画面に移ります。<br />
※チェックを入れることの出来ないお客様はメールアドレスの無いお客様です。<br />
<span class="attention">チェックをしたお客様に対してメールを送る場合は次のページに行く前にメールを送信してください。ページを切り替えるとチェックが消えてしまいます。</span></p></x-ui.alert>
</div>

@if ($total > 0)
<div id="form" class="flex flex-wrap items-center justify-between gap-3 px-5 py-3">
<p class="m-0 text-[13px] text-muted">{{ $from + 1 }}件～{{ min($from + $kensu, $total) }}件目/{{ $total }}件中</p>
<form method="post" name="form_cnt" id="form_cnt" class="form" action="{{ $family->route('answers') }}">
<p class="maxListLength m-0 flex items-center gap-2"><label for="kensu_act" class="text-[13px] text-muted">表示件数</label>
<select name="kensu_act" id="kensu_act" class="selectBox ui-select w-auto" onchange="kensuSet(this)">
@for ($srow = 10; $srow < 60; $srow += 10)
<option value="{{ $listUrl(['kensu' => $srow, 'page' => $page]) }}"@if ($srow == $kensu) selected @endif>{{ $srow }}</option>
@endfor
</select>
</p>
</form>
</div>

<div class="form">
<form method="post" name="mail_send_form" id="mail_send_form" class="form" action="{{ $family->route('reply.create') }}">

<x-ui.table>
<x-slot:head>
	<tr>
		<th scope="col">返信<br />
		<div class="textCenter"><input type="checkbox" id="check_all" name="check_all" value="1" aria-label="すべて選択" /></div></th>
		<th scope="col">ID</th>
		<th scope="col">お名前</th>
		<th scope="col">性別</th>
		<th scope="col" class="is-num">年齢</th>
		<th scope="col" class="is-num">来店回数</th>
		<th scope="col">アンケート<br />登録日</th>
		<th scope="col" class="is-num">アンケート<br />回数</th>
		@foreach ($items as $item)
		<th scope="col">{{ $item->name }}</th>
		@endforeach
		<th scope="col"><span class="sr-only">操作</span></th>
	</tr>
</x-slot:head>

@foreach ($answers as $row => $answer)
@php
	$c = $customers[$answer['tb_customer_cd']];
	$date = is_numeric($answer['touroku_date']) ? \Illuminate\Support\Carbon::createFromTimestamp((int) $answer['touroku_date'], \App\Services\Promotions\LegacyTime::ZONE)->format('Y/m/d H:i') : '';
@endphp
	<tr>
		<td class="textCenter">
		@if ($c['disp_flg'] !== '1')
		退会<br />済み
		@else
		<input type="checkbox" class="reply_mail_check" name="reply_mail[{{ $answer['cd'] }}]" value="{{ $c['email1'] }}"@if (in_array((string) $answer['cd'], $checked, true)) checked="checked"@endif @if ($c['email1'] === '') disabled="disabled"@endif />
		@endif
		</td>
		<td>{{ $c['id'] }}</td>
		<td>{{ $c['name'] }}</td>
		<td>{{ $c['kojin_sex'] }}</td>
		<td class="is-num">{{ $c['age'] }}</td>
		<td class="is-num">{{ $c['raiten_cnt'] }}</td>
		<td class="whitespace-nowrap">{{ $date }}</td>
		<td class="is-num">{{ $c['answer_cnt'] }}</td>
		@foreach ($items as $item)
		<td>{{ str_replace('<>', ',', $answer['data'][$item->cd] ?? '') }}</td>
		@endforeach
		<td>
		<div class="flex flex-col gap-1">
		<x-ui.button size="sm" value="顧客情報" onclick="{{ $popup('/system/category1/inc/customer_detail.php?kaiin_cd=' . $answer['tb_customer_cd'] . '&wintype=no_headers') }}">顧客情報</x-ui.button>
		<x-ui.button size="sm" value="回答詳細" onclick="{{ $popup($family->route('answers.show', ['pcd' => $pcd, 'ccd' => $answer['tb_customer_cd'], 'group' => $answer['category_inner_group']])) }}">回答詳細</x-ui.button>
		</div>
		</td>
	</tr>
@endforeach
</x-ui.table>

<div class="flex justify-end border-t border-line px-5 py-3">
<input type="hidden" name="pcd" value="{{ $pcd }}" />
<input type="hidden" name="page" value="{{ $v('page') }}" />
<input type="hidden" name="kensu" value="{{ $v('kensu') }}" />
@foreach ($carry as $name => $value)
<input type="hidden" name="{{ $name }}" value="{{ $value }}" />
@endforeach
<x-ui.button variant="primary" name="enter" id="enter" value="返信メール作成" icon="mail">返信メール作成</x-ui.button>
</div>

</form>
</div>


@else
<x-ui.empty icon="inbox" title="該当する情報がみつかりません。" />
@endif

<x-slot:footer>
@if ($v('fcd') !== '')
<x-ui.button :href="$family->route('analyze', ['pcd' => $pcd, 'kensu' => $v('kensu2'), 'page' => $v('page2'), 'which' => 'sended'])" icon="chevron-left" class="backBtnStyle mr-auto">解析へ戻る</x-ui.button>
@else
<x-ui.button :href="$family->route('index', array_filter(['page' => $v('page2'), 'kensu' => $v('kensu2')]))" icon="chevron-left" class="backBtnStyle mr-auto">一覧へ戻る</x-ui.button>
@endif
@if (count($answers) > 0 && $maxPage > 1)
<x-ui.pager :page="(int) $page" :last="(int) $maxPage" :url="fn ($l) => $listUrl(['page' => $l, 'kensu' => $kensu])" class="m-0" />
@endif
</x-slot:footer>
</x-ui.card>
@endsection
