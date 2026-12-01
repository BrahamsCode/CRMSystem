{{--
	内容設定 común de los envíos — legacy: system/category3/inc/mail_frm.php
	(envoltorios mail_mag/mail_new.php, decomail/mail_new.php; más adelante follow, auto, reminder, anketo, mycoupon)

	Variables: $mailType, $menu, $toolName, $activeAc, $isMaster, $shops, $staffShopCd, $senderTitle, $routes,
	  $in (campos del formulario), $searchUniqid, $searchDisplay, $carry (ocultos que se arrastran),
	  $tags (MailReplaceTags::forMailForm), $templateCategories, $templateMailType, $couponEnabled, $imageUrl, $nowYear,
	  $registerType ('update' en la edición de un programado), $displayParameters (follow/auto)
	UI moderna (paso 1): x-ui.card/alert/button/radio. El formulario sigue en .tableBox (puente) y se conservan mail_form,
	#naiyou, #title, #photo, #gazou, #pic_name, #FORM_tlen, #mailTemplateCategorySelect, #mailTemplateSelect, #mailTemplateBody,
	#coupon, #dialog, #btn_search, #cd_search, #title_search, #shop_cd, #result, #coupon_detail, #get_coupon_*, #reigai_btn,
	#reigai_kaiin_cds, #reigai_kaiin_disp, #this_search_uniqid, delete_btn y los name de los campos.
--}}
@extends('layouts.legacy')

@section('menu', 'promocion')

@php
	$v = fn (string $k) => $in[$k] ?? '';
	$deco = str_contains($mailType, 'deco');
	$reminder = in_array($mailType, ['yoyaku', 'posyoyaku', 'remdeco', 'posremdeco'], true);
	$recurring = in_array($mailType, ['follow', 'auto', 'followdeco', 'autodeco'], true);
	$plainImage = in_array($mailType, ['mail', 'follow', 'auto'], true);
	$registerType = $registerType ?? null;
	$displayParameters = $displayParameters ?? null;
	$hiddenFields = function (array $fields) {
		$html = '';
		foreach ($fields as $key => $val) {
			if (is_array($val)) {
				foreach ($val as $subKey => $subVal) {
					$html .= '<input type="hidden" name="'.e($key).'['.e($subKey).']" value="'.e(is_scalar($subVal) ? $subVal : '').'">';
				}
			} else {
				$html .= '<input type="hidden" name="'.e($key).'" value="'.e((string) $val).'">';
			}
		}
		return $html;
	};
@endphp

@section('title', $toolName . '内容設定' . ' - ' . $siteName)

@section('css')
<link href="{{ asset('legacy/system/category3/css/colorbox.css') }}" rel="stylesheet" type="text/css" media="all" />
@include('admin.promocion.inc._estilos_envio')
<style>
/* 内容設定 (UI moderna). El formulario sigue en .tableBox (puente): lo leen staff_entry.js y reigai_kaiin*.js por id */
#mail_form .tableBox { width: 100%; table-layout: fixed; }
#mail_form .tableBox .ui-select { max-width: 100%; }
#mail_form .tableBox th { width: 190px; }
.mf-editor { display: grid; grid-template-columns: minmax(0, 1fr); gap: 12px; align-items: start; }
@media (min-width: 1100px) { .mf-editor { grid-template-columns: minmax(0, 1fr) auto 240px; } .mf-editor__insert { align-self: center; } }
.mf-editor #naiyou { width: 100%; min-height: 360px; }
.mf-editor__tpl { padding: 12px; border: 1px solid var(--crm-line); border-radius: var(--crm-radius-ctl); background: var(--crm-surface-2); }
.mf-editor__tpl-title { margin: 0 0 8px; color: var(--crm-muted); font-size: 12.5px; font-weight: 700; text-align: center; }
#mailTemplateBody { height: 300px; margin-top: 10px; padding: 8px; overflow-y: auto; border: 1px solid var(--crm-line); border-radius: var(--crm-radius-ctl); background: var(--crm-surface); font-size: 13px; }
#mailTemplateBody p { margin: 0; line-height: 1.2em; }
.mf-notes { display: grid; gap: 2px; margin-top: 12px; color: var(--crm-muted); font-size: 13px; }
.mf-notes strong { color: var(--crm-ink); }
.mf-when { display: flex; flex-wrap: wrap; align-items: center; gap: 8px 10px; }
.mf-when .ui-select { width: auto; }
.mf-unlink, #gazou a { margin-left: 5px; color: var(--crm-danger) !important; text-decoration: underline; cursor: pointer; }
#gazou img { max-width: 100%; border-radius: var(--crm-radius-ctl); }
.mf-dialog { padding: 6px 4px; }
</style>
@endsection

