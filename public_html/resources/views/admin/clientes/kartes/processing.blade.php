{{-- Legacy: system/category1/inc/karute_register.php: pantalla 「登録中です。」 que vuelve a la ficha (pestaña カルテ,
     karute_cd de la カルテ registrada) con meta Refresh de 1 s.
     Variables:
       $popup      bool: ventana emergente (sin menú), versión inc/ del legacy
       $detailUrl  string: ficha a la que vuelve (kaiin_cd, tab, from=reg, karute_cd) --}}
@extends(($popup ?? false) ? 'layouts.legacy-popup' : 'layouts.legacy')

@section('menu', 'clientes')
@section('title', 'カルテ 新規登録')

@section('css')
<meta http-equiv="Refresh" content="1; URL={{ $detailUrl }}">
@endsection

@section('js')
@include('admin.clientes.partials.ac')

<script type="text/javascript">
$(document).ready(function() {

	$(".ac4").accordion('option', 'active', 0);

});
</script>
@endsection

@section('content')
@include('admin.clientes.partials.processing-card', ['title' => 'カルテ 新規登録', 'message' => '登録中です。'])
@endsection
