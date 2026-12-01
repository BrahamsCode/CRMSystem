{{--
	予約配信メール 配信解除 — legacy: system/category3/mail_mag/mail_kaijo.php
	Variables: $done (ya borrado), $mail (MailmagMaster o null), $routes
	UI moderna (paso 1): x-ui.card/alert/button; mismos formularios (はい = POST cancel, いいえ = GET edit).
--}}
@extends('layouts.legacy')

@section('menu', 'promocion')

@section('title', '予約配信メール' . ' - ' . $siteName)

@section('js')
<script type="text/javascript">
$(document).ready(function() {
	$(".ac1").accordion('option', 'active', 0);
});
</script>
@endsection

@section('content')
@if ($done)
<x-ui.card title="予約配信メール 配信解除">
<x-ui.empty icon="check-circle" title="配信予定を解除致しました。" />
</x-ui.card>
@else
<x-ui.card title="予約配信メール配信解除">
<x-ui.alert variant="warning">「<strong class="text-danger">{{ $mail?->getAttribute('配信日時') }}</strong>」予定配信を解除致します。<br>よろしいですか？</x-ui.alert>
<x-slot:footer>
	  <form action="{{ $routes['edit'] }}" method="get">
      <x-ui.button type="submit" value="いいえ">いいえ</x-ui.button>
      <input name="mailmagcd" type="hidden" value="{{ $mail?->cd }}">
	  </form>
      <form action="{{ $routes['cancel'] }}" method="post">
      @csrf
      <x-ui.button variant="danger" type="submit" value="は　い">はい</x-ui.button>
      <input type="hidden" name="act" value="登録削除する">
      <input type="hidden" name="dele" value="1">
	  <input type="hidden" name="send_flg" value="2">
      <input name="mailmagcd" type="hidden" value="{{ $mail?->cd }}">
      </form>
</x-slot:footer>
</x-ui.card>
@endif
@endsection
