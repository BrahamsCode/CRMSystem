{{-- 要望・お問い合わせ [確認]: system/contact/contact_confirm.php (la incluye index.php con act=up).
     UI moderna (paso 1): mismos dos formularios (内容を修正 → index.php, この内容で送信 → contact_complete.php con verify). --}}
@extends('layouts.legacy-popup')

@section('title', '要望・お問い合わせ - ' . $siteName)

@section('content')
<x-ui.card title="要望・お問い合わせ">
<dl class="ui-dl" aria-label="要望・お問い合わせフォーム">
<div><dt>会社名/屋号</dt><dd>{{ $data['kaishamei'] }}</dd></div>
<div><dt>店舗名</dt><dd>{{ $shops[(int) $data['tb_shop_cd']] ?? '' }}</dd></div>
<div><dt>担当者名</dt><dd>{{ $data['tantou_name'] }}</dd></div>
<div><dt>担当者名(カナ)</dt><dd>{{ $data['tantou_name_kana'] }}</dd></div>
<div><dt>お問い合わせ内容</dt><dd>{{ $data['type'] }}</dd></div>
<div><dt>本文</dt><dd>{!! nl2br(e($data['comment'])) !!}</dd></div>
</dl>

<x-slot:footer>
<div class="ui-actions">
@include('admin.nucleo.contact._close')
<form method="post" action="/system/contact/index.php">
@csrf
@include('admin.nucleo.contact._hidden')
<x-ui.button type="submit" name="modoru" value="内容を修正" icon="pencil">内容を修正</x-ui.button>
</form>
<form method="post" action="/system/contact/contact_complete.php">
@csrf
@include('admin.nucleo.contact._hidden')
<input type="hidden" name="verify" value="{{ $verify }}" />
<x-ui.button variant="primary" type="submit" name="enter" id="enter" value="この内容で送信" icon="mail">この内容で送信</x-ui.button>
</form>
</div>
</x-slot:footer>
</x-ui.card>
@endsection
