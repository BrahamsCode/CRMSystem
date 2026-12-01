{{-- Legacy: system/category1/inc/detail_tabcustom.php (pestaña de categoría personalizada tb_search_cate de la ficha,
     tab=custom + search_cate_cd; parcial sin @extends).
     Variables:
       $customer               (modelo tb_customer: cd)
       $searchCateData         (tb_search_cate seleccionada: cd, name, record_type (1 = varios registros), disp_column)
       $fukusuGroupCd          (string|null: category_inner_group mostrado: ?fukusu_group_cd o MAX del cliente; solo record_type 1)
       $kanrenCd               (int|null: tb_raiten_rireki.cd enlazado a ese registro (関連済); bloquea el borrado)
       $customFields           (campos de la categoría con el valor del registro, ver tabs/_custom-fields: name, form_type, unit, comment, html)
       $firstSearchForm        (primer tb_search_form de la categoría por rank, disp_flg IN ('1','2'): cd, name; solo record_type 1)
       $posKoubaiSearchFormCd  (string|null: admin_master.pos_koubai_tb_search_form_cd)
       $customRecords          (LengthAwarePaginator, 5 por página; solo record_type 1: registros de tb_customer_sub de la categoría
                                (disp_flg '1') con claves category_inner_group, touroku_date, update_date, raiten_cd (tb_raiten_rireki.cd
                                enlazado o null), text_data y text_data_cd (tb_customer_sub.cd/text_data del campo $firstSearchForm))
       $relatedFeaturesConfig  (array: explode('<>', admin_master.related_features), lo define la ficha)
     JS usados de la ficha: send_tab(), submitChk(). --}}
@php
    $isFukusu = (float) ($searchCateData['record_type'] ?? 0) == 1;
    // Fecha epoch del legacy → 'Y/m/d H:i:s' en hora de Japón (vacío si no hay fecha: no se muestra 1970)
    $formatEpoch = fn ($epoch) => ($epoch !== null && $epoch !== '') ? \Illuminate\Support\Carbon::createFromTimestamp((int) $epoch, 'Asia/Tokyo')->format('Y/m/d H:i:s') : '';
    // Parámetros GET de la ficha que el legacy añadía en $addstr
    $addParams = ['tab' => 'custom', 'kaiin_cd' => $customer->cd];
    if (($searchCateData['cd'] ?? '') != '') {
        $addParams['search_cate_cd'] = $searchCateData['cd'];
    }
@endphp
<!--カスタマイズtable start-->
<div class="space-y-4">

<!--カスタマイズ情報table start-->
@if ($isFukusu && $fukusuGroupCd)
	<div class="flex flex-wrap justify-center gap-3">
	<x-ui.button variant="primary" icon="plus" :value="$searchCateData['name'] . 'を追加する'" onclick="document.add_record_form.submit();">{{ $searchCateData['name'] }}を追加する</x-ui.button>
	<x-ui.button icon="pencil" :value="$searchCateData['name'] . 'を修正する'" onclick="document.update_record_form.submit();">{{ $searchCateData['name'] }}を修正する</x-ui.button>
	<x-ui.button variant="danger" icon="trash" :value="$searchCateData['name'] . 'を削除する'" onclick="submitChk(document.delete_record_form);">{{ $searchCateData['name'] }}を削除する</x-ui.button>
	</div>
@endif

@if ($isFukusu)
<div class="grid grid-cols-1 gap-4 lg:grid-cols-[minmax(0,3fr)_minmax(0,2fr)]">
@endif

@if ($isFukusu && ! $fukusuGroupCd)
	<x-ui.card><x-ui.empty icon="inbox" :title="$searchCateData['name'] . 'がありません。'" /></x-ui.card>
@else
	<x-ui.card :title="$isFukusu ? $searchCateData['name'] . '番号：　' . $fukusuGroupCd : null" class="min-w-0">
	@if ($isFukusu && $kanrenCd)
		<x-slot:actions><x-ui.badge variant="warning">関連済</x-ui.badge></x-slot:actions>
	@endif
@include('admin.clientes.tabs._custom-fields', ['fields' => $customFields, 'baseCnt' => $searchCateData['disp_column']])
	</x-ui.card>
@endif


@if ($isFukusu)
<x-ui.card :title="$searchCateData['name'] . '一覧'" flush class="min-w-0">

