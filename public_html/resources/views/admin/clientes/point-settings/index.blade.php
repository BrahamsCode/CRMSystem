{{-- Legacy: system/category1/customer/point_setting_frm.php (ポイント管理): imágenes 『ポイントについて』 (AJAX a
     ajax_apliFileUpload.php, URL relativa desde customer/), alta/edición y lista con ▲▼ y 削除.
     Variables:
       $siteName  nombre del sitio (<title>)
       $item      ?PointSetting fila que se edita (?cd=) o null en el alta: cd, name, point
       $items     Collection de PointSetting activas (disp_flg = '1') por rank: cd, name, point, rank
       $frames    array de huecos de imagen (PointSettingImageStore::frames()): index (0 = 全店舗用), shop (?Shop:
                  cd, kaishamei), picCd (cd de la tienda o 0), image (?string URL), useAllShopImage (bool)
    UI moderna (S4 en préstamo de S2): x-ui.card/field/table; mismos names, ids, .imageDisplay/.imageFrame/.addMainImage/
    .deleteMainPic/.del_pic_wrap, #picMainUploadBtn, #uploadDialog, form1, form_N, #sort_form y el JS sin cambios.
--}}
@php
    $pageTitle = 'ポイント管理';
    $frameCount = count($frames);
@endphp
@extends('layouts.legacy')

@section('menu', 'clientes')

@section('title', $pageTitle . '管理 - ' . $siteName)

{{-- El legacy usa $useLatestJquery = true (inc/head.php): jQuery 1.11.2 + jQuery UI 1.11.4 --}}
@section('jquery', 'jquery-1.11.2.min.js')
@section('jquery_ui', 'jquery-ui-1.11.4.min.js')

@section('js')
<script type="text/javascript">
$(document).ready(function() {

	//$(".ac1").accordion('option', 'active', 0);
	$(".ac1").accordion({active: 0});

});
</script>

<script type="text/javascript">

function submitChk () {

	if(document.form1.name.value == ""){
		alert("ポイント名が空白です。\n\nポイント名をご記入下さい。");
		return false;
	}

	// El legacy leía document.form1.name.point (undefined) y el error cortaba la función; se lee el campo point
	if(document.form1.point.value == ""){
		alert("ポイント数が空白です。\n\nポイント数をご記入下さい。");
		return false;
	}

	else if( document.form1.point.value.match(/[^0-9]+/) ){
		alert("ポイント数は半角数字のみでご入力ください。");
		return false;
	}

	var flg = confirm ( "この内容で登録してもよろしいですか？\n\n書き直す場合は['キャンセル']ボタンを押して下さい");
	return flg;
}


function submitChk2 (val) {
	element = eval("document.form_" + val);

	var flg = confirm ( "削除してもよろしいですか？\n\n削除しない場合は['キャンセル']ボタンを押して下さい");

	if(flg){
		element.submit();
	}
}

// ▲▼: el legacy cambiaba el orden con un GET (?thisCd=&thisRow=&kind=); ahora POST a admin.clientes.point-settings.sort
function sortRow (url) {
	var f = document.getElementById("sort_form");
	f.action = url;
	f.submit();
}

</script>
@endsection

@section('content')
{{-- Imágenes 『ポイントについて』: se conserva la estructura que recorre el JS (input → parent().prev() = .imageFrame;
     parent().parent() = .imageDisplay con .del_pic_wrap). Estilos con tokens. --}}
<style type="text/css">
.imageList {
	display: grid;
	grid-template-columns: repeat(auto-fill, minmax(210px, 1fr));
	gap: 12px;
}
.imageDisplay {
	display: flex;
	flex-direction: column;
	gap: 8px;
	min-width: 0;
	padding: 10px;
	border: 1px solid var(--crm-line);
	border-radius: var(--crm-radius-card);
	background: var(--crm-surface);
}
.imageDisplay input[type='file'] {
	width: 100%;
	height: auto;
	padding: 6px;
	font-size: 12px;
}
.imageFrame {
	position: relative;
	min-height: 140px;
	padding: 5px;
	border-radius: var(--crm-radius-ctl);
	background-color: var(--crm-surface-2);
	overflow: hidden;
}
.imageFrame img {
	display: block;
	border-radius: 4px;
}
.imageFrame .loader,
.imageFrame.loading:after {
	content: " ";
	display: block;
	position: absolute;
	inset: 0;
	width: 36px;
	height: 36px;
	margin: auto;
	border: 3px solid var(--crm-line);
	border-top-color: var(--crm-accent);
	border-radius: 999px;
	animation: pt-spin 0.8s linear infinite;
}
@keyframes pt-spin { to { transform: rotate(360deg); } }
.del_pic_wrap {
	text-align: right;
}
</style>

