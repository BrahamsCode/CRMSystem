{{--
	この条件の会員一覧を見る (popup) — legacy: system/category3/inc/customer_list.php
	Variables: $rows, $page, $maxPage, $total, $searchUniqid
	UI moderna (paso 1): x-ui.table/pager (se abre en el x-ui.modal de mail_customer_select_frm).
--}}
@extends('layouts.legacy-popup')

@section('title', '顧客一覧' . ' - ' . $siteName)

@php
	$perPage = 20;
	$from = ($page - 1) * $perPage;
	$visitsEnabled = \Illuminate\Support\Facades\DB::table('tb_base_system_child')->where('system_name', '来店履歴管理')->where('system_flg', '1')->exists();
	$staff = app(\App\Services\Promotions\StaffContext::class);
@endphp

@section('content')
<x-ui.card title="顧客一覧" :description="$total > 0 ? ($from + 1) . '件～' . min($from + $perPage, $total) . '件目/' . $total . '件中' : null" flush>
@if ($total > 0)
<x-ui.table>
<x-slot:head>
  <tr>
    <th scope="col"><span class="sr-only">No.</span></th>
    <th scope="col">会員番号</th>
    <th scope="col">管理番号</th>
    <th scope="col">名前</th>
@if ($visitsEnabled)
    <th scope="col" class="is-num">来店回数</th>
@endif
  </tr>
</x-slot:head>
@foreach ($rows as $i => $row)
  <tr>
    <td class="text-muted">{{ $from + 1 + $i }}</td>
    <td>{{ $row->id }}</td>
    <td>{{ $row->kanri_id ?? '' }}</td>
    <td class="font-semibold">{{ $row->name }}</td>
@if ($visitsEnabled)
    @php
        $visits = \Illuminate\Support\Facades\DB::table('tb_raiten_rireki')->where('user_cd', $row->cd)->whereRaw("coalesce(disp_flg,'') <> '9'")
            ->when(! $staff->isMaster(), fn ($q) => $q->where('shop_cd', $staff->shopCd()))->count();
    @endphp
    <td class="is-num">@if ($visits > 0){{ $visits }} 回@endif</td>
@endif
  </tr>
@endforeach
</x-ui.table>
@if ($maxPage > 1)
<x-slot:footer><x-ui.pager :page="(int) $page" :last="(int) $maxPage" :url="fn ($p) => route('admin.promocion.mail.customers', ['search_uniqid' => $searchUniqid, 'page' => $p])" class="m-0" /></x-slot:footer>
@endif
@else
<x-ui.empty icon="search" title="データが見つかりませんでした" />
@endif
</x-ui.card>
@endsection
