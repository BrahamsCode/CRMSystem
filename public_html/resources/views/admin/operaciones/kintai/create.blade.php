{{-- Legacy: system/category5/kintai/kintai_new.php (勤怠データ新規追加). UI moderna (x-ui.*, 2026-12-01): mismos campos, ids, JS y mensajes de error.
     Variables: $shopCd, $shopName, $yy/$mm/$dd (int), $hours ([kijun, kijun+24]), $staff (cd, name),
     $statuses (KintaiHiduke::DAY_TYPES), $input (petición, para volver a pintar), $errorText (HTML del legacy),
     $query (yy/mm/dd/shop) --}}
@extends('layouts.legacy')

@section('menu', 'operaciones')

@section('title', '勤怠データ新規追加 - '.($siteName ?? '').' - ')

@section('body_class', 'kintaiNew')

@php
    $old = fn (string $key) => is_scalar($input[$key] ?? null) ? (string) $input[$key] : '';
@endphp

@section('js')
<script type="text/javascript">
$(document).ready(function() {
	$(".ac2").accordion('option', 'active', 0);
});

// =============================================================================
// 戻るボタン
// =============================================================================

function pageBack(){

	location.href = "{!! route('admin.operaciones.kintai.index', $query) !!}";

} // function pageBack() --- END

// =============================================================================
// フォームの送信時にdisabledを解除
// =============================================================================

function undisabled(){

	$('#scheduleTbl select').attr('disabled',false);
	return true;

} // function undisabled() --- END
</script>
@endsection

@section('content')
@php
    $req = fn (string $label) => new \Illuminate\Support\HtmlString(e($label).'<span class="attention text-danger">*</span>');
@endphp
<x-ui.page-header title="勤怠データ新規追加">
<p class="ui-page-header__desc">勤怠データを手動で新規追加できます。<br />
<span class="attention bold text-danger">*</span>マークがある項目は、必須項目です。（空白にはしないで下さい）</p>
</x-ui.page-header>

<form class="form" method="post" action="{{ route('admin.operaciones.kintai.store') }}">
@csrf

@if ($errorText !== '')
<x-ui.alert variant="danger" class="mb-5"><p class="errorText">{!! $errorText !!}</p></x-ui.alert>
@endif

<x-ui.card title="新規追加登録内容" class="configArea">
<div class="ui-grid">
<x-ui.field label="登録店舗">
<p class="m-0 py-2 font-bold">{!! e($shopName, false) !!}<input type="hidden" name="shop" id="shop" value="{{ $shopCd }}" /></p>
</x-ui.field>

<x-ui.field label="勤怠データを追加する日付">
@include('admin.operaciones.kintai.partials.date-selects')
</x-ui.field>

<x-ui.field :label="$req('スタッフ名')" for="user">
<select id="user" name="user" class="ui-select">
<option value="">選択してください</option>
@foreach ($staff as $member)
<option value="{{ $member->cd }}"@if ($old('user') === (string) $member->cd) selected="selected"@endif>{!! e($member->name, false) !!}</option>
@endforeach
</select>
</x-ui.field>

<x-ui.field label="勤務状況" for="status">
<select id="status" name="status" class="ui-select">
@foreach ($statuses as $status)
<option value="{{ $status }}"@if ($old('status') === $status) selected="selected"@endif>{{ $status }}</option>
@endforeach
</select>
</x-ui.field>
</div>

<div class="ui-grid">
@foreach (['shukkin' => '出勤時間', 'gaishutu' => '外出時間', 'modori' => '戻り時間', 'taikin' => '退勤時間'] as $key => $label)
<x-ui.field :label="$key === 'shukkin' ? $req($label) : $label" :for="$key.'_h'">
<span class="inline-flex items-center gap-2">
<select id="{{ $key }}_h" name="{{ $key }}_h" class="ui-select w-auto" aria-label="{{ $label }}（時）">
@include('admin.operaciones.kintai.partials.time-options', ['type' => 'hour', 'selected' => $old($key.'_h')])
</select>
：
<select id="{{ $key }}_m" name="{{ $key }}_m" class="ui-select w-auto" aria-label="{{ $label }}（分）">
@include('admin.operaciones.kintai.partials.time-options', ['type' => 'minute', 'selected' => $old($key.'_m')])
</select>
</span>
</x-ui.field>
@endforeach
</div>

<x-ui.field label="備考" for="bikou">
<textarea class="ui-textarea inputM2" cols="40" rows="4" id="bikou" name="bikou">{{ $old('bikou') }}</textarea>
</x-ui.field>

<x-slot:footer>
<div class="btnBox flex flex-wrap justify-end gap-2">
<input type="button" name="back" class="ui-btn" onclick="pageBack();" value="　　戻る　　" />
<input type="submit" name="act" class="ui-btn ui-btn--primary" id="act" onclick="undisabled();" value="　　登録　　" />
</div>
</x-slot:footer>
</x-ui.card>

</form>
@endsection
