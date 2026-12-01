{{-- Legacy: system/category1/inc/customer_new_confirm.php (rama sin errores: pantalla de confirmación).
     La rama con errores del legacy (re-pintar el formulario con class="Ng") la cubre form.blade.php con $errors
     tras fallar la validación de admin.clientes.confirm.
     Variables:
       $customer          Customer|null  null en alta; en edición el cliente (destino de admin.clientes.update)
       $data              array  datos enviados ya normalizados como el legacy ($data_array): teléfonos sin guiones,
                          mes/día de fechas con 2 dígitos, name/name_kana unidos con espacio en modo 姓/名 y name = 'ゲスト' si vacío,
                          name_kana en katakana, searchKaiin_cd/searchKaiin_name, campos personalizados form{cd}…, act, customer_cd, kaiin_cd…
                          (sin _token ni _method). Se reenvían todos como campos ocultos.
       $shops             colección de tb_shop (cd, kaishamei) visibles para el usuario
       $staffName         nombre del 指名担当者 elegido (null si no eligió); la fila sale si $data trae la clave tb_staff_cd
       $imeiEnabled       bool  checkImeiItem()
       $reminderEnabled   bool  tb_base_system cd IN (9,11) activo
       $customerGroupName nombre de tb_customer_group del cd elegido (o null)
       $raitenDoukiName   nombre de tb_raiten_douki_master del cd elegido (o null)
       $customCategories  categorías de campos personalizados (ver partials/custom_fields)
       $menuItems         filas de tb_yoyaku_koumoku_master para campos 'メニュー項目' (opcional)
       $siteName          nombre del sitio para el <title> --}}
@use('App\Services\Customers\LegacyPlain')
@extends('layouts.legacy')

@php
    $act = $data['act'] ?? ($customer ? 'up' : 'new');
    $d = fn (string $key) => $data[$key] ?? null;
    $pageTitle = $act === 'new' ? '顧客新規登録' : '顧客登録情報 修正';
    $shopNames = collect($shops)->pluck('kaishamei', 'cd');
    $kojinBirth = $d('kojin_birth_y').'/'.$d('kojin_birth_m').'/'.$d('kojin_birth_d');
    $daihyoushaBirth = $d('daihyousha_birth_y').'/'.$d('daihyousha_birth_m').'/'.$d('daihyousha_birth_d');
    $houjinSetsuritsu = $d('houjin_setsuritsu_y').'/'.$d('houjin_setsuritsu_m').'/'.$d('houjin_setsuritsu_d');
    // Campos que se reenvían ocultos (el legacy reenviaba todo $data_array)
    $hiddenData = collect($data)->except(['_token', '_method']);
@endphp

@section('menu', 'clientes')
@section('title'){{ $pageTitle }} - {{ $siteName ?? '' }}@endsection

@section('css')
<link href="{{ asset('legacy/system/css/colorbox.css') }}" rel="stylesheet" type="text/css" media="all" />
<style type="text/css">


#kojinOption,
#houjinOption {
	display: none;
}


</style>
@endsection

@section('js')
@include('admin.clientes.partials.ac')
<script type="text/javascript" src="{{ asset('legacy/system/js/jquery.colorbox.js') }}?v={{ filemtime(public_path('legacy/system/js/jquery.colorbox.js')) }}"></script>

<script type="text/javascript" src="{{ asset('legacy/system/category1/inc/js/search_kaiin.js') }}"></script>

<script type="text/javascript">
$(document).ready(function() {

	$(".ac1").accordion('option', 'active', 0);
	$("#zip").mask("9999999",{placeholder:""});

	$("#zip_search").click(function() {
		$("#add").attr("value","")
		zip = $("#zip").attr("value");
		{{-- 住所検索: misma URL del legacy (el legacy usaba "zip.php" relativo a /system/category1/customer/) --}}
		$.getJSON("/system/category1/customer/zip.php",{
						zip: zip
		}, change_addr)
	});

@if ($d('searchKaiin_cd') && $d('searchKaiin_name'))
	setMember({{ Js::from((string) $d('searchKaiin_cd')) }}, {{ Js::from((string) $d('searchKaiin_name')) }});
@endif

	$('#kojin_birth_y,#kojin_birth_m,#kojin_birth_d').change(ageCheck);

	ageCheck();

});

