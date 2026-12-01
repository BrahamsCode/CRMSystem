{{-- Legacy: system/category1/customer/csv_export.php (CSVエクスポート, sin enlace en el menú).
     Variables:
       $tables  array<string, string>: tabla => descripción (CustomerCsvExporter::DUMP_TABLES)
       $error   string: 「データがありません。」 o 「不正アクセス！！！」 del último POST ('' = ninguno)
     Diferencias: el legacy calculaba $error pero no lo pintaba; aquí sale bajo el título. Sin Flash
     (AC_RunActiveContent.js) y sin <title> con nombre ($title vacío en el legacy).
     UI moderna (S4 en préstamo de S2): x-ui.card/table/alert; mismos formularios (act=export, table). --}}
@extends('layouts.legacy')

@section('menu', 'clientes')
@section('title', 'CSVエクスポート - ' . $siteName)

@section('content')
<x-ui.card title="CSVエクスポート" class="max-w-4xl" flush>
@if ($error !== '')
<x-ui.alert variant="danger" class="m-4">{{ $error }}</x-ui.alert>
@endif
<x-ui.table>
@foreach ($tables as $tableName => $tableDesc)
	<tr>
		<td><div>{{ $tableDesc }}</div><div class="font-mono text-xs text-muted break-all">{{ $tableName }}</div></td>
		<td class="w-px text-right whitespace-nowrap">
			<form method="POST" action="{{ route('admin.clientes.table-export.download') }}">
				@csrf
				<input type="hidden" name="act" value="export" />
				<input type="hidden" name="table" value="{{ $tableName }}" />
				<x-ui.button type="submit" size="sm" icon="download" value="エクスポート">エクスポート</x-ui.button>
			</form>
		</td>
	</tr>
@endforeach
</x-ui.table>
</x-ui.card>
@endsection
