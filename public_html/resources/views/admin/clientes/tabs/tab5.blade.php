{{-- Legacy: system/category1/inc/detail_tab5.php (カルテ; sin pestaña en la barra del legacy, accesible con ?tab=5).
     Variables:
       $customer        modelo tb_customer
       $shopList        array cd => kaishamei
       $karuteSelected  objeto|null: tb_karute JOIN tb_sejutsu_cate de ?karute_cd=, o la última del cliente
                        (ORDER BY uketsuke_date DESC, cd DESC): cd, tb_shop_cd, uketsuke_date (epoch), sejutsu_name, comment
       $karuteList      LengthAwarePaginator (kensu por defecto 20) de tb_karute JOIN tb_sejutsu_cate del cliente
                        (ORDER BY uketsuke_date DESC, cd DESC): cd, tb_shop_cd, uketsuke_date, sejutsu_name --}}
@use('App\Services\Customers\LegacyPlain')
@php
    $dateDisp = fn ($v) => is_numeric($v) && $v > 0
        ? \Illuminate\Support\Carbon::createFromTimestamp($v, 'Asia/Tokyo')->format('Y/m/d')
        : '';
    // Parámetros que el legacy añadía en $addstr
    $addParams = array_filter(['tab' => request('tab'), 'kaiin_cd' => $customer->cd, 'from' => request('from')], fn ($v) => $v !== null && $v !== '');
@endphp
{{-- ************************************************************ カルテ 開始 ************************************************************ --}}
<div class="space-y-4">
@if ($karuteSelected)
<x-ui.card :title="'カルテ番号：　' . $karuteSelected->cd">
<dl class="grid grid-cols-1 gap-x-6 gap-y-4 sm:grid-cols-2">
	<div><dt class="text-xs font-medium text-muted">店舗</dt><dd class="mt-0.5">{{ LegacyPlain::text($shopList[$karuteSelected->tb_shop_cd] ?? '') }}</dd></div>
	<div><dt class="text-xs font-medium text-muted">受付年月日</dt><dd class="mt-0.5 tnum">{{ $dateDisp($karuteSelected->uketsuke_date) }}</dd></div>
	<div class="sm:col-span-2"><dt class="text-xs font-medium text-muted">施術</dt><dd class="mt-0.5">{!! $karuteSelected->sejutsu_name !!}</dd></div>{{-- tb_sejutsu_cate.name se guarda con get_form2() --}}
	<div class="sm:col-span-2"><dt class="text-xs font-medium text-muted">備考</dt><dd class="mt-0.5">{!! nl2br(e($karuteSelected->comment)) !!}</dd></div>
</dl>
</x-ui.card>
@endif

<div class="flex flex-wrap justify-center gap-3">
<form method="get" name="add_record_form" id="add_record_form" action="{{ $pendingRoute('admin.clientes.kartes.create', $customer->cd) }}">
<x-ui.button variant="primary" type="submit" name="add_record" id="add_record" value="カルテを追加する" icon="plus">カルテを追加する</x-ui.button>
<input type="hidden" name="kaiin_cd" id="kaiin_cd" value="{{ $customer->cd }}">
<input type="hidden" name="tab" id="tab" value="{{ request('tab') }}">
<input type="hidden" name="page" id="page" value="{{ request('page') }}" />
{!! $popupInput ?? '' !!}
</form>
@if ($karuteSelected)
<form method="get" name="update_record_form" id="add_record_form" action="{{ $pendingRoute('admin.clientes.kartes.edit', [$customer->cd, $karuteSelected->cd]) }}">
<x-ui.button type="submit" name="add_record" id="add_record" value="カルテを修正する" icon="pencil">カルテを修正する</x-ui.button>
<input type="hidden" name="kaiin_cd" id="kaiin_cd" value="{{ $customer->cd }}">
<input type="hidden" name="tab" id="tab" value="{{ request('tab') }}">
<input type="hidden" name="karute_cd" id="karute_cd" value="{{ $karuteSelected->cd }}">
<input type="hidden" name="page" id="page" value="{{ request('page') }}" />
{!! $popupInput ?? '' !!}
</form>
<form method="post" name="delete_record_form" id="add_record_form" action="{{ $pendingRoute('admin.clientes.kartes.destroy', [$customer->cd, $karuteSelected->cd]) }}" onsubmit="submitChk(this); return false;">
@csrf
<x-ui.button variant="danger" type="submit" name="add_record" id="add_record" value="カルテを削除する" icon="trash">カルテを削除する</x-ui.button>
<input type="hidden" name="kaiin_cd" id="kaiin_cd" value="{{ $customer->cd }}">
<input type="hidden" name="tab" id="tab" value="{{ request('tab') }}">
<input type="hidden" name="karute_cd" id="karute_cd" value="{{ $karuteSelected->cd }}">
<input type="hidden" name="page" id="page" value="{{ request('page') }}" />
</form>
@endif
</div>

<x-ui.card title="カルテ一覧" flush>
@if ($karuteList->total() > 0)
<p class="px-5 pt-4 text-sm font-semibold tnum">{{ $karuteList->firstItem() }}件～{{ $karuteList->lastItem() }}件目/{{ $karuteList->total() }}件中</p>
<x-ui.table class="mt-3">
<x-slot:head><tr>
<th scope="col">カルテ番号</th>
<th scope="col">店舗</th>
<th scope="col">受付年月日</th>
<th scope="col">施術</th>
<th scope="col"><span class="sr-only">詳細</span></th>
</tr></x-slot:head>
@foreach ($karuteList as $karute)
<tr @if ($karuteSelected && $karute->cd == $karuteSelected->cd) class="bg-accent-soft"@endif>
<td class="tnum">{{ $karute->cd }}</td>
<td>{{ LegacyPlain::text($shopList[$karute->tb_shop_cd] ?? '') }}</td>
<td class="tnum whitespace-nowrap">{{ $dateDisp($karute->uketsuke_date) }}</td>
<td>{!! $karute->sejutsu_name !!}</td>
<td class="text-right">
@if ($karuteSelected && $karute->cd == $karuteSelected->cd)
<x-ui.badge variant="warning">選択中</x-ui.badge>
@else
<a href="{{ route('admin.clientes.show', array_merge([$customer->cd, 'page' => request('page'), 'kensu' => $karuteList->perPage(), 'karute_cd' => $karute->cd], $addParams)) }}" class="font-medium text-accent-fg underline">詳細</a>
@endif
</td>
</tr>
@endforeach
</x-ui.table>
@if ($karuteList->lastPage() > 1)
<x-slot:footer>
@include('admin.clientes.partials.page-control', ['paginator' => $karuteList, 'params' => $addParams])
</x-slot:footer>
@endif
@else
<x-ui.empty icon="inbox" title="カルテはありません。" />
@endif
</x-ui.card>
</div>
{{-- ************************************************************ カルテ 終了 ************************************************************ --}}
