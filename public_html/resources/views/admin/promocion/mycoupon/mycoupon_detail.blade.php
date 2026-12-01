{{--
	クーポン 詳細 + クーポン解析 — legacy: system/category3/mycoupon/mycoupon_detail.php
	Variables: $data (fila; time_limit ya como Y/m/d si limit_flg = 5), $shopName, $kubunLabel, $canEdit, $canSend, $expired,
	  $usedCount, $usedByMonth, $mailIssues, $followIssues, $back (filtros de la lista), $fromStats
	Las gráficas usan /system/inc/graph_pie.php y graph_bar.php del núcleo (pedido a S1), como el legacy.
	UI moderna (paso 1): x-ui.card/section/table/button; vista previa del móvil con el marco CSS de 配信確認. Se conservan reserve_list
	(document.reserve_list.submit, delChk), form1, form2, form3 y los gráficos de /system/inc/graph_bar.php y graph_pie (iframes).
--}}
@extends('layouts.legacy')

@section('menu', 'promocion')

@php
	$d = fn (string $k) => (string) ($data[$k] ?? '');
	$kubun = $d('coupon_kubun');
	$limitLabel = ['', '発行から1週間', '発行から1ヶ月', '発行から3ヶ月', '発行から' . $d('time_limit') . '日間', '指定日付：' . $d('time_limit') . 'まで'][(int) $d('limit_flg')] ?? '';
	$attention = $d('attention') !== '' ? explode('<>', $d('attention')) : [];
	$points = $d('shouhi_point') !== '' && in_array($kubun, ['2', '10'], true);
	$rowspan = ($points || $kubun === '4') ? 7 : 6;
	$pie = fn (string $v) => '/system/inc/graph_pie.php?w=300&h=180&v=' . $v;
@endphp

@section('title', 'クーポン' . (request('register_type') === 'new' ? ' 新規登録' : ' 修正') . ' - ' . $siteName)

@section('css')
@include('admin.promocion.mycoupon._estilos')
@endsection

@section('js')
<script type="text/javascript">
$(document).ready(function() {
	$(".ac7").accordion('option', 'active', 0);
	window.scroll(0,0);
});
</script>
<script type="text/javascript"><!--
function submitChk () {
	var flg = confirm ( "この内容で発行してもよろしいですか？\n\n発行しない場合は[キャンセル]ボタンを押して下さい");
	return flg;
}
function delChk () {
    var flg = confirm ( "削除してもよろしいですか？\n\n削除しない場合は[キャンセル]ボタンを押して下さい");
    return flg;
}
--></script>
@endsection

@section('content')
<x-ui.card title="クーポン 詳細">
<div class="form">
<div class="grid gap-6 xl:grid-cols-[minmax(0,1fr)_300px]">
<table class="tableBox cp-form">
	<tr>
		<th>使用区分</th>
		<td>{{ $kubunLabel }}</td>
	</tr>
	<tr>
		<th>店舗</th>
		<td>{{ $shopName }}</td>
	</tr>
	<tr>
		<th>タイトル</th>
		<td class="font-semibold">{{ $d('title') }}</td>
	</tr>
	<tr>
		<th>内容</th>
		<td>{!! nl2br(e($d('comment'))) !!}</td>
	</tr>
@if ($points)
	<tr>
		<th>{{ $kubun === '2' ? '消費スタンプ数' : '消費ポイント数' }}</th>
		<td>{{ $d('shouhi_point') }}</td>
	</tr>
@endif
	<tr>
		<th>有効期限</th>
		<td>
			{{ $limitLabel }}
			@if ($d('shouhi_point') !== '')
				<span class="attention mL5">※ユーザーが{{ $kubun === '2' ? 'スタンプ' : 'ポイント' }}と交換してからの期限になります。</span>
			@endif
			</td>
	</tr>
@if ($kubun === '4')
	<tr>
		<th>クーポン発行条件</th>
		<td>{{ $d('saitouroku_flg') !== '1' ? '一度退会して再登録した場合も発行する' : '一度退会して再登録した場合は発行しない' }}</td>
	</tr>
