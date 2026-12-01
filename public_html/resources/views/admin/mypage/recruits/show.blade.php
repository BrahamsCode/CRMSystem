{{--
    求人情報 詳細 (recruit_detail.php, $mode = 'detail') y 完了 (recruit_complete.php, $mode = 'complete'):
    misma ficha con otros botones.

    CONTRATO DE DATOS
        $mode          'detail' | 'complete'
        $recruit       Recruit|null   (el legacy muestra la ficha vacía si el cd no existe)
        $registerType  string|null    'new' | 'update' (complete): 'new' añade 「続けて新規登録する」
        $shopName      string|null    kaishamei de la tienda; null = 全店舗 (tb_shop_cd = -1)
        $categoryName  string         shokushu del 募集職種
        $canEdit       bool           cKengen 1023 nivel 3 o master (修正する)
        $canDelete     bool           cKengen 1023 nivel 4 o master (削除する)
        $service       RecruitService (imageUrl)
        $siteName      string         (MypageServiceProvider)
    En 完了 el título es siempre 「修正」 (el legacy llega con act=up tanto en alta como en modificación).
    En 詳細 el legacy titulaba 「新規登録」 ($act sin 'up'); aquí 「詳細」, como el h2.
--}}
@extends('layouts.legacy')

@section('title', '求人情報 ' . ($mode === 'detail' ? '詳細' : '修正') . ' - ' . $siteName)

@section('menu', 'mypage')

@section('js')
<script type="text/javascript">
$(document).ready(function() {
	$(".ac1").accordion({ collapsible: true , active: false});
	$(".ac2").accordion({ collapsible: true , active: false});
	$(".ac3").accordion({ collapsible: true , active: false});
	$(".ac4").accordion({ collapsible: true , active: false});
	$(".ac5").accordion({ collapsible: true , active: false});
	$(".ac6").accordion({ collapsible: true , active: false});
	$(".ac7").accordion({ collapsible: true , active: false});
	$(".ac8").accordion({ collapsible: true , active: false});
	$(".ac3").accordion('option', 'active', 0);
});
</script>
@if ($mode === 'detail')

<script type="text/javascript"><!--
function submitChk () {
    var flg = confirm ( "削除してもよろしいですか？\n\n削除しない場合は[キャンセル]ボタンを押して下さい");

    return flg;
}

--></script>
@endif
@endsection

@section('content')
@php
    $isDetail = $mode === 'detail';
    $field = fn (string $name) => (string) ($recruit?->{$name} ?? '');
    $multiline = fn (string $name) => nl2br(e($field($name)));
    $photo = function (int $n) use ($recruit, $service) {
        if ($recruit !== null && $recruit->{'pic_flg' . $n} === '1') {
            return '<img src="' . e($service->imageUrl($recruit->cd, $n)) . '" alt="' . ($n === 1 ? '求人情報写真１' : '求人情報写真２') . '" />';
        }

        return '<img src="' . e(asset('legacy/system/img/no_photo.gif')) . '" alt="No Photo" />';
    };
@endphp
<div class="cnt-page">
<x-ui.page-header :title="'求人情報 ' . ($isDetail ? '詳細' : '修正')" />

<x-ui.card title="求人情報">
<dl class="cnt-dl">
	<div><dt>募集見出し</dt><dd>{{ $field('boshu_headline') }}</dd></div>
	<div><dt>店舗</dt><dd>{{ $shopName ?? '全店舗' }}</dd></div>
	<div><dt>募集職種</dt><dd>{{ $categoryName }}</dd></div>
	<div><dt>仕事内容</dt><dd>{!! $multiline('shigoto_naiyou') !!}</dd></div>
	<div><dt>雇用形態</dt><dd>{!! $multiline('koyou_keitai') !!}</dd></div>
	<div><dt>応募資格</dt><dd>{!! $multiline('oubo_shikaku') !!}</dd></div>
	<div><dt>勤務地</dt><dd>{!! $multiline('kinmu_chi') !!}</dd></div>
	<div><dt>勤務時間</dt><dd>{!! $multiline('kinmu_jikan') !!}</dd></div>
	<div><dt>給与</dt><dd>{!! $multiline('kyuyo') !!}</dd></div>
	<div><dt>休日・休暇</dt><dd>{!! $multiline('kyuka') !!}</dd></div>
	<div><dt>待遇・福利厚生</dt><dd>{!! $multiline('taigu') !!}</dd></div>
	<div><dt>画像</dt><dd>
		<div class="cnt-gallery cnt-gallery--captions">
		@if ($isDetail)
			<figure>{!! $photo(1) !!}<figcaption>画像１</figcaption></figure>
			<figure>{!! $photo(2) !!}<figcaption>画像２</figcaption></figure>
		@else
			<figure><div id="gazou">{!! $photo(1) !!}</div><figcaption>画像１</figcaption></figure>
			<figure><div id="gazou2">{!! $photo(2) !!}</div><figcaption>画像２</figcaption></figure>
		@endif
		</div>
	</dd></div>
