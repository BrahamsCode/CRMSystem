{{-- Legacy: system/category1/inc/detail_tab13.php (pestaña 紹介実績 de la ficha; parcial sin @extends).
     Variables:
       $referrals  (LengthAwarePaginator, 20 por página por defecto (?kensu): tb_customer con shoukai_tb_customer_cd = cliente,
                    disp_flg '1', touroku_kubun '2', orden touroku_date DESC. Claves: cd, id, kanri_id, name, touroku_date,
                    raiten_count (count(*) de tb_raiten_rireki del referido, disp_flg <> '9'; si el usuario no es master,
                    solo del shop_cd de su sesión, como el legacy))
       $isTablet   (bool: terminal tablet → roid.popUp en lugar de window.open)
     El legacy calcula el paginador pero no imprime $page_control en esta pestaña: aquí tampoco.
     Permiso: $kengen->myKengen[1001][1] o rank master → @can('kengen', [1001, 1]). --}}
@php
    $youbi = ['日', '月', '火', '水', '木', '金', '土'];
@endphp

<x-ui.card flush>
<x-ui.table empty="紹介実績がありません。">
<x-slot:head><tr>
<th scope="col">紹介日時</th>
<th scope="col">会員番号</th>
<th scope="col">管理番号</th>
<th scope="col">名前</th>
<x-ui.th numeric>来店回数</x-ui.th>
<th scope="col"><span class="sr-only">詳細</span></th>
</tr></x-slot:head>
@foreach ($referrals as $referral)
@php
    $shoukaiDate = ($referral['touroku_date'] ?? '') !== '' && $referral['touroku_date'] !== null
        ? \Illuminate\Support\Carbon::createFromTimestamp((int) $referral['touroku_date'], 'Asia/Tokyo')
        : null;
    // ポップアップで顧客詳細を開く (legacy: /system/category1/inc/customer_detail.php?kaiin_cd=…&wintype=no_headers)
    $shousaiAddress = route('admin.clientes.show', [$referral['cd'], 'kaiin_cd' => $referral['cd'], 'wintype' => 'no_headers']);
    $shousaiJs = ! empty($isTablet)
        ? 'roid.popUp(' . \Illuminate\Support\Js::from($shousaiAddress) . ')'
        : 'javascript:window.open(' . \Illuminate\Support\Js::from($shousaiAddress) . ", 'mywindow2', 'width=970, height=550, menubar=no, toolbar=no, scrollbars=yes');";
@endphp
<tr>
<td class="tnum whitespace-nowrap">{{ $shoukaiDate?->format('Y年m月d日') }}({{ $shoukaiDate ? $youbi[$shoukaiDate->dayOfWeek] : '' }})</td>
<td class="tnum">{{ $referral['id'] }}</td>
<td>{{ $referral['kanri_id'] }}</td>
<td class="whitespace-nowrap">{{ $referral['name'] }}</td>
<td class="is-num tnum whitespace-nowrap">{{ $referral['raiten_count'] }}&nbsp;回</td>
<td class="text-right">@can('kengen', [1001, 1])<x-ui.button size="sm" value="詳細" :onclick="$shousaiJs">詳細</x-ui.button>@endcan</td>
</tr>
@endforeach
</x-ui.table>
</x-ui.card>