<x-ui.card title="『ポイントについて』用画像" description="アップロードされた画像は、横幅800px基準でリサイズされ、中央基準に4:3の比率でトリミング(横800px 縦600px)されます。">
	<form name="uploadMainPicForm">
		<input type="hidden" name="mypage_config[home_image_flg][-1]" value="1">
		<div class="grid gap-6 lg:grid-cols-[minmax(210px,1fr)_3fr]">
		@foreach ($frames as $frame)
			@php $i = $frame['index']; @endphp
			@if ($i == 0)
				<section>
				<h3 class="mb-2 text-sm font-semibold text-muted">全店舗用</h3>
			@elseif ($i == 1)
				</section>
				<section>
				<h3 class="mb-2 text-sm font-semibold text-muted">各店舗</h3>
				<div class="imageList">
			@endif
				<div class="imageDisplay">
					@if ($i > 0)
						@if ($frame['shop'])
							<div>【{{ $frame['shop']->kaishamei }}】</div>
						@endif
					@else
						<div>【全店舗用】</div>
					@endif
					<div class="imageFrame">@if ($frame['image'])<img src="{{ $frame['image'] }}" style="width:100%;"><input type="hidden" name="pic[{{ $frame['picCd'] }}]" value="def">@endif</div>
					<div><input type="file" name="image{{ $i }}" class="addMainImage ui-input" aria-label="画像" /></div>
					@if ($i > 0)
						<label for="mypage_config_home_image_flg_{{ $frame['shop']->cd }}" class="ui-check">
							<input type="checkbox" name="mypage_config[home_image_flg][{{ $frame['shop']->cd }}]" id="mypage_config_home_image_flg_{{ $frame['shop']->cd }}" value="1" @checked($frame['useAllShopImage'])> <span>全店舗画像を利用する</span>
						</label>
					@endif
					@if ($frame['image'])
					{{-- target: el legacy ponía el cd de la tienda, pero los archivos se numeran por posición (image<i>) --}}
					<div class="del_pic_wrap"><input type="button" class="deleteMainPic ui-btn ui-btn--danger ui-btn--sm" target="{{ $i }}" value="画像を削除する"></div>
					@endif
				</div>
			@if ($i == $frameCount - 1)
				@if ($i > 0)</div>@endif
				</section>
			@endif
		@endforeach
		</div>
		<input type="hidden" name="type" value="sendMainData" />
		<input type="hidden" name="dir" value="point_setting" />
	</form>
	<x-slot:footer>
		<x-ui.button variant="primary" id="picMainUploadBtn" icon="check" value="アップロード">アップロード</x-ui.button>
	</x-slot:footer>
</x-ui.card>

<div id="uploadDialog"></div>

<script type="text/javascript">
// URL de ajax_apliFileUpload.php y de ./uploads/temp/ (en el legacy, relativas a category1/customer/): absolutas para que
// funcionen también desde /admin/clientes/point-settings
var apliFileUploadUrl = "{{ route('legacy.clientes.apli-file-upload') }}";
var apliTempUrl = "{{ url('system/category1/customer/uploads/temp') }}/";
$(function(){
	$("#uploadDialog").dialog({
		autoOpen: false,
		open: function(event, ui){ $(".ui-dialog-titlebar-close").hide(); },
		resizable: false,
		draggable: false,
		closeOnEscape: false,
		modal: true,
		title: 'Infomation',
		width: 300,
		height: 300,
		buttons: {}
	});


	$(".addMainImage").on("change", function(){
		var fd = new FormData();
		var tg = $(this);
		var shop_cd = $(this).attr("name").split("image").join("");

		if ( $(this).val()!== '' ) {
			fd.append( "file", tg.prop("files")[0] );
			fd.append( "type", 'picMainUpload' );
		}

		var loader = '<div class="loader"></div>';
		tg.parent().prev().html(loader);

		var postData = {
			type : "POST",
			dataType : "json",
			data : fd,
			processData : false,
			contentType : false
		};
		$.ajax(
			apliFileUploadUrl, postData
		).done(function( json ){
			if(json.status == 'ok'){

				tg.parent().parent().find(".del_pic_wrap").remove();

				var html= '<input type="hidden" name="pic[' + shop_cd + ']" value="'+json.imageName+'">';

				tg.parent().prev().html('<img src="'+apliTempUrl+json.imageName+'" style="width:100%;">' + html);
				$('#picMainUploadBtn').show();
			} else {
				tg.parent().prev().html('');
				alert( json.errMsg );
			}
		});
	});

	$(".deleteMainPic").on("click", function(){
		var t = $(this);
		$("#uploadDialog").html('削除しますか？');
		$("#uploadDialog").dialog({
			autoOpen: true,
			buttons: {
				'削除する': function(){
					$.ajax({
						url: apliFileUploadUrl,
						method: 'post',
						dataType: "json",
						data: "type=delMain&dir=point_setting&num="+t.attr("target")
					}).done(function( res ) {
						if(res.status == "ok"){
							$("#uploadDialog").html(res.res + "\n\n画面をリロードします。");
							location.reload(false);
						}
					}).fail(function( jqXHR, textStatus, errorThrown ) {
						console.log( 'ERROR', jqXHR, textStatus, errorThrown );
					});
				},
				'キャンセル': function(){
					$(this).dialog('close');
				}
			}
		});
	});

	$("#picMainUploadBtn").on("click", function(){
		$("#uploadDialog").text('更新中です');
		$("#uploadDialog").dialog({
			autoOpen: true,
			buttons: {}
		});

		$.ajax({
			url: apliFileUploadUrl,
			method: 'post',
			dataType: "json",
			data: $("form[name='uploadMainPicForm']").serialize()
		}).done(function( res ) {
			if(res.status == 'ok'){
				$("#uploadDialog").text('アップロードが完了しました。');
				$("#uploadDialog").dialog({
					buttons: {
						'閉じる': function(){
							$(this).dialog('close');
						}
					}
				});
				location.reload(false);
			}else{
				$("#uploadDialog").text( res.errMsg );
				$("#uploadDialog").dialog({
					buttons: {
						'閉じる': function(){
							$(this).dialog('close');
						}
					}
				});
			}
		}).fail(function( jqXHR, textStatus, errorThrown ) {
			//console.log( 'ERROR', jqXHR, textStatus, errorThrown );

			$("#uploadDialog").text(jqXHR + textStatus + errorThrown);
			$("#uploadDialog").dialog({
				buttons: {
					'閉じる': function(){
						$(this).dialog('close');
					}
				}
			});
		});
	});
});
</script>