@section('js')
<script type="text/javascript">
var search_uniqid = '{{ $searchUniqid }}';
</script>
<script type="text/javascript" src="{{ asset('legacy/system/category3/js/jquery.colorbox.js') }}?v={{ filemtime(public_path('legacy/system/category3/js/jquery.colorbox.js')) }}"></script>
@if (! $reminder)
	@if (! $recurring)
<script type="text/javascript" src="{{ asset('legacy/system/category3/js/reigai_kaiin.js') }}"></script>
	@else
<script type="text/javascript" src="{{ asset('legacy/system/category3/js/reigai_kaiin2.js') }}"></script>
	@endif
@endif
@if (! $v('coupon_cd') && in_array($mailType, ['mail', 'follow', 'auto'], true))
<script type="text/javascript" src="{{ asset('legacy/system/js/ajaxupload-3.5.js') }}"></script>
<script type="text/javascript" src="{{ asset('legacy/system/category3/js/staff_entry.js') }}"></script>
@elseif (in_array($mailType, ['deco', 'followdeco', 'autodeco', 'remdeco', 'posremdeco'], true))
<!-- TinyMCE -->
<script type="text/javascript" src="{{ asset('legacy/system/category3/decomail/js/tiny_mce/tiny_mce.js') }}"></script>
<script type="text/javascript">
	tinyMCE.init({
		mode : "textareas",
		theme : "advanced",
		editor_deselector : "mceNoEditor",
		plugins : "inlinepopups,paste,emojidocomo,emojiau,emojisoftbank",
		theme_advanced_buttons1 : "forecolor,separator,justifyleft,justifycenter,justifyright,separator,link,unlink",
		theme_advanced_buttons2 : "emojidocomo,emojiau,emojisoftbank",
		theme_advanced_buttons3 : "",
		theme_advanced_toolbar_location : "top",
		theme_advanced_toolbar_align : "left",
		convert_urls: false,
		convert_fonts_to_spans : false,
		formats : {
			forecolor : {inline : 'font',attributes : {color : '%value'}},
			fontsize : {inline : 'font',attributes : {size : '%value'}}
		},
		external_image_list_url : "js/image_list.js",
		extended_valid_elements : "td[*],div[*]",
		language:"ja",
		height : '400px'
	});
</script>
<!-- /TinyMCE -->
@endif

<script type="text/javascript">
@if ($v('pic_name') !== '' && $v('mailmagcd') === '')
var myTime = {{ (int) $v('pic_name') }};
@endif

var kaiin_max = parseInt('999');

$(document).ready(function() {
	textlength();

	//$active_ac: mailmag=1, anketo=8, mycoupon=7 ,follow=10, auto=11
	$("{{ $activeAc }}").accordion('option', 'active', 0);
	window.scroll(0,0);

@if ($couponEnabled)
	$("#coupon").colorbox({opacity:0, width:500, height:500, transition:"none", inline:true, overlayClose:false, scrollbars:false, href:"#dialog"});

	$("#btn_search").click(function(){
		send_cd = $("#cd_search").val();
		send_shop_cd = $("#shop_cd").val();
		send_title = $("#title_search").val();
		mail_type = '{{ $mailType }}';
		$("#result").load("{{ route('legacy.promocion.inc.ajax_search_coupon') }}",{
			cd:send_cd,
			shop_cd:send_shop_cd,
			title:send_title,
			mail_type:mail_type
		});
	});
@endif
});

