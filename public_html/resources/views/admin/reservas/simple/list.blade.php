{{-- Legacy: system/category3/reservation/reserve_list.php (予約一覧 del día; shop_cd, dd 'Y/n/j', kensu, page).
     Variables:
       $rows           Collection SimpleReservation de la página (ORDER BY reserve_time DESC) con `customer_id` (tb_customer.id o null);
                       user_name con entidades HTML ({!! !!})
       $total          reservas del día
       $date           ?Carbon día (para el título)
       $kensu, $page, $maxPage
       $dd, $shopCd    filtros actuales (no master: la tienda de la sesión)
       $searchParams   dd / shop_cd / kensu de los enlaces de página y del detalle
       $isTablet       bool: terminal CRMRW107 / CRMH580VT_A (roid.popUp)
       $canSeeCustomer bool: permiso 1001-1 o master (botón 顧客情報)
       $siteName       nombre del sitio --}}
@extends('layouts.legacy')

@section('menu', 'promocion')
@section('title', '予約一覧 - ' . $siteName)

@section('js')
<script type="text/javascript">
$(document).ready(function() {
	$(".ac5").accordion({ collapsible: true , active: false});
	$(".ac5").accordion('option', 'active', 0);
	$('body, html').animate({ scrollTop: 0 }, 0);
});
</script>

<script type="text/javascript" src="{{ asset('legacy/system/js/popupwindow-1.8.js') }}"></script>

<script type="text/javascript">
function kensuSet(parts){
	document.form_search.kensu.value = parts.value;
	document.form_search.submit();
}

</script>
@endsection

@php
    $pageUrl = fn (int $p) => route('admin.reservas.simple.index', ['page' => $p] + $searchParams);
    $statusIcons = [
        '1' => ['icon_reserve1.gif', '仮予約'],
        '2' => ['icon_reserve2.gif', '予約確定'],
        '9' => ['icon_reserve9.gif', '取消済'],
    ];
@endphp

@section('content')
<x-ui.card :title="'予約一覧 (' . $date?->format('Y/m/d') . ')'" flush>
<x-slot:actions>
<label for="kensu" class="text-sm text-muted">表示件数</label>
<select name="kensu" id="kensu" class="selectBox" onchange="kensuSet(this)"><option value="" ></option>
@for ($i = 1; $i <= 6; $i++)
<option value="{{ $i * 5 }}" @selected($kensu == $i * 5)>{{ $i * 5 }}</option>
@endfor
</select>
</x-slot:actions>

<form method="post" name="form_search" id="form_search" action="{{ route('admin.reservas.simple.index') }}">
@csrf
<input type="hidden" name="kensu" id="kensu" value="{{ $kensu }}" />
<input type="hidden" name="dd" value="{{ $dd }}" />
<input type="hidden" name="shop_cd" value="{{ $shopCd }}" />
</form>

@if ($rows->isNotEmpty())
<p class="px-5 pt-4 text-sm"><span class="font-semibold text-accent-fg tnum">{{ $total }}件</span>の該当結果がありました。</p>

<x-ui.table class="mt-3">
<x-slot:head><tr>
    <th scope="col">会員ID</th>
    <th scope="col">名前</th>
    <th scope="col">予約日時</th>
    <th scope="col">来店状況</th>
    <th scope="col">予約状況</th>
    <th scope="col"><span class="sr-only">操作</span></th>
</tr></x-slot:head>
@foreach ($rows as $row)
@php
    $status = $statusIcons[(string) $row->reserve_flg] ?? null;
    $popupUrl = url('system/category1/inc/customer_detail.php') . '?kaiin_cd=' . rawurlencode((string) $row->user_cd) . '&wintype=no_headers';
    $shousaiPopJs = $isTablet
        ? "roid.popUp('" . $popupUrl . "');"
        : "javascript:window.open('" . $popupUrl . "', 'mywindow1', 'width=970, height=550, menubar=no, toolbar=no, scrollbars=yes');";
    $detailJs = 'location.href=' . \Illuminate\Support\Js::from(route('admin.reservas.simple.show', ['reservation' => $row->cd, 'page' => $page] + $searchParams)) . ';';
@endphp
<tr>
    <td class="tnum whitespace-nowrap">
@if ((string) $row->user_cd !== '' && $row->customer_id !== null)
{{ $row->customer_id }}
@else
<span class="text-muted">非会員</span>
@endif
    </td>
    <td class="whitespace-nowrap">{!! $row->user_name !!}</td>
    <td class="tnum whitespace-nowrap">{{ $row->reservedAt()?->format('Y/m/d H:i') }}</td>
    <td>@if ((string) $row->raiten_flg === '1')<x-ui.badge variant="success">来店済</x-ui.badge>@endif</td>
    <td>@if ($status)<x-ui.badge :variant="match ((string) $row->reserve_flg) { '1' => 'warning', '2' => 'accent', '9' => 'danger', default => 'neutral' }">{{ $status[1] }}</x-ui.badge>@endif</td>
    <td class="whitespace-nowrap text-right">
    @if ($canSeeCustomer && (string) $row->user_cd !== '')<x-ui.button size="sm" value="顧客情報" :onclick="$shousaiPopJs">顧客情報</x-ui.button>@endif
    <x-ui.button size="sm" variant="primary" value="予約詳細" :onclick="$detailJs">予約詳細</x-ui.button>
    </td>
</tr>
@endforeach
</x-ui.table>
@if ($maxPage > 1)
<x-slot:footer>
<x-ui.pager :page="$page" :last="$maxPage" :window="5" :url="$pageUrl" />
</x-slot:footer>
@endif
@else
<x-ui.empty icon="calendar" title="現在予約はありません" />
@endif
</x-ui.card>

<form method="post" name="reserve_list" id="reserve_list" class="mt-4 flex justify-center" action="{{ route('admin.reservas.simple.calendar') }}">
@csrf
<x-ui.button variant="ghost" type="submit" name="reserve_list_btn" id="reserve_list_btn" value="戻る" icon="chevron-left">戻る</x-ui.button>
<input type="hidden" name="dd" id="dd" value="{{ $dd }}" />
<input type="hidden" name="se_flg" id="se_flg" value="1" />
<input type="hidden" name="act" id="act" value="up" />
</form>
@endsection
