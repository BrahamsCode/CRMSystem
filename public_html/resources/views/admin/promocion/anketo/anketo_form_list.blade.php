{{--
	アンケート詳細 + 部品 / アンケート項目 一覧 — legacy: category3/anketo(2)/anketo_form_list.php (+ ../inc/graph_sql.php)
	Variables: $family, $cate, $editable (アンケート管理 sin 発行), $registerNew (お客様アンケート en alta), $sended, $mail,
	  $stats (ClickStats), $respondents, $coupon, $canIssue, $forms, $total, $subPage, $subKensu, $maxPage, $from,
	  $listQuery (page, kensu, which de la lista), $isMaster
	La プレビュー de cada ítem usa el parcial de S2 de campos personalizados (createform_request).
	UI moderna (paso 1): dos x-ui.card (詳細 + クリックカウンタ, y la lista de 項目) con x-ui.table/button/pager; mismos form_cnt,
	update_row (hissu/hyouji_flg), form2, form_action, form_delete, form_move, submitChk/submitChk2/moveRow y los canvas de circle.js.
--}}
@extends('layouts.legacy')

@section('menu', 'promocion')

@php
	$customer = $family->isCustomer();
	$pageTitle = '『' . $cate->name . '』 ' . ($customer ? 'アンケート項目 ' : '部品 ');
	$pcd = $cate->cd;
	$query = fn (array $q = []) => array_filter($q + $listQuery, fn ($v) => (string) $v !== '');
	$pageLink = fn (int $p) => $family->route('forms.index', $query(['pcd' => $pcd, 'sub_page' => $p, 'sub_kensu' => $subKensu, 'register_type' => $registerNew ? 'new' : '']));
	$jobs = $stats ? collect($stats['jobs'])->map(fn ($n, $job) => [$job, $n, \App\Services\Promotions\ClickStats::JOB_COLORS[$job] ?? null])->values()->all() : [];
	$m = fn (string $c) => $mail?->{$c} ?? '';
@endphp

@section('title', $pageTitle . '一覧 - ' . $siteName)

@section('css')
@include('admin.promocion.inc._estilos_form')
@include('admin.promocion.inc._estilos_rank')
<style>
.af-charts { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 230px), 1fr)); gap: 12px; }
.af-chart { display: flex; flex-direction: column; align-items: center; gap: 8px; margin: 0; padding: 12px; border: 1px solid var(--crm-line); border-radius: var(--crm-radius-ctl); background: var(--crm-surface-2); }
.af-chart figcaption { color: var(--crm-accent-soft-fg); font-size: 15px; font-weight: 800; }
.af-canvas { flex-shrink: 0; }
.af-empty { display: flex; height: 200px; align-items: center; color: var(--crm-danger); font-weight: 700; }
.af-preview { min-width: 14em; font-size: 13px; }
.af-flag { text-align: center; }
.af-flag--hissu { background: color-mix(in srgb, var(--crm-danger) 12%, transparent); }
.af-flag--list { background: var(--crm-accent-soft); }
.sampleDecoView { max-height: 160px; overflow: auto; font-size: 12.5px; }
</style>
@endsection

@section('js')
<script type="text/javascript">
$(document).ready(function() {
	$("{{ $family->ac() }}").accordion('option', 'active', 0);
	window.scroll(0,0);
});
</script>

@if ($stats)
<script type="text/javascript" src="/system/js/circle.js"></script>
<script type="text/javascript">
window.onload = function() {
  var params = {
    caption: true,
    legend: false
  };

  var cg1 = new html5jp.graph.circle("total");
  if( ! cg1 ) { return; }
  var total_items = [
    ["男性", {{ $stats['otoko_total'] }}],
    ["女性", {{ $stats['onna_total'] }}, "#D60000"],
    ["不明", {{ $stats['fumei_total'] }}, "#333333"]
  ];
  cg1.draw(total_items, params);

  var cg2 = new html5jp.graph.circle("nendai_betsu");
  if( ! cg2 ) { return; }
  var nendai_items = [
    ["19歳以下", {{ $stats['ages']['customer_0'] }}],
    ["20代", {{ $stats['ages']['customer_20'] }}],
    ["30代", {{ $stats['ages']['customer_30'] }}],
    ["40代", {{ $stats['ages']['customer_40'] }}],
    ["50代", {{ $stats['ages']['customer_50'] }}],
    ["60代", {{ $stats['ages']['customer_60'] }}],
    ["70歳以上", {{ $stats['ages']['customer_70'] }}],
    ["その他", {{ $stats['ages']['customer_undef'] }}, "#CCCCCC"]
  ];
  cg2.draw(nendai_items, params);

  var cg3 = new html5jp.graph.circle("shokugyo_betsu");
  if( ! cg3 ) { return; }
  var shokugyo_items = {!! json_encode($jobs, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) !!};
  cg3.draw(shokugyo_items, params);

};
</script>
@endif

