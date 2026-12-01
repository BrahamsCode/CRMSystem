{{-- Legacy: system/category5/staff/staff_detail.php (スタッフ登録情報).
     tb_staff se guarda con get_form2 (ya escapado): los valores se pintan tal cual, como el legacy.
     UI moderna (x-ui.*, 2026-12-01): pestañas x-ui.tabs (una URL por pestaña, como el legacy), ficha en .op-dl
     (resources/css/ui/operaciones.css) en lugar de la tabla de 4 columnas; mismos formularios, ids y confirmaciones.
     Variables:
       $staff       Staff (también borrado)
       $tab         '' | '2' | '3' | '4'
       $hasHomepage hay pestaña ホームページ情報
       $shopName    nombre de su tienda
       $photoUrl    URL de la foto o null
       $back        act/page/kensu para volver a la lista --}}
@extends('layouts.legacy')

@section('menu', 'operaciones')

@section('title', 'スタッフ登録情報 - '.($siteName ?? ''))

@section('js')
<script type="text/javascript">
$(document).ready(function() {
	$(".ac1").accordion('option', 'active', 0);
});
</script>
<script type="text/javascript"><!--
function submitChk () {
	var flg = confirm ( "削除してもよろしいですか？\n\n削除しない場合は['キャンセル']ボタンを押して下さい");
	return flg;
}
function submitChk2 () {
	var flg2 = confirm ( "カード関連付けを解除してもよろしいですか？\n\n解除しない場合は['キャンセル']ボタンを押して下さい");
	return flg2;
}
--></script>
@endsection

@section('content')
@php
    $tabUrl = fn (string $t) => route('admin.operaciones.staff.show', ['cd' => $staff->cd] + $back + ($t === '' ? [] : ['tab' => $t]));
    $tabs = ['' => ['label' => 'スタッフ情報1', 'href' => $tabUrl('')], '2' => ['label' => 'スタッフ情報2', 'href' => $tabUrl('2')], '3' => ['label' => '交通費情報', 'href' => $tabUrl('3')]];
    if ($hasHomepage) {
        $tabs['4'] = ['label' => 'ホームページ情報', 'href' => $tabUrl('4')];
    }
@endphp
<x-ui.page-header title="スタッフ登録情報" />

<div class="form">
<x-ui.tabs :tabs="$tabs" :active="$tab" class="mb-4" />

<x-ui.card class="tabBody">
@if ($tab === '')
<div class="flex flex-col-reverse gap-6 sm:flex-row">
<dl class="op-dl flex-1">
	<div><dt>スタッフID</dt><dd>{!! $staff->id !!}</dd></div>
	<div><dt>店舗</dt><dd>{!! $shopName !!}</dd></div>
	<div class="is-wide"><dt>名前</dt><dd class="text-base font-bold"><span title="{!! $staff->name_kana !!}">{!! $staff->name !!}</span></dd></div>
	<div><dt>性別</dt><dd>{!! $staff->sex !!}</dd></div>
	<div><dt>血液型</dt><dd>{!! $staff->bloodtype !!}</dd></div>
	<div><dt>生年月日</dt><dd>{!! $staff->birthday !!}</dd></div>
	<div><dt>年齢</dt><dd>{{ $staff->age }}</dd></div>
	<div class="is-wide"><dt>住所</dt><dd>{!! $staff->zip !!}<br />
		{!! $staff->pref !!}
		<span title="{!! $staff->add_kana !!}">{!! $staff->add !!}</span>
		{!! $staff->add_number !!}
		<span title="{!! $staff->add_build_kana !!}">{!! $staff->add_build !!}</span></dd></div>
	<div><dt>メールアドレス1</dt><dd>
		<ul class="bulletPoint">
		<li>登録アドレス ： {!! $staff->email1 !!}</li>
		<li>サブアドレス ： {!! $staff->email2 !!}</li>
		<li>携帯電話 ： {!! $staff->mmail1 !!}</li>
		<li>携帯電話 ： {!! $staff->mmail2 !!}</li>
		</ul></dd></div>
	<div><dt>連絡先</dt><dd>
		<ul class="bulletPoint">
		<li>電話番号 ： {!! $staff->tel !!}</li>
		<li>ファックス番号 ： {!! $staff->fax !!}</li>
		<li>携帯電話番号1 ： {!! $staff->mtel1 !!}</li>
		<li>携帯電話番号2 ： {!! $staff->mtel2 !!}</li>
		</ul></dd></div>
</dl>
<dl class="op-dl">
	<div class="op-photo"><dt>スタッフ写真</dt><dd><div id="gazou">@if ($photoUrl === null)<img src="/system/img/no_photo.gif" alt="No Photo" class="mB10" />@else<img src="{{ $photoUrl }}" alt="スタッフ写真" class="mB10" />@endif</div></dd></div>
