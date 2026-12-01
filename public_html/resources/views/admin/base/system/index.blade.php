{{-- システム管理: system/category0/config/system.php (sin 初期化 ni エクスポート, ver Doc/diseno/nucleo-base.md)
     UI moderna (x-ui.*, 2026-12-01; S5 en préstamo): una tarjeta por bloque (mismos anclajes #menuHyoujiKanri…),
     ajustes en filas .op-rows; mismos formularios, nombres, confirmaciones y textos. --}}
@extends('layouts.legacy')

@section('title', 'マスターデータ管理 -総合業務管理システム-')

@section('menu', 'base')

@section('js')
<script type="text/javascript">
$(document).ready(function() {
	$(".ac1").accordion('option', 'active', 0);
});

$(function(){
	$('#base_system_version_btn').bind('click', function(e){
		var r = confirm('設定を行いますか？');
		if(r) $('form[name="base_system_version_form"]').submit();
		else return false;
	})
});
</script>
@endsection

@php
    $sel = fn (bool $on) => $on ? ' selected="selected"' : '';
    $chk = fn (bool $on) => $on ? ' checked="checked"' : '';
    $a = fn (string $key) => $admin[$key] ?? null;
@endphp

@section('content')
<x-ui.page-header title="基本情報確認・変更">
@if ((string) $version !== '' || $cdType)
<div class="mt-3 flex flex-wrap gap-2">
@if ((string) $version !== '')
<x-ui.badge variant="danger" plain class="text-sm">ver <span class="font-bold">{{ $version }}</span></x-ui.badge>
@endif
@if ($cdType)
<x-ui.badge variant="info" plain class="text-sm">int形式は @if ($cdType === 'bigint')<span class="font-bold">新型</span>@else<span>旧型</span>@endif({{ $cdType }})</x-ui.badge>
@endif
</div>
@endif
</x-ui.page-header>

<x-ui.card title="基本情報" class="mb-5">
<div class="op-rows">
	<div>
		<div class="op-rows__label">CRM2切り替え</div>
		<div class="op-rows__ctl">
			<form method="post" name="base_system_version_form" action="">
				<select name="base_system_version_flg" class="ui-select w-auto">
					<option value="" >CRM1</option>
					<option{{ $a('base_system_version_flg') == '2' ? ' selected' : '' }} value="2">CRM2</option>
				</select>
				<input type="button" id="base_system_version_btn" class="btn ui-btn ui-btn--primary" value="設定する" />
				<input type="hidden" name="act_flg" value="base_system_version" />
			</form>
		</div>
	</div>
	@if ($isDevelop)
	<div>
		<div class="op-rows__label">マイコレアプリ使用フラグ</div>
		<div class="op-rows__ctl">
			<form method="post" name="application_use_flg_form" action="">
				<select name="application_use_flg" class="ui-select w-auto">
					<option value=""{!! $sel($a('application_use_flg') != '1') !!}>使用しない</option>
					<option value="1"{!! $sel($a('application_use_flg') == '1') !!}>使用する</option>
				</select>
				<p>利用するプッシュapiサーバ:&emsp;
					<input type="radio" name="push_api_host" id="push_api_host1" value="0"{!! $chk((int) $a('push_api_host') === 0) !!} />
					<label for="push_api_host1">開発サーバ</label>&emsp;
					<input type="radio" name="push_api_host" id="push_api_host2" value="1"{!! $chk((int) $a('push_api_host') === 1) !!} />
					<label for="push_api_host2">本番サーバ</label>
				</p>
				<input type="submit" id="application_use_flg_btn" class="btn ui-btn ui-btn--primary" value="設定する" />
				<input type="hidden" name="act_flg" value="application_use_flg" />
			</form>
		</div>
	</div>
	@endif
	<div>
		<div class="op-rows__label">スマトピ連携利用するサーバー</div>
		<div class="op-rows__ctl">
			<form method="post" name="smatopi_environment_form" action="">
				<p>
					<input type="radio" name="smatopi_environment" value="develop" id="smatopi_environment_1" @if ($smatopiEnvironment === 'develop')checked='checked'@endif>
					<label for="smatopi_environment_1">開発サーバ</label>&emsp;
					<input type="radio" name="smatopi_environment" value="production" id="smatopi_environment_0" @if ($smatopiEnvironment !== 'develop')checked='checked'@endif>
					<label for="smatopi_environment_0">本番サーバ</label>
				</p>
				<input type="submit" id="smatopi_environment_btn" class="btn ui-btn ui-btn--primary" value="設定する" />
				<input type="hidden" name="act_flg" value="smatopi_environment" />
			</form>
		</div>
	</div>
	@foreach (['beacon_use_flg' => 'ビーコン使用', 'ssl_flg' => 'SSL使用'] as $flag => $label)
	<div>
		<div class="op-rows__label">{{ $label }}</div>
		<div class="op-rows__ctl">
			<form method="post" name="{{ $flag }}_form" action="">
				<select name="{{ $flag }}" class="ui-select w-auto">
					<option value=""{!! $sel($a($flag) != '1') !!}>使用しない</option>
					<option value="1"{!! $sel($a($flag) == '1') !!}>使用する</option>
				</select>
				<input type="button" id="{{ $flag }}_btn" class="btn ui-btn ui-btn--primary" value="設定する" />
				<input type="hidden" name="act_flg" value="{{ $flag }}" />
			</form>
			<script type="text/javascript">
				$('#{{ $flag }}_btn').click(function(){
					var r = confirm('この内容で設定してよろしいでしょうか？');
					if ( r ) {
						$('form[name="{{ $flag }}_form"]').submit();
					}
				});
			</script>
		</div>
	</div>
	@endforeach
	<div>
		<div class="op-rows__label">アプリケーション - レイアウト</div>
		<div class="op-rows__ctl">
			<form method="post" name="app_layout_mode_form" action="">
				<select name="app_layout_mode" class="ui-select w-auto">
					<option value=""{!! $sel($appLayoutMode != '1') !!}>基本レイアウト</option>
					<option value="1"{!! $sel($appLayoutMode == '1') !!}>カスタムレイアウト</option>
				</select>
				<input type="button" id="app_layout_mode_btn" class="btn ui-btn ui-btn--primary" value="設定する" />
				<input type="hidden" name="act_flg" value="app_layout_mode" />
			</form>
			<script type="text/javascript">
				$('#app_layout_mode_btn').click(function(){
					var r = confirm('この内容で設定してよろしいでしょうか？');
					if ( r ) {
						$('form[name="app_layout_mode_form"]').submit();
					}
				});
			</script>
		</div>
	</div>
</div>
</x-ui.card>

<x-ui.card id="menuHyoujiKanri" title="メニュー表示管理" description="メニュー表示" class="mb-5">
<form method="post" class="form" action="">
<div class="op-menu">
@foreach ($menu['categories'] as $category)
<fieldset class="op-menu__cat">
<legend>
@if ($category['index'] !== 0)
<label><input type="checkbox" name="category{{ $category['index'] }}" value="1"@if ($category['row']->system_flg === '1') checked @endif /> {{ $category['row']->system_name }}</label>
@else
<input type="hidden" name="category{{ $category['index'] }}" value="1">
{{ $category['row']->system_name }}
@endif
</legend>
<input type="hidden" name="category_cd{{ $category['index'] }}" value="{{ $category['row']->cd }}">
<!-- ##################### 孫 ################## -->
<ul class="op-menu__items">
@foreach ($category['children'] as $child)
<li>
<label><input type="checkbox" name="tb_base_system_child_flg{{ $child['index'] }}" value="1"@if ($child['row']->system_flg === '1') checked @endif> {{ $child['row']->system_name }}</label>
<input type="hidden" name="tb_base_system_child_cd{{ $child['index'] }}" value="{{ $child['row']->cd }}">
@if ($child['grandchildren'])
<ul>
@foreach ($child['grandchildren'] as $grandchild)
<li>
<label><input type="checkbox" name="tb_base_system_grandchild_flg{{ $grandchild['index'] }}" value="1"@if ($grandchild['row']->system_flg === '1') checked @endif> {{ $grandchild['row']->system_name }}</label>
<input type="hidden" name="tb_base_system_grandchild_cd{{ $grandchild['index'] }}" value="{{ $grandchild['row']->cd }}">
</li>
@endforeach
</ul>
@endif
</li>
@endforeach
</ul>
</fieldset>
@endforeach
</div>
<input type="hidden" name="change_tb_base_system_row" value="{{ $menu['count'] }}">
<div class="mt-4 flex justify-end">
<input type="submit" name="enter" id="enter" class="btn ui-btn ui-btn--primary" value="変更" />
</div>
<input type="hidden" name="child_max" value="{{ $menu['childMax'] }}" />
<input type="hidden" name="grandchild_max" value="{{ $menu['grandchildMax'] }}" />
<input type="hidden" name="act" value="change_master_cate" />
</form>
</x-ui.card>

<x-ui.card id="karteRenketsu" title="カルテ連結処理" class="mb-5">
<p class="mt-0 mb-4 text-sm"><span class="font-bold text-muted">現在の設定</span>&emsp;
来店機能
{{ $raitenFlg == 1 ? 'On' : 'Off' }}
 /
会計機能
{{ match ((string) $pointFlg) { '1' => 'ポイントOn', '2' => 'スタンプOn', default => 'Off' } }}
 /
カルテ機能
{{ $karteFlg !== '' ? $karteFlg : 'Off' }}
</p>

<div class="op-rows">
<div>
<div class="op-rows__label">カルテ連結機能を使わない場合</div>
<div class="op-rows__ctl">
	<form action="" method="post" name="related_form1" onsubmit="return confirm('設定してよろしいですか？');">
	<input type="hidden" name="raiten_flg" value="" />
	<input type="hidden" name="point_flg" value="" />
	<input type="hidden" name="karte_flg" value="" />
	<input type="hidden" name="act_flg" value="related" />
	<input type="submit" class="ui-btn" value="連結機能を使わず設定" />
	</form>
</div>
</div>
@foreach ([2 => ['来店・ポイント・カルテを使う場合', '1'], 3 => ['来店・スタンプ・カルテを使う場合', '2'], 4 => ['来店・カルテを使う場合（ポイントは無し）', '']] as $n => [$label, $point])
<div>
<div class="op-rows__label">{{ $label }}</div>
<div class="op-rows__ctl">
	<form action="" method="post" name="related_form{{ $n }}" onsubmit="return confirm('設定してよろしいですか？');">
	<input type="hidden" name="raiten_flg" value="1" />
	<input type="hidden" name="point_flg" value="{{ $point }}" />
	<label>追加項目のカテゴリcd-><input type="text" name="karte_flg" size="2" class="ui-input ml-1 w-20" value="{{ $karteFlg }}" /></label>
	<input type="hidden" name="act_flg" value="related" />
	<input type="submit" class="ui-btn" value="この内容で設定する" />
	</form>
</div>
</div>
@endforeach
<div>
<div class="op-rows__label">マイページのカルテ記録時間</div>
<div class="op-rows__ctl">
	<form action="" method="post" name="related_form5" onsubmit="return confirm('設定してよろしいですか？');">
	<div>
	<label><input type="radio" name="karute_time_disp_flg" value=""{!! $chk($karuteTimeDispFlg != '1') !!} />&nbsp;カルテ記録時間を表示する</label><br />
	<label><input type="radio" name="karute_time_disp_flg" value="1"{!! $chk($karuteTimeDispFlg == '1') !!} />&nbsp;カルテ記録時間を表示しない</label><br />
	<input type="hidden" name="act_flg" value="karute_time_disp_flg" />
	</div>
	<input type="submit" name="enter" class="btn ui-btn ui-btn--primary" value="変更" />
	</form>
</div>
</div>
</div>
</x-ui.card>

<x-ui.card id="mypageCustomize" title="マイページのカスタマイズ" description="マイクーポン関連" class="mb-5">
<div class="op-rows">
<div>
<div class="op-rows__label">クーポンGET時の<br />「あとから使う」ボタン</div>
<div class="op-rows__ctl">
	<form action="" method="post" name="mypage_form1" onsubmit="return confirm('設定してよろしいですか？');">
	<div class="ui-table-wrap w-full">
	<table class="ui-table">
	<tbody>
	@foreach ($atokaraShops as $shop)
	<tr>
		<th scope="row">{{ $shop->kaishamei }}</th>
		<td>
			<div>
			<label><input type="radio" name="atokara_disp_flg[{{ $shop->shop_cd }}]" value=""{!! $chk($shop->text_data != '1') !!} />&nbsp;表示する</label>&nbsp;
			<label><input type="radio" name="atokara_disp_flg[{{ $shop->shop_cd }}]" value="1"{!! $chk($shop->text_data == '1') !!} />&nbsp;表示しない</label>
			</div>
		</td>
	</tr>
	@endforeach
	</tbody>
	</table>
	</div>
	<input type="hidden" name="act_flg" value="atokara_disp_flg" />
	<input type="submit" name="enter" class="btn ui-btn ui-btn--primary" value="変更" />
	</form>
</div>
</div>
</div>
</x-ui.card>

<x-ui.card id="mongonKanri" title="文言管理" class="mb-5">
<p class="mt-0 mb-4 text-sm"><span class="font-bold text-muted">現在の設定</span>&emsp;
{{ $word ?: 'カルテ' }}
<small class="text-muted">※デフォルトは「カルテ」です。</small>
</p>
<div class="op-rows">
@foreach ([1 => ['カルテに設定する', ''], 2 => ['来店情報に設定する', '来店情報']] as $n => [$label, $value])
<div>
<div class="op-rows__label">{{ $label }}</div>
<div class="op-rows__ctl">
	<form action="" method="post" name="mongon_form{{ $n }}" onsubmit="return confirm('設定してよろしいですか？');">
	<input type="hidden" name="naiyou" value="{{ $value }}" />
	<input type="hidden" name="act_flg" value="mongon" />
	<div><input type="submit" class="ui-btn" value="設定する" /></div>
	</form>
</div>
</div>
@endforeach
<div>
<div class="op-rows__label">その他に設定する</div>
<div class="op-rows__ctl">
	<form action="" method="post" name="mongon_form3" onsubmit="return confirm('設定してよろしいですか？');">
	<label><input type="text" name="naiyou" value="" class="ui-input w-48" />&lt;-設定する文言を記入</label>
	<input type="hidden" name="act_flg" value="mongon" />
	<div><input type="submit" class="ui-btn" value="設定する" /></div>
	</form>
</div>
</div>
</div>
</x-ui.card>

@if ($shiireYa)
<form action="" method="post" name="">
<x-ui.card id="shiire_ya_conf" title="仕入やへのボタン制御" class="mb-5">
<div class="op-rows">
	<div>
		<div class="op-rows__label">表示On/Off</div>
		<div class="op-rows__ctl">
			<select name="shiire-ya_btn_hyouji_flg" class="ui-select w-auto">
			<option value=""{!! $sel($shiireYa->hyouji_flg != '1') !!}>表示しない</option>
			<option value="1"{!! $sel($shiireYa->hyouji_flg == '1') !!}>表示する</option>
			</select>
		</div>
	</div>
	<div>
		<div class="op-rows__label">リンクアドレス</div>
		<div class="op-rows__ctl">
			<input type="text" name="shiire-ya_link_address" value="{{ $shiireYa->text_data }}" size="100" class="ui-input" />
			<small class="text-muted">※http:// から入力してください。</small>
		</div>
	</div>
</div>
<x-slot:footer>
	<input type="submit" class="ui-btn ui-btn--primary" value="設定する" />
	<input type="hidden" name="act_flg" value="shiire_ya_conf" />
</x-slot:footer>
</x-ui.card>
</form>
@endif

<form action="" method="post" name="">
<x-ui.card id="pos_koubai_conf" title="顧客追加項目とPOS購買履歴連係の設定" class="mb-5">
<div class="op-rows">
	<div>
		<div class="op-rows__label"><label for="pos_koubai_tb_search_form_cd">購買履歴に連係するフィールド</label></div>
		<div class="op-rows__ctl">
			<select name="pos_koubai_tb_search_form_cd" id="pos_koubai_tb_search_form_cd" class="ui-select w-auto max-w-full">
			<option value="">&nbsp;</option>
			@foreach ($posKoubaiFields as $field)
			<option value="{{ $field->tb_search_form_cd }}"{!! $sel((string) $field->tb_search_form_cd === (string) $a('pos_koubai_tb_search_form_cd')) !!}>【{{ $field->cate_name }}】{{ $field->form_name }}</option>
			@endforeach
			</select>
		</div>
	</div>
</div>
<x-slot:footer>
	<input type="submit" class="ui-btn ui-btn--primary" value="設定する" />
	<input type="hidden" name="act_flg" value="pos_koubai_conf" />
</x-slot:footer>
</x-ui.card>
</form>
@endsection
