{{-- Legacy: system/inc/search_method_set1.php (検索設定テーブル, 2012.12.07).
     Variables: $filters, $hiddenSearchMenus, $cellTag (ver partials/search_set1)
--}}
@php
    $cellTag = $cellTag ?? 'th';
    $hiddenSearchMenus = $hiddenSearchMenus ?? [];
    $filters = $filters ?? [];
    $v = fn (string $key) => old($key, $filters[$key] ?? null);
@endphp
<fieldset class="mb-5 min-w-0">
@include('admin.clientes.partials.search_legend', ['menu' => 'method', 'label' => '検索設定', 'hiddenSearchMenus' => $hiddenSearchMenus])
<div class="searchDiv" menu="method"@if (in_array('method', $hiddenSearchMenus)) style="display:none;"@endif>
<p>※検索項目「登録区分」は絞込み条件選択の対象外です。必ず検索条件に一致するもので検索されます。</p>
<div class="grid grid-cols-1 gap-x-6 gap-y-4 rounded-card border border-line bg-surface p-4 sm:grid-cols-2 xl:grid-cols-3">

		<div class="min-w-0">
			<span class="mb-1 block text-xs font-medium text-muted">検索方法</span>

			<input type="radio" name="search_method1_type" value="1" @checked($v('search_method1_type') != '2')/>AND検索&emsp;
			<input type="radio" name="search_method1_type" value="2" @checked($v('search_method1_type') == '2') />OR検索
		</div>

		<div class="min-w-0">
			<span class="mb-1 block text-xs font-medium text-muted">絞込み条件</span>

			<input type="radio" name="search_method2_type" value="1" @checked($v('search_method2_type') != '2')/>検索条件に一致するもの&emsp;
			<input type="radio" name="search_method2_type" value="2" @checked($v('search_method2_type') == '2') />検索条件に一致しないもの
		</div>


</div>
</div>
</fieldset>
