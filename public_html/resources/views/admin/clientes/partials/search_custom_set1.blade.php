{{-- Legacy: system/category1/customer/customer_list.php (bloque カスタマイズ検索フォーム).
     Variables:
       $customSearchCategories  tb_search_cate de la categoría (disp_flg <> '9', serach_flg = '1', hyouji_flg = '1', orden rank),
                                cada una con 'cd', 'name' y 'forms' = tb_search_form (disp_flg <> '9', serach_flg = '1', orden rank)
       $filters, $hiddenSearchMenus, $cellTag, $yoyakuMenus, $isMaster  (ver partials/search_set1 y partials/search_form_field)
--}}
@php
    $cellTag = $cellTag ?? 'th';
    $hiddenSearchMenus = $hiddenSearchMenus ?? [];
@endphp
@foreach ($customSearchCategories as $searchCate)
@php
    $menuKey = 'custom' . $searchCate['cd'];
    $forms = $searchCate['forms'] ?? [];
    $formCount = count($forms);
@endphp
<fieldset class="mb-5 min-w-0">
@include('admin.clientes.partials.search_legend', ['menu' => $menuKey, 'label' => $searchCate['name'], 'hiddenSearchMenus' => $hiddenSearchMenus])
<div class="searchDiv" menu="{{ $menuKey }}"@if (in_array($menuKey, $hiddenSearchMenus)) style="display:none;"@endif>
<div class="grid grid-cols-1 gap-x-6 gap-y-4 rounded-card border border-line bg-surface p-4 sm:grid-cols-2 xl:grid-cols-3">
@foreach ($forms as $searchForm)
@php $num = $loop->iteration; @endphp
	<div class="min-w-0">

		<span class="mb-1 block text-xs font-medium text-muted">{{ $searchForm['name'] }}</span>

@include('admin.clientes.partials.search_form_field', ['form' => $searchForm])

	</div>
@endforeach

</div>
</div>
</fieldset>
@endforeach
