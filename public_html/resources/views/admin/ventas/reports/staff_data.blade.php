{{--
    Legacy: system/category1/karute_menu/ajax_staffTotal.php (resultado de スタッフ別集計, fragmento HTML).
    Variables:
      $staff            ?Staff       スタッフ (nombre y kingaku_buai = 現在の歩合率)
      $periodLabel      string       'Y/m/d' o 'Y/m/d ～ Y/m/d'
      $byDay            Collection   business_date, price_total, buai_total
      $byCustomer       Collection   tb_customer_cd, name, cnt, price_total
      $byMenu           Collection   menu_name, cnt, price_total
      $salesTotal       float        suma de price_total por día (売上)
      $commissionTotal  float        suma de buai_total (スタッフ歩合)
    UI moderna (paso 1, S3 en préstamo de S2): x-ui.card; totales en tarjetas y las tres tablas (売上 / 顧客 / 商品) en
    rejilla responsive con ui-table, sin floats ni colores sueltos.
--}}
<x-ui.card class="mt-4">
<h3 class="ui-card__title mb-4">{{ $staff?->name }}&emsp;{{ $periodLabel }}の集計</h3>

<dl class="st-sum">
<div><dt>現在の歩合率</dt><dd>{{ number_format((float) ($staff?->kingaku_buai ?? 0)) }}%</dd></div>
<div><dt>売上</dt><dd>{{ number_format($salesTotal) }}</dd></div>
<div><dt>スタッフ歩合</dt><dd>{{ number_format($commissionTotal) }}</dd></div>
</dl>

<div class="staffShuukei st-grid">
  <section>
    <h4 class="mb-2 text-[14px] font-bold">売上</h4>
    <div class="ui-table-wrap"><table class="ui-table">
      <thead><tr><th scope="col">日付</th><th scope="col" class="is-num">売上</th><th scope="col" class="is-num">スタッフ歩合</th></tr></thead>
      <tbody>
@forelse ($byDay as $row)
<tr><td class="whitespace-nowrap">{{ $row->business_date }}</td><td class="is-num">{{ number_format((float) $row->price_total) }}</td><td class="is-num">{{ number_format((float) $row->buai_total) }}</td></tr>
@empty
<tr><td colspan="3" class="text-center text-muted">データがありません。</td></tr>
@endforelse
      </tbody>
    </table></div>
  </section>
  <section>
    <h4 class="mb-2 text-[14px] font-bold">顧客</h4>
    <div class="ui-table-wrap"><table class="ui-table">
      <thead><tr><th scope="col">顧客</th><th scope="col" class="is-num">件数</th><th scope="col" class="is-num">金額</th></tr></thead>
      <tbody>
@forelse ($byCustomer as $row)
<tr><td>{{ $row->name }}</td><td class="is-num">{{ number_format((float) $row->cnt) }}</td><td class="is-num">{{ number_format((float) $row->price_total) }}</td></tr>
@empty
<tr><td colspan="3" class="text-center text-muted">データがありません。</td></tr>
@endforelse
      </tbody>
    </table></div>
  </section>
  <section>
    <h4 class="mb-2 text-[14px] font-bold">商品</h4>
    <div class="ui-table-wrap"><table class="ui-table">
      <thead><tr><th scope="col">メニュー</th><th scope="col" class="is-num">件数</th><th scope="col" class="is-num">金額</th></tr></thead>
      <tbody>
@forelse ($byMenu as $row)
<tr><td>{{ $row->menu_name }}</td><td class="is-num">{{ number_format((float) $row->cnt) }}</td><td class="is-num">{{ number_format((float) $row->price_total) }}</td></tr>
@empty
<tr><td colspan="3" class="text-center text-muted">データがありません。</td></tr>
@endforelse
      </tbody>
    </table></div>
  </section>
<!-- /.staffShuukei --></div>
</x-ui.card>