<script type="text/javascript">
//発行／複製フォームの確認
function submitChk(cd_no, act_type) {

	var flg;

	switch (act_type) {

		case '発行':
			flg = confirm ( "発行してもよろしいですか？\n発行したアンケートは修正できません。\n\n発行しない場合は[キャンセル]ボタンを押して下さい");
			break;

		case '登録':
			if (document.getElementById('update_row') != null) {
				flg = confirm ( "この内容で登録してもよろしいですか？\n登録したアンケートは修正できません。\n\n登録しない場合は[キャンセル]ボタンを押して下さい");
			} else {
				alert("アンケート項目を登録してください");
				flg = false;
			}
			break;

		case '削除':
			flg = confirm ( "削除してもよろしいですか？\n削除したアンケートは復元しません。\n\n削除しない場合は[キャンセル]ボタンを押して下さい");
			break;

		case 'キャンセル':
			flg = false;
			if (confirm ( "登録をキャンセルして前の画面に戻ります。\nキャンセルしてよろしいですか？\n\n登録を続ける場合は[キャンセル]ボタンを押して下さい")) {
				location.href = '{{ $family->route('create') }}';
			}
			break;

		default:
			flg = confirm ( "複製してもよろしいですか？\n\n複製しない場合は[キャンセル]ボタンを押して下さい");
			break;

	}

	if (flg) {
		document.form_action.anketo_cate_cd.value = cd_no;
		document.form_action.act.value = act_type;
		document.form_action.submit();
	}
}

// 項目の削除 (el legacy: enlace GET; aquí POST con el mismo aviso)
function submitChk2 (cd) {
	var flg = confirm ( "{{ $customer ? '項目を削除してもよろしいですか？' : '削除してもよろしいですか？' }}\n\n削除しない場合は[キャンセル]ボタンを押して下さい");
	if (flg) {
		document.form_delete.cd.value = cd;
		document.form_delete.submit();
	}
	return false;
}

// 並び ▲▼ (el legacy: GET thisCd/thisRow/kind; aquí POST)
function moveRow (cd, rank, kind) {
	document.form_move.thisCd.value = cd;
	document.form_move.thisRow.value = rank;
	document.form_move.kind.value = kind;
	document.form_move.submit();
	return false;
}
</script>
@endsection

@section('content')
<x-ui.card title="アンケート詳細" class="form">
<x-ui.section title="詳細" :level="3">
<div class="flex flex-wrap items-start gap-3">
<table class="tableBox fm-table min-w-0 flex-1">
	<tr>
		<th>アンケート名</th>
		<td>{{ $cate->name }}</td>
	</tr>

	<tr>
		<th>コメント</th>
		<td>{!! nl2br(e($cate->comment)) !!}</td>
	</tr>
@unless ($customer)
	<tr>
		<th>開始年月日</th>
		<td>{{ \App\Services\Promotions\AnketoSurveyService::date($cate->start_date) }}</td>
	</tr>
	<tr>
		<th>終了年月日</th>
		<td>{{ \App\Services\Promotions\AnketoSurveyService::date($cate->end_date) }}</td>
	</tr>

