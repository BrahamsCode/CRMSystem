{{-- Legacy: system/inc/search_kaikei_set1.php (会計検索条件テーブル, 2011.08.26).
     Variables:
       $kaikeiResource  system_name de tb_base_system_grandchild ('ポイント管理' o 'スタンプ会計処理', el primero activo por cd); null = no se muestra
       $minYear         año del primer来店 (ver partials/search_rireki_set1)
       $shops           tiendas tb_shop (disp_flg <> '9', orden cd): 'cd', 'kaishamei'
       $filters, $hiddenSearchMenus, $cellTag
--}}
@use('App\Services\Customers\LegacyPlain')
@if (! empty($kaikeiResource))
@php
    $cellTag = $cellTag ?? 'th';
    $hiddenSearchMenus = $hiddenSearchMenus ?? [];
    $filters = $filters ?? [];
    $v = fn (string $key) => old($key, $filters[$key] ?? null);
    $thisYear = now('Asia/Tokyo')->year;
    $minYear = (int) ($minYear ?? $thisYear);
@endphp
<fieldset class="mb-5 min-w-0">
@include('admin.clientes.partials.search_legend', ['menu' => 'kaikei', 'label' => '会計', 'hiddenSearchMenus' => $hiddenSearchMenus])
<div class="searchDiv" menu="kaikei"@if (in_array('kaikei', $hiddenSearchMenus)) style="display:none;"@endif>
<div class="grid grid-cols-1 gap-x-6 gap-y-4 rounded-card border border-line bg-surface p-4 sm:grid-cols-2 xl:grid-cols-3">

		<div class="min-w-0">
			<span class="mb-1 block text-xs font-medium text-muted">処理店舗</span>
			<select class="max-w-full" name="search_kaikei_shop_cd" id="search_kaikei_shop_cd">
			<option value="">&nbsp;</option>
			@foreach ($shops as $shop)
<option value="{{ $shop['cd'] }}"@if ($v('search_kaikei_shop_cd') == $shop['cd']) selected @endif>{{ LegacyPlain::text($shop['kaishamei']) }}</option>
			@endforeach
			</select>
		</div>

		<div class="min-w-0">
			<span class="mb-1 block text-xs font-medium text-muted">来店期間</span>
			@foreach (['start' => 'から', 'end' => 'まで'] as $edge => $suffix)
			<div class="mb-1 flex flex-wrap items-center gap-1">
			<select class="max-w-full" name="search_kaikei_{{ $edge }}_year"><option value="" >&nbsp;</option>
@for ($y = $thisYear; $y >= $minYear; $y--)
<option value="{{ $y }}" @selected($v('search_kaikei_' . $edge . '_year') == $y)>{{ $y }}</option>
@endfor
</select>&nbsp;年&nbsp;
			<select class="max-w-full" name="search_kaikei_{{ $edge }}_month"><option value="" >&nbsp;</option>
@for ($m = 1; $m <= 12; $m++)
<option value="{{ sprintf('%02d', $m) }}" @selected($v('search_kaikei_' . $edge . '_month') == sprintf('%02d', $m))>{{ sprintf('%02d', $m) }}</option>
@endfor
</select>&nbsp;月&nbsp;
			<select class="max-w-full" name="search_kaikei_{{ $edge }}_day"><option value="" >&nbsp;</option>
@for ($d = 1; $d <= 31; $d++)
<option value="{{ sprintf('%02d', $d) }}" @selected($v('search_kaikei_' . $edge . '_day') == sprintf('%02d', $d))>{{ sprintf('%02d', $d) }}</option>
@endfor
</select>&nbsp;日&nbsp;
			{{-- 開始は 00〜23、終了は 00〜24 (como el legacy) --}}
			<select class="max-w-full" name="search_kaikei_{{ $edge }}_time"><option value="" >&nbsp;</option>
@for ($h = 0; $h <= ($edge === 'start' ? 23 : 24); $h++)
<option value="{{ sprintf('%02d', $h) }}"@if ((string) $v('search_kaikei_' . $edge . '_time') === sprintf('%02d', $h)) selected @endif>{{ sprintf('%02d', $h) }}</option>
@endfor
</select>&nbsp;時&nbsp;{{ $suffix }}
			</div>
			@endforeach
		</div>

		<div class="min-w-0">
			<span class="mb-1 block text-xs font-medium text-muted">平均会計金額</span>
			<input type="text" name="search_kaikei_kingaku1" size="15" maxlength="15" value="{{ $v('search_kaikei_kingaku1') }}" />&nbsp;～&nbsp;
			<input type="text" name="search_kaikei_kingaku2" size="15" maxlength="15" value="{{ $v('search_kaikei_kingaku2') }}" />&nbsp;円
			<input type="hidden" name="search_kaikei_resource" value="{{ $kaikeiResource }}" />
		</div>
</div>
</div>
</fieldset>
@endif
