{{-- Legacy: system/category1/inc/detail_tab.php (pestaña 顧客情報; incluye detail_tab2.php y detail_tab3.php al final).
     Variables:
       $customer      modelo tb_customer (columnas legacy) + shoukaisha_name
       $shopList      array cd => kaishamei de tb_shop (disp_flg != 9)
       $staffEnabled  bool: módulo スタッフ管理 activo (muestra la fila 指名担当者)
       $staffName     string|null: tb_staff.name de $customer->tb_staff_cd
       $rankRows      array|null: filas de ランク (una por módulo 顧客ランク% activo): ['title' => '会計金額によるランク'|'来店回数によるランク',
                      'now' => nombre de la ランク actual, 'pre' => nombre de la anterior]. null/vacío = sin módulo de ランク.
       + las de tabs/tab2 y tabs/tab3.
     Los campos enmascarados usan el permiso legacy $kengen->myKengen[N][1] → @can('kengen', [N, 1]) (master incluido en el Gate). --}}
@use('App\Services\Customers\LegacyPlain')
@php
    // 誕生日設定
    $kojinBirth = (string) ($customer->kojin_birth ?? '');
    if ($kojinBirth != '' && $kojinBirth != '//') {
        $kojinBirthParts = explode('/', $kojinBirth) + ['', '', ''];
        if ($kojinBirthParts[0] == '') {
            $kojinBirthParts[0] = '****';
        }
        $kojinBirthDisp = $kojinBirthParts[0] . '/' . $kojinBirthParts[1] . '/' . $kojinBirthParts[2];
    } else {
        $kojinBirthDisp = '---';
    }
    // Fechas epoch → 'Y/m/j H時i分' (sin 1970 si no hay valor)
    $epochDisp = fn ($v) => is_numeric($v) && $v > 0
        ? \Illuminate\Support\Carbon::createFromTimestamp($v, 'Asia/Tokyo')->format('Y/m/j H時i分')
        : '';
@endphp
<div class="space-y-4">
@php
    // Clases de la ficha (lista de datos): etiqueta y valor
    $dt = 'text-xs font-medium text-muted';
    $dd = 'mt-0.5 break-words text-ink';
@endphp

<x-ui.card>
<p class="text-xs text-muted">{{ $customer->name_kana }}</p>
<p class="font-heading text-2xl font-semibold text-ink">{{ $customer->name }}</p>

<dl class="mt-4 grid grid-cols-1 gap-x-6 gap-y-4 sm:grid-cols-2 lg:grid-cols-3">
	<div><dt class="{{ $dt }}">会員番号@if ($customer->type)({{ $customer->type }})@endif</dt><dd class="{{ $dd }} tnum">{{ $customer->id }}</dd></div>
	<div><dt class="{{ $dt }}">管理番号</dt><dd class="{{ $dd }}">{{ $customer->kanri_id }}</dd></div>
	<div><dt class="{{ $dt }}">登録店舗</dt><dd class="{{ $dd }}">{{ LegacyPlain::text($shopList[$customer->tb_shop_cd ?? ''] ?? '') }}</dd></div>

	<div class="sm:col-span-2 lg:col-span-3"><dt class="{{ $dt }}">住所</dt><dd class="{{ $dd }}">@can('kengen', [9, 1]){{ $customer->zip }}@else*******@endcan<br />
		@can('kengen', [10, 1]){{ $customer->pref }}@else****@endcan
		<span title="@can('kengen', [11, 1]){{ $customer->add_kana }}@else**********@endcan">
		@can('kengen', [14, 1]){{ $customer->add }}@else**********@endcan
		</span>
		@can('kengen', [15, 1]){{ $customer->add_number }}@else*******@endcan
		<span title="@can('kengen', [12, 1]){{ $customer->add_build_kana }}@else**********@endcan">
		@can('kengen', [13, 1]){{ $customer->add_build }}@else**********@endcan
		</span></dd></div>

	<div class="sm:col-span-2 lg:col-span-3"><dt class="{{ $dt }}">メールアドレス</dt><dd class="{{ $dd }}">
		@can('kengen', [20, 1]){{ $customer->email1 }}@else**********@endcan
		@if ($customer->email2)<br />
		(<small>サブアドレス：</small>@can('kengen', [21, 1]){{ $customer->email2 }})@else**********)@endcan
		@endif</dd></div>

	<div><dt class="{{ $dt }}">電話番号</dt><dd class="{{ $dd }} tnum">@can('kengen', [18, 1]){{ $customer->tel }}@else**********@endcan</dd></div>
	<div class="lg:col-span-2"><dt class="{{ $dt }}">ファックス番号</dt><dd class="{{ $dd }} tnum">@can('kengen', [19, 1]){{ $customer->fax }}@else**********@endcan</dd></div>

