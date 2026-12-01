{{-- Legacy: system/category1/inc/customer_detail.php (entrada: system/category1/customer/customer_detail.php con $window_type = "ALL").
     Mecánica de pestañas igual que el legacy: send_tab(n) envía #send_tab_form y la página se recarga con ?tab=N;
     la pestaña se incluye en servidor (@include de tabs/tabN). tab vacío o inexistente → tabs/tab1 (detail_tab.php).
     Variables:
       $customer               modelo tb_customer (columnas legacy) + atributo shoukaisha_name ('【id】  name' del 紹介者)
       $tab                    string: '' | número de pestaña | 'custom' (ya validado como el legacy: /^(\d{1,2}|custom)?$/)
       $searchCateCd           string: search_cate_cd de la petición (pestaña personalizada activa)
       $relatedFeaturesConfig  array: explode('<>', admin_master.related_features) (cd = 1)
       $packages               array<string,bool>: módulos activos que muestran pestañas:
                               raiten (来店履歴管理), coupon (マイクーポン管理), album (マイアルバム管理), point (ポイント管理),
                               stamp (スタンプ管理), kounyu (購買履歴), yoyaku (tb_base_system cd 9 予約管理)
       $searchCates            colección tb_search_cate (category = 'category1', disp_flg <> 9, hyouji_flg = 1, orden rank): cd, name
       $karuteTabLabel         string: manageWord('カルテ', 'c1_customer_detail[カルテ]')
       $appLayoutMode          int: contents_master mycolle/app_layout_mode (1 → pestaña 有料会員状況)
       $popup                  bool: true = ficha abierta como ventana (legacy sin $window_type = "ALL": sin menú y con botón 閉じる)
       $isTablet               bool: tableta Android (閉じる llama a roid.windowClose())
       $shopList               array cd => kaishamei de tb_shop (disp_flg != 9), común a varias pestañas
       $isMaster               bool: el staff es master
       + las variables de cada pestaña (ver el comentario inicial de tabs/tabN).
     session('restoreError'): el 復元 no se hizo porque otro socio ya usa el correo (customer_recover_confirm.php). --}}
@extends(($popup ?? false) ? 'layouts.legacy-popup' : 'layouts.legacy')

@section('menu', 'clientes')
@section('wrapClass', 'customerDetail')
@section('title', '顧客登録情報 - ' . app(\App\Services\Nucleo\LegacyUi::class)->siteName())

@section('css')
{{-- 2011.10.24 ohno 入力補助プラグイン追加 --}}
<link rel="stylesheet" type="text/css" href="{{ asset('legacy/system/plugin/myflexselect/myFlexSelect.css') }}" />
@endsection

@section('js')
<script type="text/javascript" src="{{ asset('legacy/system/plugin/myflexselect/myFlexSelect.js') }}"></script>
<script type="text/javascript" src="{{ asset('legacy/system/js/jquery.maskedinput-1.2.2.js') }}"></script>

<script type="text/javascript">

var no_digit = /\D/g;

function replace_value(data) {
	data.value = data.value.replace(no_digit, '');
}

function numbersonly(myfield, e, dec)
{
	var key;
	var keychar;

	if (window.event)
	   key = window.event.keyCode;
	else if (e)
	   key = e.which;
	else
	   return true;
	keychar = String.fromCharCode(key);

	// control keys
	if ((key==null) || (key==0) || (key==8) ||
	    (key==9) || (key==13) || (key==27) )
	   return true;

	// numbers
	else if ((("0123456789").indexOf(keychar) > -1))
	   return true;

	// decimal point jump
	else if (dec && (keychar == "."))
	   {
	   myfield.form.elements['dec'].focus();
	   return false;
	   }
	else
	   return false;
}
// #################### 数字のみを入力するファンクション 終 ####################

function submitChk (target) {
	var mess;
	if (typeof(target.delete_flg) != "undefined" && target.delete_flg.value == "recover") {
		mess = "復元";
	} else {
		mess = "削除";
	}


	jConfirm( mess+"してもよろしいですか？\n\n"+mess+"しない場合は['キャンセル']ボタンを押して下さい", mess, function(ret){
		if (ret) {
			target.submit();
		} else {
			return false;
		}
	});

}