// 生年月日から年齢を自動計算して表示 ==============================================================
// 2012.05.30 大野 要望を受け仕様追加。
function ageCheck() {

	var yy = $('input[name="kojin_birth_y"]').val() + '';
	var mm = $('input[name="kojin_birth_m"]').val() + '';
	var dd = $('input[name="kojin_birth_d"]').val() + '';

	var age = '';

	if (( yy == "" || mm == "" || dd == "" ) || ( yy.match(/[^0-9]/g) || mm.match(/[^0-9]/g) || dd.match(/[^0-9]/g) )) {

		$('#ageDisplay').empty();
		return false;

	} else {

		mm = ("0"+mm).substr(-2);
		dd = ("0"+dd).substr(-2);

		age = calculateAge( yy+'-'+mm+'-'+dd );

	}

	$('#ageDisplay').empty().html('（満&nbsp;'+age+'&nbsp;歳）');

}

function calculateAge( birthday ) {

	var today = new Date();

	today = today.getFullYear()*10000+today.getMonth()*100+100+today.getDate();
	birthday = parseInt(birthday.replace(/-/g,''));

	return(Math.floor((today-birthday)/10000));

} // END --- function calculateAge( birthday )

</script>


<script type="text/javascript" src="{{ asset('legacy/system/js/jquery.maskedinput-1.2.2.js') }}"></script>

<script type="text/javascript">


function change_addr(data) {
		$("#pref").attr("value",data.zip_name);
		$("#add").attr("value",data.town_name);
		$("#add_kana").attr("value",data.town_name_kana);
}

</script>
@endsection

@section('content')
<x-ui.card :title="$pageTitle . ' 確認'">

<fieldset class="mb-6 min-w-0">
<legend class="mb-3 font-heading text-base font-semibold text-ink">顧客情報</legend>
<div class="grid grid-cols-1 gap-x-6 gap-y-4 sm:grid-cols-2">
		<div>
		<div class="mb-1 block text-xs font-medium text-muted">会員番号</div>
		<div>{{ $d('id') }}</div>
	</div>
	<div>
		<div class="mb-1 block text-xs font-medium text-muted">管理番号</div>
		<div>{{ $d('kanri_id') }}</div>
	</div>
	<div>
		<div class="mb-1 block text-xs font-medium text-muted">登録店舗</div>
		<div>{{ LegacyPlain::text($shopNames[$d('tb_shop_cd')] ?? '') }}</div>
	</div>

	<!--		
	<div>
		<div class="mb-1 block text-xs font-medium text-muted">登録年月日</div>
		<div>{{ $d('touroku') }}</div>
	</div>
 -->
		
	<div class="col-span-full">
		<div class="mb-1 block text-xs font-medium text-muted">個人・法人</div>
		<div>{{ $d('type') }}</div>
	</div>

		<div class="col-span-full">
		<div class="mb-1 block text-xs font-medium text-muted"><small>フリガナ</small></div>
		<div><small>{{ $d('name_kana') }}</small></div>
	</div>

		<div class="col-span-full">
		<div class="mb-1 block text-xs font-medium text-muted">名前</div>
		<div>{{ $d('name') }}</div>
	</div>

		<p class="col-span-full mt-2 border-b border-line pb-1 font-heading text-sm font-semibold text-ink">住所</p>
	<div class="col-span-full">
		<div class="mb-1 block text-xs font-medium text-muted">郵便番号</div>
		<div>@can('kengen', [9, 1]){{ $d('zip') }}@else*******@endcan</div>
	</div>

		<div class="col-span-full">
		<div class="mb-1 block text-xs font-medium text-muted">都道府県</div>
		<div>@can('kengen', [10, 1]){{ $d('pref') }}@else****@endcan</div>
	</div>

		<div class="col-span-full">
		<div class="mb-1 block text-xs font-medium text-muted">市区町村(カナ)</div>
		<div>@can('kengen', [11, 1]){{ $d('add_kana') }}@else**********@endcan</div>
	</div>

		<div class="col-span-full">
		<div class="mb-1 block text-xs font-medium text-muted">市区町村</div>
		<div>@can('kengen', [14, 1]){{ $d('add') }}@else**********@endcan</div>
	</div>

		<div class="col-span-full">
		<div class="mb-1 block text-xs font-medium text-muted">丁目・番地</div>
		<div>@can('kengen', [15, 1]){{ $d('add_number') }}@else*******@endcan</div>
	</div>

		<div class="col-span-full">
		<div class="mb-1 block text-xs font-medium text-muted"><small>マンション・ビル名(カナ)</small></div>
		<div><small>@can('kengen', [12, 1]){{ $d('add_build_kana') }}@else**********@endcan</small></div>
	</div>

		<div class="col-span-full">
		<div class="mb-1 block text-xs font-medium text-muted">マンション・ビル名</div>
		<div>@can('kengen', [13, 1]){{ $d('add_build') }}@else**********@endcan</div>
	</div>

		<p class="col-span-full mt-2 border-b border-line pb-1 font-heading text-sm font-semibold text-ink">連絡先</p>
	<div>
		<div class="mb-1 block text-xs font-medium text-muted">電話番号</div>
		<div>@can('kengen', [18, 1]){{ $d('tel') }}@else**********@endcan</div>
	</div>
	<div>
		<div class="mb-1 block text-xs font-medium text-muted">FAX番号</div>
		<div>@can('kengen', [19, 1]){{ $d('fax') }}@else**********@endcan</div>
	</div>

		<div class="col-span-full">
		<div class="mb-1 block text-xs font-medium text-muted">メールアドレス1</div>
		<div>@can('kengen', [20, 1]){{ $d('email1') }}@else**********@endcan</div>
	</div>

		<div class="col-span-full">
		<div class="mb-1 block text-xs font-medium text-muted">メールアドレス2</div>
		<div>@can('kengen', [21, 1]){{ $d('email2') }}@else**********@endcan</div>
	</div>

