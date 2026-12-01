{{-- Legacy: system/category5/staff/staff_recover_confirm.php (削除を取り消す → 復元する).
     Diferencias con el legacy (variables sin asignar allí): se muestran 都道府県, 雇用形態, 役職 y
     携帯電話番号1/2 (mtel1/mtel2), y la foto por cd (como staff_detail).
     UI moderna (2026-12-01): ficha en tarjetas con .op-dl; la marca .Ng y el aviso «※既に使用されている…» siguen en la ID
     y la メールアドレス1 duplicadas; mismo formulario 復元する.
     Variables: $staff (borrado), $shopName, $photoUrl, $duplicates ['id' => bool, 'email1' => bool] --}}
@extends('layouts.legacy')

@section('menu', 'operaciones')

@section('title', 'スタッフ登録情報')

@section('js')
<script type="text/javascript">
$(document).ready(function() {
	$(".ac1").accordion('option', 'active', 0);
@if (array_filter($duplicates))
alert("すでに再登録されたメールアドレスまたはIDが存在するため復元できません。");
@endif
});
</script>
@endsection

@section('content')
<x-ui.page-header title="スタッフ登録情報" description="登録情報は以下の通りです。" />

<div class="form">
<x-ui.card title="スタッフ情報1" class="mb-5">
<div class="flex flex-col-reverse gap-6 sm:flex-row">
<dl class="op-dl flex-1">
	<div @if ($duplicates['id']) class="Ng rounded-ctl p-2" @endif><dt>スタッフID</dt><dd>{!! $staff->id !!}@if ($duplicates['id'])<p class="m0">※既に使用されているIDです。</p>@endif</dd></div>
	<div><dt>店舗</dt><dd>{!! $shopName !!}</dd></div>
	<div class="is-wide"><dt>名前(カナ)</dt><dd>{!! $staff->name_kana !!}</dd></div>
	<div class="is-wide"><dt>名前</dt><dd class="text-base font-bold">{!! $staff->name !!}</dd></div>
	<div><dt>性別</dt><dd>{!! $staff->sex !!}</dd></div>
	<div><dt>血液型</dt><dd>{!! $staff->bloodtype !!}</dd></div>
	<div><dt>生年月日</dt><dd>{!! $staff->birthday !!}</dd></div>
	<div><dt>年齢</dt><dd>{{ $staff->age }}歳</dd></div>
	<div><dt>郵便番号</dt><dd>{!! $staff->zip !!}</dd></div>
	<div><dt>都道府県</dt><dd>{!! $staff->pref !!}</dd></div>
	<div><dt>市区町村(カナ)</dt><dd>{!! $staff->add_kana !!}</dd></div>
	<div><dt>市区町村</dt><dd>{!! $staff->add !!}</dd></div>
	<div class="is-wide"><dt>丁目・番地</dt><dd>{!! $staff->add_number !!}</dd></div>
	<div><dt>マンション・ビル名(カナ)</dt><dd>{!! $staff->add_build_kana !!}</dd></div>
	<div><dt>マンション・ビル名</dt><dd>{!! $staff->add_build !!}</dd></div>
	<div @if ($duplicates['email1']) class="Ng rounded-ctl p-2" @endif><dt>メールアドレス1</dt><dd>{!! $staff->email1 !!}@if ($duplicates['email1'])<p class="m0">※既に使用されているメールアドレスです。</p>@endif</dd></div>
	<div><dt>メールアドレス2</dt><dd>{!! $staff->email2 !!}</dd></div>
	<div><dt>メールアドレス(携帯1)</dt><dd>{!! $staff->mmail1 !!}</dd></div>
	<div><dt>メールアドレス(携帯2)</dt><dd>{!! $staff->mmail2 !!}</dd></div>
	<div><dt>電話番号</dt><dd>{!! $staff->tel !!}</dd></div>
	<div><dt>FAX番号</dt><dd>{!! $staff->fax !!}</dd></div>
	<div><dt>携帯電話番号1</dt><dd>{!! $staff->mtel1 !!}</dd></div>
	<div><dt>携帯電話番号2</dt><dd>{!! $staff->mtel2 !!}</dd></div>
</dl>
<dl class="op-dl">
	<div class="op-photo"><dt>スタッフ写真</dt><dd><div id="gazou">@if ($photoUrl === null)<img src="/system/img/no_photo.gif" alt="No Photo" class="mB10" />@else<img src="{{ $photoUrl }}" alt="スタッフ写真" class="mB10" />@endif</div></dd></div>
</dl>
</div>
</x-ui.card>

<x-ui.card title="スタッフ情報2" class="mb-5">
<dl class="op-dl">
	<div><dt>入社日</dt><dd>{!! $staff->entranceday !!}</dd></div>
	<div><dt>退社日</dt><dd>{!! $staff->retirementday !!}</dd></div>
	<div class="is-wide"><dt>所属部署</dt><dd>{!! $staff->belongpost !!}</dd></div>
	<div><dt>雇用形態</dt><dd>{!! $staff->employmentsystem !!}</dd></div>
	<div><dt>役職</dt><dd>{!! $staff->officialposition !!}</dd></div>
	<div><dt>給料単価</dt><dd>{!! $staff->salary !!}円</dd></div>
	<div><dt>有給日数</dt><dd>{!! $staff->paidholiday !!}日</dd></div>
	<div class="is-wide"><dt>備考欄</dt><dd>{!! $staff->remarks !!}</dd></div>
</dl>
</x-ui.card>

<x-ui.card title="交通費情報" class="mb-5">
<dl class="op-dl">
	<div class="is-wide"><dt>最寄り駅</dt><dd>{!! $staff->near_station1 !!}線 {!! $staff->near_station2 !!}駅から {!! $staff->near_station3 !!} {!! $staff->near_station4 !!}分</dd></div>
	<div class="is-wide"><dt>交通機関</dt><dd>{!! $staff->traf_transport !!}</dd></div>
	<div class="is-wide"><dt>区間</dt><dd>{!! $staff->traf_section1_1 !!} ～ {!! $staff->traf_section1_2 !!}</dd></div>
	<div><dt>往復料金</dt><dd>{!! $staff->traf_charge !!} 円</dd></div>
	<div><dt>通勤定期代</dt><dd>{!! $staff->traf_regularfee !!} 円</dd></div>
	<div class="is-wide"><dt>交通費備考欄</dt><dd>{!! $staff->traf_remarks !!}</dd></div>
</dl>
</x-ui.card>

@unless (array_filter($duplicates))
<div class="btnBox flex justify-end">
<form method="post" name="form2" id="form2" class="form" action="{{ route('admin.operaciones.staff.restore', $staff->cd) }}">
@csrf
<input type="submit" name="delete" id="delete" class="btn ui-btn ui-btn--primary" value="復元する">
</form>
</div>
@endunless

<!-- / .form --></div>
@endsection