function submitChk2 () {
	jConfirm( "カード関連付けを解除してもよろしいですか？\n\n解除しない場合は['キャンセル']ボタンを押して下さい", "カード関連付け削除", function(ret){
		if (ret) {
			document.felica_separate.submit();
		} else {
			return false;
		}
	});
}

{{-- ********************************** スタンプ管理用 ********************************** --}}
function stamp_submitChk () {
	if ($("#stamp_count_subtract").val() != '') {

		jConfirm( "スタンプ処理してもよろしいですか？\n\n実行しない場合は['キャンセル']ボタンを押して下さい", "スタンプ処理", function(ret){

			if (ret) {
				var stamp_count_subtract = $("#stamp_count_subtract").val();
				var stamp_kaiin_cd = $("#stamp_kaiin_cd").val();
				var shouhi_action = $("#shouhi_action").val();
				var oshirase_mail = $("#oshirase_mail:checked").val();
				$.get("/system/category1/inc/stamp_use_register.php?stamp_count_subtract="+stamp_count_subtract+"&kaiin_cd="+stamp_kaiin_cd+"&shouhi_action="+shouhi_action+"&oshirase_mail="+oshirase_mail, function(data){
					send_tab('3', '');
				});
			}

		});

	} else {
		return false;
	}
}

{{-- ********************************** 来店履歴管理用 ********************************** --}}
function raiten_submitChk () {

	jConfirm( "来店履歴処理してもよろしいですか？\n\n実行しない場合は['キャンセル']ボタンを押して下さい", "来店履歴処理", function(ret){

		if (ret) {
			var yy = $("#raiten_y").val();
			var mm = $("#raiten_m").val();
			var dd = $("#raiten_d").val();
			var hh = $("#raiten_h").val();
			var ii = $("#raiten_i").val();
			var raiten_kaiin_cd = $("#raiten_kaiin_cd").val();
			var raiten_shop_cd = $("#raiten_shop_cd").val();
			var raiten_action = $("#raiten_action").val();
			var raiten_count = $("#raiten_count").val(); // 2012.11.01【大野】来店履歴一括登録機能を追加実装
			$.get("/system/category1/inc/raiten_register.php?yy="+yy+"&mm="+mm+"&dd="+dd+"&hh="+hh+"&ii="+ii+"&raiten_shop_cd="+raiten_shop_cd+"&kaiin_cd="+raiten_kaiin_cd+"&raiten_action="+raiten_action+"&raiten_count="+raiten_count, function(data){
				send_tab('4', '');
			});
		}

	});
}

function raiten_delete(raiten_cd) {
	var flg;

	jConfirm( "来店履歴を削除してもよろしいですか？\n\n実行しない場合は['キャンセル']ボタンを押して下さい", "来店履歴削除", function(ret){

		if (ret) {
			var raiten_kaiin_cd = $("#raiten_kaiin_cd").val();
			var raiten_action = '来店履歴削除';
			$.get("/system/category1/inc/raiten_register.php?raiten_cd="+raiten_cd+"&kaiin_cd="+raiten_kaiin_cd+"&raiten_action="+raiten_action, function(data){
				send_tab('4', '');
			});
		}

	});
}

{{-- ********************************** ポイント管理用 ********************************** --}}
function point_submitChk () {
	if ( $("#point_qty").val() != '' && $("#point_action_type").val() != '' ) {

		jConfirm( "ポイント処理してもよろしいですか？\n\n実行しない場合は['キャンセル']ボタンを押して下さい", "ポイント処理", function(ret){

			if (ret) {
				var point_qty = $("#point_qty").val();
				var point_action_type = $("#point_action_type").val();
				var point_kaiin_cd = $("#point_kaiin_cd").val();
				$.get("/system/category1/inc/point_register.php?point_qty="+point_qty+"&point_action_type="+point_action_type+"&kaiin_cd="+point_kaiin_cd, function(data){
					if (data == "") return false;
					var resp = data.split("<>");
					send_tab('8', '');
				});
			}

		});

	} else {
		return false;
	}
}