@if ($sended)
	<tr>
		<th>回答者数</th>
		<td>{{ $respondents }} 人</td>
	</tr>
	<tr>
		<th>総配信者数</th>
		<td>{{ (int) $m('配信総数') }} 人</td>
	</tr>
	<tr>
		<th>メールタイトル</th>
		<td>{{ $m('タイトル') }}</td>
	</tr>
	<tr>
		<th>メール内容</th>
		<td>
		<div class="sampleDecoView">
		{!! nl2br(e($m('pc内容'))) !!}
		</div>
		</td>
	</tr>
@if ((string) $cate->attached_cd !== '')
	<tr>
		<th>付属クーポン</th>
		<td><span class="font-bold">{{ $coupon?->title }}</span><br/>{!! nl2br(e(mb_strwidth((string) $coupon?->comment) > 100 ? mb_strimwidth((string) $coupon?->comment, 0, 100, '...') : (string) $coupon?->comment)) !!}</td>
	</tr>
@endif
@endif
@endunless
</table>
@if ($editable)
<x-ui.button size="sm" :href="$family->route('edit', $query(['cd' => $pcd]))" icon="pencil" title="修正">修正</x-ui.button>
@endif
</div>
</x-ui.section>

@if ($mail)
<!-- アクセス解析テーブル 開始 -->
<x-ui.section title="このアンケートメールのクリックカウンタ" :level="3" class="mt-6">
<div id="graph" class="af-charts">
	<figure class="af-chart">
		<figcaption>性別</figcaption>
		@if ($stats['count'] > 0)
		<div class="af-canvas"><canvas width="200" height="200" id="total"></canvas></div>
		@else
		<p class="af-empty">データはありません</p>
		@endif
	</figure>
	<figure class="af-chart">
		<figcaption>年代別</figcaption>
		@if ($stats['count'] > 0)
		<div class="af-canvas"><canvas width="200" height="200" id="nendai_betsu"></canvas></div>
		@else
		<p class="af-empty">データはありません</p>
		@endif
	</figure>
	<figure class="af-chart">
		<figcaption>職業別</figcaption>
		@if ($jobs !== [])
		<div class="af-canvas"><canvas width="200" height="200" id="shokugyo_betsu"></canvas></div>
		@else
		<p class="af-empty">データはありません</p>
		@endif
	</figure>
</div>

@if ($stats['count'] > 0)
<div class="mt-3 flex justify-end">
	<form method="post" action="{{ route('admin.promocion.mail.clicks-csv') }}">
		<input name="mailmagcd" type="hidden" value="{{ $mail->cd }}" />
		<x-ui.button size="sm" type="submit" name="enter" value="CSV出力する" icon="download">CSV出力する</x-ui.button>
	</form>
</div>
@endif
</x-ui.section>
<!-- アクセス解析テーブル 終了 -->
@endif
</x-ui.card>

<x-ui.card :title="$customer ? $pageTitle : $pageTitle . '一覧'" flush>
@if ($customer ? $registerNew : ! $sended)
<x-slot:actions>
<x-ui.button variant="primary" size="sm" :href="$family->route('forms.create', ['pcd' => $pcd])" icon="plus" class="max-w-full whitespace-normal! text-left">{{ $customer ? 'アンケート項目追加' : $pageTitle . '新規追加' }}</x-ui.button>
</x-slot:actions>
@endif

@if ($total > 0)

<div id="form" class="px-5 py-3">
<form method="post" name="form_cnt" id="form_cnt" class="form" action="{{ $family->route('forms.index') }}">
<p class="m-0 text-[13px] text-muted">{{ $from + 1 }}件～{{ min($from + $subKensu, $total) }}件目/{{ $total }}件中</p>
</form>
</div>

<div class="form">

<form method="post" name="form1" id="update_row" class="form" action="{{ $family->route('forms.index') }}">

<x-ui.table class="af-table">
<x-slot:head>
	<tr>
		<th scope="col"><span class="sr-only">No.</span></th>
		<th scope="col">項目名</th>
		<th scope="col">フォームタイプ</th>
		<th scope="col">プレビュー</th>
@if ($customer)
		<th scope="col">必須</th>
		<th scope="col">回答一覧に表示</th>
		@if ($registerNew)
		<th scope="col">情報修正・削除</th>
		<th scope="col">並び</th>
		@endif
@elseif ($editable)
		<th scope="col">必須</th>
		<th scope="col">情報修正・削除</th>
		<th scope="col">並び</th>
