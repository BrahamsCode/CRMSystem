{{--
    Legacy: system/category1/karute_menu/karute_new.php (売上データ作成).
    Variables:
      $shopCd    ?int              tienda (master: ?shop=; si no, la de la sesión); null = sin elegir
      $isMaster  bool              rank master: selector de tiendas
      $shops     Collection<Shop>  opciones de make_shop_options() (solo master)
--}}
@extends('layouts.legacy')

@section('title', '売上データ作成 - ' . $siteName)

@section('menu', 'clientes')

@section('css')
<link href="{{ asset('legacy/system/category1/karute_menu/css/karute_frm.css') }}" rel="stylesheet" type="text/css" media="all" />
<link href="{{ asset('legacy/system/css/jquery.alerts.css') }}" rel="stylesheet" type="text/css" media="all" />
<link href="{{ asset('legacy/system/css/colorbox.css') }}" rel="stylesheet" type="text/css" media="all" />
@endsection

@section('js')
<script type="text/javascript" src="{{ asset('legacy/system/js/jquery.alerts.js') }}"></script>
<script type="text/javascript" src="{{ asset('legacy/system/js/jquery.colorbox.js') }}?v={{ filemtime(public_path('legacy/system/js/jquery.colorbox.js')) }}"></script>
<script type="text/javascript" src="{{ asset('legacy/system/js/ajaxupload-3.5.js') }}"></script>

<script type="text/javascript">
<!--

$(document).ready(function() {

	$(".ac4").accordion('option', 'active', 0);

	//店舗選択 -------------------------------------------------------------------------------

	$("#shop").change(function(){

		document.shop_select.submit();

	});

});

-->
</script>
@endsection

@section('content')
<x-ui.card title="売上データ作成">
@if ($isMaster)
<form action="{{ route('admin.ventas.sales.create') }}" method="get" name="shop_select" class="mb-4 flex flex-wrap items-center gap-3">
<select name="shop" id="shop">
@include('admin.ventas.partials.shop_options', ['selected' => $shopCd])
</select>
<span class="text-sm text-muted">※登録・閲覧したい店舗を選択してください。</span>
</form>
@endif

@if ($shopCd)
<div id="karteForm">
@php $formOpenJs = 'window.open(' . \Illuminate\Support\Js::from(route('admin.ventas.sales.form', ['shop' => $shopCd])) . ", '売上データ作成', 'menubar=no, toolbar=no, scrollbars=yes');"; @endphp
<x-ui.button variant="primary" size="lg" icon="receipt" :onclick="$formOpenJs" name="karteFormOpen" id="karteFormOpen" value="　　売上データ作成フォームを開く　　">売上データ作成フォームを開く</x-ui.button>
<!--■□■ /#karteForm ■□■--></div>
@endif
</x-ui.card>
@endsection