{{-- ********************************** スタンプ管理用 ********************************** --}}
function stamp_submitChk2 () {
	if ( $("#stamp_qty").val() != '' && $("#stamp_action_type").val() != '' ) {

		jConfirm( "スタンプ処理してもよろしいですか？\n\n実行しない場合は['キャンセル']ボタンを押して下さい", "スタンプ処理", function(ret){

			if (ret) {
				var stamp_qty = $("#stamp_qty").val();
				var stamp_action_type = $("#stamp_action_type").val();
				var stamp_kaiin_cd = $("#stamp_kaiin_cd").val();

				var oshirase_mail_flg = ( $("#oshirase_mail").attr("checked") == true ) ? 1 : 0 ;

				$.get("/system/category1/inc/stamp_register.php?stamp_qty="+stamp_qty+"&stamp_action_type="+stamp_action_type+"&kaiin_cd="+stamp_kaiin_cd+"&oshirase_mail_flg="+oshirase_mail_flg, function(data){
					if (data == "") return false;
					var resp = data.split("<>");
					send_tab('10', '');
				});
			}

		});

	} else {
		return false;
	}
}

@if (session('restoreError'))
$(document).ready(function() {
	alert("すでに再登録されたメールアドレスが存在するため復元できません。");
});
@endif

function send_tab(tabNo, search_cate_cd) {
	document.send_tab_form.tab.value = tabNo;
	document.send_tab_form.search_cate_cd.value = search_cate_cd;
	document.send_tab_form.submit();
}

</script>
@endsection

@section('content')
@php
    $rfc = $relatedFeaturesConfig ?? [];
    // Vista de la pestaña: '' → tab1 (detail_tab.php); 'custom' → custom; N → tabN si existe, si no tab1 (como el is_file del legacy)
    $tabView = $tab === 'custom' ? 'custom' : 'tab' . ($tab === '' ? '1' : $tab);
    if (! view()->exists('admin.clientes.tabs.' . $tabView)) {
        $tabView = 'tab1';
    }
    // Botones hacia pantallas de otras tareas (edición, カルテ, álbum, registros…): '#' mientras su ruta no exista
    $pendingRoute = fn (string $name, mixed $params = []) => \Illuminate\Support\Facades\Route::has($name) ? route($name, $params) : '#';
    // Ventana emergente: se conserva al cambiar de pestaña y en los formularios
    $popupInput = ($popup ?? false) ? '<input type="hidden" name="wintype" value="no_headers" />' : '';

    // Pestañas en el orden del legacy: [n de send_tab, search_cate_cd, texto, activa]. Sin @can: el legacy no filtra
    // las pestañas por kengen, solo por módulo activo y related_features.
    $tabs = [['', '', '顧客情報', $tab == '']];
    if (($rfc[2] ?? '') == '' && ($packages['raiten'] ?? false)) $tabs[] = ['4', '', '来店履歴', $tab == '4'];
    if ($packages['coupon'] ?? false) $tabs[] = ['6', '', 'マイクーポン', $tab == '6'];
    if ($packages['album'] ?? false) $tabs[] = ['7', '', 'マイアルバム', $tab == '7'];
    if (($rfc[1] ?? '') != '1' && ($packages['point'] ?? false)) $tabs[] = ['8', '', 'ポイント', $tab == '8'];
    if (($rfc[2] ?? '') != '') $tabs[] = ['9', '', $karuteTabLabel, $tab == '9'];
    if (($rfc[1] ?? '') != '2' && ($packages['stamp'] ?? false)) $tabs[] = ['10', '', 'スタンプ', $tab == '10'];
    foreach ($searchCates as $searchCate) {
        if (($rfc[2] ?? '') != '' && $rfc[2] == $searchCate->cd) continue;
        $tabs[] = ['custom', (string) $searchCate->cd, $searchCate->name, $searchCate->cd == $searchCateCd];
    }
    if ($packages['kounyu'] ?? false) $tabs[] = ['11', '', '購買履歴', $tab == '11'];
    if ($packages['yoyaku'] ?? false) $tabs[] = ['12', '', '予約状況', $tab == '12'];
    $tabs[] = ['13', '', '紹介実績', $tab == '13'];
    if (($appLayoutMode ?? 0) === 1) $tabs[] = ['14', '', '有料会員状況', $tab == '14'];
