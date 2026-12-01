{{-- Legacy: system/category1/inc/detail_tab9.php (pestaña カルテ / 関連情報 de la ficha; parcial sin @extends).
     El legacy hace exit si admin_master.related_features no tiene categoría ($relatedFeaturesConfig[2] vacío):
     la ficha no debe incluir esta pestaña en ese caso.
     Variables:
       $customer               (modelo tb_customer: cd, id, name)
       $relatedFeaturesConfig  (array: explode('<>', admin_master.related_features); [1] = '1' ポイント / '2' スタンプ, [2] = tb_search_cate.cd)
       $searchCateData         (tb_search_cate de $relatedFeaturesConfig[2]: cd, name, disp_column, disp_flg; null si no existe)
       $karuteLabel            (string: manageWord('カルテ', 'c1_customer_detail[カルテ]'))
       $packName, $packTab     (string|null, int|null: 'ポイント'/8 o 'スタンプ'/10 si el paquete está activo en tb_base_system_*; null si no)
       $relatedFeature         (fila tb_raiten_rireki seleccionada (?related_features_cd o la última): cd, shop_cd, raiten_time; null si no hay)
       $relatedLog             (fila tb_point_log o tb_stamp_log enlazada a $relatedFeature + staff_name; null si no hay)
       $relatedFields          (campos de la categoría para $relatedFeature, ver tabs/_custom-fields: name, form_type, unit, comment, html)
       $shopList               (array cd => kaishamei de tb_shop)
       $timeline               (LengthAwarePaginator, 15 por página: filas del UNION legacy con claves cd, shori_time, tb_shop_cd,
                                data1, data2, data3, data4, cate ('raiten'|'point'|'stamp'|'karute'))
     JS usados de la ficha: send_tab(), submitChk(). --}}
@use('App\Services\Customers\LegacyPlain')
@php
    $youbi = ['日', '月', '火', '水', '木', '金', '土'];
    // Fecha epoch del legacy → Carbon en hora de Japón (null si no hay fecha: no se muestra 1970)
    $toDate = fn ($epoch) => ($epoch !== null && $epoch !== '' && is_numeric($epoch)) ? \Illuminate\Support\Carbon::createFromTimestamp((int) $epoch, 'Asia/Tokyo') : null;
    $packType = $relatedFeaturesConfig[1] ?? null;
@endphp
@if (! $searchCateData || $searchCateData['disp_flg'] != '1')
<x-ui.alert variant="warning">カルテ：設定されていないか非表示になっています。</x-ui.alert>
@else

