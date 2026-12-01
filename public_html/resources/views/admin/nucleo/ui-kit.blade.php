{{-- Galería de la UI moderna (GET /system/ui-kit, solo fuera de producción): componentes x-ui.* y CSS puente, en claro y oscuro.
     Referencia viva de Doc/contratos/UI-MODERNA.md. --}}
@extends('layouts.legacy')

@section('title', 'UIキット - ' . $siteName)

@section('content')
<x-ui.page-header title="UIキット" description="UIモダン化の共通コンポーネント（x-ui.*）と、移行前の画面に効くブリッジCSS。ライトとダークを並べて表示します。">
<x-slot:actions>
<x-ui.button href="#kit-dark" icon="moon" variant="ghost">ダーク</x-ui.button>
<x-ui.button href="#kit-legacy" icon="layers" variant="ghost">ブリッジCSS</x-ui.button>
</x-slot:actions>
</x-ui.page-header>

@include('admin.nucleo.ui-kit.muestras', ['kit' => 'light'])

<div id="kit-dark" data-mode="dark" class="crm-kit-dark">
<p class="crm-kit-label">{!! \App\Support\Ui\Icons::svg('moon', 16) !!} data-mode="dark"</p>
@include('admin.nucleo.ui-kit.muestras', ['kit' => 'dark'])
</div>

<div id="kit-legacy">
<x-ui.section title="ブリッジCSS：未移行の画面（legacyのクラスのまま）">
<p class="crm-kit-note">下は legacy の HTML（h2Title・tableBox・btnBox・Ng・btnBox2 のページャー）をそのまま置いたものです。puente.css だけでこの見た目になります。</p>
</x-ui.section>
<div class="contents">
<p class="h2Title">■店舗検索</p>
<form name="form_search" class="form" action="#" onsubmit="return false">
<table class="tableBox">
<tr><th>会社名/屋号</th><td><input type="text" name="kaishamei" class="inputL" value="梅田店" /></td></tr>
<tr><th>電話番号</th><td class="Ng"><input type="text" name="tel" class="inputM" value="06-12AB" /><p class="m0">※『電話番号』は半角数字で入力してください。</p></td></tr>
<tr><th>表示</th><td><input type="radio" name="disp" id="d1" checked="checked" /><label for="d1">表示</label> <input type="radio" name="disp" id="d2" /><label for="d2">非表示</label> <input type="checkbox" id="c1" /><label for="c1">削除済みも含む</label></td></tr>
<tr><th>メモ</th><td><textarea name="memo" class="writeArea" rows="3">テキスト</textarea></td></tr>
</table>
<div class="btnBox"><input type="button" value="戻る" /> <input type="submit" value="検索する" /> <input type="button" value="削除する" /></div>
</form>
<p class="h3Title">■店舗一覧</p>
<p><span class="attention">3件</span>の該当結果がありました。</p>
<table class="tableBox">
<thead><tr><th>No</th><th>会社名/屋号</th><th>電話番号</th><th>&nbsp;</th></tr></thead>
<tbody>
<tr><td>1</td><td>梅田店</td><td>0612345678</td><td><a class="btn" href="#">詳細</a></td></tr>
<tr><td>2</td><td>なんば店</td><td>0698765432</td><td><a class="btn" href="#">詳細</a></td></tr>
<tr><td>3</td><td>京都駅前店</td><td>0751112222</td><td><a class="btn" href="#">詳細</a></td></tr>
</tbody>
</table>
<ul class="btnBox2"><li class="btn"><a href="#"><img src="/system/img/btn_back_off.gif" width="92" height="32" alt="戻る" /></a></li><li><a href="#">1</a></li><li class="now"><b>2</b></li><li><a href="#">3</a></li><li class="btn"><a href="#"><img src="/system/img/btn_next_off.gif" width="92" height="32" alt="次へ" /></a></li></ul>
<!-- / .contents --></div>
</div>
@endsection
