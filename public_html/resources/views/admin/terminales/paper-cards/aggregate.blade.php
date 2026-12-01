{{--
    ペーパーサイネージ 集計 (legacy: card_signage/aggregate.php). head.php carga jQuery 1.11.2 / UI 1.11.4 en esta URL.

    Contrato de datos (PaperCardStats):
      $card     PaperCard
      $summary  ?array  count, man, woman, other, guest (null si no hay accesos: celdas vacías como el legacy)
      $hourly   array<string, list<int>>  24 valores por grupo: 男性, 女性, 性別未登録, 非会員
      $ranking  LengthAwarePaginator  clientes (cd, id, name, count) por accesos DESC
      $siteName string (núcleo)

    Rutas: GET admin.terminales.paper-cards.index, GET admin.terminales.paper-cards.csv (?cd=).
    La ficha del cliente abre /system/category1/inc/customer_detail.php (pantalla de S2, URL del legacy).
    UI moderna (paso 1, S4): resumen con x-ui.stats, gráfico en tarjeta (#chart y su configuración, con fondo
    transparente y textos del tema), ranking en x-ui.table; .customerDetail y su window.open intactos.
    Diferencia: la paginación del legacy perdía cd (aggregate.php sin cd terminaba en blanco); aquí lo conserva.
--}}
@extends('layouts.legacy')

@section('menu', 'terminales')

@section('body_class', 'main_terminal_master')

@section('jquery', 'jquery-1.11.2.min.js')

@section('jquery_ui', 'jquery-ui-1.11.4.min.js')

@section('title', '  - ' . ($siteName ?? ''))

@section('js')
<script src="{{ asset('legacy/system/js/highcharts.js') }}"></script>

<script type="text/javascript">

$(function () {

	$( ".ac4" ).accordion({ active: 0 });

    // UI moderna: fondo transparente y textos con los colores del tema (claro / oscuro)
    var css = getComputedStyle(document.documentElement);
    var ink = css.getPropertyValue('--crm-ink').trim() || '#333', muted = css.getPropertyValue('--crm-muted').trim() || '#666';
    var narrow = $('#chart').width() < 560;
    $('#chart').highcharts({
        chart: { backgroundColor: 'transparent', style: { fontFamily: 'inherit' } },
        credits: { enabled: false },
        title: {
            text: 'アクセス',
            x: -20, //center
            style: { color: ink }
        },
        subtitle: {
            text: 'リンク転送集計',
            x: -20,
            style: { color: muted }
        },
        xAxis: {
            categories: ['0時', '1時', '2時', '3時', '4時', '5時', '6時', '7時', '8時', '9時', '10時', '11時', '12時', '13時', '14時', '15時', '16時', '17時', '18時', '19時', '20時', '21時', '22時', '23時']
        },
        yAxis: {
            title: {
                text: 'アクセス数'
            },
            plotLines: [{
                value: 0,
                width: 1,
                color: '#808080'
            }]
        },
        tooltip: {
            valueSuffix: '人'
        },
        // UI moderna: en pantallas estrechas la leyenda va debajo (Highcharts 3 no tiene «responsive»)
        legend: narrow ? {
            layout: 'horizontal',
            align: 'center',
            verticalAlign: 'bottom',
            borderWidth: 0,
            itemStyle: { color: ink }
        } : {
            layout: 'vertical',
            align: 'right',
            verticalAlign: 'middle',
            borderWidth: 0,
            itemStyle: { color: ink }
        },
        series: [{
            name: '男性',
            color: '#006699',
            data: [{{ implode(',', $hourly['男性']) }}]
        }, {
            name: '女性',
            color: '#EE0000',
            data: [{{ implode(',', $hourly['女性']) }}]
        }, {
            name: '性別未登録',
            color: '#999999',
            data: [{{ implode(',', $hourly['性別未登録']) }}]
        }, {
            name: '非会員',
            color: '#95C95C',
            data: [{{ implode(',', $hourly['非会員']) }}]
        }, {
            name: '合計',
            color: '#332211',
            data: [{{ implode(',', array_map(fn ($h) => $hourly['男性'][$h] + $hourly['女性'][$h] + $hourly['性別未登録'][$h] + $hourly['非会員'][$h], range(0, 23))) }}]
        }]
    });


	$('.customerDetail').on('click', function(){
		window.open('/system/category1/inc/customer_detail.php?kaiin_cd='+$(this).attr('cd')+'&wintype=no_headers', 'mywindow1', 'width=970, height=550, menubar=no, toolbar=no, scrollbars=yes');
	})
});

</script>
@endsection

@section('content')
<div class="cnt-page">
<x-ui.page-header title="ペーパーサイネージ" :description="'集計 ' . $card->title">
<x-slot:actions>
	<x-ui.button variant="ghost" icon="chevron-left" :href="route('admin.terminales.paper-cards.index')">一覧へ戻る</x-ui.button>
{{-- カウントがあれば、CSV出力を出す --}}
@if (($summary['count'] ?? 0) > 0)
	<x-ui.button icon="download" :href="route('admin.terminales.paper-cards.csv', ['cd' => $card->cd])">集計データCSV出力</x-ui.button>
@endif
</x-slot:actions>
</x-ui.page-header>

<x-ui.stats class="cnt-stats">
	<x-ui.stat label="合計" :value="$summary['count'] ?? ''" />
	<x-ui.stat label="男性" :value="$summary['man'] ?? ''" />
	<x-ui.stat label="女性" :value="$summary['woman'] ?? ''" />
	<x-ui.stat label="性別未登録" :value="$summary['other'] ?? ''" />
	<x-ui.stat label="非会員" :value="$summary['guest'] ?? ''" />
</x-ui.stats>

<x-ui.card title="集計">
	<div id="chart" class="cnt-chart"></div>
</x-ui.card>

@if ($ranking->total() > 0)
<x-ui.card flush>
<x-ui.table>
<x-slot:head>
	<tr>
		<th scope="col">ID</th>
		<th scope="col">名前</th>
		<th scope="col" class="is-num">アクセス数</th>
		<th scope="col"><span class="sr-only">詳細</span></th>
	</tr>
</x-slot:head>
@foreach ($ranking as $customer)
	<tr>
		<td>{{ $customer->id }}</td>
		<td>{{ $customer->name }}</td>
		<td class="is-num">{{ $customer->count }}</td>
		<td><button type="button" class="ui-btn ui-btn--sm customerDetail" cd="{{ $customer->cd }}" value="詳細">詳細</button></td>
	</tr>
@endforeach
</x-ui.table>
</x-ui.card>

@include('admin.terminales.paper-cards.partials.pagination', ['paginator' => $ranking, 'baseUrl' => route('admin.terminales.paper-cards.aggregate'), 'extraQuery' => ['cd' => $card->cd]])
@else
<x-ui.card><x-ui.empty icon="inbox" title="該当するデータがみつかりません。" /></x-ui.card>
@endif
</div>
@endsection