<div class="space-y-4">

	<div class="flex flex-wrap justify-end gap-2">
		<x-ui.button size="sm" variant="ghost" onclick="send_tab('4',''); return false;">来店履歴のみを表示</x-ui.button>
	@if ($packName && $packType != '')
		<x-ui.button size="sm" variant="ghost" :onclick="'send_tab(' . \Illuminate\Support\Js::from((string) $packTab) . ',\'\'); return false;'">{{ $packName }}のみを表示</x-ui.button>
	@endif
		<x-ui.button size="sm" variant="ghost" :onclick="'send_tab(\'custom\',' . \Illuminate\Support\Js::from((string) $searchCateData['cd']) . '); return false;'">{{ $searchCateData['name'] }}のみを表示</x-ui.button>
	</div>

	<div class="grid grid-cols-1 gap-4 lg:grid-cols-[minmax(0,3fr)_minmax(0,2fr)]">
	<div class="min-w-0 space-y-4">

	@if (empty($relatedFeature['cd']))
		<x-ui.card><x-ui.empty icon="inbox" :title="$karuteLabel . 'データがありません。'" /></x-ui.card>

	@else

	<div class="flex flex-wrap gap-2">
	<x-ui.button variant="primary" icon="plus" :value="$karuteLabel . 'を追加'" onclick="document.add_record_form.submit();">{{ $karuteLabel }}を追加</x-ui.button>
	<x-ui.button icon="pencil" :value="$karuteLabel . 'を修正'" onclick="document.update_record_form.submit();">{{ $karuteLabel }}を修正</x-ui.button>
	<x-ui.button variant="danger" icon="trash" :value="$karuteLabel . 'を削除'" onclick="submitChk(document.delete_record_form);">{{ $karuteLabel }}を削除</x-ui.button>
	</div>
	<p class="text-xs text-muted">※「{{ $karuteLabel }}を削除」した場合は、<strong class="text-ink">来店情報の削除・カルテ情報の削除{{ $packName ? '・' . $packName . '情報の操作履歴の削除(現在の' . $packName . 'は変動しません)' : '' }}</strong> が行われます。</p>

		<x-ui.card title="顧客情報">
			<dl class="grid grid-cols-1 gap-x-6 gap-y-4 sm:grid-cols-3">
				<div><dt class="text-xs font-medium text-muted">顧客ID</dt><dd class="mt-0.5 tnum">{{ $customer->id }}</dd></div>
				<div><dt class="text-xs font-medium text-muted">顧客名</dt><dd class="mt-0.5">{{ $customer->name }}</dd></div>
				<div><dt class="text-xs font-medium text-muted">処理店舗</dt><dd class="mt-0.5">{{ LegacyPlain::text($shopList[$relatedFeature['shop_cd']] ?? '') }}</dd></div>
			</dl>
		</x-ui.card>

		@php $raitenTime = $toDate($relatedFeature['raiten_time']); @endphp
		<x-ui.card title="来店履歴情報">
			<dl>
				<div><dt class="text-xs font-medium text-muted">来店日時</dt><dd class="mt-0.5 tnum">{{ $raitenTime?->format('Y/m/d H:i') }}&nbsp;({{ $raitenTime ? $youbi[$raitenTime->dayOfWeek] : '' }})</dd></div>
			</dl>
		</x-ui.card>


		{{-- ★★★★★ スタンプ・ポイント管理 ★★★★★ --}}
		@if ($relatedLog && ($packType == '1' || $packType == '2'))
		@php
			$logBairitsu = '';
			if ($packType == '1') {
				// ポイントの場合
				$logType = 'ポイント';
				$logUnit = 'Pt';
				$logRateUnit = '%';
				$jidouUnits = $relatedLog['jidou_point'];
				$sounyuUnits = $relatedLog['sounyu_point'];
				$pastUnits = (int) $relatedLog['shori_mae_point']; // 処理前ポイント数
			} else {
				// スタンプの場合
				$logType = 'スタンプ';
				$logUnit = '個';
				$logRateUnit = '円で1個';
				$jidouUnits = $relatedLog['jidou_stamp'];
				$tempDiv = ($relatedLog['percentage'] > 0) ? ((int) ($relatedLog['kaikei'] / $relatedLog['percentage'])) : 0;
				if ($tempDiv > 0) {
					$logBairitsu = '(' . (int) ($jidouUnits / $tempDiv) . '倍率)';
				}
				$sounyuUnits = $relatedLog['sounyu_stamp'];
				$pastUnits = (int) $relatedLog['shori_mae_stamp']; // 処理前スタンプ数
			}
			$shoriLabel = ((int) $sounyuUnits >= 0) ? '追加' : '削減';
			$shoriColor = ((int) $sounyuUnits >= 0) ? 'kyouchouBlue font-bold text-info tnum' : 'kyouchouRed font-bold text-danger tnum';
		@endphp
		<x-ui.card :title="$logType . '情報'">
			<p class="mb-3 text-xs font-medium text-muted">処理日 <span class="ml-1 text-sm text-ink tnum">{{ $toDate($relatedLog['touroku_date'])?->format('Y/m/d H:i') }}</span></p>
			<div class="grid grid-cols-1 gap-x-6 gap-y-4 sm:grid-cols-2">
				<div>
					<h3 class="mb-2 text-xs font-semibold text-muted">処理内容</h3>
					<dl class="grid grid-cols-[auto_1fr] gap-x-3 gap-y-1 text-sm">
						<dt class="text-muted">会計</dt><dd><span class="kyouchouBlue font-bold text-info tnum">{{ number_format((int) $relatedLog['kaikei']) }}</span> 円</dd>
						@if ($packType == '1')
						<dt class="text-muted">{{ $logType }}</dt><dd><span class="kyouchouRed font-bold text-danger tnum">{{ $relatedLog['shouhi_point'] }}</span> {{ $logUnit }} 使用</dd>
						<dt class="text-muted">差引会計</dt><dd><span class="kyouchouBlue font-bold text-info tnum">{{ number_format((int) $relatedLog['sashihiki_kaikei']) }}</span> 円</dd>
						@endif
					</dl>
					<p class="mt-2 text-sm">
						自動計算で <span class="kyouchouBlue font-bold text-info tnum">{{ $jidouUnits }}</span> {{ $logUnit }} 追加<br />
						{{ $shoriLabel }}処理で <span class="{{ $shoriColor }}">{{ abs((int) $sounyuUnits) }}</span> {{ $logUnit }} {{ $shoriLabel }}
					</p>
				</div>
				<div>
					<h3 class="mb-2 text-xs font-semibold text-muted">処理詳細</h3>
					<dl class="grid grid-cols-[auto_1fr] gap-x-3 gap-y-1 text-sm">
						<dt class="text-muted">支払方法</dt><dd>{{ ((float) $relatedLog['shiharai_houhou'] == 2) ? 'カード' : '現金' }}</dd>
						<dt class="text-muted">還元率</dt><dd>{{ $relatedLog['percentage'] . $logRateUnit }}@if ($logBairitsu !== '')<br/>{{ $logBairitsu }}@endif</dd>
						<dt class="text-muted">処理前{{ $logType }}</dt><dd class="tnum">{{ number_format($pastUnits) . $logUnit }}</dd>
						<dt class="text-muted">明細通知</dt><dd>{{ ((float) $relatedLog['meisai_mail'] == 1) ? '通知済' : '未' }}</dd>
						<dt class="text-muted">端末No</dt><dd>{{ ($relatedLog['tb_terminal_cd'] == '-1') ? '管理画面' : $relatedLog['tb_terminal_cd'] }}</dd>
						<dt class="text-muted">処理スタッフ</dt><dd>{{ LegacyPlain::text($relatedLog['staff_name']) }}</dd>
					</dl>
				</div>
			</div>
		</x-ui.card>

		@endif

		{{-- ★★★★★ 追加情報（カスタマイズフォーム） ★★★★★ --}}
		<x-ui.card :title="$searchCateData['name'] . '情報'">