function Check_form() {
@if (! $deco)
	if (document.mail_form.naiyou.value == "") {
		alert('{{ $toolName }}内容を入力して下さい。');
		return false;
	}
@endif
	return true;
}

function textlength() {
	var count = 0;
	text = escape( document.mail_form.naiyou.value );
	while (text) {
		if (text.charAt(0) == '%') {
			if (text.charAt(1).toLowerCase() == 'u') {
				count += 2;
				text = text.substring(6);
			} else {
				count += 1;
				text = text.substring(3);
			}
		} else {
			count += 1;
			text = text.substring(1);
		}
	}

	if ($('#FORM_tlen').length > 0) $('#FORM_tlen').val(count);
}

// -------------------- クーポン情報を追加 --------------------
function setCoupon(cd, title) {
	if (typeof(cd) == "undefined") cd = "";
	if (typeof(title) == "undefined") title = "";

	var kaijo = '';
	if (title != "") kaijo = '&emsp;<a onclick="setCoupon();" style="margin-left: 5px; color: #EE0000; text-decoration: underline;">解除</a><br/>';

	$("#coupon_detail").html(title+kaijo);
	$("#get_coupon_cd").attr('value',cd);
	$("#get_coupon_text").attr('value',title);
	$('#coupon').colorbox.close();
}

var lastBody = "";
function getTemplateTitleData(valor, mailtype) {
	$("#mailTemplateBody").html('');
	if (valor=="") {
		$("#mailTemplateSelect").html('').hide();
	} else {
		$("#mailTemplateSelect").load("{{ route('legacy.promocion.inc.ajax_get_template_titles') }}?cd="+valor+"&mail_type="+mailtype).show();
	}
}

function getTemplateBodyData(valor) {
	if (valor=="") {
		$("#mailTemplateBody").html('');
		lastBody = "";
	} else {
		$.get("{{ route('legacy.promocion.inc.ajax_get_template_body') }}?cd="+valor, function(resp){
			lastBody = resp;
			if (typeof(tinyMCE) == 'undefined') {
				$("#mailTemplateBody").html(resp.replace(/\n/g,'<br />'));
			} else {
				$("#mailTemplateBody").html(resp);
			}
		});
	}
}

function insertMailBody() {
	if (lastBody == "") return;

	if (confirm ("内容を置き換えてもよろしいですか？")) {
		if (typeof(tinyMCE) == 'undefined') {
			$("#naiyou").val(lastBody);
		} else {
			var ed = tinyMCE.get("naiyou");
			ed.setContent(lastBody);
		}
	} else {
		return false;
	}
}

function deletePic() {
	var conf = confirm("削除してもよろしいですか？\n\r※【メール配信確認】ボタンをクリックしてから反映されます。");
	if (conf) {
		$("#pic_name").remove();
		$("#gazou").html('');
		$("#mail_form").append('<input type="hidden" name="pic_name" id="pic_name" value="delete" />');
	}
}
</script>
@endsection

@section('content')
<input type="hidden" id="this_search_uniqid" value="{{ $searchUniqid }}" />

@if ($couponEnabled)
<div style="display:none;">
	<div id="dialog" class="mf-dialog">
		<div class="grid gap-3 sm:grid-cols-2">
			<x-ui.field label="店舗" for="shop_cd" class="mb-0 sm:col-span-2">
@if ($isMaster && $shops->count() > 1)
			<select name="shop_cd" id="shop_cd" class="ui-select">
			<option value="">&nbsp;</option>
			@foreach ($shops as $shop)
			<option value="{{ $shop->cd }}" @selected($v('shop_cd') == $shop->cd)>{{ $shop->kaishamei }}</option>
			@endforeach
			</select>
