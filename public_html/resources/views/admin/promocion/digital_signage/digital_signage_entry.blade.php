{{--
	新着情報管理 — legacy: system/category3/digital_signage/digital_signage_entry.php
	Variables: $news (10 últimos), $editing (?DigitalSignageNews), $requestedCd, $picName, $previews (cd => URL|null)
	La subida (digital_signage.js + inc/upload.php + inc/disp_pic.php) se configura aquí con las rutas de Laravel.
	UI moderna (paso 1): x-ui.card/field/table/button; mismos form1 (submitChk), #photo (AjaxUpload, estilo de inc/_estilos_envio),
	#gazou, form_N (submitChk2) y botones 修正/削除 (antes imágenes).
--}}
@extends('layouts.legacy')

@section('menu', 'promocion')

@section('title', '新着情報管理 - ' . $siteName)

@section('css')
@include('admin.promocion.inc._estilos_envio')
@endsection

@section('js')
<script type="text/javascript">
function submitChk () {
	if (document.form1.news_naiyou && document.form1.news_naiyou.value == "") {
		alert("内容が空白です。\n\n内容をご記入下さい。");
		return false;
	} else {
		var flg = confirm ( "この内容で登録してもよろしいですか？\n\n書き直す場合は[キャンセル]ボタンを押して下さい");
		return flg;
	}
}

function submitChk2 (val) {
	var element = document.forms["form_" + val];
	var flg = confirm ( "削除してもよろしいですか？\n\n削除しない場合は[キャンセル]ボタンを押して下さい");
	if (flg) {
		element.submit();
	}
}

$(document).ready(function() {
	$(".ac2").accordion('option', 'active', 0);
});
</script>

<script type="text/javascript" src="/system/js/ajaxupload-3.5.js"></script>
<script type="text/javascript">
// digital_signage.js con las rutas de Laravel y el token CSRF
var picExt;
var piclastExt = '';
var mylastTime;
var myTime = 0;

$(document).ready(function(){
	if (!document.getElementById('photo')) {
		return;
	}
	new AjaxUpload('#photo', {
		action: '{{ route('admin.promocion.news.upload') }}',
		onSubmit : function(file , ext){
			if (ext && /^(jpg|png|jpeg|gif|swf)$/i.test(ext)){
				mylastTime = myTime;
				piclastExt = picExt;
				picExt = ext;
				myTime = new Date().getTime();
				this.setData({
					'_token': '{{ csrf_token() }}',
					'ext': picExt,
					'time' : myTime,
					'lastTime' : mylastTime,
					'lastExt' : piclastExt,
					'title' : $("#title").val()
				});
			} else {
				alert ('jpg png jpeg gif以外のファイルをアップロード出来ません');
				return false;
			}
		},
		onComplete : function(file, ext){
			$("#pic_name").remove();
			$("#form1").append("<input type=\"hidden\" name=\"pic_name\" id=\"pic_name\" value=\""+myTime+"\" />");
			$('#gazou').load("{{ route('admin.promocion.news.picture') }}?ext=" + picExt + "&t="+myTime);
		}
	});
});
</script>
@endsection

@section('content')
@if ($requestedCd)
<x-ui.card title="新着情報管理">
<form method="post" name="form1" id="form1" class="form" action="{{ route('admin.promocion.news.store') }}" onsubmit="return submitChk()">
@csrf

<x-ui.section title="新着管理情報" :level="3">
<div class="grid gap-4">
<x-ui.field label="タイトル" for="title" class="mb-0">
<input type="text" name="title" id="title" class="writeArea ui-input" maxlength="200" value="{{ $editing?->title }}" />
</x-ui.field>

<x-ui.field label="画像" class="mb-0">
	<div id="gazou" class="mb-2 text-[13px] text-muted">アップロード画像サイズは横幅75ピクセルに最適化されます。</div>
		<p id="photo">&nbsp;</p><input type="hidden" name="pic_name" id="pic_name" value="{{ $picName }}" />
		{{ \App\Support\LegacyHtml::tooltip(13) }}
</x-ui.field>
</div>
</x-ui.section>

<div class="mt-5 flex justify-end border-t border-line pt-4">
<x-ui.button variant="primary" type="submit" name="enter" id="revise" value="この内容で修正する" icon="check">この内容で修正する</x-ui.button>
<input type="hidden" name="act" id="act" value="up" />
<input type="hidden" name="cd" id="cd" value="{{ $editing?->cd }}" />
</div>

</form>
</x-ui.card>
@endif

@if ($news->isNotEmpty())
<x-ui.card title="新着情報一覧" :description="'最新から' . $news->count() . '件の該当結果を表示しています。'" flush>
<x-ui.table>
<x-slot:head>
  <tr>
    <th scope="col">No</th>
    <th scope="col">タイトル</th>
    <th scope="col">プレビュー</th>
    <th scope="col">修正・削除</th>
  </tr>
</x-slot:head>
@foreach ($news as $row)
  <tr>
    <td class="text-muted">{{ $row->cd }}</td>
    <td>{{ $row->title }}</td>
    <td>@if ($previews[$row->cd])<a href="{{ $previews[$row->cd] }}" class="text-accent-fg underline">--</a>@endif</td>
    <td>
<div class="flex gap-1">
<x-ui.button size="sm" :href="route('admin.promocion.news.index', ['cd' => $row->cd])" icon="pencil">修正</x-ui.button>
<x-ui.button size="sm" variant="danger" href="javascript:void(0)" onclick="submitChk2({{ $loop->iteration }}); return false;">削除</x-ui.button>
</div>
<form method="post" name="form_{{ $loop->iteration }}" id="form_{{ $loop->iteration }}" class="displayNone" action="{{ route('admin.promocion.news.destroy') }}">
@csrf
<input type="hidden" name="delete_flg" value="del">
<input type="hidden" name="cd" value="{{ $row->cd }}">
<input type="submit" name="delete" class="btn" value="削除する">
</form></td>
  </tr>
@endforeach
</x-ui.table>
</x-ui.card>
@else
<x-ui.card title="新着情報一覧"><x-ui.empty icon="inbox" title="新着情報は登録されていません。" /></x-ui.card>
@endif
@endsection