@include('admin.clientes.tabs._custom-fields', ['fields' => $relatedFields, 'baseCnt' => $searchCateData['disp_column']])
		</x-ui.card>

	@endif

	</div>


	<x-ui.card title="タイムライン" flush>
@if ($timeline->count() > 0)
		<p class="px-5 pt-4 text-sm font-semibold tnum">{{ $timeline->firstItem() }}件～{{ $timeline->lastItem() }}件目/{{ $timeline->total() }}件中</p>

		<x-ui.table class="mt-3">
		<x-slot:head><tr>
		<th scope="col">処理日時</th>
		<th scope="col">説明</th>
		<th scope="col"><span class="sr-only">詳細</span></th>
		</tr></x-slot:head>
		@foreach ($timeline as $timelineRow)
		@php
			$shoriTime = $toDate($timelineRow['shori_time']);
			$isSelected = $timelineRow['cate'] == 'raiten' && $timelineRow['cd'] == ($relatedFeature['cd'] ?? null);
		@endphp
		<tr @if ($timelineRow['cd'] == ($relatedFeature['cd'] ?? null)) class="bg-accent-soft"@endif>
		<td class="tnum whitespace-nowrap">{{ $shoriTime?->format('Y/m/d H:i') }}&nbsp;({{ $shoriTime ? $youbi[$shoriTime->dayOfWeek] : '' }})<br /><span class="text-xs text-muted">{{ $timelineRow['cate'] == 'raiten' ? '来店' : '処理' }}</span></td>
		<td>
		@switch ($timelineRow['cate'])
			@case ('raiten')
				「{{ LegacyPlain::text($shopList[$timelineRow['tb_shop_cd']] ?? '') }}」の{{ $karuteLabel }}
				@break
			@case ('point')
			@case ('stamp')
				@php
					$unitName = $timelineRow['cate'] == 'point' ? 'ポイント' : 'スタンプ';
					$totalStamp = (int) $timelineRow['data1'] + (int) $timelineRow['data2'] - (int) $timelineRow['data3'];
				@endphp
				@if ($timelineRow['data4'] == '7')
{{ $unitName }}失効にて<span class="kyouchouRed font-bold text-danger tnum">{{ number_format((int) $timelineRow['data3']) }}</span>{{ $unitName }}失効
				@elseif ($totalStamp >= 0)
