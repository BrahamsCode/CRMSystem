{{-- CRM端末管理: system/category0/config/slim_list.php
     UI moderna (x-ui.*, 2026-12-01; S5 en préstamo): 登録 y マッピング en tarjetas, lista en ui-table; mismo popup
     de ac.crm-s.jp (setPopWindow), mismos nombres tb_access_mapping[n][…] y textos. --}}
@extends('layouts.legacy')

@section('title', 'CRM端末管理 - ' . $siteName)

@section('menu', 'base')

@section('css')
<style>
/* 固有スタイル */
#dbMess{
	text-align:right;
}
#closeBtn{
	margin: 5px 7px 0 0;
}
</style>
@endsection

@section('js')
<script type="text/javascript" src="/system/category0/config/js/setPopWindow.js"></script>
<script type="text/javascript">
$(document).ready(function() {
	$(".ac1").accordion('option', 'active', 0);
});

var setPopWindow
//更新ポップアップ (alta y borrado del DNS en el servidor de soporte, que vuelve a slim_href.php / slim_del_href.php)
function openPopWindow(dataCd){
	var marginTop = '80px';
	var width = '650px';
	var height = '250px';
	var url = "http://ac.crm-s.jp/support/system/slim/api_slim_update.php";
	setPopWindow = new SetPopWindow(marginTop,width,height);
	setPopWindow.setIframe(url,dataCd,'');
}

function delOpenPopWindow(dataCd,subdomain){
	var marginTop = '80px';
	var width = '650px';
	var height = '250px';
	var url = "http://ac.crm-s.jp/support/system/slim/api_slim_del.php";
	setPopWindow = new SetPopWindow(marginTop,width,height);
	setPopWindow.setIframe(url,dataCd+'<>'+subdomain,'');
}
</script>
@endsection

@section('content')
<x-ui.page-header title="CRM端末管理" />

<form method="post" name="form1" id="form1" class="form" action="/system/category0/config/slim_list.php">
<x-ui.card title="CRM端末登録" class="mb-5">
<div class="btnBox">
<input type="button" name="enter" id="revise" class="ui-btn ui-btn--primary" onClick="openPopWindow('')" value="CRM端末登録" />
<input type="hidden" name="domin" id="domin" value="{{ request()->getHost() }}" />
<p class="mt-3 mb-0 text-sm text-muted">
<span class="attention">※</span>CRM端末登録処理を実行した段階では、下部リストに端末設定は追加されません。<br />
実際にCRM端末にケータイをかざして、動作確認を行ったタイミングでリストに追加されます
</p>
</div>
</x-ui.card>
</form>

<x-ui.card title="CRM端末の店舗コード転送マッピング" class="mb-5">
<div class="form">
@if ($rows->isNotEmpty())
<form action="" method="post" name="tb_access_mapping_form" onsubmit="return confirm('設定してよろしいですか？');">
<p class="mt-0 mb-3 text-sm text-muted">※一度端末を携帯にかざすことで利用不可の端末を使用可能の状態にすることができます</p>
<div class="ui-table-wrap">
<table class="ui-table">
<thead>
	<tr>
		<th scope="col">端末用シリアル</th>
		<th scope="col">店舗コード</th>
		<th scope="col">On/Off</th>
		<th scope="col">状態</th>
		<th scope="col">削除</th>
	</tr>
</thead>
<tbody>
	@foreach ($rows as $i => $row)
	<tr>
		<td class="font-mono">
		{{ str_replace('.crm-s.net', '', (string) $row->subdomain) }}
		<input type="hidden" name="tb_access_mapping[{{ $i }}][cd]" value="{{ $row->cd }}" />
		</td>
		<td>
		@if ($shops->isNotEmpty())
		<select name="tb_access_mapping[{{ $i }}][tb_shop_cd]" class="ui-select w-auto min-w-40">
			@foreach ($shops as $shop)
		<option value="{{ $shop->cd }}"@if ((string) $row->tb_shop_cd === (string) $shop->cd) selected="selected"@endif>{{ $shop->kaishamei }}</option>
			@endforeach
		<option value="-1"@if ((string) $row->tb_shop_cd === '-1') selected="selected"@endif>ID入力端末</option>
		</select>
		@endif
		</td>
		<td>
			<select name="tb_access_mapping[{{ $i }}][hyouji_flg]" class="ui-select w-auto">
			<option value=""@if ($row->hyouji_flg !== '1') selected="selected"@endif>表示しない</option>
			<option value="1"@if ($row->hyouji_flg === '1') selected="selected"@endif>表示する</option>
			</select>
		</td>
		<td>
			@if ($row->ninshou_flg === '1')<x-ui.badge variant="success">使用可能</x-ui.badge>@else<x-ui.badge variant="danger">使用不可</x-ui.badge>@endif
		</td>
		<td>
		@if (preg_match('/^acs[0-9].*\.crm-s\.net$/', (string) $row->subdomain))
			<input type="button" value="削除" class="ui-btn ui-btn--sm ui-btn--danger" onClick="delOpenPopWindow('{{ $row->cd }}','{{ $row->subdomain }}')">
		@else
			<input type="checkbox" name="tb_access_mapping[{{ $i }}][disp_flg]" value="9" aria-label="削除" />
		@endif
		</td>
	</tr>
	@endforeach
</tbody>
</table>
</div>
<p class="mt-3 mb-0 text-sm text-muted">※削除にチェックボックスが出ているシリアルはチェックを入れて下の「設定する」ボタンをクリックして削除できますが、古いデータですのでDNSの削除処理は行われません。</p>
<div class="mt-4 flex justify-end">
<input type="submit" class="ui-btn ui-btn--primary" value="設定する" />
<input type="hidden" name="act_flg" value="change_tb_access_mapping" />
</div>
</form>

@endif
</div>
</x-ui.card>
@endsection
