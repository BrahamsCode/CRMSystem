{{-- Legacy: system/category1/inc/ajax_raiten_list.php (fragmento HTML que carga inc/js/raiten_list.js en #raiten_dialog).
     Variables:
       $visits  LengthAwarePaginator (10 por página) de tb_raiten_rireki JOIN tb_shop: cd, raiten_time (epoch), shop_cd, kaishamei
     JS usados de la página: showRaitenDialog(), setRaitenTimeSelect(), setRaiten(). --}}
@use('App\Services\Customers\LegacyPlain')
@php
    $youbi = ['日', '月', '火', '水', '木', '金', '土'];
    $page = $visits->currentPage();
    $maxpage = $visits->lastPage();
    $kensu = $visits->perPage();
@endphp
@if ($visits->count() > 0)
<x-ui.table class="max-h-[280px]" scroll>
<x-slot:head><tr>
		<th scope="col">来店日時</th>
		<th scope="col">店舗</th>
</tr></x-slot:head>
@foreach ($visits as $row)
@php
    $time = is_numeric($row->raiten_time) ? \Illuminate\Support\Carbon::createFromTimestamp((int) $row->raiten_time, 'Asia/Tokyo') : null;
    $sendJs = $time ? "'" . $time->format('Y') . "', '" . $time->format('m') . "', '" . $time->format('d') . "', '" . $time->format('H') . "', '" . $time->format('i') . "'" : "'', '', '', '', ''";
@endphp
	{{-- $sendJs: fechas numéricas generadas aquí --}}
	<tr class="cursor-pointer" onclick="setRaitenTimeSelect({!! $sendJs !!});setRaiten({{ (int) $row->cd }}, {{ (int) $row->shop_cd }});">
		<td class="tnum whitespace-nowrap">{{ $time?->format('Y/m/d H:i') }}&nbsp;({{ $time ? $youbi[$time->dayOfWeek] : '' }})</td>
		<td>{{ LegacyPlain::text($row->kaishamei) }}</td>
	</tr>
@endforeach
</x-ui.table>
<x-ui.pager :page="$page" :last="$maxpage" :window="5" :url="fn ($p) => 'javascript:showRaitenDialog(' . $p . ');'" class="mt-3" />
@else
<x-ui.empty icon="inbox" title="データが見つかりませんでした" />
@endif
