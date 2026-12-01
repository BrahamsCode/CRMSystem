{{--
    オススメ管理 (system/category6/user_hp/recommend.php): formulario de alta (o de modificación con ?cd=)
    y lista paginada con 表示 / 修正 / 削除.

    CONTRATO DE DATOS
        $menuName         string  tb_mobile_navi cd = 9 con mb_convert_kana('KV') (legacy $tb_mobile_navi_target_name)
        $recommendation   Recommendation|null  la オススメ en modificación (disp_flg = '1'), null en alta
        $editing          bool    llegó ?cd= (el legacy decide 修正/登録 por $_REQUEST['cd'], exista o no)
        $formVisible      bool    cKengen 1016 nivel 2 (alta) o 3 (modificación) o master; si no, style="display: none;"
                                  y, a diferencia del legacy, el formulario no se imprime (tampoco su AjaxUpload)
        $canEdit          bool    cKengen 1016 nivel 3 o master (checkbox 表示, botón 修正, 表示情報を更新)
        $canDelete        bool    cKengen 1016 nivel 4 o master (botón 削除 y el form_delete oculto)
        $showShopSelect   bool    master y más de una tienda: <select name="tb_shop_cd">; si no, nombre + hidden
        $shops            Collection<Shop>  tb_shop disp_flg <> '9' ORDER BY cd (cd, kaishamei)
        $sessionShopCd    int|null, $sessionShopName string  tienda de la sesión
        $imageUrl         string|null  imagen actual en modificación (<cd>_big si existe)
        $applicationUseFlg bool   admin_master.application_use_flg = 1: muestra 「アプリへのプッシュ通知」
        $pager            array   LegacyPageControl::paginate (items = Recommendation, kensu 10 por defecto)
        $service          RecommendationService  (listImage, articleLink, shopLabel para cada fila)
        $siteName         string  (MypageServiceProvider)

    Texto (CONVENCIONES §4): se guarda con LegacyText::input() (get_form2 de recommend_register.php), así que
    title/link/naiyou/pic_link/disp_date se imprimen con {!! !!}, como el legacy.

    Diferencias con el legacy: no está el bloque SNS連携 (SNS fuera de alcance); el JS de staff_entry.js
    va en línea con las URL de las rutas y el _token (AjaxUpload envía un <form> en un iframe, sin jQuery).
--}}
@extends('layouts.legacy')

@section('title', $menuName . '管理 - ' . $siteName)

@section('menu', 'mypage')

{{-- El legacy usa $useLatestJquery = true (inc/head.php): jQuery 1.11.2 + jQuery UI 1.11.4 --}}
@section('jquery', 'jquery-1.11.2.min.js')
@section('jquery_ui', 'jquery-ui-1.11.4.min.js')

@section('js')
<script type="text/javascript">
$(document).ready(function() {
	$(".accordionBlock").each(function(i, elm){
		$(elm).accordion({ active: 1 })
	});
	$(".ac1").accordion({ active: 0 });
});

function submitChk () {
	if(document.form1.news_naiyou.value == ""){
		alert("内容が空白です。\n\n内容をご記入下さい。");
		return false;
	}else{

		var flg = confirm ( "この内容で登録してもよろしいですか？\n\n書き直す場合は['キャンセル']ボタンを押して下さい");
		return flg;

	}
}

function submitChk2 (val) {
	var element = eval("document.form_delete");

	var flg = confirm ( "削除してもよろしいですか？\n\n削除しない場合は['キャンセル']ボタンを押して下さい");

	if(flg){
		element.cd.value = val;
		element.submit();
	}
}

function deletePic() {
	var disp = $("#revise").val();
	var conf = confirm("削除してもよろしいですか？\n\r※【"+disp+"】ボタンをクリックしてから反映されます。");
	if (conf) {
		$("#gazou").html('');
		$("#pic_name").remove();
		$("#form1").append('<input type="hidden" name="pic_name" id="pic_name" value="delete" />');
	}
}
</script>

@if ($formVisible)
<script type="text/javascript" src="{{ asset('legacy/system/js/ajaxupload-3.5.js') }}"></script>
{{-- js/staff_entry.js con las URL de las rutas y el _token --}}
<script type="text/javascript">
var picExt;
var piclastExt = '';

