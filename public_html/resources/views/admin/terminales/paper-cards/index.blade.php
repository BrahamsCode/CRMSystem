{{--
    ペーパーサイネージ 一覧 (legacy: system/category7/card_signage/list.php).

    Contrato de datos:
      $cards     LengthAwarePaginator<PaperCard>  tb_url_list con disp_flg = '1' ORDER BY cd DESC; perPage = $kensu
                 (cd, id, title, hyouji_flg, url; url ya guardada con entidades → se imprime con {{ }}: attr() la lee con
                 entidades y .html() la muestra igual, sin abrir XSS en el diálogo QR)
      $kensu     int     filas por página (10 por defecto)
      $host      string  host del servidor ($_SERVER['SERVER_NAME'] del legacy) para http://<host>/ptag/<id>
      $siteName  string  (núcleo) nombre del sitio

    UI moderna (paso 1, S4): diálogos jQuery UI #toolTip y #qrDialog como antes (estilo del puente); .qr, .pop,
    .qrCodeDownload y sus atributos (data, linkadd, uri, data-id, cd) intactos.

    Rutas:
      GET|POST admin.terminales.paper-cards.index      (form_search; ?qrCodeDownloadData=&fileName= descarga el QR)
      GET      admin.terminales.paper-cards.create
      POST     admin.terminales.paper-cards.edit       (ficha 詳細 cargada por AJAX en #toolTip)
      GET      admin.terminales.paper-cards.aggregate  (?cd=)
      GET      admin.terminales.paper-cards.csv
      GET      admin.terminales.paper-cards.qr         (?d=: JPEG del QR, en lugar de category3/mail_mag/qr_img.php)
      POST     legacy.terminales.paper-card-control    (/system/category7/card_signage/control.php)
--}}
@extends('layouts.legacy')

@section('menu', 'terminales')

@section('body_class', 'main_terminal_master')

@section('title', 'ペーパーサイネージ - ' . ($siteName ?? ''))

@section('js')
<script type="text/javascript">
$(document).ready(function() {
	$(".ac4").accordion('option', 'active', 0);
});

//表示件数の制御

function kensuSet(parts){
	document.form_search.kensu.value = parts.value;
	document.form_search.submit();
}

var paperCardEditUrl = "{{ route('admin.terminales.paper-cards.edit') }}";
var paperCardControlUrl = "{{ route('legacy.terminales.paper-card-control') }}";
var paperCardQrUrl = "{{ route('admin.terminales.paper-cards.qr') }}";
var paperCardListUrl = "{{ route('admin.terminales.paper-cards.index') }}";



function tooltipIni () {

	$("#toolTip").dialog({
		autoOpen: false,
		open: function(event, ui){
		},
		resizable: false,
		draggable: false,
		closeOnEscape: false,
		modal: true,
		title: 'Infomation',
		width: Math.min(600, $(window).width() - 32),
		height: 'auto',
		buttons: {
			'閉じる': function() {
				$(this).dialog('close');
			}
		}
	});

	$(".pop").click(function(e){
		tooltipAct(this, e);
	});
}


function tooltipAct (target, event) {

	send_cd = $(target).attr("cd");


	$("#toolTip").load(paperCardEditUrl,{
		cd:send_cd,
		ePageX:event.pageX,
		ePageY:event.pageY
	}, function() {
		$("#toolTip").dialog('open');

		function tooltipClose(){
			$("#toolTip").html("");
		}


		$("#popClose").click(function(){
			tooltipClose();
		});


		$("#check_url_btn").click(function(){
			send_id = $("#id").val();
			send_type = "check";

			$("#result").load(paperCardControlUrl,{
				id:send_id,
				type:send_type
			});
		});


		$("#touroku_btn").click(function(){
			send_cd = $("#cd").val();
			send_id = $("#id").val();
			send_title = $("#title").val();
			send_url = $("#url").val();
			send_returnfunc = 1;
			send_type = "update";

			$("#result").load(paperCardControlUrl,{
				cd:send_cd,
				id:send_id,
				title:send_title,
				url:send_url,
				returnfunc:send_returnfunc,
				type:send_type
			});
		});


		$("#delete_btn").click(function(){

			confirmStr = "本当に削除してよろしいですか？";

			if(confirm(confirmStr)){
				send_cd = $("#cd").val();
				send_returnfunc = 1;
				send_type = "delete";

				$("#result").load(paperCardControlUrl,{
					cd:send_cd,
					returnfunc:send_returnfunc,
					type:send_type
				});
			}
		});

		$("#hyouji_btn").click(function(){
			send_cd = $("#cd").val();
			send_hyouji_flg = $("#hyouji_flg").val();
				send_returnfunc = 1;
			send_type = "hyouji_switch";

			$("#result").load(paperCardControlUrl,{
				cd:send_cd,
				hyouji_flg:send_hyouji_flg,
				returnfunc:send_returnfunc,
				type:send_type
			});
		});

	});

}




$(document).ready(function(){
	tooltipIni();
});



// QR
$(document).ready(function(){
	$('.qr').bind('click', function(){

		var id = $(this).attr('data-id');

		$("#qrDialog").dialog({
			autoOpen: false,
			open: function(event, ui){
			},
			resizable: false,
			draggable: false,
			closeOnEscape: false,
			modal: true,
			title: 'Infomation',
			width: Math.min(600, $(window).width() - 32),
			height: 'auto',
			buttons: {
				'閉じる': function() {
					$('#qrDialog').dialog('close');
				}
			}
		});

		dialogOpen(this);
	});

	$(document).on('click', '.qrCodeDownload', function() {

		location.href = paperCardListUrl + '?qrCodeDownloadData=' + encodeURIComponent($(this).attr('data-obj')) + '&fileName=' + encodeURIComponent($(this).attr('data-id'));

	});

});

function dialogOpen(elm, id){
	data = $(elm).attr('data');
	var id = $(elm).attr('data-id');
	src = paperCardQrUrl + '?d=' + encodeURIComponent(data) + '&t=J';
	html = '<div class="cnt-qr"><a href="'+data+'" target="_blank"><img width="140" height="140" src="'+src+'" alt="QR" />';
	html += '<span>'+$(elm).attr('linkadd')+'</span></a>';
	html += '<p><a href="'+$(elm).attr('uri')+'" target="_blank">'+$(elm).attr('uri')+'</a></p>';
	html += '<p><button type="button" class="ui-btn ui-btn--primary qrCodeDownload" data-obj="' + data + '" data-id="' + id + '">ダウンロード</button></p></div>';

	$("#qrDialog").html(html);
	$("#qrDialog").dialog('open');

}


</script>
@endsection

@section('content')
<form method="post" name="form_search" id="form_search" class="displayNone" action="{{ route('admin.terminales.paper-cards.index') }}">
@csrf
<input type="hidden" name="kensu" id="kensu" value="{{ $kensu }}" />
<input type="hidden" name="page" id="page" value="1" />
</form>

<div class="cnt-page">
<x-ui.page-header title="ペーパーサイネージ">
<x-slot:actions>
@if ($cards->total() > 0)
	<x-ui.button icon="download" :href="route('admin.terminales.paper-cards.csv')">集計データCSV出力</x-ui.button>
@endif
	<x-ui.button variant="primary" icon="plus" :href="route('admin.terminales.paper-cards.create')">新規追加</x-ui.button>
</x-slot:actions>
</x-ui.page-header>

@if ($cards->total() > 0)
<x-ui.card title="登録映像一覧" :description="$cards->firstItem() . '件～' . $cards->lastItem() . '件目/' . $cards->total() . '件中'" flush>
<x-slot:actions>
@include('admin.terminales.partials.kensu-select', ['kensu' => $kensu])
</x-slot:actions>
<x-ui.table>
<x-slot:head>
	<tr>
		<th scope="col" class="is-num"></th>
		<th scope="col">ID</th>
		<th scope="col">管理用名称</th>
		<th scope="col">稼働区分</th>
		<th scope="col">QR</th>
		<th scope="col">集計</th>
		<th scope="col"><span class="sr-only">詳細</span></th>
	</tr>
</x-slot:head>
@foreach ($cards as $card)
	<tr>
		<td class="is-num">{{ $card->cd }}</td>
		<td class="cnt-nowrap">{{ $card->id }}</td>
		<td>{{ $card->title }}</td>
		<td>
		@if ($card->isRunning())<x-ui.badge variant="success">稼働</x-ui.badge>@else<x-ui.badge>停止</x-ui.badge>@endif
		</td>
		<td>
			{{-- url se guarda con htmlspecialchars(ENT_QUOTES) (control.php). El legacy la imprimía tal cual y dialogOpen()
			     la metía decodificada en .html() (XSS): escapada otra vez, el diálogo muestra el mismo texto --}}
			<button type="button" class="qr ui-btn ui-btn--sm" value="QR"
				data="http://{{ $host }}/ptag/{{ $card->id }}"
				linkadd="{{ $host }}/ptag/{{ $card->id }}"
				uri="{{ $card->url }}" data-id="{{ $card->id }}"
			>QR</button>
		</td>
		<td>
			<x-ui.button size="sm" :href="route('admin.terminales.paper-cards.aggregate', ['cd' => $card->cd])">集計</x-ui.button>
		</td>
		<td><button type="button" class="pop ui-btn ui-btn--sm" value="詳細" cd="{{ $card->cd }}">詳細</button></td>
	</tr>
@endforeach
</x-ui.table>
</x-ui.card>

@include('admin.terminales.paper-cards.partials.pagination', ['paginator' => $cards, 'baseUrl' => route('admin.terminales.paper-cards.index')])
@else
<x-ui.card><x-ui.empty icon="inbox" title="該当するデータがみつかりません。" /></x-ui.card>
@endif

<div id="toolTip"></div>
<div id="qrDialog"></div>
</div>
@endsection
