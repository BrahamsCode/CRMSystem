{{-- Legacy: system/category1/shukei/customerDataOutPut.php (csv出力管理画面, ventana emergente de 集計ツール).
     Variables:
       $total             visitas que entran en la búsqueda (0 si no se acaba de buscar, como el legacy)
       $limits            opciones de 件づつ (100, 250, 500, 1000, 2500, 5000)
       $csvLimit          tamaño de bloque elegido; $csvLimitSelected: llegó csv_limit en la petición
       $viewPage          número de botones de bloque ((int)(total / límite) + 1; 0 sin búsqueda)
       + las de CustomerSearchForm::viewData() para partials/search_set1 y partials/search_custom_set1
         ($filters = búsqueda guardada en sesión, $searchItems, $shops, $customSearchCategories…)
--}}
@extends('layouts.legacy-popup')

@section('title', 'トップ -総合業務管理システム-')

@section('css')
<link href="{{ asset('legacy/system/category3/css/colorbox.css') }}" rel="stylesheet" type="text/css" media="all" />
<link rel="stylesheet" type="text/css" href="{{ asset('legacy/system/plugin/ui-datepicker/ui.datepicker.css') }}" />
<link rel="stylesheet" type="text/css" href="{{ asset('legacy/system/plugin/myflexselect/myFlexSelect.css') }}" />
@endsection

@section('js')
<script type="text/javascript" src="{{ asset('legacy/system/category3/js/jquery.colorbox.js') }}?v={{ filemtime(public_path('legacy/system/category3/js/jquery.colorbox.js')) }}"></script>
<script type="text/javascript" src="{{ asset('legacy/system/plugin/ui-datepicker/ui.datepicker-ja.js') }}"></script>
<script type="text/javascript" src="{{ asset('legacy/system/plugin/ui-datepicker/gcalendar-holidays.js') }}"></script>
<script type="text/javascript" src="{{ asset('legacy/system/plugin/myflexselect/myFlexSelect.js') }}"></script>
<script type="text/javascript" src="{{ asset('legacy/system/js/scrollsmoothly.js') }}"></script>
@endsection

@section('content')
<div class="space-y-4">
<div>
<h1 class="font-heading text-lg font-semibold text-ink">csv出力管理画面 ( 来店履歴抽出数 : {{ $total }}件 )</h1>
<p class="mt-1 text-sm text-muted">※顧客項目表示数やカルテの数により、ダウンロードに時間がかかる場合がございます。
　その場合は、分割してのダウンロードをおすすめいたします。</p>
</div>

<x-ui.card title="csv出力">

<form action="{{ route('admin.clientes.reports.visit-csv') }}" method="post" class="form">
@csrf
<input type="hidden" name="mode" value="search" />

@include('admin.clientes.partials.search_set1')

@include('admin.clientes.partials.search_custom_set1')

<div class="mt-4 flex flex-wrap items-center gap-2 text-sm">
<select name="csv_limit" class="max-w-full">
@foreach ($limits as $limit)
<option value="{{ $limit }}" @selected($csvLimitSelected && $csvLimit === $limit)>{{ $limit }}</option>
@endforeach
</select><span>件づつCSVファイルに出力する。</span>
</div>
<div class="mt-4 flex flex-wrap gap-3">
<x-ui.button variant="primary" type="submit" id="enter" value="検索" icon="search">検索</x-ui.button>
</div>
</form>

<form action="{{ route('admin.clientes.reports.visit-csv') }}" method="post" class="mt-3">
@csrf
<input type="hidden" name="mode" value="search_clear" />
<x-ui.button type="submit" id="enter" value="検索条件クリア" icon="x">検索条件クリア</x-ui.button>
</form>

<form action="{{ route('admin.clientes.reports.visit-csv.download') }}" method="post" style="display:none">
@csrf
<input type="hidden" name="mode" value="csv" />
<x-ui.button type="submit" name="enter" id="enter" :value="$total . '件(全件)をcsvファイルで出力'">{{ $total }}件(全件)をcsvファイルで出力</x-ui.button>
</form>
</x-ui.card>

@if ($viewPage && $total)
<x-ui.card title="検索結果 : CSVファイル取得ボタン">
<div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-3 [&_div]:m-0">
@for ($i = 0; $i < $viewPage; $i++)
@php
    $startStr = $csvLimit * $i + 1;
    $endStr = min($csvLimit * ($i + 1), $total);
@endphp
@if ($endStr >= $startStr)
<form action="{{ route('admin.clientes.reports.visit-csv.download') }}" method="post">
@csrf
<input type="hidden" name="mode" value="csv" />
<input type="hidden" name="page" value="{{ $i }}" />
<input type="hidden" name="view" value="{{ $csvLimit }}" />
<x-ui.button type="submit" name="enter" id="enter" icon="download" block :value="$startStr . '件～' . $endStr . '件をcsvファイルで出力'">{{ $startStr }}件～{{ $endStr }}件をcsvファイルで出力</x-ui.button>
</form>
@endif
@endfor
</div>
</x-ui.card>
@endif

</div>
@endsection
