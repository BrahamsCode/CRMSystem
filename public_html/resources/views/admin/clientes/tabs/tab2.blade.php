{{-- Legacy: system/category1/inc/detail_tab2.php (個人情報 / 法人情報; la incluye tabs/tab1 y también se abre sola con ?tab=2).
     Variables:
       $customer  modelo tb_customer (columnas legacy)
       $showImei  bool: checkImeiItem() → existe el項目 imei en tb_koumoku (system_cate = 1)
     Los campos enmascarados usan $kengen->myKengen[N][1] → @can('kengen', [N, 1]). --}}
<x-ui.card class="tabBody mt-4">

@if ($customer->type != '法人')
	<!--個人情報 start-->
	<div id="kojinOption">

	<dl class="grid grid-cols-1 gap-x-6 gap-y-4 sm:grid-cols-2">
	<div><dt class="text-xs font-medium text-muted">個人メールアドレス</dt><dd class="mt-0.5 break-words text-ink">@can('kengen', [27, 1]){{ $customer->kojin_mail }}@else**********@endcan</dd></div>
	<div><dt class="text-xs font-medium text-muted">携帯電話番号</dt><dd class="mt-0.5 break-words text-ink">@can('kengen', [26, 1]){{ $customer->kojin_mobile }}@else**********@endcan</dd></div>
	<div><dt class="text-xs font-medium text-muted">勤務先 名前</dt><dd class="mt-0.5 break-words text-ink"><span title="@can('kengen', [29, 1]){{ $customer->kinmusaki_name_kana }}@else**********@endcan">
			@can('kengen', [30, 1]){{ $customer->kinmusaki_name }}@else**********@endcan</span></dd></div>
	<div><dt class="text-xs font-medium text-muted">勤務先 業種</dt><dd class="mt-0.5 break-words text-ink">@can('kengen', [31, 1]){{ $customer->kinmusaki_gyoushu }}@else*****@endcan</dd></div>
	<div><dt class="text-xs font-medium text-muted">勤務先 電話番号</dt><dd class="mt-0.5 break-words text-ink">@can('kengen', [32, 1]){{ $customer->kinmusaki_tel }}@else**********@endcan</dd></div>
	<div><dt class="text-xs font-medium text-muted">勤務先 ファックス番号</dt><dd class="mt-0.5 break-words text-ink">@can('kengen', [33, 1]){{ $customer->kinmusaki_fax }}@else**********@endcan</dd></div>
		@if ($showImei ?? false)
		
	<div class="sm:col-span-2"><dt class="text-xs font-medium text-muted">IMEI</dt><dd class="mt-0.5 break-words text-ink">@can('kengen', [51, 1]){{ $customer->imei }}@else**********@endcan</dd></div>
		@endif
</dl>

	</div>
	<!--個人情報 end-->

@else

	<!--法人情報 start-->
	<div id="houjinOption">

	<dl class="grid grid-cols-1 gap-x-6 gap-y-4 sm:grid-cols-2">
	<div><dt class="text-xs font-medium text-muted">設立年月日</dt><dd class="mt-0.5 break-words text-ink">{{ $customer->houjin_setsuritsu }}</dd></div>
	<div><dt class="text-xs font-medium text-muted">資本金</dt><dd class="mt-0.5 break-words text-ink">{{ $customer->houjin_shihon }}</dd></div>
	<div class="sm:col-span-2"><dt class="text-xs font-medium text-muted">代表者 名前</dt><dd class="mt-0.5 break-words text-ink"><span title="{{ $customer->daihyousha_name_kana }}">{{ $customer->daihyousha_name }}</span></dd></div>
	<div><dt class="text-xs font-medium text-muted">代表者 生年月日</dt><dd class="mt-0.5 break-words text-ink">{{ $customer->daihyousha_birth }}</dd></div>
	<div><dt class="text-xs font-medium text-muted">代表者 性別</dt><dd class="mt-0.5 break-words text-ink">{{ $customer->daihyousha_sex }}</dd></div>
	<div><dt class="text-xs font-medium text-muted">業種</dt><dd class="mt-0.5 break-words text-ink">{{ $customer->houjin_gyoushu }}</dd></div>
	<div><dt class="text-xs font-medium text-muted">部署</dt><dd class="mt-0.5 break-words text-ink">{{ $customer->houjin_busho }}</dd></div>
	<div class="sm:col-span-2"><dt class="text-xs font-medium text-muted">担当者 名前</dt><dd class="mt-0.5 break-words text-ink"><span title="{{ $customer->tantou_name_kana }}">{{ $customer->tantou_name }}</span></dd></div>
	<div><dt class="text-xs font-medium text-muted">担当者 電話番号</dt><dd class="mt-0.5 break-words text-ink">{{ $customer->tantou_tel }}</dd></div>
	<div><dt class="text-xs font-medium text-muted">担当者 ファックス番号</dt><dd class="mt-0.5 break-words text-ink">{{ $customer->tantou_fax }}</dd></div>
	<div class="sm:col-span-2"><dt class="text-xs font-medium text-muted">担当者 メールアドレス</dt><dd class="mt-0.5 break-words text-ink">{{ $customer->tantou_mail }}</dd></div>
</dl>
	</div>
	<!--法人情報 end-->
@endif

</x-ui.card>
