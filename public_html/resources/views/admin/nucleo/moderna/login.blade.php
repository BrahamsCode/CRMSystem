{{--
    ログイン moderna (CRM_UI=moderna). Mismo contrato que el legacy (system/login.php): form1 → POST /system/login.php,
    campos admin_id, admin_pass, logincheck (value="check"), act=login y el botón login; mismos textos y mensajes
    (#statusMsg, #errorMsg). Variables: $rememberedId; $errors->get('login').
--}}
@php
    $legacyUi = app(\App\Services\Nucleo\LegacyUi::class);
    $craftfix = $legacyUi->sellerId() === 1;
    $loginErrors = $errors->get('login');
@endphp
<!DOCTYPE html>
<html lang="ja" data-ui="moderna">
<head>
@include('layouts.moderna.head', ['withLegacyJs' => false])
<link href="/system/index.html" rel="index" />
<title>ログイン {{ $legacyUi->siteName() }}</title>
</head>

<body id="pTop" class="noBg">

<div class="crm-login">
<aside class="crm-login-hero" aria-hidden="true">
<div class="crm-login-hero__brand"><span class="crm-brand">CRM</span><span>CRM System</span></div>
<div class="crm-login-hero__copy">
<p class="crm-login-hero__title">総合業務管理システム</p>
<ul class="crm-login-hero__list">
<li>{!! \App\Support\Ui\Icons::svg('users', 18) !!}顧客管理・来店処理</li>
<li>{!! \App\Support\Ui\Icons::svg('calendar', 18) !!}予約管理・シフト</li>
<li>{!! \App\Support\Ui\Icons::svg('megaphone', 18) !!}販売促進・ポイント</li>
<li>{!! \App\Support\Ui\Icons::svg('briefcase', 18) !!}勤怠・業務支援</li>
</ul>
</div>
<span class="crm-login-hero__site">{{ $legacyUi->siteName() }}</span>
</aside>

<main class="crm-login-main">
<div class="crm-login-card">
<p class="crm-login-welcome">CRM System 管理画面へようこそ</p>
<h1 id="loginTitle" class="crm-login-title">総合業務管理システム</h1>
<p id="loginExplain" class="crm-login-explain">ユーザーID、パスワードをご入力ください。</p>

@if (session('status'))
<x-ui.alert variant="warning" id="statusMsg">{{ session('status') }}</x-ui.alert>
@endif
@if ($loginErrors)
<x-ui.alert variant="danger" id="errorMsg">@foreach ($loginErrors as $message)<span class="block">{{ $message }}</span>@endforeach</x-ui.alert>
@endif

<form method="post" name="form1" id="form1" action="/system/login.php" class="crm-login-form">
@csrf
<fieldset>
<legend class="sr-only">会員様ログイン</legend>
<x-ui.input name="admin_id" label="USER ID" :value="$rememberedId" autocomplete="username" autocapitalize="off" spellcheck="false" autofocus :invalid="(bool) $loginErrors" />
<x-ui.input name="admin_pass" type="password" label="PASSWORD" value="" autocomplete="current-password" :invalid="(bool) $loginErrors" />
</fieldset>

<div id="memoryPassword" class="crm-login-remember">
<x-ui.checkbox name="logincheck" id="logincheck" value="check" label="このパスワードを記憶する" :checked="$rememberedId !== ''" />
</div>

<div id="loginBtnArea">
<input type="hidden" name="act" id="act" value="login" />
<button type="submit" name="login" id="login" value="ログインする" class="ui-btn ui-btn--primary ui-btn--lg ui-btn--block">ログインする{!! \App\Support\Ui\Icons::svg('arrow-right', 18) !!}</button>
</div>
</form>
</div>

<footer id="loginFooter" class="crm-login-foot">
<img src="/system/img/{{ $craftfix ? 'img_login_craftfix_crm.png' : 'img_login_exlink_crm.png' }}" alt="Extlink" width="69" />
<span>Copyright (C) {{ $craftfix ? '2025' : '2017' }}-{{ date('Y') }} 総合業務管理システム CRM System Rights Reserved.</span>
</footer>
</main>
</div>

</body>
</html>