@endif
	<tr>
		<th>注意事項</th>
		<td>
		@foreach ($attention as $line)
		{{ $line }}<br/>
		@endforeach
		</td>
	</tr>
@if ($kubun === '1')
	<tr>
		<th>他店舗使用</th>
		<td>{{ $d('other_use_flg') === '' ? '使用不可' : '使用可' }}</td>
	</tr>
@endif
</table>

<div>
	<div class="merumagaKakuninField mc-phone"><div class="mailKakuninNaiyou mc-phone__screen">
		<div class="text-[15px] font-bold">クーポン詳細</div>
		<div class="my-2 text-center text-[16px] font-bold">{{ $d('title') }}</div>
		<div class="text-center text-[12px]">{!! nl2br(e($d('comment'))) !!}</div>
		<div class="mt-2 text-[12px]">発行店舗：{{ $shopName }}</div>
		<div class="text-[12px]">有効期限：{{ $limitLabel }}@if ($d('shouhi_point') !== '')<span class="attention mL5">※ユーザーがスタンプと交換してからの期限になります。</span>@endif</div>
		<div class="text-[12px]">
		@foreach ($attention as $line)
		{{ $line }}<br/>
		@endforeach
		</div>
	</div></div>
	<p class="mt-2 text-[12px] text-muted">※携帯電話の画面サイズ・文字の大きさはそれぞれ違います。<br />ここに表示してあるものはあくまで一例です。</p>
</div>
</div>

<div class="cp-actions mt-6 flex flex-wrap items-center gap-2 border-t border-line pt-5">
@if (($back['func'] ?? '') === 'ranking')
<form method="post" name="reserve_list" id="reserve_list" class="form mr-auto" action="{{ Route::has('admin.promocion.coupons.ranking') ? route('admin.promocion.coupons.ranking') : '' }}">
@csrf
<x-ui.button type="submit" name="reserve_list_btn" id="reserve_list_btn" value="戻る" icon="chevron-left">戻る</x-ui.button>
<input type="hidden" name="shop" id="shop" value="{{ $back['shop'] ?? '' }}" />
<input type="hidden" name="coupon_kubun" id="coupon_kubun" value="{{ $back['coupon_kubun'] ?? '' }}" />
</form>
@elseif ($fromStats)
<form method="post" name="reserve_list" id="reserve_list" class="form mr-auto" action="{{ Route::has('admin.promocion.coupons.stats') ? route('admin.promocion.coupons.stats') : '' }}">
@csrf
<x-ui.button type="submit" value="戻る" icon="chevron-left">戻る</x-ui.button>
@foreach (['kensu', 'page', 'shop_cd', 'kikan_option', 'search_start', 'search_end'] as $key)
<input type="hidden" name="{{ $key }}" id="{{ $key }}" value="{{ $back[$key] ?? '' }}" />
@endforeach
</form>
@else
<form method="post" name="reserve_list" id="reserve_list" class="form mr-auto" action="{{ route('admin.promocion.coupons.index') }}">
@csrf
<x-ui.button type="submit" name="reserve_list_btn" id="reserve_list_btn" value="戻る" icon="chevron-left">戻る</x-ui.button>
@foreach (['kensu', 'page', 'coupon_kubun', 'shop_cd'] as $key)
<input type="hidden" name="{{ $key }}" id="{{ $key }}" value="{{ $back[$key] ?? '' }}" />
@endforeach
</form>
@endif