@if ($customRecords->count() > 0)
		<p class="px-5 pt-4 text-sm font-semibold tnum">{{ $customRecords->firstItem() }}件～{{ $customRecords->lastItem() }}件目/{{ $customRecords->total() }}件中</p>

		<x-ui.table class="mt-3">
		<x-slot:head><tr>
		<th scope="col">番号</th>
		<th scope="col">{{ $firstSearchForm['name'] ?? '' }}</th>
		<x-ui.th numeric>登録/更新日</x-ui.th>
		<th scope="col"><span class="sr-only">詳細</span></th>
		</tr></x-slot:head>
		@foreach ($customRecords as $customRecord)
		<tr @if ($customRecord['category_inner_group'] == $fukusuGroupCd) class="bg-accent-soft"@endif>
		<td class="tnum">{{ $customRecord['category_inner_group'] }}</td>
		<td>
		<div class="max-h-20 overflow-y-auto">{{ str_replace('<>', '　', (string) $customRecord['text_data']) }}</div>
		</td>
		<td class="is-num tnum text-xs">
		{{ $formatEpoch($customRecord['touroku_date']) }}<br />
		<span class="text-muted">{{ $formatEpoch($customRecord['update_date']) }}</span>
		</td>
		<td class="text-right">
			<div class="flex flex-col items-end gap-1">
			@if ($customRecord['category_inner_group'] == $fukusuGroupCd)
			<x-ui.badge variant="warning">選択中</x-ui.badge>
			@else
			<x-ui.button size="sm" :href="route('admin.clientes.show', array_merge([$customer->cd, 'page' => request('page'), 'kensu' => $customRecords->perPage(), 'fukusu_group_cd' => $customRecord['category_inner_group']], $addParams))">詳細</x-ui.button>
				@if (($customRecord['raiten_cd'] ?? '') != '')<x-ui.badge>関連済</x-ui.badge>@endif
			@endif

			@if (($posKoubaiSearchFormCd ?? '') != '' && ($firstSearchForm['cd'] ?? null) == $posKoubaiSearchFormCd)
			<x-ui.button size="sm" :href="route('admin.clientes.show', [$customer->cd, 'tab' => '11', 'kaiin_cd' => $customer->cd, 'tb_customer_sub_cd' => $customRecord['text_data_cd']])">購買履歴</x-ui.button>
			@endif
			</div>
		</td>
		</tr>
		@endforeach
		</x-ui.table>

		@if ($customRecords->lastPage() > 1)
		<x-slot:footer>
		@include('admin.clientes.partials.page-control', ['paginator' => $customRecords, 'params' => $addParams + ($fukusuGroupCd != '' ? ['fukusu_group_cd' => $fukusuGroupCd] : [])])
		</x-slot:footer>
		@endif
@else
		<x-ui.empty icon="inbox" :title="$searchCateData['name'] . 'がありません。'" />
@endif

</x-ui.card>
</div>

	<div class="flex flex-wrap justify-center gap-3">

		<form method="post" name="add_record_form" id="add_record_form" class="form" action="{{ $pendingRoute('admin.clientes.custom-records.create') }}">
		@csrf
		<x-ui.button variant="primary" type="submit" icon="plus" name="add_record" id="add_record" :value="$searchCateData['name'] . 'を追加する'">{{ $searchCateData['name'] }}を追加する</x-ui.button>
		<input type="hidden" name="kaiin_cd" id="kaiin_cd" class="btn" value="{{ $customer->cd }}">
		<input type="hidden" name="tab" id="tab" value="custom">
		<input type="hidden" name="act" id="act" value="new">
		<input type="hidden" name="search_cate_cd" id="search_cate_cd" class="btn" value="{{ $searchCateData['cd'] }}">
		<input type="hidden" name="page" id="page" value="{{ request('page') }}" />
		</form>
		@if ($fukusuGroupCd)
		<form method="post" name="update_record_form" id="add_record_form" class="form" action="{{ $pendingRoute('admin.clientes.custom-records.create') }}">
		@csrf
		<x-ui.button type="submit" icon="pencil" name="add_record" id="add_record" :value="$searchCateData['name'] . 'を修正する'">{{ $searchCateData['name'] }}を修正する</x-ui.button>
		<input type="hidden" name="kaiin_cd" id="kaiin_cd" class="btn" value="{{ $customer->cd }}">
		<input type="hidden" name="tab" id="tab" value="custom">
		<input type="hidden" name="act" id="act" value="up">
		<input type="hidden" name="fukusu_group_cd" id="fukusu_group_cd" value="{{ $fukusuGroupCd }}">
		<input type="hidden" name="search_cate_cd" id="search_cate_cd" class="btn" value="{{ $searchCateData['cd'] }}">
		<input type="hidden" name="page" id="page" value="{{ request('page') }}" />
		</form>
		<form method="post" name="delete_record_form" id="delete_record_form" class="form" action="{{ $pendingRoute('admin.clientes.custom-records.destroy') }}">
		@csrf
		@if ($kanrenCd)
		<x-ui.button variant="danger" icon="trash" name="add_record" id="add_record" :value="$searchCateData['name'] . 'を削除する'" disabled>{{ $searchCateData['name'] }}を削除する</x-ui.button>
		@else
		<x-ui.button variant="danger" icon="trash" name="add_record" id="add_record" :value="$searchCateData['name'] . 'を削除する'" onclick="submitChk(document.delete_record_form);">{{ $searchCateData['name'] }}を削除する</x-ui.button>
		@endif
		<input type="hidden" name="kaiin_cd" id="kaiin_cd" class="btn" value="{{ $customer->cd }}">
		<input type="hidden" name="tab" id="tab" value="custom">
		<input type="hidden" name="fukusu_group_cd" id="fukusu_group_cd" value="{{ $fukusuGroupCd }}">
		<input type="hidden" name="search_cate_cd" id="search_cate_cd" class="btn" value="{{ $searchCateData['cd'] }}">
		<input type="hidden" name="page" id="page" value="{{ request('page') }}" />
		</form>
		@endif

	</div>
@endif
</div>
<!--カスタマイズtable end-->
@if (isset($relatedFeaturesConfig[2]) && $relatedFeaturesConfig[2] == $searchCateData['cd'])
	<x-ui.button variant="ghost" class="backBtnStyle mt-4" onclick="send_tab('9',''); return false;">戻る</x-ui.button>
@endif
