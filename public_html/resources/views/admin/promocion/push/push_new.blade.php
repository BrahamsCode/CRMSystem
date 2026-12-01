{{--
	プッシュ通知新規作成 / 修正 — legacy: system/category3/push/push_new.php + push_new.js
	Variables: $formValues, $blocks ([['img', nombre, '1'|''], ['text', texto]]), $typeFlg, $cd, $searchUniqid,
	  $recurring (auto|follow), $autoDescription, $tags, $survey, $toolName, $canCancel, $activeAc
	UI moderna (paso 1): x-ui.card/alert/radio/button; CSS y JS por asset('legacy/…') (antes /system/… literal; sin popupwindow.css).
	push_new.js sigue añadiendo filas a #sendForm .tableBox (estilo del puente). Se conservan #sendForm, #cd, #type_flg,
	#textAddButton, #imgAddButton, #previewBtn, #testSendBtn, #sendBtn, #searchMemberWrapper, #easySearchWord, #result,
	#preview_dialog, #show_dialog, .post_type, .point_toggle_target y los name del formulario.
--}}
@extends('layouts.legacy')

@section('menu', 'promocion')

@section('title', 'プッシュ通知 - ' . $siteName)

@section('css')
<link href="{{ asset('legacy/system/category3/css/colorbox.css') }}" rel="stylesheet" type="text/css" media="all" />
<link rel="stylesheet" type="text/css" href="{{ asset('legacy/system/plugin/ui-datepicker/ui.datepicker.css') }}" />
<link rel="stylesheet" type="text/css" href="{{ asset('legacy/system/plugin/myflexselect/myFlexSelect.css') }}" />
@include('admin.promocion.inc._estilos_envio')
<style>
/* プッシュ通知 (UI moderna). Las filas de contenido las añade push_new.js a #sendForm .tableBox (estilo del puente) */
#sendForm .tableBox { width: 100%; table-layout: fixed; }
#sendForm .tableBox th { width: 190px; }
#sendForm .tableBox textarea { width: 100% !important; max-width: 560px; height: 110px !important; }
#sendForm .tableBox input[name^="pic_link"] { width: 100% !important; max-width: 480px; }
#sendForm .tableBox td > input[type=button][value="削除"] { margin-top: 8px; }
.push-radios { display: flex; flex-wrap: wrap; gap: 8px 20px; align-items: center; }
.push-when { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; }
.push-when .ui-select, .push-when .ui-input { width: auto; }
.well_over { overflow: auto; height: 393px; }
.well { padding: 19px; border: 1px solid var(--crm-line); border-radius: var(--crm-radius-ctl); background: var(--crm-surface-2); }
.preview_title { margin: 0 0 10px; padding-bottom: 10px; border-bottom: 1px solid var(--crm-line); font-size: 22px; font-weight: 700; }
.well img { width: 100%; }
#searchMemberDialog { padding: 4px; }
#searchMemberDialog small { color: var(--crm-muted); }
</style>
@endsection

@section('js')
<script type="text/javascript" src="{{ asset('legacy/system/category3/js/jquery.colorbox.js') }}?v={{ filemtime(public_path('legacy/system/category3/js/jquery.colorbox.js')) }}"></script>
<script type="text/javascript" src="{{ asset('legacy/system/plugin/ui-datepicker/ui.datepicker-ja.js') }}"></script>
<script type="text/javascript" src="{{ asset('legacy/system/plugin/ui-datepicker/gcalendar-holidays.js') }}"></script>
<script type="text/javascript" src="{{ asset('legacy/system/plugin/myflexselect/myFlexSelect.js') }}"></script>
<script type="text/javascript" src="{{ asset('legacy/system/js/popupwindow-1.8.js') }}"></script>
<script type="text/javascript" src="{{ asset('legacy/system/js/ajaxupload-3.5.js') }}"></script>
<script type="text/javascript" src="{{ asset('legacy/system/category3/push/push_new.js') }}"></script>
<script type="text/javascript">
var max_pics = 1;
var keep_pics_extension = 1; // 2015.11.24 マルティン 画像の拡張子を変換しない

//処理開始時の定義関数済み関数の呼び出し  2016.02.09 イケダ
var ajaxUploadWillStartLoad = function(){
	$("#sendBtn").attr("disabled", "disabled");
};
//処理終了時の定義関数済み関数の呼び出し 2016.02.09 イケダ
var ajaxUploadDidEndLoad = function(){
	$("#sendBtn").removeAttr("disabled");
};