@if (! $fromStats)
@if ($canEdit)
<form method="get" name="form1" id="form1" class="form" action="{{ route('admin.promocion.coupons.edit') }}">
<input type="hidden" name="cd" id="cd" value="{{ $d('cd') }}" />
<x-ui.button type="submit" name="enter" id="enter" value="修正する" icon="pencil">修正する</x-ui.button>
</form>
@endif
@if ($canSend)
@if ((string) $d('limit_flg') === '5' && $expired && $kubun === '')
<span class="mx-2 text-danger">有効期限が過ぎてるため、発行できません。</span>
@elseif ($kubun === '' && Route::has('admin.promocion.coupons.mail.select'))
<form method="post" name="form2" id="form2" class="form" action="{{ route('admin.promocion.coupons.mail.select') }}">
@csrf
<input type="hidden" name="cd" id="cd" value="{{ $d('cd') }}" />
<input type="hidden" name="hakkou_cd" id="hakkou_cd" value="{{ $d('cd') }}" />
<input type="hidden" name="get_coupon_cd" id="get_coupon_cd" value="{{ $d('cd') }}" />
<input type="hidden" name="get_coupon_text" id="get_coupon_text" value="【{{ $d('title') }}】({{ $d('cd') }})" />
<input type="hidden" name="coupon_kubun" id="coupon_kubun" value="{{ $kubun }}" />
<x-ui.button variant="primary" type="submit" name="enter" id="enter" value="このクーポンを送る" icon="mail">このクーポンを送る</x-ui.button>
</form>
@endif
@endif
@if ($canEdit)
<form method="post" name="form3" id="form2" class="form" action="{{ route('admin.promocion.coupons.destroy') }}" onsubmit="return delChk()">
@csrf
<input type="hidden" name="delete_flg" id="delete_flg" value="del">
<input type="hidden" name="cd" id="cd" value="{{ $d('cd') }}" />
@foreach (['kensu', 'page', 'coupon_kubun', 'shop_cd'] as $key)
<input type="hidden" name="{{ $key }}" id="{{ $key }}" value="{{ $back[$key] ?? '' }}" />
@endforeach
<x-ui.button variant="danger" type="submit" name="delete" id="delete" value="削除する" icon="trash">削除する</x-ui.button>
</form>
@endif
@endif
</div>
</div>
</x-ui.card>

@if ($usedCount > 0)
<x-ui.card title="クーポン解析">
<x-ui.section title="基本情報" :level="3">
<p>過去クーポン使用総数：<span class="text-[40px] font-extrabold text-danger">{{ $usedCount }}</span><span class="text-[18px] font-bold">回</span></p>
</x-ui.section>

@if ($usedByMonth->isNotEmpty())
@php
	$recent = $usedByMonth->take(15);
	$x = $recent->map(fn ($r) => "'" . substr((string) (int) $r->year, 2, 3) . '.' . sprintf('%02d', (int) $r->month))->map(fn ($v) => ',' . $v)->implode('');
	$v = $recent->map(fn ($r) => ',' . $r->count)->implode('');
@endphp
<x-ui.section title="クーポンを使用した時期" :level="3" class="mt-6">
<p class="text-[12px] text-muted">※グラフは1回でも使用があった月を最新から15ヶ月分まで表示します。</p>
<div class="overflow-x-auto"><iframe src="/system/inc/graph_bar.php?b=FFFFFF&gb=CCCCCC&lc=000000&gtype=flat&l=false& w=550%&h=150&x={{ $x }}&y=&bc=005DFF&v={{ $v }}" title="クーポンを使用した時期" frameborder="0" width="600" height="170" scrolling="no" class="cp-graph"></iframe></div>
<p class="text-[12px] text-muted">※リストは1回でも使用があった月を最新から30ヶ月分表示します。</p>
<table class="tableBox cp-form">
@foreach ($usedByMonth as $m)
@php
	$sex = '男性：' . $m->men . '人,' . $m->men . '|女性：' . $m->women . '人,' . $m->women . '|不明：' . $m->sex_none . '人,' . $m->sex_none;
	$ages = collect(['age0' => '0～19歳', 'age20' => '20～29歳', 'age30' => '30～39歳', 'age40' => '40～49歳', 'age50' => '50～59歳', 'age60' => '60～69歳', 'age70' => '70～79歳', 'age80' => '80歳以上', 'age_none' => '不明'])
		->map(fn ($label, $k) => $label . '：' . $m->{$k} . '人,' . $m->{$k})->implode('|');
	$jobs = collect(['job1' => '会社員', 'job2' => '自営・自由業', 'job3' => '公務員', 'job6' => '専業主婦', 'job7' => 'フリーター', 'job8' => '無職', 'job9' => '大学生', 'job10' => '高校生', 'job11' => '中学生以下', 'job4' => 'その他', 'job5' => 'その他学生', 'job_none' => '不明'])
		->map(fn ($label, $k) => $label . '：' . $m->{$k} . '人,' . $m->{$k})->implode('|');