</dl>
</x-ui.card>

<x-ui.card title="会社概要">
<dl class="cnt-dl">
	<div><dt>名称</dt><dd>{{ $field('kaisha_name') }}</dd></div>
	<div><dt>所在地</dt><dd>{!! $multiline('add') !!}</dd></div>
	<div><dt>電話番号</dt><dd>{{ $field('tel') }}</dd></div>
	<div><dt>ファックス番号</dt><dd>{{ $field('fax') }}</dd></div>
	<div><dt>事業内容</dt><dd>{!! $multiline('jigyou_naiyou') !!}</dd></div>
</dl>
</x-ui.card>

<x-ui.card title="応募について">
<dl class="cnt-dl">
	<div><dt>応募方法</dt><dd>{!! $multiline('oubo_houhou') !!}</dd></div>
	<div><dt>面接地</dt><dd>{!! $multiline('mensetsuchi') !!}</dd></div>
	<div><dt>担当</dt><dd>{{ $field('tantou') }}</dd></div>
</dl>
</x-ui.card>

<div class="cnt-buttons cnt-buttons--page">
@if ($isDetail)
<form method="post" name="reserve_list" id="reserve_list" class="form cnt-footer-start" action="{{ route('admin.mypage.recruits.index') }}">
@csrf
<x-ui.button variant="ghost" type="submit" name="reserve_list_btn" id="reserve_list_btn" icon="chevron-left" value="戻る">戻る</x-ui.button>
</form>

@if ($canDelete && $recruit !== null)
<form method="post" name="form2" id="form2" class="form" action="{{ route('admin.mypage.recruits.destroy') }}" onsubmit="return submitChk()">
@csrf
<input type="hidden" name="delete_flg" id="delete_flg" value="del">
<input type="hidden" name="cd" id="cd" value="{{ $recruit->cd }}" />
<x-ui.button variant="danger" type="submit" name="delete" id="delete" icon="trash" value="削除する">削除する</x-ui.button>
</form>
@endif

@if ($canEdit && $recruit !== null)
<form method="post" name="form1" id="form1" class="form" action="{{ route('admin.mypage.recruits.edit', ['cd' => $recruit->cd]) }}">
@csrf
<input type="hidden" name="cd" id="cd" value="{{ $recruit->cd }}" />
<x-ui.button variant="primary" type="submit" name="enter" id="enter" icon="pencil" value="修正する">修正する</x-ui.button>
</form>
@endif
@else
<form method="post" name="form1" id="form1" class="form cnt-footer-start" action="{{ route('admin.mypage.recruits.index') }}">
@csrf
<x-ui.button variant="ghost" type="submit" name="enter" id="enter" icon="chevron-left" value="一覧へ">一覧へ</x-ui.button>
<input type="hidden" name="se_flg" id="se_flg" value="2" />
<input type="hidden" name="act" id="act" value="up" />
</form>

@if ($registerType === 'new')
<form method="post" name="form1" id="form1" class="form" action="{{ route('admin.mypage.recruits.create') }}">
@csrf
<x-ui.button variant="primary" type="submit" name="enter" id="enter" icon="plus" value="続けて新規登録する">続けて新規登録する</x-ui.button>
</form>
@endif
@endif
</div>
</div>
@endsection