var pushUrls = {
	save: "{{ route('legacy.promocion.push.ajax-save') }}",
	member: "{{ route('legacy.promocion.push.ajax-member') }}",
	status: "{{ route('legacy.promocion.push.ajax-status') }}",
	followList: "{{ route('admin.promocion.push.follow-list') }}",
	index: "/system/category3/index.php"
};

$(document).ready(function() {

	$.alerts.overlayOpacity = 0.5;

	togglePointTr();

	function togglePointTr() {
		if ( $(".post_type:checked").val() == 1 ) {
			$(".point_toggle_target").hide();
		} else {
			$(".point_toggle_target").show();
		}
	}

	$(".post_type").click(function(){
		togglePointTr();
	});

	$( "#datepicker, #sendDate" ).datepicker({
		minDate: '0day'
	});

	$("{{ $activeAc }}").accordion('option', 'active', 0);
	window.scroll(0,0);

	function checkForm() {
		var error = '';

		if ( $(".post_type:checked").val() == 2 ) {

			if ( $.trim($("input[name=post_point]").val()) == '' || !$.trim($("input[name=post_point]").val()).match(/^[0-9]{0,6}$/) ) {
				error += 'ポイント数は半角数字、0～999999で入力してください。\n';
			}

			var pointExpDate = ($('#point_expiration_days').length > 0) ? $.trim($('#point_expiration_days').val()) : $.trim($("input[name=point_expiration_date]").val());
			if ( pointExpDate == '' ||
				( $('#point_expiration_days').length > 0 && !pointExpDate.match(/^[0-9]{0,3}$/) ) ||
				( $('#point_expiration_days').length == 0 && !pointExpDate.match(/^\d{4}\/\d{2}\/\d{2}$/) )
			) {
				error += '正しいポイント獲得の有効期限を入力してください。\n';
			}

		}

		if ( $.trim($('#title').val()) == '' ) error += '通知タイトルを入力してください。\n';

		return error;
	}

	$('#sendBtn').click(function(e){
		var error = checkForm();
		if ( error ) {
			jAlert(error, "警告");
			return false;
		} else {
			$( "#show_dialog" ).dialog( "open" );
		}
	});

	ShowJQueryConfirmDialog();

	// 確認ダイアログの表示(JQuery)
	function ShowJQueryConfirmDialog() {
		$( "#show_dialog" ).html( "本当に送信されますか？" );
		$( "#show_dialog" ).dialog({
			modal: true,
			title: "確認ダイアログ",
			autoOpen:false,
			buttons: {
				"OK": function() {
					$( this ).dialog( "close" );
					sendData();
				},
				"キャンセル": function() {
					$( this ).dialog( "close" );
				}
			}
		});
	}

@if ($blocks !== [])
@foreach ($blocks as $block)
@if ($block[0] === 'img')
	setImgTag({!! json_encode($block[1], JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}, {!! json_encode($block[2]) !!});
@else
	setTextTag({!! json_encode(e($block[1]), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!});
@endif
@endforeach
@else
	setTextTag();
	setImgTag();
@endif

	var nl2br = function (str) {
		str = str.replace(/\r\n/g, "<br />");
		str = str.replace(/(\n|\r)/g, "<br />");
		return str;
	};

	var escapeHtml = function (str) {
		return $('<div/>').text(str).html();
	};

	var previewDialog = function() {

		var preview_title = escapeHtml($("#title").val());
		var preview_body = "<br>";

		$("*[name^=contents\\[]").each(function(){

			if ( $(this).attr("id").indexOf("text") != -1 ) {
				preview_body += nl2br( escapeHtml($(this).val()) )  + "<br><br>";
			} else if ( $(this).val() != "" ) {
				if ( $(this).siblings('.registeredFlg').val() == "1" ) {
					var folder = $('#type_flg').val() != '' ? 'push_follow' : 'push';
					folder += '/' + $('#cd').val();
					preview_body += '<img src="/hp/uploads/c3/' + folder + '/' + $(this).val() + '"><br><br>';
				} else {
					preview_body += '<img src="/system/uploads/' + $(this).val() + '"><br><br>';
				}
			}

		});

		$("#preview_dialog .preview_title").html( preview_title );
		$("#preview_dialog .preview_body").html( preview_body );

		$( "#preview_dialog" ).dialog({
			modal: true,
			title: "プレビュー",
			autoOpen:true,
			height: 500,
			buttons: {
				"閉じる": function() {
					$( this ).dialog( "close" );
				}
			}
		});

		$( "#preview_dialog" ).dialog( "open" );

	};

	$("#previewBtn").click(function(){
		previewDialog();
	});

	$("#testSendBtn").click(function(){
		var error = checkForm();
		if ( error ) {
			jAlert(error, "警告");
			return false;
		} else {
			$('#searchMemberWrapper').click();
			$("#easySearchWord").focus();
		}
	});

	// =============================================================
	// 会員検索ダイアログ
	var timeoutHandler = null;
	var preSearchWord = null;
	var lastSearchedData = null;
	$('#searchMemberWrapper').colorbox({opacity:0.5, width:400, height:420, transition:"none", inline:true, overlayClose:false, scrollbars:false, href:"#searchMemberDialog"});

	$('#easySearchWord').keyup(function(e){
		if (timeoutHandler != null) clearTimeout(timeoutHandler);
		timeoutHandler = setTimeout(function() {
			if($("#easySearchWord").val() == preSearchWord) return false;
			preSearchWord = $("#easySearchWord").val();
			$("#result").html('<p class="py-4 text-center text-info">検索中</p>');
			searchMember(preSearchWord);
			timeoutHandler = null;
		}, 500);
	});

	function searchMember(searchWord) {
		if ( typeof(searchWord) == 'undefined' ) searchWord = '';

		lastSearchedData = null;

		$.ajax({
			type: "POST",
			url: pushUrls.member,
			data: 'w=' + encodeURIComponent($('#easySearchWord').val()),
			dataType: "json",
			timeout: 15000, // タイムアウト15秒に設定
			success: function(resp) {
				if (resp.status == "ok") {
					lastSearchedData = resp.data;
					var html = '';
					html += '<table class="ui-table">';
					html += '<thead><tr>';
					html += '<th scope="col">ID</th>';
					html += '<th scope="col">名前</th>';
					html += '<th scope="col"><span class="sr-only">確定</span></th>';
					html += '</tr></thead><tbody>';

					for ( i = 0; i < resp.data.length; i++ ) {
						var rowData = resp.data[i];
						html += '<tr>';
						html += '<td>' + escapeHtml(rowData.id || '') + '</td>';
						html += '<td>';
						if (rowData.name_kana && rowData.name_kana != '') html += '<small class="text-muted">' + escapeHtml(rowData.name_kana) + '</small><br />';
						html += escapeHtml(rowData.name || '');
						html += '</td>';
						html += '<td>';
						html += '<input type="button" class="testMemberBtn ui-btn ui-btn--primary ui-btn--sm" value="確定" idx="' + i + '" />';
						html += '</td></tr>';
					}
					html += '</tbody></table>';

					$("#result").html(html);
				} else {
					var error = resp.errorMsg || 'データがありません。';
					$("#result").html('<p class="py-4 text-center text-danger">' + error + '</p>');
				}
			},
			error: function() {
				$("#result").html('<p class="py-4 text-center text-danger">データがありません。</p>');
			}
		});
	}

	$('#result .testMemberBtn').live('click', function(){
		var idx = $(this).attr('idx');
		sendTestTo(idx);
	});

	function sendTestTo(index) {
		var testMember = lastSearchedData[index] || false;
		if ( !testMember ) return false;
		jConfirm(testMember.name + "宛てにテスト配信します。\nよろしいですか？", "テスト配信確認",
			function(ret){
				if (ret) {
					$('#searchMemberWrapper').colorbox.close();
					sendData(testMember);
				} else {
					return false;
				}
			}
		);
	}
	// =============================================================

	function nextPage() {
		var typeFlg = $('#type_flg').val();
		return typeFlg != '' ? pushUrls.followList + '?type_flg=' + typeFlg : pushUrls.index;
	}

	function sendData(testMember) {
		if ( typeof(testMember) != 'object' ) testMember = false;

		var formData = $('#sendForm').serialize();
		if (testMember) {
			formData += '&testMemberCd=' + testMember.cd;
		}

		$.alerts.dialogClass = "style"; // jAlertスタイルを変更する main.cssで定義。
		jAlert("処理中", "");

		$.ajax({
			type: "POST",
			url: pushUrls.save,
			data: formData,
			dataType: "json",
			timeout: 15000, // タイムアウト15秒に設定
			success: function(data) {
				$.alerts._hide();
				if (data.status == "ok") {
					jAlert("配信完了しました。","プッシュ通知");
					if (testMember) {
						setTimeout(function() {
							$.alerts._hide();
						}, 1000);
					} else {
						location.href = nextPage();
					}
				} else {
					$.alerts.dialogClass = null; // jAlertスタイルを解除する。
					var error = data.errorMsg || '予期しないエラー発生しました。\\nもう一度やり直してください。';
					jAlert(error,"警告", function() {
						if (data.isFatal) {
							location.href = nextPage();
						}
					});
				}
			},
			error: function() {
				$.alerts._hide();
				$.alerts.dialogClass = null; // jAlertスタイルを解除する。
				jAlert("予期しないエラー発生しました。","警告");
			}
		});

	}
});

function setMailStatus(cd, st) {
	$('<div id="confirmChange" class="p-2">' + st + 'してもよろしいですか？</div>').dialog({
		modal: true,
		title: '確認',
		buttons: {
			"OK": function() {
				$(this).dialog( "close" ).dialog('destroy');
				$('#confirmChange').remove();
				$.ajax({
					type: "POST",
					url: pushUrls.status,
					data: "cd="+cd+"&st="+encodeURIComponent(st),
					dataType: "json",
					success: function(res) {
						if (res.status == "ok") {
							location.href = pushUrls.followList + "?type_flg=" + $('#type_flg').val();
						} else {
							jAlert(res.errorMsg, "エラー");
						}
					},
					error: function() {
						jAlert("処理に失敗しました", "エラー");
					}
				});
			},
			"キャンセル": function() {
				$(this).dialog( "close" ).dialog('destroy');
				$('#confirmChange').remove();
			}
		}
	});
}

$(function(){
	$("input"). keydown(function(e) {
		if ((e.which && e.which === 13) || (e.keyCode && e.keyCode === 13)) {
			return false;
		} else {
			return true;
		}
	});
});
</script>
@endsection

@section('content')
<div id="searchMemberWrapper" style="display:none;">
	<div id="searchMemberDialog" class="form">
		<x-ui.field label="テスト配信先の検索" for="easySearchWord" help="※キーワードは ID 管理番号 名前 カナ 電話番号 メールアドレスから検索されます。">
			<input name="easySearchWord" id="easySearchWord" class="ui-input" type="text" autocomplete="off">
		</x-ui.field>
		<div id="result" class="mt-2" style="width:100%;height:270px;overflow:auto;"></div>
	</div>
</div>

<x-ui.card title="プッシュ通知">
	<x-ui.alert variant="info" class="mb-5">
		<ul class="env-tags">
@foreach ($tags as $tag)
			<li><input value="{{ '{' . $tag['word'] . '}' }}" type="text" readonly="readonly" class="env-tag" onclick="this.select(0,this.value.length)" aria-label="置換タグ {{ $tag['label'] }}" /> と入力された箇所には顧客の<strong class="text-danger">{{ $tag['label'] }}</strong>が挿入されます。@if (! empty($tag['note']))<br /><span class="text-muted">{{ $tag['note'] }}</span>@endif</li>
@endforeach
			<li><input value="{日後:●●}" type="text" readonly="readonly" class="env-tag" onclick="this.select(0,this.value.length)" aria-label="置換タグ 日後" /> と入力された箇所には<strong class="text-danger">配信日からの●●日後の日付</strong>が挿入されます。『●●』には半角数字をご入力ください。</li>
@if ($survey !== null)
			<li><input value="{{ '{アンケートURL[' . $survey . ']}' }}" type="text" readonly="readonly" class="env-tag" onclick="this.select(0,this.value.length)" aria-label="置換タグ アンケートURL" /> と入力された箇所には<strong class="text-danger">お客様アンケートのURL</strong>が挿入されます。</li>
@endif
		</ul>
		<p class="mt-2 text-[13px]">※ 通知内容において以下のタグが入力された箇所には顧客の情報に置き換わります。<br>※ タイトルには置換タグは用いないで下さい。<br>※ 『画像用リンク』は対応する画像が設定されている場合のみ機能します。</p>
	</x-ui.alert>

	<form id="sendForm" class="form" action="" method="post">
		<table class="tableBox">

			<tr>
				<th>配信条件</th>
				<td>{{ $formValues['searchDisplay'] }}</td>
			</tr>

			<tr>
				<th>配信時間</th>
				<td>
				<div class="push-when">
				@unless ($recurring)
					@if ($typeFlg === '')
					<x-ui.radio name="scheduled_flg" id="scheduled_flg0" value="0" :checked="true">即時配信する</x-ui.radio>
					<x-ui.radio name="scheduled_flg" id="scheduled_flg1" value="1">時間指定する</x-ui.radio>
					@endif
					<input type="text" name="send_date" value="{{ $formValues['sendDate'] }}" id="sendDate" readonly="readonly" class="ui-input" style="width:120px;" aria-label="配信日" />
				@endunless
					<select name="send_hour" id="send_hour" class="selectBox ui-select" aria-label="配信時">
						@for ($i = 0; $i <= 23; $i++)
						@php($v = sprintf('%02d', $i))
							<option value="{{ $v }}"@if ((string) $formValues['sendHour'] === $v) selected="selected"@endif>{{ $v }}時</option>
						@endfor
					</select>

					<select name="send_min" id="send_min" class="selectBox ui-select" aria-label="配信分">
						@for ($i = 0; $i <= 55; $i += 5)
						@php($v = sprintf('%02d', $i))
							<option value="{{ $v }}"@if ((string) $formValues['sendMin'] === $v) selected="selected"@endif>{{ $v }}分</option>
						@endfor
					</select>
					@if ($typeFlg === 'auto')
					<span class="text-muted">{{ $autoDescription }}</span>
					@endif
				</div>
				</td>
			</tr>

			<tr>
				<th>通知タイプ<em>※</em></th>
				<td>
					<div class="push-radios">
						<x-ui.radio id="post_type_1" class="post_type" name="post_type" value="1" :checked="(int) $formValues['postType'] !== 2">通常プッシュ配信</x-ui.radio>
						<x-ui.radio id="post_type_2" class="post_type" name="post_type" value="2" :checked="(int) $formValues['postType'] === 2">ポイントチケット配信</x-ui.radio>
					</div>
				</td>
			</tr>

			<tr class="point_toggle_target">
				<th><label for="post_point">付与ポイント数</label></th>
				<td>
					<input type="number" id="post_point" name="post_point" value="{{ $formValues['postPoint'] }}" min="1" max="999999" class="ui-input" style="width:140px;" />
					<span class="ml-2 text-[13px] text-danger">※1～999999にしてください。</span>
				</td>
			</tr>

			<tr class="point_toggle_target">
				<th><label for="{{ $recurring ? 'point_expiration_days' : 'datepicker' }}">ポイント獲得の有効期限</label></th>
				<td>
				@if ($recurring)
					配信から
					<input type="number" name="point_expiration_days" min="0" max="999" value="{{ $formValues['pointExpirationDays'] }}" id="point_expiration_days" class="ui-input" style="width:100px;" />日後まで
					<span class="ml-2 text-[13px] text-danger">※0～999にしてください。</span>
				@else
					<input type="text" name="point_expiration_date" value="{{ $formValues['pointExpirationDate'] }}" id="datepicker" readonly="readonly" class="ui-input" style="width:140px;" />
				@endif
				</td>
			</tr>

			<tr>
				<th><label for="title">通知タイトル<em>※</em></label></th>
				<td><input type="text" name="title" id="title" class="ui-input" maxlength="100" value="{{ $formValues['title'] }}" /></td>
			</tr>
		</table>

		<div class="mt-4 flex flex-wrap gap-2">
			<x-ui.button id="textAddButton" value="テキスト追加" icon="plus">テキスト追加</x-ui.button>
			<x-ui.button id="imgAddButton" value="画像追加" icon="plus">画像追加</x-ui.button>
		</div>

		<input type="hidden" id="cd" name="cd" value="{{ $cd }}" />
		<input type="hidden" id="type_flg" name="type_flg" value="{{ $typeFlg }}" />
		<input type="hidden" name="sendParameter" value="{{ $formValues['sendParameter'] }}" />

		<input type="hidden" name="send_push" value="send" />
		<input type="hidden" name="search_uniqid" value="{{ $searchUniqid }}" />

		<input type="hidden" name="act" value="sendPush" />

		<div class="mt-6 flex flex-wrap justify-end gap-2 border-t border-line pt-5">
@if ($canCancel)
			<x-ui.button variant="danger" id="delBtn" value="予定解除する" onClick="setMailStatus({{ json_encode($cd) }}, '解除');">予定解除する</x-ui.button>
@endif
			<x-ui.button id="previewBtn" value="プレビュー" icon="monitor" onClick="return false;">プレビュー</x-ui.button>
			<x-ui.button id="testSendBtn" value="この内容でテスト配信する" icon="user" onClick="return false;">この内容でテスト配信する</x-ui.button>
			<x-ui.button variant="primary" id="sendBtn" value="この内容で配信する" icon="check" onClick="return false;">この内容で配信する</x-ui.button>
		</div>
		<div id="show_dialog" style="padding:10px;"></div>
		<div id="preview_dialog" style="display:none">
			<div class="well_over">
				<div class="well">
					<p class="preview_title"></p>
					<div class="preview_body"></div>
				</div>
			</div>
		</div>
		<div id="pushInfo" class="p-2 text-center"></div>
	</form>
</x-ui.card>
@endsection
