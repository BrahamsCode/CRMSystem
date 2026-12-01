{{-- Legacy: system/category1/customer/customer_search.php (来店処理).
     Variables:
       $errorMsg    string: error de validación ('' si no hay)
       $registered  bool|null: null = sin envío; true = visita registrada; false = no registrada (intervalo)
       $registId    string: 会員番号 enviado --}}
@extends('layouts.legacy')

@section('menu', 'clientes')
@section('title', '来店処理 - ' . app(\App\Services\Nucleo\LegacyUi::class)->siteName())

@section('css')
<style type="text/css">

input[name=regist],
input[name=regist_id]{
	font-size: 30px;
}

</style>
@endsection

@section('js')
<script type="text/javascript">
$(document).ready(function(){

	setTimeout(function() {
		$("input[name=regist_id]").focus();
	}, 0);

});
</script>
@endsection

@section('content')
<x-ui.card title="来店処理" class="max-w-xl">
@if ($errorMsg !== '')
<x-ui.alert variant="danger" class="mb-4">{{ $errorMsg }}</x-ui.alert>
@elseif ($registered === true)
<x-ui.alert variant="success" class="mb-4">来店処理しました。</x-ui.alert>
@elseif ($registered === false)
<x-ui.alert variant="danger" class="mb-4">来店処理できませんでした。インターバルなどをご確認ください。</x-ui.alert>
@endif

<form action="{{ route('admin.clientes.visits.store') }}" method="post" class="flex flex-wrap items-end gap-3">
	@csrf
	<x-ui.input name="regist_id" id="regist_id" label="会員番号" :value="$registId" autofocus inputmode="numeric" class="w-56" />
	<x-ui.button variant="primary" type="submit" name="regist" value="登録" icon="check">登録</x-ui.button>
</form>
</x-ui.card>
@endsection