@else
			<p class="py-2 font-semibold">{{ $shops->firstWhere('cd', $staffShopCd)?->kaishamei }}</p>
			<input type="hidden" name="shop_cd" id="shop_cd" value="{{ $staffShopCd }}">
@endif
			</x-ui.field>
			<x-ui.input name="title_search" id="title_search" label="タイトル" class="mb-0" />
			<x-ui.input name="cd_search" id="cd_search" label="コード" class="mb-0" />
		</div>
		<div class="my-3 flex justify-end"><x-ui.button variant="primary" size="sm" name="btn_search" id="btn_search" value="検索" icon="search">検索</x-ui.button></div>
		<div id="result" style="width:100%;height:300px;overflow:auto;"></div>
	</div>
</div>
@endif

<x-ui.card :title="$toolName . '内容設定'">
<p class="mb-4 text-[13.5px] text-muted"><span class="attention">※</span>マークがある項目は、必須項目です。（空白にはしないで下さい）</p>

	  <form action="{{ $registerType === 'update' ? $routes['editConfirm'] : $routes['confirm'] }}" method="post" enctype="multipart/form-data" name="mail_form" id="mail_form" class="form" onsubmit="return Check_form()">
	  @csrf

<table class="tableBox">
  <tr>
    <th><label for="title">{{ $toolName }}タイトル</label></th>
    <td><input type="text" name="title" id="title" class="ui-input" maxlength="100" value="{{ $v('title') }}" /></td>
  </tr>

  <tr>
    <th><label for="naiyou">{{ $toolName }}内容<em>※</em></label></th>
    <td>
	<x-ui.alert variant="info" class="mb-4">
	<ul class="env-tags">
	@foreach ($tags['tags'] as $tag)
		<li><input value="{{ '{' . $tag['word'] . '}' }}" type="text" readonly="readonly" class="env-tag" onclick="this.select(0,this.value.length)" aria-label="置換タグ {{ $tag['label'] }}" /> と入力された箇所には顧客の<strong class="text-danger">{{ $tag['label'] }}</strong>が挿入されます。@if (! empty($tag['note']))<br /><span class="text-muted">{{ $tag['note'] }}</span>@endif</li>
	@endforeach
		<li><input value="{日後:●●}" type="text" readonly="readonly" class="env-tag" onclick="this.select(0,this.value.length)" aria-label="置換タグ 日後" /> と入力された箇所には<strong class="text-danger">配信日からの●●日後の日付</strong>が挿入されます。『●●』には半角数字をご入力ください。</li>
	@foreach ($tags['notes'] as $note)
		<li class="text-muted">{{ $note }}</li>
	@endforeach
	@foreach ($tags['extra'] as $tag)
		<li><input value="{{ '{' . $tag['word'] . '}' }}" type="text" readonly="readonly" class="env-tag" onclick="this.select(0,this.value.length)" aria-label="置換タグ {{ $tag['label'] }}" /> と入力された箇所には顧客の<strong class="text-danger">{{ $tag['label'] }}</strong>が挿入されます。</li>
	@endforeach
	@if ($tags['survey'] !== null)
		<li><input value="{{ '{アンケートURL[' . $tags['survey'] . ']}' }}" type="text" readonly="readonly" class="env-tag" onclick="this.select(0,this.value.length)" aria-label="置換タグ アンケートURL" /> と入力された箇所には<strong class="text-danger">お客様アンケートのURL</strong>が挿入されます。</li>
	@endif
	@foreach ($tags['reservation'] as $tag)
		<li><input value="{{ '{' . $tag['word'] . '}' }}" type="text" readonly="readonly" class="env-tag" onclick="this.select(0,this.value.length)" aria-label="置換タグ {{ $tag['label'] }}" /> と入力された箇所には<strong class="text-danger">{{ $tag['label'] }}</strong>が挿入されます。</li>
	@endforeach
	</ul>
	</x-ui.alert>

	<div class="mf-editor">
		<div class="mf-editor__main">
			<textarea name="naiyou" rows="20" id="naiyou" class="ui-textarea" wrap="soft" onKeyup="textlength()">{{ $v('naiyou') }}</textarea>
		</div>
