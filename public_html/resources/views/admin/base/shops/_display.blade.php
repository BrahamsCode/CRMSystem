{{-- Tabla de solo lectura de una tienda (shop_detail / shop_new_confirm / shop_new_complete).
     $variant: detail | confirm | complete. $d = columnas de tb_shop (o datos del formulario), $areaName, $categories, $admin, $extShop
     UI moderna (2026-12-01; S5 en préstamo): tarjeta con lista de definición .op-dl; las filas ocultas con $hide
     (tienda externa) siguen ocultas en cada elemento. --}}
@php
    $hide = $extShop ? " style='display: none'" : '';
    $isNew = (int) ($d['is_new_store'] ?? 0) === 1;
    $start = (string) ($d['new_store_start_date'] ?? '');
    $end = (string) ($d['new_store_end_date'] ?? '');
    $category = isset($d['shop_category_cd'], $categories[$d['shop_category_cd']]) ? $categories[$d['shop_category_cd']] : '';
    $beacon = fn ($v) => (int) $v > 0 ? ((int) $v / 100) . 'm以内' : '至近距離';
@endphp
<x-ui.card :title="$variant === 'detail' ? '店舗・営業所 情報' : '店舗情報'" class="mb-5">
<dl class="op-dl">
	@if ($variant === 'detail')
	<div><dt>会社名/屋号(カナ)</dt><dd><small>{{ $d['kaishamei_kana'] ?? '' }}</small></dd></div>
	<div><dt>会社名/屋号</dt><dd>{{ $d['kaishamei'] ?? '' }}</dd></div>
	@else
	<div><dt>会社名/屋号</dt><dd>{{ $d['kaishamei'] ?? '' }}</dd></div>
	<div><dt>会社名/屋号（カナ）</dt><dd><small>{{ $d['kaishamei_kana'] ?? '' }}</small></dd></div>
	@endif
	<div><dt>店舗グループ</dt><dd>@if ($variant === 'detail')<small>{{ $category }}</small>@else{{ $category }}@endif</dd></div>
	<div><dt>エリア情報</dt><dd>{{ $areaName ?? ($variant === 'confirm' ? '' : '---') }}</dd></div>
	<div class="is-wide"><dt>ステイタス</dt><dd>
			<div style="display: inline-block; margin-right: 20px;">
				@if ((int) ($d['is_closed'] ?? 0) === 1)
					閉店済み
				@else
					営業中
				@endif
			</div>
			新店フラグ : {{ $isNew ? 'あり' : 'なし' }}
			@if ($isNew)
				新店期間 :
				@if ($start !== '' && $end !== '')
					{{ $start }} から {{ $end }} まで
				@elseif ($start !== '')
					{{ $start }} から
				@elseif ($end !== '')
					 {{ $end }} まで
				@else
					設定無し
				@endif
			@endif
		</dd></div>
	<div><dt>郵便番号</dt><dd>{{ $d['zip'] ?? '' }}</dd></div>
	<div><dt>都道府県</dt><dd>{{ $d['pref'] ?? '' }}</dd></div>
	<div><dt>市区町村(カナ)</dt><dd><small>{{ $d['add_kana'] ?? '' }}</small></dd></div>
	<div><dt>市区町村</dt><dd>{{ $d['add'] ?? '' }}</dd></div>
	<div><dt>番地</dt><dd>{{ $d['add_number'] ?? '' }}</dd></div>
	<div><dt>マンション・ビル名(カナ)</dt><dd><small>{{ $d['add_build_kana'] ?? '' }}</small></dd></div>
	<div><dt>マンション・ビル名</dt><dd>{{ $d['add_build'] ?? '' }}</dd></div>
	<div><dt>電話番号</dt><dd>{{ $d['tel'] ?? '' }}</dd></div>

		<div><dt>{{ $variant === 'detail' ? 'ファックス番号' : 'ファックス' }}</dt><dd>{{ $d['fax'] ?? '' }}</dd></div>
	@if ((string) $admin->application_use_flg === '1')
	<div><dt>マイコレ検索用電話番号</dt><dd>{{ $d['mycolle_tel'] ?? '' }}</dd></div>
	@endif
	<div><dt>店舗ホームページアドレス</dt><dd>{{ $d['shop_url'] ?? '' }}</dd></div>
	<div><dt>お問い合わせ用メールアドレス</dt><dd>{{ $d['email'] ?? '' }}</dd></div>
	<div{!! $hide !!}><dt>責任者(カナ)</dt><dd><small>{{ $d['tantou_kana'] ?? '' }}</small></dd></div>
	<div{!! $hide !!}><dt>責任者</dt><dd>{{ $d['tantou'] ?? '' }}</dd></div>
	<div{!! $hide !!}><dt>給与丸め</dt><dd>{{ $d['kyuyo_marume'] ?? '' }}分</dd></div>
	<div{!! $hide !!}><dt>始業時間</dt>@if ($variant === 'detail')
	 <dd>{{ ($d['start_work_time1'] ?? '') !== '' && $d['start_work_time1'] !== '0' ? $d['start_work_time1'] . '時 ' : '' }}{{ ($d['start_work_time2'] ?? '') !== '' && $d['start_work_time2'] !== '0' ? $d['start_work_time2'] . '分' : '' }}</dd>
	 @else
	 <dd>{{ $d['start_work_time1'] ?? '' }}時&nbsp;{{ $d['start_work_time2'] ?? '' }}分</dd>
	 @endif</div>

	 <div{!! $hide !!}><dt>休憩時間</dt><dd>{{ ($d['break_time'] ?? '') !== '' ? $d['break_time'] . '分' : '' }}</dd></div>
	<div{!! $hide !!}><dt>仕入れID</dt><dd>{{ $d['shiire_id'] ?? '' }}</dd></div>
		<div{!! $hide !!}><dt>仕入れパスワード</dt><dd>{{ $d['shiire_pass'] ?? '' }}</dd></div>
	<div{!! $hide !!}><dt>緯度</dt><dd>{{ $d['latitude'] ?? '' }}</dd></div>
		<div{!! $hide !!}><dt>経度</dt><dd>{{ $d['longitude'] ?? '' }}</dd></div>
	@if ((string) $admin->application_use_flg === '1' && (string) $admin->beacon_use_flg === '1')
	<div><dt>来店用ビーコン距離</dt><dd>{{ $beacon($d['beacon_visiting_area'] ?? 0) }}</dd></div>
		<div><dt>会計用ビーコン距離</dt><dd>{{ $beacon($d['beacon_accounting_area'] ?? 0) }}</dd></div>
	@endif
</dl>
</x-ui.card>
