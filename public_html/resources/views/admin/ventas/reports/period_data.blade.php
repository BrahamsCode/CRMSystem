{{--
    Legacy: system/category1/karute_menu/ajax_report.php (resultado de 日報・週報・月報, fragmento HTML).
    Variables:
      $shopName     ?string  kaishamei de la tienda (null = 全店舗)
      $periodLabel  string   'Y/m/d' o 'Y/m/d ～ Y/m/d'
      $days         array    [business_date => [price_total, discount, other_discount, buai, keihi]] (orden del legacy)
      $staff        array    [スタッフ名 => [price_total, discount, other_discount, buai]]
      $totals       array    price_total, discount, other_discount, buai, keihi
      $junRieki     float    純利益 = 売上 - (割引 + その他の割引 + 経費)
      $araRieki     float    粗利 = 純利益 - スタッフ歩合
--}}
@use('App\Services\Customers\LegacyPlain')
<x-ui.card :title="($shopName ?? '全店舗') . '　' . $periodLabel . 'の集計'" class="mt-4">

@if (count($days) > 0)
<div class="reportBox space-y-3">
<div class="flex flex-wrap items-stretch gap-2">
<div class="min-w-40 flex-1 rounded-card border border-line bg-surface p-3"><p class="text-xs font-medium text-muted">売上</p><p class="mt-1 whitespace-nowrap font-heading text-lg font-semibold tnum">{{ number_format($totals['price_total']) }}円</p></div>
<span class="self-center px-1 font-heading text-xl font-semibold text-muted" aria-hidden="true">-</span>
<div class="min-w-40 flex-1 rounded-card border border-line bg-surface p-3"><p class="text-xs font-medium text-muted">割引</p><p class="mt-1 whitespace-nowrap font-heading text-lg font-semibold tnum">{{ number_format($totals['discount']) }}円</p></div>
<span class="self-center px-1 font-heading text-xl font-semibold text-muted" aria-hidden="true">-</span>
<div class="min-w-40 flex-1 rounded-card border border-line bg-surface p-3"><p class="text-xs font-medium text-muted">その他の割引</p><p class="mt-1 whitespace-nowrap font-heading text-lg font-semibold tnum">{{ number_format($totals['other_discount']) }}円</p></div>
<span class="self-center px-1 font-heading text-xl font-semibold text-muted" aria-hidden="true">-</span>
<div class="min-w-40 flex-1 rounded-card border border-line bg-surface p-3"><p class="text-xs font-medium text-muted">経費</p><p class="mt-1 whitespace-nowrap font-heading text-lg font-semibold tnum">{{ number_format($totals['keihi']) }}円</p></div>
<span class="self-center px-1 font-heading text-xl font-semibold text-muted" aria-hidden="true">=</span>
<div class="min-w-40 flex-1 rounded-card border border-line bg-surface p-3"><p class="text-xs font-medium text-muted">純利益</p><p class="mt-1 whitespace-nowrap font-heading text-lg font-semibold tnum">{{ number_format($junRieki) }}円</p></div>
</div>
<div class="flex flex-wrap items-stretch gap-2">
<div class="min-w-40 flex-1 rounded-card border border-line bg-surface p-3"><p class="text-xs font-medium text-muted">純利益</p><p class="mt-1 whitespace-nowrap font-heading text-lg font-semibold tnum">{{ number_format($junRieki) }}円</p></div>
<span class="self-center px-1 font-heading text-xl font-semibold text-muted" aria-hidden="true">-</span>
<div class="min-w-40 flex-1 rounded-card border border-line bg-surface p-3"><p class="text-xs font-medium text-muted">スタッフ歩合</p><p class="mt-1 whitespace-nowrap font-heading text-lg font-semibold tnum">{{ number_format($totals['buai']) }}円</p></div>
<span class="self-center px-1 font-heading text-xl font-semibold text-muted" aria-hidden="true">=</span>
<div class="min-w-40 flex-1 rounded-card border border-line bg-surface p-3"><p class="text-xs font-medium text-muted">粗利</p><p class="mt-1 whitespace-nowrap font-heading text-lg font-semibold tnum">{{ number_format($araRieki) }}円</p></div>
</div>
</div>

<x-ui.section title="売上" :level="3" class="mt-6">
<x-ui.table>
<x-slot:head>  <tr>
    <th scope="col">日付</th>
    <th scope="col">売上</th>
    <th scope="col">割引</th>
    <th scope="col">その他の割引</th>
    <th scope="col">経費</th>
    <th scope="col">純利益</th>
    <th scope="col">スタッフ歩合</th>
     <th scope="col">粗利</th>
 </tr></x-slot:head>