@if ($templateCategories->isNotEmpty())
		<div class="mf-editor__insert"><x-ui.button size="sm" onclick="insertMailBody();" value="←挿入" icon="chevron-left">挿入</x-ui.button></div>
		<div class="mf-editor__tpl">
			<p class="mf-editor__tpl-title">{{ $toolName }}テンプレート</p>
			<select id="mailTemplateCategorySelect" class="ui-select" onchange="getTemplateTitleData(this.value, '{{ $templateMailType }}');" aria-label="{{ $toolName }}テンプレート カテゴリー">
				<option value="">▼カテゴリーを選択</option>
@foreach ($templateCategories as $category)
				<option value="{{ $category->cd }}">{{ $category->name }}</option>
@endforeach
			</select>
			<select id="mailTemplateSelect" class="ui-select mt-2" onchange="getTemplateBodyData(this.value);" style="display:none;" aria-label="{{ $toolName }}テンプレート">
			</select>
			<div id="mailTemplateBody"></div>
		</div>
@endif
	</div>

@if (! $deco)
	<p class="mt-3 flex items-center gap-2 text-[13.5px]"><label for="FORM_tlen">現在の文字数</label><input type="text" id="FORM_tlen" name="FORM_tlen" size="5" class="ui-input w-[90px] text-right" readonly="readonly" /></p>
	<div class="mf-notes">
	<p class="font-bold">[ 注意事項 ]</p>
	<p>※古い機種では半角で500文字を越えると表示できない場合があります。</p>
	<p>※受信される機種の画面幅は多種多様ですので、<strong>横幅に依存した文章にはご注意ください</strong>。</p>
	<p>※半角カタカナや機種依存文字などを使用すると、端末によっては文字化けを起こす事があります。</p>
	</div>
@else
	<div class="mf-notes">
	<p class="font-bold">[ 注意事項 ]</p>
	<p>※<strong class="text-danger">外部のサイトから画像を読み込むとメルマガが飛ばない可能性</strong>があります。</p>
	<p>※受信される機種の画面幅は多種多様ですので、<strong>横幅に依存した文章にはご注意ください</strong>。</p>
	<p>※一部スマートフォンなどでは、画像が表示されない事があります。</p>
	<p>※一部の機種では、使用した画像などが全て表示されない場合があります。</p>
	<p>※デコメール、HTMLメール機能を備えていない端末では正しく表示されない場合があります。</p>
	<p>※<strong>過去配信メールから、テキストコピーで文章を張り付けると本文改行されない</strong>事がありますので、ご注意ください。</p>
	<p>※ブログなどの文章をコピーして貼り付けると、メール配信時に文章が正しく表示されない事があります。<br />&emsp;そのため<strong>入力は手入力で行うことを推奨</strong>しています。</p>
	</div>
@endif
    </td>
  </tr>

@if ($plainImage)
  <tr>
    <th>画像</th>
    <td>
<div id="gazou">
@if ($v('pic_name') !== '' && $v('pic_name') !== 'delete' && $imageUrl)
<img src="{{ $imageUrl }}" alt="メルマガ写真" />
<input type="hidden" name="pic_name" id="pic_name" value="{{ $v('pic_name') }}" />
<br/>
<a class="mf-unlink" onclick="deletePic();">画像添付解除</a>
@elseif ($v('coupon_cd') !== '')
<img src="{{ asset('storage/system/category3/coupon/uploads/coupon/' . (int) $v('coupon_cd') . '.jpg') }}" alt="メルマガ写真" class="mB10" /><input type="hidden" name="coupon_cd" id="coupon_cd" value="{{ $v('coupon_cd') }}" />
@elseif ($v('p_s_path') !== '')
<img alt="メルマガ写真" src="{{ $v('p_s_path') }}" />
<input type="hidden" name="p_s_path" id="p_s_path" value="{{ $v('p_s_path') }}" />
<br/>
<a class="mf-unlink" onclick="deletePic();">画像添付解除</a>
@endif
</div>