@endphp
<tr>
<th>{{ (int) $m->year }}年{{ (int) $m->month }}月</th>
<td>
クーポン使用回数：<span class="text-[22px] font-extrabold text-accent-fg">{{ $m->count }}</span>回<br />
<div class="flex flex-wrap gap-3">
<div><div class="text-[13px] font-bold">【性別】</div><iframe src="{{ $pie($sex) }}" title="性別" frameborder="0" width="310" height="190" scrolling="no" class="cp-graph"></iframe></div>
<div><div class="text-[13px] font-bold">【年代】</div><iframe src="{{ $pie($ages) }}" title="年代" frameborder="0" width="310" height="190" scrolling="no" class="cp-graph"></iframe></div>
<div><div class="text-[13px] font-bold">【職業】</div><iframe src="{{ $pie($jobs) }}" title="職業" frameborder="0" width="310" height="190" scrolling="no" class="cp-graph"></iframe></div>
</div>
</td>
</tr>
@endforeach
</table>
</x-ui.section>
@endif

@if ($mailIssues->isNotEmpty())
<x-ui.section title="クーポン管理からメルマガ発行したものの内訳" :level="3" class="mt-6">
<p class="text-[12px] text-muted">※最新のものから50件分まで表示します。</p>
<x-ui.table>
<x-slot:head><tr><th scope="col">ID</th><th scope="col" class="is-num">配信総数</th><th scope="col">配信日時</th><th scope="col">詳細</th></tr></x-slot:head>
@foreach ($mailIssues as $mail)
<tr>
<td class="text-muted">{{ $mail->cd }}</td>
<td class="is-num"><span class="text-[18px] font-bold">{{ $mail->getAttribute('配信総数') }}</span>人</td>
<td class="whitespace-nowrap">{{ $mail->getAttribute('配信日時') }}</td>
<td>
<div class="cp-note">【タイトル】<br />{{ $mail->getAttribute('タイトル') }}</div>
<div class="cp-note mt-1">【振分条件】<br />{!! str_replace(['&lt;&gt;', '＜＞'], '<br />', e((string) $mail->search_display)) !!}</div>
</td>
</tr>
@endforeach
</x-ui.table>
</x-ui.section>
@endif

@if ($followIssues->isNotEmpty())
<x-ui.section :title="'フォロー・自動メールに現状設定されている数： ' . $followIssues->count() . ' 設定'" :level="3" class="mt-6">
<p class="text-[12px] text-muted">※過去に設定して、設定解除したフォロー・自動メールに関しては解析不可能です。</p>
<x-ui.table>
<x-slot:head><tr><th scope="col">ID</th><th scope="col">配信時間</th><th scope="col">条件</th></tr></x-slot:head>
@foreach ($followIssues as $mail)
<tr>
<td class="text-muted">{{ $mail->cd }}</td>
<td class="whitespace-nowrap">{{ $mail->getAttribute('配信日時') }}</td>
<td>{{ $mail->search_display }}</td>
</tr>
@endforeach
</x-ui.table>
</x-ui.section>
@endif

<x-slot:footer><x-ui.button id="reserve_list_btn_dummy" value="戻る" icon="chevron-left" onclick="document.reserve_list.submit()" class="mr-auto">戻る</x-ui.button></x-slot:footer>
</x-ui.card>
@endif
@endsection