@endphp
<div class="customerTabArea ui-tabs mb-4">
{{-- send_tab() recarga la ficha con ?tab=N (como el legacy): botones con el estilo de x-ui.tabs, no paneles ocultos --}}
<div class="ui-tabs__list" role="tablist">
@foreach ($tabs as [$tabNo, $cateCd, $label, $active])
<button type="button" class="ui-tabs__tab" role="tab" aria-selected="{{ $active ? 'true' : 'false' }}" onclick="send_tab('{{ $tabNo }}','{{ $cateCd }}'); return false;">{{ $label }}</button>
@endforeach
</div>

{{-- El legacy enviaba este formulario por POST a sí mismo; aquí GET a la ficha (?kaiin_cd=&tab=&search_cate_cd=), sin efectos secundarios --}}
<form method="get" class="displayNone" name="send_tab_form" id="send_tab_form" action="{{ route('admin.clientes.show', $customer->cd) }}">
	<input type="hidden" name="kaiin_cd" id="kaiin_cd" value="{{ $customer->cd }}" />
	<input type="hidden" name="tab" id="tab" value="" />
	<input type="hidden" name="search_cate_cd" id="search_cate_cd" value="" />
	{!! $popupInput !!}
</form>
<!-- / div.customerTabArea END --></div>

{{-- モジュールテンプレートを読み込む. Las pestañas ya migradas traen sus x-ui.card; el resto va dentro de .contents (puente) --}}
@if (in_array($tabView, ['tab1', 'tab2', 'tab3', 'tab4', 'tab5', 'tab6', 'tab7', 'tab8', 'tab9', 'tab10', 'tab11', 'tab12', 'tab13', 'tab14', 'custom'], true))
@include('admin.clientes.tabs.' . $tabView)
@else
<div class="contents">
@include('admin.clientes.tabs.' . $tabView)
</div>
@endif

<div class="mt-4 flex flex-wrap items-center justify-center gap-3">
@can('kengen', [1001, 3])
@if ($customer->disp_flg != 9) {{-- 修正ボタン --}}
<form method="get" name="form1" id="form1" action="{{ $pendingRoute('admin.clientes.edit', $customer->cd) }}">
<x-ui.button variant="primary" type="submit" name="enter" id="enter" icon="pencil" value="顧客情報を修正する">顧客情報を修正する</x-ui.button>
<input type="hidden" name="kaiin_cd" id="kaiin_cd" value="{{ $customer->cd }}" />
</form>
@endif
@endcan

@can('kengen', [1001, 4])
@if ($customer->disp_flg != '1') {{-- 削除・復元ボタン --}}
<form method="post" name="form2" id="form2" action="{{ route('admin.clientes.restore', $customer->cd) }}">
@csrf
{!! $popupInput !!}
<x-ui.button name="delete" id="delete" value="顧客情報を復元する" onclick="submitChk(document.form2);">顧客情報を復元する</x-ui.button>
<input type="hidden" name="delete_flg" id="delete_flg" value="recover">
<input type="hidden" name="customer_cd" id="customer_cd" value="{{ $customer->cd }}">
</form>
@else
<form method="post" name="form2" id="form2" action="{{ route('admin.clientes.destroy', $customer->cd) }}">
@csrf
@method('DELETE')
{!! $popupInput !!}
<x-ui.button variant="danger" name="delete" id="delete" icon="trash" value="顧客情報を削除する" onclick="submitChk(document.form2);">顧客情報を削除する</x-ui.button>
<input type="hidden" name="delete_flg" id="delete_flg" value="del">
<input type="hidden" name="customer_cd" id="customer_cd" value="{{ $customer->cd }}">
</form>
@endif
@endcan

@if ($popup ?? false)
<x-ui.button variant="ghost" name="close_window" value="閉じる" :onclick="($isTablet ?? false) ? 'roid.windowClose()' : 'javascript:window.close();'">閉じる</x-ui.button>
@endif
</div>
@endsection