@if (array_key_exists('tb_staff_cd', $data))
	{{-- 2010.03.10 マルティン 指名担当者 --}}
		<div class="col-span-full">
		<div class="mb-1 block text-xs font-medium text-muted">指名担当者</div>
		<div>@if ($d('tb_staff_cd') != ''){{ LegacyPlain::text($staffName) }}@else&nbsp;@endif</div>
	</div>

@endif

		<div class="col-span-full">
		<div class="mb-1 block text-xs font-medium text-muted">紹介者</div>
		<div>{{ $d('searchKaiin_name') }}</div>
	</div>

</div>
</fieldset>
<!--基本情報table start-->



<!--個人用追加入力table start-->
<div id="kojinOption" @if ($d('type') == '個人')class="!block"@endif>

<fieldset class="mb-6 min-w-0">
<legend class="mb-3 font-heading text-base font-semibold text-ink">個人情報</legend>
<div class="grid grid-cols-1 gap-x-6 gap-y-4 sm:grid-cols-2">
		<div>
		<div class="mb-1 block text-xs font-medium text-muted">生年月日</div>
		<div>@can('kengen', [23, 1]){{ $kojinBirth }}@else****/**/**@endcan
		@can('kengen', [23, 1])<span id="ageDisplay"></span>@else（満&nbsp;**&nbsp;歳@endcan</div>
	</div>
	<div>
		<div class="mb-1 block text-xs font-medium text-muted">性別</div>
		<div>@can('kengen', [24, 1]){{ $d('kojin_sex') }}@else*****@endcan</div>
	</div>
	<div>
		<div class="mb-1 block text-xs font-medium text-muted">血液型</div>
		<div>@can('kengen', [25, 1]){{ $d('kojin_bloodtype') }}@else*****@endcan</div>
	</div>

		<div class="col-span-full">
		<div class="mb-1 block text-xs font-medium text-muted">携帯電話番号</div>
		<div>@can('kengen', [26, 1]){{ $d('kojin_mobile') }}@else**********@endcan</div>
	</div>

@if ($imeiEnabled)
		<div class="col-span-full">
		<div class="mb-1 block text-xs font-medium text-muted">IMEI</div>
		<div>@can('kengen', [51, 1]){{ $d('imei') }}@else**********@endcan</div>
	</div>

