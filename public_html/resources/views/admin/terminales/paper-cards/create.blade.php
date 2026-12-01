{{--
    ペーパーサイネージ カード登録 (legacy: system/category7/card_signage/new.php).
    El alta va por AJAX a control.php (type=new); con «成功» vuelve al listado.

    Contrato de datos: $siteName (núcleo). Rutas: POST legacy.terminales.paper-card-control, GET admin.terminales.paper-cards.index.
    UI moderna (paso 1, S4): mismos #title, #url, #touroku_btn y #result. Se añade «戻る» al listado.
    Diferencia: el legacy armaba el cuerpo a mano ("id=…&title="+title+"&url="+url) sin codificar, y una URL con
    «&» o «#» se cortaba; aquí se envía como objeto (jQuery lo codifica).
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
</script>

<script type="text/javascript">

$(document).ready(function(){
	$("#touroku_btn").click(function(){
		send_id = "";
		send_url = $("#url").val();
		title = $("#title").val();
		send_type = "new";

		$.ajax({
			type: "POST",
			url: "{{ route('legacy.terminales.paper-card-control') }}",
			data: { id: send_id, title: title, url: send_url, type: send_type },
			beforeSend: function(){
			},
			success: function(d){
				if(d=="成功"){
					location.href = "{{ route('admin.terminales.paper-cards.index') }}";
				}else{
					$("#result").html(d);
				}
			},
			error: function(){
			},
			complete: function(){
			}
		});
	});
});

</script>
@endsection

@section('content')
<div class="cnt-page">
<x-ui.page-header title="カード登録" />

<div id="result"></div>

<form action="#" method="post" name="touroku_form">
<x-ui.card title="カード登録フォーム">
<x-ui.field label="管理用名称" for="title">
	<input type="text" name="title" id="title" class="ui-input" value="" />
</x-ui.field>
<x-ui.field label="URL" for="url" help="※URLはhttp://から入力してください。">
	<input type="text" name="url" id="url" class="ui-input" value="" inputmode="url" />
</x-ui.field>
<x-slot:footer>
	<x-ui.button variant="ghost" :href="route('admin.terminales.paper-cards.index')">戻る</x-ui.button>
	<x-ui.button variant="primary" id="touroku_btn" value="登録">登録</x-ui.button>
</x-slot:footer>
</x-ui.card>
</form>
</div>
@endsection
