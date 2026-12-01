{{-- Legacy: formulario GET común de system/category1/shukei/model1.php, model2.php, point1.php y stamp1.php
     (集計タイプ, 登録店舗, 来店履歴: 来店店舗 y 来店期間).
     Variables: $in (array, parámetros GET), $shops (cd => kaishamei), $isMaster, $staffShopCd, $staffShopName,
       $selfUrl (action: la misma URL), $years (años del selector, del actual al primer 来店),
       $formCd (?int: hidden f de model1/model2; null en point1/stamp1) --}}
@use('App\Services\Customers\LegacyPlain')
@php
    $types = \App\Services\Customers\Reports\CustomerReportService::TYPES;
    $cond = (string) ($in['cond'] ?? '');
    // El legacy comparaba con «==» (01 == 1)
    $sel = fn (string $name, int|string $value) => (string) ($in[$name] ?? '') !== '' && (int) $in[$name] === (int) $value ? ' selected' : '';
    $pad = fn (int $i) => sprintf('%02d', $i);
@endphp
<form method="get" name="form_search" id="form_search" action="{{ $selfUrl }}" class="rounded-card border border-line bg-surface p-4 [&_div]:m-0">
	<div class="grid grid-cols-1 gap-x-6 gap-y-4 sm:grid-cols-2">
	<div class="min-w-0">
		<label for="cond" class="mb-1 block text-xs font-medium text-muted">集計タイプ</label>
		<select name="cond" id="cond" class="max-w-full">
			<option value="">&nbsp;</option>
			@foreach ($types as $i => $type)
			<option value="{{ $i }}"@if ($cond !== '' && (int) $cond === $i) selected @endif>{{ $type }}別</option>
			@endforeach
		</select>
	</div>

	<div class="min-w-0">
		<div class="mb-1 block text-xs font-medium text-muted">登録店舗</div>
		@if ($isMaster)
		<select name="touroku_shop_cd" class="max-w-full{{ count($shops) < 2 ? ' displayNone' : '' }}">
		<option value="">▼店舗選択</option>
		@foreach ($shops as $cd => $name)
		<option value="{{ $cd }}"{{ $sel('touroku_shop_cd', $cd) }}>{{ $name }}</option>
		@endforeach
		</select>
		@else
		{{ LegacyPlain::text($staffShopName) }}
		<input type="hidden" name="touroku_shop_cd" value="{{ $staffShopCd }}">
		@endif
	</div>

	<div class="min-w-0 sm:col-span-2">
		<div class="mb-1 block text-xs font-medium text-muted">来店履歴</div>
		<div class="flex flex-wrap items-center gap-2 text-sm">
		<span>来店店舗：</span>
		<select name="shop_cd" class="max-w-full{{ count($shops) < 2 ? ' displayNone' : '' }}">
		<option value="">▼店舗選択</option>
		@foreach ($shops as $cd => $name)
		<option value="{{ $cd }}"{{ $sel('shop_cd', $cd) }}>{{ $name }}</option>
		@endforeach
		</select>
		</div>

		<div class="mt-3 text-sm">来店期間：</div>
		@foreach (['start' => 'から', 'end' => 'まで'] as $side => $suffix)
		<div class="mt-1 flex flex-wrap items-center gap-1 text-sm">
		<select name="rireki_{{ $side }}_year"><option value="">&nbsp;</option>@foreach ($years as $y)<option value="{{ $y }}"{{ $sel("rireki_{$side}_year", $y) }}>{{ $y }}</option>@endforeach</select>年
		<select name="rireki_{{ $side }}_month"><option value="">&nbsp;</option>@for ($i = 1; $i <= 12; $i++)<option value="{{ $pad($i) }}"{{ $sel("rireki_{$side}_month", $i) }}>{{ $pad($i) }}</option>@endfor</select>月
		<select name="rireki_{{ $side }}_day"><option value="">&nbsp;</option>@for ($i = 1; $i <= 31; $i++)<option value="{{ $pad($i) }}"{{ $sel("rireki_{$side}_day", $i) }}>{{ $pad($i) }}</option>@endfor</select>日
		<select name="rireki_{{ $side }}_time"><option value="">&nbsp;</option>@for ($i = 0; $i < 24; $i++)<option value="{{ $pad($i) }}"{{ $sel("rireki_{$side}_time", $i) }}>{{ $pad($i) }}</option>@endfor</select>時{{ $suffix }}
		</div>
		@endforeach
	</div>
	</div>

	<div class="mt-4 flex justify-center">
		<x-ui.button variant="primary" type="submit" value="表示" icon="search">表示</x-ui.button>
	</div>
@if ($formCd !== null)
<input type="hidden" name="f" value="{{ $formCd }}" />
@endif
</form>