@endif
		<div class="col-span-full">
		<div class="mb-1 block text-xs font-medium text-muted">個人メールアドレス</div>
		<div>@can('kengen', [27, 1]){{ $d('kojin_mail') }}@else**********@endcan</div>
	</div>

		<div class="col-span-full">
		<div class="mb-1 block text-xs font-medium text-muted"><small>勤務先 名前(カナ)</small></div>
		<div>@can('kengen', [29, 1]){{ $d('kinmusaki_name_kana') }}@else**********@endcan</div>
	</div>


		<div class="col-span-full">
		<div class="mb-1 block text-xs font-medium text-muted"><small>職業</small></div>
		<div>@can('kengen', [28, 1]){{ $d('job') }}@else*****@endcan</div>
	</div>


		<div class="col-span-full">
		<div class="mb-1 block text-xs font-medium text-muted">勤務先 名前</div>
		<div>@can('kengen', [30, 1]){{ $d('kinmusaki_name') }}@else**********@endcan</div>
	</div>

		<div class="col-span-full">
		<div class="mb-1 block text-xs font-medium text-muted">勤務先 業種</div>
		<div>@can('kengen', [31, 1]){{ $d('kinmusaki_gyoushu') }}@else*****@endcan</div>
	</div>

		<div>
		<div class="mb-1 block text-xs font-medium text-muted">勤務先 電話番号</div>
		<div>@can('kengen', [32, 1]){{ $d('kinmusaki_tel') }}@else**********@endcan</div>
	</div>
	<div class="col-span-full">
		<div class="mb-1 block text-xs font-medium text-muted">勤務先 ファックス番号</div>
		<div>@can('kengen', [33, 1]){{ $d('kinmusaki_fax') }}@else**********@endcan</div>
	</div>

</div>
</fieldset>
</div>
<!--個人用追加入力table end-->






<!--法人用追加入力table start-->
<div id="houjinOption" @if ($d('type') == '法人')class="!block"@endif>

<fieldset class="mb-6 min-w-0">
<legend class="mb-3 font-heading text-base font-semibold text-ink">法人情報</legend>
<div class="grid grid-cols-1 gap-x-6 gap-y-4 sm:grid-cols-2">
		<div>
		<div class="mb-1 block text-xs font-medium text-muted">設立年月日</div>
		<div>{{ $houjinSetsuritsu }}</div>
	</div>
	<div>
		<div class="mb-1 block text-xs font-medium text-muted">資本金</div>
		<div>{{ $d('houjin_shihon') }}</div>
	</div>

		<div class="col-span-full">
		<div class="mb-1 block text-xs font-medium text-muted"><small>代表者(カナ)</small></div>
		<div>{{ $d('daihyousha_name_kana') }}</div>
	</div>

		<div class="col-span-full">
		<div class="mb-1 block text-xs font-medium text-muted">代表者 名前</div>
		<div>{{ $d('daihyousha_name') }}</div>
	</div>

		<div>
		<div class="mb-1 block text-xs font-medium text-muted">代表者 生年月日</div>
		<div>{{ $daihyoushaBirth }}</div>
	</div>
	<div>
		<div class="mb-1 block text-xs font-medium text-muted">代表者 性別</div>
		<div>{{ $d('daihyousha_sex') }}</div>
	</div>

		<div class="col-span-full">
		<div class="mb-1 block text-xs font-medium text-muted">業種</div>
		<div>{{ $d('houjin_gyoushu') }}</div>
	</div>

		<div class="col-span-full">
		<div class="mb-1 block text-xs font-medium text-muted">部署</div>
		<div>{{ $d('houjin_busho') }}</div>
	</div>

		<div class="col-span-full">
		<div class="mb-1 block text-xs font-medium text-muted"><small>担当者 名前(カナ)</small></div>
		<div>{{ $d('tantou_name_kana') }}</div>
	</div>

		<div class="col-span-full">
		<div class="mb-1 block text-xs font-medium text-muted">担当者 名前</div>
		<div>{{ $d('tantou_name') }}</div>
	</div>

		<div>
		<div class="mb-1 block text-xs font-medium text-muted">担当者 電話番号</div>
		<div>{{ $d('tantou_tel') }}</div>
	</div>
	<div>
		<div class="mb-1 block text-xs font-medium text-muted">担当者 ファックス番号</div>
		<div>{{ $d('tantou_fax') }}</div>
	</div>

		<div class="col-span-full">
		<div class="mb-1 block text-xs font-medium text-muted">担当者 メールアドレス</div>
		<div>{{ $d('tantou_mail') }}</div>
	</div>