@endif
	</tr>
</x-slot:head>

@foreach ($forms as $row => $form)
	<tr>
		<td class="text-muted">{{ $from + 1 + $row }}<input type="hidden" name="cd{{ $row }}" value="{{ $form->cd }}"></td>
		<td class="font-semibold">{{ $form->name }}</td>
		<td class="whitespace-nowrap">{{ $form->form_type }}</td>
		<td class="af-preview">@include('admin.clientes.partials.custom_field', ['field' => $form->getAttributes(), 'values' => [], 'mode' => 'input'])
@if ((string) $form->unit !== '')
@if ($form->form_type === '起算日')<br />※検索は年数の範囲を指定します。（{{ $form->unit }}）<br />@else{{ $form->unit }}<br />@endif
@endif
{!! nl2br(e($form->comment)) !!}</td>

@if ($customer || $editable)
		<td class="af-flag af-flag--hissu">
		<input type="checkbox" name="hissu{{ $row }}" value="1" aria-label="必須"@if ((string) $form->hissu !== '') checked @endif />
		</td>
@endif
@if ($customer)
		<td class="af-flag af-flag--list">
		<input type="checkbox" name="hyouji_flg{{ $row }}" value="-1" aria-label="回答一覧に表示"@if ((string) $form->hyouji_flg === '-1') checked @endif />
		</td>
@endif

@if ($editable || $registerNew)
		<td>
		<div class="flex gap-1">
		<x-ui.button size="sm" :href="$family->route('forms.edit', array_filter(['register_type' => $registerNew ? 'new' : '', 'cd' => $form->cd, 'pcd' => $pcd] + $listQuery, fn ($v) => (string) $v !== ''))" icon="pencil">修正</x-ui.button>
		<x-ui.button size="sm" variant="danger" href="#" onclick="return submitChk2({{ $form->cd }});">削除</x-ui.button>
		</div>
		</td>

		<td>
		<div class="tpl-rank">
		@if ($row > 0 || $subPage != 1)
		<button type="button" aria-label="上へ" onclick="return moveRow({{ $form->cd }}, {{ (int) $form->rank }}, 'up');">▲</button>
		@endif
		@if ($subPage != $maxPage || $row < $forms->count() - 1)
		<button type="button" aria-label="下へ" onclick="return moveRow({{ $form->cd }}, {{ (int) $form->rank }}, 'down');">▼</button>
		@endif
		</div>
		</td>
@endif

	</tr>
@endforeach
</x-ui.table>

@if ($customer)
<div class="flex justify-end border-t border-line px-5 py-3">
		<input type="hidden" name="register_type" value="{{ $registerNew ? 'new' : '' }}" />
		<input type="hidden" name="act" value="update" />
		<input type="hidden" name="update_max" value="{{ $forms->count() }}" />
		<input type="hidden" name="pcd" value="{{ $pcd }}" />
		<input type="hidden" name="page" value="{{ $listQuery['page'] ?? '' }}" />
		<input type="hidden" name="kensu" value="{{ $listQuery['kensu'] ?? '' }}" />
		<x-ui.button size="sm" type="submit" value="必須設定・回答一覧表示設定を更新" icon="check">必須設定・回答一覧表示設定を更新</x-ui.button>
</div>
@elseif ($editable)
<input type="hidden" name="act" value="update">
<input type="hidden" name="update_max" value="{{ $forms->count() }}">
<input type="hidden" name="pcd" value="{{ $pcd }}">
<input type="hidden" name="page" value="{{ $listQuery['page'] ?? '' }}">
<input type="hidden" name="kensu" value="{{ $listQuery['kensu'] ?? '' }}">
<div class="flex justify-end border-t border-line px-5 py-3">
	<x-ui.button size="sm" type="submit" value="必須情報を更新" icon="check">必須情報を更新</x-ui.button>
</div>
@endif
</form><!--update_row-->

@unless ($customer)
<div class="flex flex-wrap items-center gap-2 border-t border-line px-5 py-4">
@if ($editable)

	@if ($canIssue)