<form method="post" name="form1" id="form1" class="form" action="{{ $item ? route('admin.clientes.point-settings.update', $item->cd) : route('admin.clientes.point-settings.store') }}" onsubmit="return submitChk()">
@csrf
@if ($item)
@method('PUT')
@endif
<x-ui.card :title="$pageTitle . ' 登録'" :description="$pageTitle . '情報'" class="max-w-3xl">
	<div class="grid gap-x-5 sm:grid-cols-2">
	<x-ui.field label="ポイント名" for="name">
		<input type="text" name="name" id="name" class="ui-input" value="{{ old('name', $item?->name) }}" />
	</x-ui.field>
	<x-ui.field label="ポイント数" for="point">
		<div class="flex items-center gap-2"><input type="text" name="point" id="point" class="ui-input max-w-48" inputmode="numeric" value="{{ old('point', $item?->point) }}" /> pt</div>
	</x-ui.field>
	</div>
	<x-slot:footer>
	@if ($item)
	<input type="hidden" name="act" value="up" />
	<input type="hidden" name="cd" value="{{ $item->cd }}" />
	<x-ui.button variant="primary" type="submit" name="enter" id="revise" value="この内容で修正する">この内容で修正する</x-ui.button>
	@else
	<input type="hidden" name="act" value="new" />
	<x-ui.button variant="primary" type="submit" name="enter" id="reivse" value="この内容で登録する">この内容で登録する</x-ui.button>
	@endif
	</x-slot:footer>
</x-ui.card>
</form>

@if ($items->count() > 0)
<x-ui.card :title="$pageTitle . '一覧'" :description="$items->count() . '件の該当結果を表示しています。'" flush>
<x-ui.table>
	<x-slot:head><tr>
		<th scope="col">ポイント名</th>
		<th scope="col" class="is-num">ポイント数</th>
		<th scope="col" class="text-center">修正・削除</th>
		<th scope="col" class="w-24 text-center">並び</th>
	</tr></x-slot:head>
@foreach ($items as $row)
	<tr>
	<td>{{ $row->name }}</td>
	<td class="is-num tnum">{{ $row->point }}</td>
	<td class="text-center whitespace-nowrap">
	<div class="inline-flex items-center gap-2">
	<x-ui.button size="sm" icon="pencil" :href="route('admin.clientes.point-settings', ['cd' => $row->cd])">修正</x-ui.button>
	<x-ui.button size="sm" variant="danger" icon="trash" :onclick="'submitChk2(' . $loop->iteration . '); return false;'">削除</x-ui.button>
	</div>
	<form method="post" name="form_{{ $loop->iteration }}" id="form_{{ $loop->iteration }}" class="hidden" action="{{ route('admin.clientes.point-settings.destroy', $row->cd) }}">
	@csrf
	@method('DELETE')
	<input type="hidden" name="act" value="del">
	<input type="hidden" name="cd" value="{{ $row->cd }}">
	</form>
	</td>
	<td class="text-center whitespace-nowrap">
	<span class="tnum">{{ $loop->iteration }}</span>
	<button type="button" class="ui-btn ui-btn--ghost ui-btn--sm ui-btn--icon" aria-label="上へ" onclick="sortRow('{{ route('admin.clientes.point-settings.sort', ['cd' => $row->cd, 'kind' => 'up']) }}'); return false;">▲</button>
	<button type="button" class="ui-btn ui-btn--ghost ui-btn--sm ui-btn--icon" aria-label="下へ" onclick="sortRow('{{ route('admin.clientes.point-settings.sort', ['cd' => $row->cd, 'kind' => 'down']) }}'); return false;">▼</button>
	</td>
	</tr>
@endforeach
</x-ui.table>
</x-ui.card>
@else
<x-ui.card :title="$pageTitle . '一覧'"><x-ui.empty :title="$pageTitle . 'は登録されていません。'" /></x-ui.card>
@endif

<form method="post" id="sort_form" action="" class="hidden">
@csrf
</form>
@endsection
