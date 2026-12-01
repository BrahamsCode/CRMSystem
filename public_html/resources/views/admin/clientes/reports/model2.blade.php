{{-- Legacy: system/category1/shukei/model2.php (+ model2_search.php): 【<campo>】集計 de un campo numérico, ventana sin menú.
     Variables: $form (CustomField: cd, name, unit), $meta (CustomerReportService::applyVisitFilters), $blocks (list: key, value,
       stats [顧客数, 顧客延べ数, 合計, 平均, 最大, 最小] ya formateados),
       + las de partials/visit-search-form. La メール y el gráfico estaban comentados en el legacy. --}}
@extends('layouts.legacy-popup')

@section('title', 'トップ -総合業務管理システム-')

@section('css')
@include('admin.clientes.reports.partials.head')
@endsection

@section('content')
<div class="space-y-4">

<h1 class="font-heading text-lg font-semibold text-ink">【{{ $form->name }}】集計</h1>

@include('admin.clientes.reports.partials.visit-search-form', ['formCd' => $form->cd])

<h2 class="font-heading text-base font-semibold text-ink">【{{ $form->name }}】{{ $meta['rirekiTitle'] . $meta['title'] . $meta['titleB'] }}集計</h2>
@if (count($blocks) > 0)
@foreach ($blocks as $block)
<x-ui.card :title="(string) ($in['cond'] ?? '') !== '' ? (string) $block['key'] : null">
<x-slot:actions>
@include('admin.clientes.reports.partials.type-links')
</x-slot:actions>
<dl class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6">
@foreach ($block['stats'] as $label => $value)
<div class="rounded-ctl bg-surface2 px-3 py-2"><dt class="text-xs text-muted">{{ $label }}</dt><dd class="font-heading text-lg font-semibold tnum">{{ $value }}</dd></div>
@endforeach
</dl>
</x-ui.card>
@endforeach
@include('admin.clientes.reports.partials.mail-form')
@else
<x-ui.empty icon="inbox" title="該当データがありません。" />
@endif

</div>
@endsection