@foreach ($days as $day => $dayData)
@php
    $dayJunRieki = ($dayData['price_total'] ?? 0) - (($dayData['discount'] ?? 0) + ($dayData['other_discount'] ?? 0) + ($dayData['keihi'] ?? 0));
    $dayAraRieki = $dayJunRieki - ($dayData['buai'] ?? 0);
@endphp
  <tr>
    <td class="tnum whitespace-nowrap">{{ $day }}</td>
    <td class="is-num tnum whitespace-nowrap">{{ number_format($dayData['price_total'] ?? 0) }}円</td>
    <td class="is-num tnum whitespace-nowrap">{{ number_format($dayData['discount'] ?? 0) }}円</td>
    <td class="is-num tnum whitespace-nowrap">{{ number_format($dayData['other_discount'] ?? 0) }}円</td>
    <td class="is-num tnum whitespace-nowrap">{{ number_format($dayData['keihi'] ?? 0) }}円</td>
    <td class="is-num tnum whitespace-nowrap">{{ number_format($dayJunRieki) }}円</td>
    <td class="is-num tnum whitespace-nowrap">{{ number_format($dayData['buai'] ?? 0) }}円</td>
    <td class="is-num tnum whitespace-nowrap">{{ number_format($dayAraRieki) }}円</td>
  </tr>
@endforeach
<x-slot:foot>
  <tr class="font-semibold">
	<th scope="row">合計</th>
    <th class="is-num tnum whitespace-nowrap">{{ number_format($totals['price_total']) }}円</th>
    <th class="is-num tnum whitespace-nowrap">{{ number_format($totals['discount']) }}円</th>
    <th class="is-num tnum whitespace-nowrap">{{ number_format($totals['other_discount']) }}円</th>
    <th class="is-num tnum whitespace-nowrap">{{ number_format($totals['keihi']) }}円</th>
    <th class="is-num tnum whitespace-nowrap">{{ number_format($junRieki) }}円</th>
    <th class="is-num tnum whitespace-nowrap">{{ number_format($totals['buai']) }}円</th>
    <th class="is-num tnum whitespace-nowrap">{{ number_format($araRieki) }}円</th>
  </tr>
</x-slot:foot>
</x-ui.table>
</x-ui.section>

<x-ui.section title="スタッフ別" :level="3" class="mt-6">
<x-ui.table>
<x-slot:head>  <tr>
    <th>スタッフ名</th>
    <th>売上</th>
    <th>割引</th>
    <th>その他の割引</th>
    <th>金額</th>
    <th>スタッフ歩合</th>
  </tr></x-slot:head>

@foreach ($staff as $name => $staffData)
  <tr>
    <td>{{ LegacyPlain::text($name) }}</td>
    <td class="is-num tnum whitespace-nowrap">{{ number_format($staffData['price_total'] ?? 0) }}円</td>
    <td class="is-num tnum whitespace-nowrap">{{ number_format($staffData['discount'] ?? 0) }}円</td>
    <td class="is-num tnum whitespace-nowrap">{{ number_format($staffData['other_discount'] ?? 0) }}円</td>
    <td class="is-num tnum whitespace-nowrap">{{ number_format(($staffData['price_total'] ?? 0) - (($staffData['discount'] ?? 0) + ($staffData['other_discount'] ?? 0))) }}円</td>
    <td class="is-num tnum whitespace-nowrap">{{ number_format($staffData['buai'] ?? 0) }}円</td>
  </tr>
@endforeach
<x-slot:foot>
  <tr class="font-semibold">
	<th scope="row">合計</th>
    <th class="is-num tnum whitespace-nowrap">{{ number_format($totals['price_total']) }}円</th>
    <th class="is-num tnum whitespace-nowrap">{{ number_format($totals['discount']) }}円</th>
    <th class="is-num tnum whitespace-nowrap">{{ number_format($totals['other_discount']) }}円</th>
    <th class="is-num tnum whitespace-nowrap">{{ number_format($totals['price_total'] - ($totals['discount'] + $totals['other_discount'])) }}円</th>
    <th class="is-num tnum whitespace-nowrap">{{ number_format($totals['buai']) }}円</th>
  </tr>
</x-slot:foot>
</x-ui.table>
</x-ui.section>
@else
<x-ui.empty icon="inbox" title="データがありません。" />
@endif
</x-ui.card>