<form method="post" name="form2" id="form2" class="form" action="{{ $family->route('mail.select') }}">
<input type="hidden" name="cd" id="cd" value="{{ $pcd }}" />
<input type="hidden" name="hakkou_cd" id="hakkou_cd" value="{{ $pcd }}" />
		<x-ui.button variant="primary" type="submit" name="enter" id="enter" value="発行条件を選択する" icon="mail">発行条件を選択する</x-ui.button>
</form>
	@else
<span class="attention">※終了年月日は過去の日付で発行できません<br />日付を修正してください。</span>
	@endif

		<x-ui.button variant="danger" value="このアンケートを削除する" onclick="submitChk({{ $pcd }}, '削除'); return false;" icon="trash">このアンケートを削除する</x-ui.button>

@else
		<x-ui.button value="このアンケートを複製する" onclick="submitChk({{ $pcd }}, '複製'); return false;">このアンケートを複製する</x-ui.button>
@endif
</div>
@endunless

</div>

@else
@if ($customer)
<x-ui.empty icon="inbox" title="アンケート項目を追加してください。" />
@else
<x-ui.empty icon="inbox" title="該当する情報がみつかりません。">
@if (! $sended)<x-ui.button :href="$family->route('forms.create', ['pcd' => $pcd])" icon="plus">新規追加する</x-ui.button>@endif
</x-ui.empty>
@endif
@endif

<form method="post" name="form_action" action="{{ $family->route('action') }}">
<input type="hidden" name="act" value="" />
<input type="hidden" name="anketo_cate_cd" value="" />
<input type="hidden" name="page" value="{{ $listQuery['page'] ?? '' }}" />
<input type="hidden" name="kensu" value="{{ $listQuery['kensu'] ?? '' }}" />
</form>

<form method="post" name="form_delete" action="{{ $family->route('forms.destroy') }}">
<input type="hidden" name="cd" value="" />
<input type="hidden" name="pcd" value="{{ $pcd }}" />
@foreach ($listQuery as $name => $value)
<input type="hidden" name="{{ $name }}" value="{{ $value }}" />
@endforeach
</form>

<form method="post" name="form_move" action="{{ $family->route('forms.move') }}">
<input type="hidden" name="thisCd" value="" />
<input type="hidden" name="thisRow" value="" />
<input type="hidden" name="kind" value="" />
<input type="hidden" name="pcd" value="{{ $pcd }}" />
<input type="hidden" name="sub_kensu" value="{{ $subKensu }}" />
<input type="hidden" name="sub_page" value="{{ $subPage }}" />
<input type="hidden" name="register_type" value="{{ $registerNew ? 'new' : '' }}" />
@foreach ($listQuery as $name => $value)
<input type="hidden" name="{{ $name }}" value="{{ $value }}" />
@endforeach
</form>

@if ($customer)
<div class="flex flex-wrap justify-end gap-2 border-t border-line px-5 py-4">
@if ($registerNew)
<x-ui.button value="登録をキャンセルする" onclick="submitChk({{ $pcd }}, 'キャンセル'); return false;">登録をキャンセルする</x-ui.button>
<x-ui.button variant="primary" value="アンケートを登録する" onclick="submitChk({{ $pcd }}, '登録'); return false;" icon="check">アンケートを登録する</x-ui.button>
@else
<x-ui.button variant="danger" value="アンケートを削除する" onclick="submitChk({{ $pcd }}, '削除'); return false;" icon="trash">アンケートを削除する</x-ui.button>
@endif
</div>
@endif

@if (! $registerNew || ($forms->count() > 0 && $maxPage > 1))
<x-slot:footer>
@if (! $registerNew)<x-ui.button :href="$family->route('index', $customer ? array_filter(['page' => $listQuery['page'] ?? '', 'kensu' => $listQuery['kensu'] ?? '']) : $listQuery)" icon="chevron-left" class="backBtnStyle mr-auto">一覧に戻る</x-ui.button>@endif
@if ($forms->count() > 0 && $maxPage > 1)
<x-ui.pager :page="(int) $subPage" :last="(int) $maxPage" :url="$pageLink" class="m-0" />
@endif
</x-slot:footer>
@endif
</x-ui.card>
@endsection