</div>
</fieldset>
</div>
<!--法人用追加入力table end-->

<!--販促用情報table start-->
<fieldset class="mb-6 min-w-0">
<legend class="mb-3 font-heading text-base font-semibold text-ink">販促用情報</legend>

<div class="grid grid-cols-1 gap-x-6 gap-y-4 sm:grid-cols-2">
		<div>
		<div class="mb-1 block text-xs font-medium text-muted">メールマガジン配信有無</div>
		<div>@if ((float) $d('mailmaga_flg') == 1)配信する@elseif ((float) $d('mailmaga_flg') == 0)配信しない@elseif ((float) $d('mailmaga_flg') == 9)不達配信@endif</div>
	</div>
	<div>
		<div class="mb-1 block text-xs font-medium text-muted">アドレス区分</div>
		<div>{{ $d('mailmaga_email_type') }}</div>
	</div>


@if ($reminderEnabled)
		<div class="col-span-full">
		<div class="mb-1 block text-xs font-medium text-muted">予約リマインダーメール配信有無</div>
		<div>{{ $d('stop_yoyaku_reminder_mail_flg') == '1' ? '配信しない' : '配信する' }}</div>
	</div>

@endif

		<div>
		<div class="mb-1 block text-xs font-medium text-muted">顧客グループ</div>
		<div>{{ $customerGroupName }}</div>
	</div>
	<div>
		<div class="mb-1 block text-xs font-medium text-muted">新規来店動機</div>
		<div>{{ $raitenDoukiName }}</div>
	</div>


		<div class="col-span-full">
		<div class="mb-1 block text-xs font-medium text-muted">備考</div>
		<div>{{ $d('bikou') }}</div>
	</div>

</div>
</fieldset>
<!--販促用情報table end-->




@include('admin.clientes.partials.custom_fields', ['categories' => $customCategories, 'values' => $data, 'mode' => 'confirm', 'menuItems' => $menuItems ?? []])




<fieldset class="mb-6 min-w-0">
<legend class="mb-3 font-heading text-base font-semibold text-ink">ログイン</legend>
<div class="grid grid-cols-1 gap-x-6 gap-y-4 sm:grid-cols-2">
  	<div>
		<div class="mb-1 block text-xs font-medium text-muted">ID</div>
		<div>@can('kengen', [1, 1]){{ $d('id') }}@else**********@endcan</div>
	</div>

  	<div>
		<div class="mb-1 block text-xs font-medium text-muted"><label for="bikou">パスワード</label></div>
		<div>@can('kengen', [2, 1]){{ $d('login_pass') }}@else**********@endcan</div>
	</div>

</div>
</fieldset>



<div class="flex flex-wrap justify-center gap-3 pt-2">

{{-- 書き直す: vuelve al formulario con los mismos datos (equivale al POST con "modoru" a customer_new.php) --}}
<form method="post" action="{{ route('admin.clientes.rewrite') }}">
@csrf
@include('admin.clientes.partials.hidden_fields', ['fields' => $hiddenData])

<x-ui.button type="submit" name="modoru" value="書き直す" icon="pencil">書き直す</x-ui.button>
</form>

<form method="post" action="{{ $customer ? route('admin.clientes.update', $customer->cd) : route('admin.clientes.store') }}">
@csrf
@if ($customer)
@method('PUT')
@endif
@include('admin.clientes.partials.hidden_fields', ['fields' => $hiddenData])

<input type="hidden" name="touroku_kubun" value="{{ $d('touroku_kubun') }}">

<x-ui.button variant="primary" type="submit" name="enter" id="enter" value="この内容で登録する" icon="check">この内容で登録する</x-ui.button>


</form>

</div>
</x-ui.card>
@endsection
