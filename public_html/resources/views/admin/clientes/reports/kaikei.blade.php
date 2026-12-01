{{-- Legacy: system/category1/shukei/point1.php y stamp1.php (+ *_search.php): 【会計金額】集計, ventana sin menú.
     Variables: $kind ('point' | 'stamp'), $meta (CustomerReportService::applyVisitFilters), $blocks (list: key, value,
       members, visits, kaikei [合計, 平均, 最大, 最小] ya formateados en 円),
       + las de partials/visit-search-form. 差引会計 y 消費ポイント/スタンプ estaban comentados en el legacy: solo sale 会計. --}}
@extends('layouts.legacy-popup')

@section('title', 'トップ -総合業務管理システム-')

@section('css')
@include('admin.clientes.reports.partials.head')
@endsection

@section('content')
<div class="space-y-4">

<h1 class="font-heading text-lg font-semibold text-ink">【会計金額】集計</h1>

@include('admin.clientes.reports.partials.visit-search-form', ['formCd' => null])

<p class="text-sm text-muted">※本集計は、カルテツールにより入力されたデータを元に算出しています。</p>
<h2 class="font-heading text-base font-semibold text-ink">【会計金額】{{ $meta['rirekiTitle'] . $meta['title'] . $meta['titleB'] }}集計</h2>
@if (count($blocks) > 0)
@foreach ($blocks as $block)
<x-ui.card :title="(string) ($in['cond'] ?? '') !== '' ? (string) $block['key'] : null">
<x-slot:actions>
@include('admin.clientes.reports.partials.type-links')
</x-slot:actions>
<dl class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6">
<div class="rounded-ctl bg-surface2 px-3 py-2"><dt class="text-xs text-muted">顧客数</dt><dd class="font-heading text-lg font-semibold tnum">{{ $block['members'] }}</dd></div>
<div class="rounded-ctl bg-surface2 px-3 py-2"><dt class="text-xs text-muted">顧客延べ数</dt><dd class="font-heading text-lg font-semibold tnum">{{ $block['visits'] }}</dd></div>
@foreach ($block['kaikei'] as $label => $value)
<div class="rounded-ctl bg-surface2 px-3 py-2"><dt class="text-xs text-muted">会計 {{ $label }}</dt><dd class="font-heading text-lg font-semibold tnum">{{ $value }}</dd></div>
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