var mylastTime;

if(myTime == undefined){
	var myTime = 0;
}

$(document).ready(function(){
	new AjaxUpload('#photo', {
		action: '{{ route('legacy.mypage.recommend-upload') }}',

		onSubmit : function(file , ext){

			if (ext && /^(jpg|png|jpeg|gif)$/.test(ext)){

				mylastTime = myTime;

				piclastExt = picExt;

				picExt = ext;

				today = new Date();

				myTime = today.getTime();

				mytitle = $("#title").val();

				mynumber = $("#bangou").val();

				mynaiyou = $("#naiyou").val();

				mykigen = $("#kigen").val();

				this.setData({

					'_token': '{{ csrf_token() }}',

					'ext': picExt,

					'time' : myTime,

					'lastTime' : mylastTime,

					'lastExt' : piclastExt,

					'title' : mytitle,

					'number' : mynumber,

					'naiyou' : mynaiyou,

					'kigen' : mykigen

				});

			} else {

				alert ('jpg png jpeg gif以外のファイルをアップロード出来ません');

				return false;

			}

		},

		onComplete : function(file, ext){

			$("#pic_name").remove();

			$("#form1").append("<input type=\"hidden\" name=\"pic_name\" id=\"pic_name\" value=\""+myTime+"\" />");

			$('#gazou').load("{{ route('legacy.mypage.recommend-temp-picture') }}?ext=" + picExt + "&t="+myTime, function() {
				$('#gazou').append('<button type="button" class="ui-btn ui-btn--danger ui-btn--sm" onclick="deletePic();">画像添付解除</button>');
			});

			$('#zip_search').click();

		}

	});

});
</script>
@endif
@endsection

@section('content')
@php
    // 日付: hoy, o el disp_date (Y/m/d) de la オススメ en modificación
    $dateParts = explode('/', (string) ($recommendation->disp_date ?? ''));
    [$year, $month, $day] = ($dateParts[0] ?? '') !== ''
        ? [(int) $dateParts[0], (int) ($dateParts[1] ?? 1), (int) ($dateParts[2] ?? 1)]
        : [(int) date('Y'), (int) date('n'), (int) date('j')];
    // create_num_options: valores < 10 con cero delante
    $pad = fn (int $n) => $n < 10 ? '0' . $n : (string) $n;
    $linkType = ($recommendation->link_type ?? '') !== '' ? $recommendation->link_type : 'http://';
    $hidden = ($recommendation->hyouji_flg ?? null) === '9';
@endphp
<div class="cnt-page">
<x-ui.page-header :title="$menuName . '管理'" />

@if ($formVisible)
<form method="post" name="form1" id="form1" class="form" action="{{ route('admin.mypage.recommendations.store') }}" onsubmit="return submitChk()">
@csrf
<x-ui.card :title="$menuName . '情報登録'" :description="$menuName . '情報管理'">

<x-ui.field label="登録店舗" for="tb_shop_cd">
@if ($showShopSelect)
		<select name="tb_shop_cd" id="tb_shop_cd" class="ui-select">
		@if ($recommendation?->tb_shop_cd)<option value="{{ $recommendation->tb_shop_cd }}"  >{{ $shops->firstWhere('cd', $recommendation->tb_shop_cd)?->kaishamei }}</option>@endif
		<option value="">全店舗</option>
		@foreach ($shops as $shop)
<option value="{{ $shop->cd }}"  >{{ $shop->kaishamei }}</option>
		@endforeach
		</select>
@else
		<p class="cnt-static">{{ $sessionShopName }}</p>
		<input type="hidden" name="tb_shop_cd" id="tb_shop_cd" value="{{ $sessionShopCd }}" />
@endif
</x-ui.field>

<x-ui.field label="表示フラグ">
<div class="cnt-options">
<x-ui.radio name="hyouji_flg" id="hyouji_flg1" class="checkBtn" value="" label="表示" :checked="! $hidden" />
<x-ui.radio name="hyouji_flg" id="hyouji_flg2" class="checkBtn" value="9" label="非表示" :checked="$hidden" />
</div>
</x-ui.field>

