{{--
    Legacy: system/category9/yoyaku/related_customer.php (顧客関連づけ: liga una reserva de no socio a un socio existente).
    Variables:
      $yoyakuCd     int       tb_yoyaku.cd
      $reservation  ?object   reserva (cd, name, name_kana, moushikomi_date) o null si no existe
      $siteName     string    $site_name
    El buscador llama a ajax_search_kaiin.php y el 確定 a ajax_related_customer.php (URL legacy, responde 1).
    UI moderna (paso 1, S3 en préstamo de S2): x-ui.card/alert/field; sin jquery.alerts.css (el puente pinta jConfirm);
    mismos #easySearchWord, #result (ajax_search_kaiin) y setMember (ajax_related_customer).
--}}
@extends('layouts.legacy-popup')

@section('title', '顧客関連づけ - ' . $siteName)

@section('js')
<script type="text/javascript" src="{{ asset('legacy/system/js/jquery.alerts.js') }}"></script>
<script type="text/javascript">

var preSearchWord = "";
var yoyakuCd = {{ $yoyakuCd }};

function setMember(cd, name){
	if(cd=="") return false;

	jConfirm( "この内容で登録してもよろしいですか？\n\n登録しない場合は['キャンセル']ボタンを押して下さい", "登録", function(ret){
		if (ret) {
			$.ajax({
				type: "POST",
				url: {{ \Illuminate\Support\Js::from(route('legacy.reservas.related-customer.store')) }},
				data: "yoyaku_cd="+yoyakuCd+"&customer_cd="+cd,

				success: function(data){
					if(data == 1){
						window.parent.location.reload(true);
					}
				}
			});
		}else{
			return false;
		}
	});

}


$(document).ready(function() {

	$("#easySearchWord").bind("keyup", function(e){
		if($("#easySearchWord").val() == preSearchWord) return false;
		preSearchWord = $("#easySearchWord").val();

		$("#result").html('<p class="py-4 text-center text-danger">検索中</p>');
		var send_val = $("#easySearchWord").val();

		$.ajax({
			type: "POST",
			url: {{ \Illuminate\Support\Js::from(route('legacy.reservas.options.members')) }},
			data: "w="+encodeURIComponent(send_val),

			success: function(data){
				$("#result").html(data);
			}
		});
	});

});


</script>

<script type="text/javascript" src="{{ asset('legacy/system/js/ajaxupload-3.5.js') }}"></script>
@endsection

@section('content')
<x-ui.card title="顧客関連づけ" class="mb-0">
@if ($reservation)
<x-ui.alert variant="info" class="mb-4"><p class="m-0"><strong class="text-[17px]">{{ $reservation->moushikomi_date }}</strong>に予約の<strong class="text-[17px]">{{ $reservation->name }}</strong>@if ($reservation->name_kana)({{ $reservation->name_kana }})@endif様 に対して、既存会員との紐づけ処理を実行しようとしています。</p></x-ui.alert>
@endif

<x-ui.field label="キーワード" for="easySearchWord" help="※キーワードは ID 管理番号 名前 カナ 電話番号 メールアドレスから検索されます。" class="mb-0">
<input type="text" name="easySearchWord" id="easySearchWord" class="inputL ui-input text-[18px]" autocomplete="off" />
</x-ui.field>

<div id="result" class="mt-4"></div>
</x-ui.card>
@endsection