<span class="kyouchouBlue font-bold text-info tnum">{{ number_format($totalStamp) }}</span>{{ $unitName }}加算
				@else
<span class="kyouchouRed font-bold text-danger tnum">{{ number_format(abs($totalStamp)) }}</span>{{ $unitName }}削減
				@endif
				@break
			@case ('karute')
				<span class="kyouchouBlue font-bold text-info">{{ $karuteLabel }}</span>を追加
				@break
		@endswitch
		</td>
		<td class="text-right">
			@if ($timelineRow['cate'] == 'raiten')
			@if ($isSelected)
			<x-ui.badge variant="warning">選択中</x-ui.badge>
			@else
			<x-ui.button size="sm" :href="route('admin.clientes.show', [$customer->cd, 'page' => request('page'), 'kensu' => $timeline->perPage(), 'related_features_cd' => $timelineRow['cd'], 'tab' => '9', 'kaiin_cd' => $customer->cd])">詳細</x-ui.button>
			@endif
			@endif
		</td>
		</tr>
		@endforeach
		</x-ui.table>

		@if ($timeline->lastPage() > 1)
		<x-slot:footer>
		@include('admin.clientes.partials.page-control', ['paginator' => $timeline, 'params' => ['tab' => '9', 'kaiin_cd' => $customer->cd]])
		</x-slot:footer>
		@endif
@else
		<x-ui.empty icon="inbox" title="タイムラインがありません。" />
@endif
	</x-ui.card>
	</div>



	<div class="flex flex-wrap justify-center gap-3">

		<form method="post" name="add_record_form" id="add_record_form" class="form" action="{{ route('admin.clientes.visit-records.create') }}">
		@csrf
		{!! $popupInput ?? '' !!}
		<x-ui.button variant="primary" type="submit" icon="plus" name="add_record" id="add_record" :value="$karuteLabel . 'を追加'">{{ $karuteLabel }}を追加</x-ui.button>
		<input type="hidden" name="kaiin_cd" id="kaiin_cd" class="btn" value="{{ $customer->cd }}">
		<input type="hidden" name="tab" id="tab" value="9">
		<input type="hidden" name="act" id="act" value="new">
		<input type="hidden" name="page" id="page" value="{{ request('page') }}" />
		</form>
		@if (! empty($relatedFeature['cd']))
		<form method="post" name="update_record_form" id="add_record_form" class="form" action="{{ route('admin.clientes.visit-records.create') }}">
		@csrf
		{!! $popupInput ?? '' !!}
		<x-ui.button type="submit" icon="pencil" name="add_record" id="add_record" :value="$karuteLabel . 'を修正'">{{ $karuteLabel }}を修正</x-ui.button>
		<input type="hidden" name="kaiin_cd" id="kaiin_cd" class="btn" value="{{ $customer->cd }}">
		<input type="hidden" name="tab" id="tab" value="9">
		<input type="hidden" name="act" id="act" value="up">
		<input type="hidden" name="related_features_cd" id="related_features_cd" value="{{ $relatedFeature['cd'] }}">
		<input type="hidden" name="page" id="page" value="{{ request('page') }}" />
		</form>
		<form method="post" name="delete_record_form" id="delete_record_form" class="form" action="{{ route('admin.clientes.visit-records.destroy') }}">
		@csrf
		{!! $popupInput ?? '' !!}
		<x-ui.button variant="danger" icon="trash" name="add_record" id="add_record" :value="$karuteLabel . 'を削除'" onclick="submitChk(document.delete_record_form);">{{ $karuteLabel }}を削除</x-ui.button>
		<input type="hidden" name="kaiin_cd" id="kaiin_cd" class="btn" value="{{ $customer->cd }}">
		<input type="hidden" name="tab" id="tab" value="9">
		<input type="hidden" name="related_features_cd" id="related_features_cd" value="{{ $relatedFeature['cd'] }}">
		<input type="hidden" name="page" id="page" value="{{ request('page') }}" />
		</form>
		@endif

	</div>
</div>

@endif