<x-ui.field label="日付" for="news_year">
<div class="cnt-date">
		<select name="news_year" id="news_year" class="ui-select" aria-label="年">
		@for ($i = min((int) date('Y'), $year); $i <= max((int) date('Y') + 1, $year); $i++)
<option value="{{ $pad($i) }}"@if ($i == $year) selected @endif>{{ $pad($i) }}</option>
		@endfor
		</select><span>年</span>
		<select name="news_month" class="ui-select" aria-label="月">
		@for ($i = 1; $i <= 12; $i++)
<option value="{{ $pad($i) }}"@if ($i == $month) selected @endif>{{ $pad($i) }}</option>
		@endfor
		</select><span>月</span>
		<select name="news_day" class="ui-select" aria-label="日">
		@for ($i = 1; $i <= 31; $i++)
<option value="{{ $pad($i) }}"@if ($i == $day) selected @endif>{{ $pad($i) }}</option>
		@endfor
		</select><span>日</span>
</div>
</x-ui.field>

<x-ui.field label="タイトル" for="title">
	<input type="text" name="title" id="title" class="ui-input" value="{!! $recommendation->title ?? '' !!}" />
</x-ui.field>

<x-ui.field label="リンク先" for="link" help="※タイトルがリンクになります。タイトルが無い場合はリンクが反映されません。">
	<script type="text/javascript">
	$(document).ready(function(){
		$('#link_type').change(function(){
			$('#link_type_text').html($(this).val());
		});
	});
	</script>
	<div class="cnt-inline">
	<select name="link_type" id="link_type" class="ui-select" aria-label="リンクの形式">
	<option value="http://"@if ($linkType === 'http://') selected="selected"@endif>URL</option>
	<option value="tel:"@if ($linkType === 'tel:') selected="selected"@endif>電話番号</option>
	<option value="mailto:"@if ($linkType === 'mailto:') selected="selected"@endif>メールアドレス</option>
	</select>
	<span id="link_type_text" class="cnt-prefix">{{ $linkType }}</span>
	<input type="text" name="link" id="link" class="ui-input" value="{!! $recommendation->link ?? '' !!}" inputmode="url" />
	</div>
</x-ui.field>

<x-ui.field label="内容" for="news_naiyou" help="※表示される機種の画面幅は多種多様ですので、横幅に依存した文章にはご注意ください。">
		<textarea name="news_naiyou" id="news_naiyou" class="ui-textarea" rows="6">
{!! $recommendation->naiyou ?? '' !!}</textarea>
</x-ui.field>

<x-ui.field label="画像">
	<div id="gazou" class="cnt-thumb">
	@if ($imageUrl !== null)
	<img src="{{ $imageUrl }}" alt="お勧め" /><button type="button" class="ui-btn ui-btn--danger ui-btn--sm" onclick="deletePic();">画像添付解除</button>
	@endif
	</div>
	<span id="photo" class="ui-btn" role="button" tabindex="0">画像を選択する</span><input type="hidden" name="pic_name" id="pic_name" value="" />
	@include('admin.mypage.partials.image-tooltip')
	<p class="ui-field__help">※アップロード画像サイズは横幅240ピクセルに最適化されます。</p>
</x-ui.field>

<x-ui.field label="画像用リンク" for="pic_link" help="[ 注意事項 ] ※画像が設定されている場合のみ、入力された値が利用されます。">
	<input type="text" name="pic_link" id="pic_link" value="{!! $recommendation->pic_link ?? '' !!}" class="ui-input">
</x-ui.field>
@if ($applicationUseFlg)
<x-ui.field label="アプリへのプッシュ通知">
<div class="cnt-options">
	<x-ui.radio name="push" value="1" label="ON" />
	<x-ui.radio name="push" value="0" label="OFF" :checked="true" />
</div>
</x-ui.field>
@else
	<input type="hidden" name="push" value="0">
@endif