@if ($v('coupon_cd') === '')
		<p id="photo">&nbsp;</p>
@endif
    </td>
  </tr>

  <tr style="display:none">
    <th><label for="pic_link">画像用<br>リンク</label></th>
    <td>
        <input type="text" name="pic_link" id="pic_link" value="{{ $v('pic_link') }}" class="ui-input">
        <p class="mt-1 text-[13px] text-muted">[ 注意事項 ]<br>※画像が設定されている場合のみ、入力された値が利用されます。</p>
    </td>
  </tr>
@endif

  <tr>
    <th>振分条件</th>
    <td>
		{{ $searchDisplay }}
   </td>
  </tr>

@if ($couponEnabled)
  <tr>
    <th><label for="coupon">添付クーポン</label></th>
	<td><span id="coupon_detail">{{ $v('get_coupon_text') }}@if ($v('get_coupon_cd') !== '')&emsp;<a onclick="setCoupon();" style="margin-left: 5px; color: #EE0000; text-decoration: underline;">解除</a><br/>@endif</span>
	<x-ui.button name="coupon" id="coupon" value="クーポン選択" icon="receipt">クーポン選択</x-ui.button>
	<input type="hidden" id="get_coupon_cd" name="get_coupon_cd" value="{{ $v('get_coupon_cd') }}" />
	<input type="hidden" id="get_coupon_text" name="get_coupon_text" value="{{ $v('get_coupon_text') }}" /></td>
  </tr>
@elseif ($mailType === 'mycoupon' && ($coupon ?? null))
  <tr>
    <th>添付クーポン</th>
	<td><span class="font-bold">{{ $coupon->title }}</span><br/>{!! nl2br(e(mb_strimwidth((string) $coupon->comment, 0, 100, '...'))) !!}</td>
  </tr>
@endif

@if (! $reminder)
  <tr>
   <th><label for="reigai_btn">例外顧客</label></th>
   <td>
	<x-ui.button name="reigai_btn" id="reigai_btn" value="顧客選択" icon="user-x">顧客選択</x-ui.button>
	<input type="hidden" id="reigai_kaiin_cds" name="reigai_kaiin_cds" value="{{ $v('reigai_kaiin_cds') }}" />
	<div id="reigai_kaiin_disp">
	</div>
   </td>
  </tr>
@endif

  <tr>
    <th><label for="tourokusya">フッター表記店舗</label></th>
    <td>
@if ($isMaster)
		<select name="tourokusya" id="tourokusya" class="ui-select w-auto max-w-full">
		<option value="">▼店舗選択</option>
		@foreach ($shops as $shop)
		<option value="{{ $shop->cd }}" @selected((string) $v('tourokusya') === (string) $shop->cd)>{{ $shop->kaishamei }}</option>
		@endforeach
		</select>
@else
		{{ $shops->firstWhere('cd', $staffShopCd)?->kaishamei }}
		<input type="hidden" name="tourokusya" id="tourokusya" value="{{ $staffShopCd }}" />
@endif
</td>
  </tr>
  <tr>
    <th><label for="bikou">備考</label></th>
    <td><textarea name="bikou" id="bikou" class="ui-textarea mceNoEditor" rows="3" onkeyup="resize_textarea(event)">{{ $v('bikou') }}</textarea></td>
  </tr>

