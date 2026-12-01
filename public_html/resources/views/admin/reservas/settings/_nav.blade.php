{{-- Navegación de 予約設定 (legacy: «各店舗設定 / 予約フォーム設定 / 機能設定 / 注釈設定» con la actual sin enlace). Variable: $current --}}
@php
	$tabs = [
		'shop' => '各店舗設定',
		'form' => '予約フォーム設定',
		'features' => '機能設定',
		'comment' => '注釈設定',
	];
@endphp
<ul class="rs-nav">
@foreach ($tabs as $key => $label)
<li>@if ($key === $current)<span aria-current="page">{{ $label }}</span>@else<a href="{{ route('admin.reservas.settings.' . $key) }}">{{ $label }}</a>@endif</li>
@endforeach
</ul>
