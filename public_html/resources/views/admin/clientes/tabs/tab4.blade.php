{{-- Legacy: system/category1/inc/detail_tab4.php (pestaña 来店履歴).
     Variables:
       $customer               modelo tb_customer (cd, shuki_heikin, last_raiten_date)
       $raitenList             LengthAwarePaginator (kensu por defecto 20, ?page=&kensu=) de tb_raiten_rireki JOIN tb_shop
                               (user_cd = cliente, disp_flg <> 9, ORDER BY raiten_time DESC): cd, raiten_time (epoch), kaishamei,
                               manual_flg, tb_search_cate_cd
       $shopList               array cd => kaishamei (opciones de 来店店舗 para master)
       $isMaster               bool: $_SESSION['rank'] == 'master'
       $sessionShopCd          string|int: tienda de la sesión (si no es master)
       $relatedFeaturesConfig  array (ver show.blade.php)
     El registro y el borrado los hacen raiten_submitChk()/raiten_delete() de show.blade.php por $.get a
     /system/category1/inc/raiten_register.php (URL legacy, se conserva). --}}
@use('App\Services\Customers\LegacyPlain')
@php
    $now = \Illuminate\Support\Carbon::now('Asia/Tokyo');
    $youbi = ['日', '月', '火', '水', '木', '金', '土'];
@endphp
<!--来店履歴table start-->
<div class="space-y-4">

	<x-ui.card class="tabBody2">
		<form method="post" name="form_raiten" id="form_raiten" action="" class="flex flex-wrap items-center justify-center gap-2">
			<select name="raiten_y" id="raiten_y">
			@for ($i = (int) $now->format('Y'); $i > (int) $now->format('Y') - 3; $i--)
			<option value="{{ $i }}">{{ $i }}</option>
			@endfor
			</select><span>年</span>
			<select name="raiten_m" id="raiten_m">
			@for ($i = 1; $i <= 12; $i++)
			@php $dispI = sprintf('%02d', $i); @endphp
			<option value="{{ $dispI }}"@selected($now->format('m') == $dispI)>{{ $dispI }}</option>
			@endfor
			</select><span>月</span>
			<select name="raiten_d" id="raiten_d">
			@for ($i = 1; $i <= 31; $i++)
			@php $dispI = sprintf('%02d', $i); @endphp
			<option value="{{ $dispI }}"@selected($now->format('d') == $dispI)>{{ $dispI }}</option>
			@endfor
			</select><span class="mr-2">日</span>
			<select name="raiten_h" id="raiten_h">
			@for ($i = 0; $i <= 23; $i++)
			@php $dispI = sprintf('%02d', $i); @endphp
			<option value="{{ $dispI }}"@selected($now->format('H') == $dispI)>{{ $dispI }}</option>
			@endfor
			</select><span>時</span>
			<select name="raiten_i" id="raiten_i">
			{{-- el legacy llega hasta 60 (incluido); se conserva igual --}}
			@for ($i = 0; $i <= 60; $i++)
			@php $dispI = sprintf('%02d', $i); @endphp
			<option value="{{ $dispI }}"@selected($now->format('i') == $dispI)>{{ $dispI }}</option>
			@endfor
			</select><span class="mr-2">分</span>
			@if ($isMaster ?? false)
			<select name="raiten_shop_cd" id="raiten_shop_cd">
			@foreach ($shopList as $shopCd => $shopName)
			<option value="{{ $shopCd }}" >{{ LegacyPlain::text($shopName) }}</option>
			@endforeach
			</select>
			@else
			<input type="hidden" name="raiten_shop_cd" id="raiten_shop_cd" value="{{ $sessionShopCd ?? '' }}" />
			@endif
			{{-- 2012.11.01【大野】来店履歴一括登録機能を追加実装 --}}
			<span>に</span>
			<input type="text" onchange="replace_value(this)" onmouseover="replace_value(this)" onkeyup="replace_value(this)" onkeypress="return numbersonly(this, event)" class="w-16" inputmode="numeric" maxlength="3" id="raiten_count" name="raiten_count" autocomplete="off" value="1" /><span>回</span>
			<span class="mr-2">来店処理する</span>
			<x-ui.button variant="primary" name="raiten_action" id="raiten_action" value="来店履歴処理実行" onclick="raiten_submitChk();">来店履歴処理実行</x-ui.button>
			<input type="hidden" name="raiten_kaiin_cd" id="raiten_kaiin_cd" value="{{ $customer->cd }}" />
		</form>
	</x-ui.card>

	@if ($raitenList->total() > 0)
	<x-ui.card title="来店履歴一覧" flush>
		<x-slot:actions>
		<p class="text-sm text-muted">来店周期 <span class="font-heading text-xl font-semibold text-accent-fg tnum">{{ $customer->shuki_heikin }}</span>日
		<small class="ml-2">(最終来店日：</small><span class="tnum">{{ $customer->last_raiten_date }}</span><small>)</small></p>
		</x-slot:actions>
		<x-ui.table>
			<x-slot:head><tr>
				<th scope="col">日時</th>
				<th scope="col">来店店舗</th>
				<th scope="col"><span class="sr-only">操作</span></th>
			</tr></x-slot:head>
	@foreach ($raitenList as $raiten)
			@php $raitenTime = is_numeric($raiten->raiten_time) ? \Illuminate\Support\Carbon::createFromTimestamp($raiten->raiten_time, 'Asia/Tokyo') : null; @endphp
			<tr>
				<td class="tnum whitespace-nowrap">@if ($raitenTime){{ $raitenTime->format('Y/m/d H:i') }}&nbsp;({{ $youbi[$raitenTime->dayOfWeek] }})@endif</td>
				<td>{{ LegacyPlain::text($raiten->kaishamei) }}</td>
				<td class="whitespace-nowrap text-right">
				@if ($raiten->tb_search_cate_cd != '')<x-ui.badge variant="warning">関連済</x-ui.badge>@endif
				@if ($raiten->manual_flg == '1')<x-ui.button size="sm" variant="ghost" icon="trash" :onclick="'raiten_delete(' . \Illuminate\Support\Js::from((string) $raiten->cd) . '); return false;'">削除</x-ui.button>@endif
				</td>
			</tr>
	@endforeach
		</x-ui.table>
		@if ($raitenList->lastPage() > 1)
		<x-slot:footer>
	@include('admin.clientes.partials.page-control', ['paginator' => $raitenList, 'params' => ['tab' => request('tab'), 'kaiin_cd' => $customer->cd]])
		</x-slot:footer>
		@endif
	</x-ui.card>
	@else
	<x-ui.card><x-ui.empty icon="calendar" title="来店履歴がありません。" /></x-ui.card>
	@endif

</div>
<!--来店履歴table end-->
@if (($relatedFeaturesConfig[2] ?? '') != '' && ($relatedFeaturesConfig[0] ?? '') == '1')
	<x-ui.button variant="ghost" class="backBtnStyle mt-4" onclick="send_tab('9',''); return false;">戻る</x-ui.button>
@endif
