{{-- Legacy: system/category1/customer/csv_import.php (CSVインポート).
     Variables:
       $result  array|null: resultado del último POST (added, updated: int; error: string), null = sin importar
     Diferencias: el legacy pintaba el resultado en la respuesta del POST; aquí se redirige (PRG) y se pinta igual.
     El botón Flash (AdobeAIR) de la plantilla no se reproduce; el <title> del legacy no tenía nombre ($title vacío).
     UI moderna (S4 en préstamo de S2): x-ui.card/field/alert; sin el <style> del legacy (.rankTbl… no se usaban aquí). --}}
@extends('layouts.legacy')

@section('menu', 'clientes')
@section('title', 'CSVインポート - ' . $siteName)

@section('js')
<script type="text/javascript">
$(document).ready(function(){
	$(".ac1").accordion('option', 'active', 0);
});
</script>
@endsection

@section('content')
<x-ui.card title="CSVインポート" class="max-w-3xl">
<x-slot:actions>
<form action="{{ route('legacy.clientes.csv-template') }}" method="post">
	@csrf
	<x-ui.button type="submit" name="enter" id="enter" icon="download" value="テンプレートファイルをダウンロード">テンプレートファイルをダウンロード</x-ui.button>
</form>
</x-slot:actions>

@if ($result)
<div class="mb-4 flex flex-col gap-2">
@if ($result['added'] > 0)<x-ui.alert variant="info">{{ $result['added'] }}件 追加しました。</x-ui.alert>@endif
@if ($result['updated'] > 0)<x-ui.alert variant="info">{{ $result['updated'] }}件 更新しました。</x-ui.alert>@endif
@if ($result['error'] !== '')<x-ui.alert variant="danger">{{ $result['error'] }}</x-ui.alert>@endif
</div>
@endif

<form action="{{ route('admin.clientes.import.store') }}" method="post" class="form" id="import_form" enctype="multipart/form-data">
	@csrf
	<x-ui.field label="CSVファイル" for="csvFile">
		<input type="file" name="csvFile" id="csvFile" accept=".csv,text/csv" class="block text-sm">
	</x-ui.field>
	<input type="hidden" name="act" id="act" value="import" />
</form>

<x-slot:footer>
<x-ui.button variant="primary" type="submit" form="import_form" name="enter" id="reivse" value="インポートを実行する">インポートを実行する</x-ui.button>
</x-slot:footer>
</x-ui.card>
@endsection