@if ($customer->type != '法人')
	<div><dt class="{{ $dt }}">生年月日</dt><dd class="{{ $dd }} tnum">@can('kengen', [23, 1]){{ $kojinBirthDisp }}@else****/**/**@endcan</dd></div>
	<div><dt class="{{ $dt }}">性別</dt><dd class="{{ $dd }}">@can('kengen', [24, 1]){{ $customer->kojin_sex }}@else*****@endcan</dd></div>
	<div><dt class="{{ $dt }}">職業</dt><dd class="{{ $dd }}">@can('kengen', [28, 1]){{ $customer->job }}@else*****@endcan</dd></div>
@endif

{{-- 指名担当者 (módulo スタッフ管理) --}}
@if ($staffEnabled ?? false)
	<div><dt class="{{ $dt }}">指名担当者</dt><dd class="{{ $dd }}">@if (($staffName ?? '') != ''){{ LegacyPlain::text($staffName) }}@else&nbsp;@endif</dd></div>
@endif

	<div class="sm:col-span-2"><dt class="{{ $dt }}">紹介者</dt><dd class="{{ $dd }}">{{ $customer->shoukaisha_name }}</dd></div>

{{-- 顧客ランク: 今回 ← 前回 por tipo de ranking --}}
@if (! empty($rankRows))
	<div class="sm:col-span-2 lg:col-span-3"><dt class="{{ $dt }}">ランク</dt><dd class="{{ $dd }}">
	<span class="sr-only">今回 ← 前回</span>
	<ul class="mt-1 flex flex-wrap gap-2">
@foreach ($rankRows as $rankRow)
	<li class="rounded-ctl border border-line bg-surface2 px-3 py-1.5 text-sm">{{ $rankRow['title'] }}：<strong class="text-base text-accent-fg">{{ $rankRow['now'] }}</strong> ← {{ $rankRow['pre'] }}</li>
@endforeach
	</ul></dd></div>
@endif
</dl>
</x-ui.card>

<x-ui.card>
<dl class="grid grid-cols-1 gap-x-6 gap-y-4 sm:grid-cols-2">
	<div><dt class="{{ $dt }}">登録年月日</dt><dd class="{{ $dd }} tnum">{{ $epochDisp($customer->touroku_date) }}</dd></div>
	<div><dt class="{{ $dt }}">最終情報更新日</dt><dd class="{{ $dd }} tnum">{{ $epochDisp($customer->update_date) }}</dd></div>
	<div><dt class="{{ $dt }}">ログインID</dt><dd class="{{ $dd }}">@can('kengen', [1, 1]){{ $customer->login_id }}@else**********@endcan</dd></div>
	<div><dt class="{{ $dt }}">パスワード</dt><dd class="{{ $dd }}">@can('kengen', [2, 1]){{ $customer->login_pass }}@else**********@endcan</dd></div>
	<div><dt class="{{ $dt }}">端末登録</dt><dd class="{{ $dd }}">
@if ($customer->felica_no)
		<x-ui.badge variant="info">端末登録有</x-ui.badge>
			<form method="post" name="felica_separate" id="felica_separate" class="mt-2" action="{{ route('admin.clientes.felica.destroy', $customer->cd) }}">
			@csrf
			@method('DELETE')
			<x-ui.button size="sm" variant="danger" name="felica_separate_form" id="felica_separate_form" value="関連付けを解除する" onclick="submitChk2();">関連付けを解除する</x-ui.button>
				{{-- POSTデータを全て返す (como el legacy, para volver a la misma ficha) --}}
				@foreach (request()->except(['_token', '_method']) as $key => $val)
				@continue(is_array($val))
				<input type="hidden" name="{{ $key }}" value="{{ $val }}" />
				@endforeach
			<input type="hidden" name="separate_flg" id="separate_flg" value="separate" />
			</form>
@else
		端末登録無
@endif
	</dd></div>
@if ($customer->felica_no)
	<div><dt class="{{ $dt }}">カードUID</dt><dd class="{{ $dd }} tnum">{{ $customer->felica_no }}</dd></div>
@endif
</dl>
</x-ui.card>
</div>

@include('admin.clientes.tabs.tab2')

@include('admin.clientes.tabs.tab3')