@if (! array_key_exists('step2_jikan', $in))
  <tr>
    <th>配信時間</th>
    <td>
	<div class="mf-when">
	@if (! $recurring)
		@if ($registerType !== 'update')
			<x-ui.radio name="send_flg" id="send_flg1" value="1" :checked="$v('send_flg') !== '0'">即時配信する</x-ui.radio>
			<x-ui.radio name="send_flg" id="send_flg2" value="0" :checked="$v('send_flg') === '0'">時間指定する</x-ui.radio>
		@endif

		<select name="nen" id="nen" class="selectBox ui-select" aria-label="年">
			@for ($i = $nowYear; $i < $nowYear + 5; $i++)
				<option value="{{ $i }}" @selected((string) $v('nen') === (string) $i)>{{ $i }}年</option>
			@endfor
		</select>

		<select name="tuki" id="tuki" class="selectBox ui-select" aria-label="月">
			@for ($i = 1; $i <= 12; $i++)
				@php $d = sprintf('%02d', $i); @endphp
				<option value="{{ $d }}" @selected($v('tuki') === $d)>{{ $d }}月</option>
			@endfor
		</select>

		<select name="hi" id="hi" class="selectBox ui-select" aria-label="日">
			@for ($i = 1; $i <= 31; $i++)
				@php $d = sprintf('%02d', $i); @endphp
				<option value="{{ $d }}" @selected($v('hi') === $d)>{{ $d }}日</option>
			@endfor
		</select>
	@endif

	<select name="jikan" id="jikan" class="selectBox ui-select" aria-label="時">
		@for ($i = 0; $i <= 23; $i++)
			@php $d = sprintf('%02d', $i); @endphp
			<option value="{{ $d }}" @selected($v('jikan') === $d)>{{ $d }}時</option>
		@endfor
	</select>

	<select name="fun" id="fun" class="selectBox ui-select" aria-label="分">
		@for ($i = 0; $i <= 55; $i += 5)
			@php $d = sprintf('%02d', $i); @endphp
			<option value="{{ $d }}" @selected($v('fun') === $d)>{{ $d }}分</option>
		@endfor
	</select>@if ($displayParameters)<span class="text-muted">{!! $displayParameters !!}</span>@endif
	</div>
    </td>
  </tr>
@else
  <tr>
    <th>配信時間</th>
    <td>{!! $displayParameters !!}
    </td>
  </tr>
@endif

</table>

<div class="mf-notes mt-4">
<p>※{{ $toolName }}タイトルを空白にした場合は<strong>「{{ $senderTitle }}からのお知らせ！」</strong>が入ります。</p>
@if (! $recurring)<p>※時間指定に過去を設定することはできません。</p>@endif
<p>※「登録者」及び「備考」は任意の項目です。その情報はユーザーには送信されません。</p>
@if ($registerType !== 'update')<p>※<strong>抽出条件の設定し直しを行う場合</strong>は、次の「{{ $toolName }}配信確認画面」から「抽出し直す」を選択してください。</p>@endif
</div>

<div class="mt-6 flex flex-wrap justify-end gap-2 border-t border-line pt-5">
<input type="hidden" name="search_display" value="{{ $searchDisplay }}" />
<input type="hidden" name="search_uniqid" value="{{ $searchUniqid }}" />
<input type="hidden" name="mail_type" value="{{ $mailType }}" />
@if ($v('mailmagcd') !== '')
<input type="hidden" name="mailmagcd" id="mailmagcd" value="{{ $v('mailmagcd') }}" />
@endif
{!! $hiddenFields($carry) !!}
@if ($registerType === 'update' && ($canCancel ?? false))
<x-ui.button variant="danger" name="dummy_btn" id="dummy_btn" value="予定解除する" onClick="document.delete_btn.submit()">予定解除する</x-ui.button>
@endif
@if ($displayParameters)
<input type="hidden" name="display_parameters" value="{{ $displayParameters }}" />
@endif
<x-ui.button variant="primary" type="submit" name="enter" id="enter" :value="$toolName . '配信確認へ'" iconRight="arrow-right">{{ $toolName }}配信確認へ</x-ui.button>
</div>
</form>

@if ($registerType === 'update')
<form name="delete_btn" action="{{ $routes['cancel'] }}" method="post">
@csrf
<input type="hidden" name="mailmagcd" value="{{ $v('mailmagcd') }}">
</form>
@endif

</x-ui.card>
@endsection