</dl>
</div>
@elseif ($tab === '2')
<dl class="op-dl">
	<div><dt>入社日</dt><dd>{!! $staff->entranceday !!}</dd></div>
	<div><dt>退社日</dt><dd>{!! $staff->retirementday !!}</dd></div>
	<div class="is-wide"><dt>所属部署</dt><dd>{!! $staff->belongpost !!}</dd></div>
	<div><dt>雇用形態</dt><dd>{!! $staff->employmentsystem !!}</dd></div>
	<div><dt>役職</dt><dd>{!! $staff->officialposition !!}</dd></div>
	<div><dt>給料単価</dt><dd>{!! $staff->salary !!}</dd></div>
	<div><dt>有給日数</dt><dd>{!! $staff->paidholiday !!}</dd></div>
	<div class="is-wide"><dt>歩合</dt><dd>{{ (float) $staff->kingaku_buai }}%</dd></div>
@if ($staff->felica_no)
	<div><dt>カード関連付け</dt><dd><span class="flex flex-wrap items-center gap-3">割り当て済み
			<form method="post" name="felica_separate" id="felica_separate" class="form" action="{{ route('admin.operaciones.staff.card.destroy', $staff->cd) }}" onsubmit="return submitChk2()">
			@csrf
			@method('DELETE')
			<input type="submit" name="felica_separate_form" id="felica_separate_form" class="ui-btn ui-btn--sm" value="関連付けを解除する" />
			</form></span></dd></div>
	<div><dt>カードUID</dt><dd>{!! $staff->felica_no !!}</dd></div>
@else
	<div class="is-wide"><dt>カード関連付け</dt><dd>未割り当て</dd></div>
@endif
	<div class="is-wide"><dt>指名許諾</dt><dd>{{ $staff->reserve_flg == '1' ? '受ける' : '受けない' }}</dd></div>
	<div><dt>共通アカウント</dt><dd>{{ $staff->common_flg == '1' ? 'する' : 'しない' }}</dd></div>
	<div><dt>表示優先度（並び順）</dt><dd>{{ $staff->rank }}</dd></div>
	<div class="is-wide"><dt>備考欄</dt><dd>{!! $staff->remarks !!}</dd></div>
</dl>
@elseif ($tab === '3')
<dl class="op-dl">
	<div class="is-wide"><dt>最寄り駅</dt><dd>
		<ul class="textBox flex flex-wrap gap-x-3">
		<li>{!! $staff->near_station1 !!}線</li>
		<li>{!! $staff->near_station2 !!}駅から</li>
		<li>{!! $staff->near_station3 !!}</li>
		<li>{!! $staff->near_station4 !!}分</li>
		</ul></dd></div>
	<div class="is-wide"><dt>交通機関</dt><dd>{!! $staff->traf_transport !!}</dd></div>
	<div class="is-wide"><dt>区間</dt><dd>{!! $staff->traf_section1_1 !!}
		～
		{!! $staff->traf_section1_2 !!}</dd></div>
	<div><dt>往復料金</dt><dd>{!! $staff->traf_charge !!}
		円</dd></div>
	<div><dt>通勤定期代</dt><dd>{!! $staff->traf_regularfee !!}
		円</dd></div>
	<div class="is-wide"><dt>交通費備考欄</dt><dd>{!! $staff->traf_remarks !!}</dd></div>
</dl>
@elseif ($tab === '4')
<dl class="op-dl">
	<div class="is-wide"><dt>ホームページ表示</dt><dd>{{ $staff->hyouji_flg == '1' ? '表示する' : '表示しない' }}</dd></div>
	<div class="is-wide"><dt>写真表示</dt><dd>
			{{ $staff->photo_hyouji_flg == '1' ? '表示する' : '表示しない' }}
		</dd></div>
	<div class="is-wide"><dt>コメント</dt><dd>{!! nl2br((string) $staff->comment) !!}</dd></div>
</dl>
@endif

<x-slot:footer>
<div class="btnBox flex w-full flex-wrap items-center justify-between gap-3">
<form method="get" name="send_staff_list" id="send_staff_list" class="form" action="{{ route('admin.operaciones.staff.index') }}#result">
<input type="submit" id="send_staff_list_btn" class="btn backBtnStyle ui-btn" value="戻る" />
@foreach ($back as $name => $value)
<input type="hidden" name="{{ $name }}" value="{{ $value }}" />
@endforeach
</form>
<div class="flex flex-wrap gap-2">
@if (! $staff->isLegacyDeleted())
@can('kengen.1024.3')
<form method="get" name="form1" id="form1" class="form" action="{{ route('admin.operaciones.staff.edit', $staff->cd) }}">
<input type="submit" id="act" class="ui-btn ui-btn--primary" value="修正する" />
</form>
@endcan
@endif
@can('kengen.1024.4')
@if ($staff->cd !== 1)
@if ($staff->isLegacyDeleted())
<form method="get" name="form2" id="form2" class="form" action="{{ route('admin.operaciones.staff.restore-confirm', $staff->cd) }}">
<input type="submit" id="delete" class="ui-btn" value="削除を取り消す">
</form>
@else
<form method="post" name="form2" id="form2" class="form" action="{{ route('admin.operaciones.staff.destroy', $staff->cd) }}" onsubmit="return submitChk()">
@csrf
@method('DELETE')
<input type="submit" name="delete" id="delete" class="ui-btn ui-btn--danger" value="削除する">
</form>
@endif
@endif
@endcan
</div>
</div>
</x-slot:footer>
</x-ui.card>
</div>
@endsection