<x-slot:footer>
@if ($editing)
<input type="hidden" name="act" id="act" value="up" />
<input type="hidden" name="cd" id="cd" value="{{ $recommendation?->cd }}" />
<x-ui.button variant="primary" type="submit" name="enter" id="revise" value="この内容で修正する">この内容で修正する</x-ui.button>
@else
<input type="hidden" name="act" id="act" value="new" />
<x-ui.button variant="primary" type="submit" name="enter" id="revise" value="この内容で登録する">この内容で登録する</x-ui.button>
@endif
</x-slot:footer>
</x-ui.card>
</form>
@endif

@if ($pager['total'] > 0)
<form name="update_hyouji_flg" method="post" action="{{ route('admin.mypage.recommendations.index') }}">
@csrf
<x-ui.card :title="$menuName . '情報一覧'" flush>
<x-ui.table>
<x-slot:head>
		<tr>
			<th scope="col" class="is-num">No</th>
			<th scope="col">日付</th>
			<th scope="col">内容</th>
			<th scope="col">登録店舗</th>
			<th scope="col">表示</th>
			<th scope="col">修正・削除</th>
		</tr>
</x-slot:head>
@foreach ($pager['items'] as $row)
@php
    [$imagePath, $bigPath] = $service->listImage($row);
    $link = $service->articleLink($row->link_type, $row->link);
    $shopLabel = $service->shopLabel($row);
@endphp
		<tr>
			<td class="is-num">{{ $row->cd }}</td>
			<td class="cnt-nowrap">{!! $row->disp_date !!}</td>
			<td>
			<div class="cnt-article">
		@if ($imagePath !== null)<a href="{{ $bigPath }}" target="_blank" class="cnt-article__img"><img src="{{ $imagePath }}?pcc={{ time() }}" width="75" alt="" /></a>@endif
			<div class="cnt-article__body">
                <span class="cnt-muted">{!! $row->disp_date !!}</span>
		<strong>@if ($link !== '')<a href="{!! $link !!}" target="_blank">{!! $row->title !!}</a>@else{!! $row->title !!}@endif</strong>
			<span class="cnt-muted">{!! nl2br($row->naiyou) !!}</span></div>
			</div></td>
			<td>{{ $shopLabel ?? '全店舗' }}</td>
			<td>
			@if ($canEdit)
				<input type="checkbox" name="hyouji_flg_array[{{ $row->cd }}]" aria-label="表示 {{ $row->cd }}"@if ($row->hyouji_flg !== '9') checked @endif />
				<input type="hidden" name="update_cd[]" value="{{ $row->cd }}" />
			@else
				@if ($row->hyouji_flg !== '9')<x-ui.badge variant="success">表示中</x-ui.badge>@else<x-ui.badge>非表示</x-ui.badge>@endif
			@endif
			</td>
			<td>
			<div class="cnt-actions">
			@if ($canEdit)<x-ui.button size="sm" icon="pencil" :href="route('admin.mypage.recommendations.index', ['cd' => $row->cd])">修正</x-ui.button>@endif
			@if ($canDelete)<x-ui.button size="sm" variant="danger" icon="trash" :onclick="'submitChk2(' . $row->cd . '); return false;'">削除</x-ui.button>@endif
			</div>
			</td>
		</tr>
@endforeach
</x-ui.table>
@if ($canEdit)
<x-slot:footer>
<x-ui.button variant="primary" type="submit" value="表示情報を更新">表示情報を更新</x-ui.button>
</x-slot:footer>
@endif
</x-ui.card>

<input type="hidden" name="kensu" id="kensu" value="{{ $pager['kensu'] }}" />
<input type="hidden" name="page" id="page" value="{{ $pager['page'] }}" />
<input type="hidden" name="update_hyouji_flg" id="update_hyouji_flg" value="update" />
</form>

@if ($canDelete)
<form method="post" name="form_delete" id="form_delete" class="displayNone" action="{{ route('admin.mypage.recommendations.destroy') }}">
@csrf
<input type="hidden" name="delete_flg" id="delete" class="btn" value="del">
<input type="hidden" name="cd" class="btn" value="">
<input type="submit" name="delete" id="delete" class="btn" value="削除する">
</form>
@endif

@include('admin.mypage.partials.page-control', ['pageUrl' => route('admin.mypage.recommendations.index')])
@else
<x-ui.card><x-ui.empty icon="inbox" title="データがありません。" /></x-ui.card>
@endif
</div>
@endsection
