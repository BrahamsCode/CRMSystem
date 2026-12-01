{{-- Legacy: system/category3/reservation/reserve_new_complete.php (?reserve_cd=): 予約新規登録 完了.
     Variables:
       $reservation   SimpleReservation (user_name, user_tel, user_mail, reserve_people con entidades HTML: {!! !!})
       $customer      ?object socio (id) — el legacy solo mostraba 会員番号 con kaiin_cd en la URL (nunca); aquí si es socio
       $shopName      ?string tienda
       $staff         ?object 指名 (name)
       $categoryName  ?string 予約内容 (con entidades)
       $canSeeMail    bool permiso 20-1 o master
       $siteName      nombre del sitio --}}
@use('App\Services\Customers\LegacyPlain')
@extends('layouts.legacy')

@section('menu', 'promocion')
@section('title', '予約新規登録 - ' . $siteName)

@section('js')
<script type="text/javascript">
$(document).ready(function() {
	$(".ac5").accordion({ collapsible: true , active: false});
	$(".ac5").accordion('option', 'active', 0);
	window.scroll(0,0);
});
</script>
@endsection

@php $at = $reservation->reservedAt(); @endphp

@section('content')
<x-ui.card title="予約新規登録 完了">
<div class="flex flex-wrap justify-center gap-3">
@can('kengen', [1026, 2])<x-ui.button :href="route('admin.reservas.simple.customer-search')" icon="plus">続けて新規登録する</x-ui.button>@endcan
@can('kengen', [1026, 1])<x-ui.button :href="route('admin.reservas.simple.calendar')" icon="search">予約一覧から検索する</x-ui.button>@endcan
</div>

<p class="mt-5 mb-3">登録情報は以下の通りです。</p>

<fieldset class="mb-6 min-w-0">
<legend class="mb-3 font-heading text-base font-semibold text-ink">予約情報</legend>
<dl class="grid grid-cols-1 gap-x-6 gap-y-4 sm:grid-cols-2">
@if ($customer)
	
	<div><dt class="text-xs font-medium text-muted">会員番号</dt><dd class="mt-0.5 break-words text-ink">{{ $customer->id }}</dd></div>
@endif

	
	<div><dt class="text-xs font-medium text-muted">店舗</dt><dd class="mt-0.5 break-words text-ink">{{ LegacyPlain::text($shopName) }}</dd></div>
	<div><dt class="text-xs font-medium text-muted">名前</dt><dd class="mt-0.5 break-words text-ink">{!! $reservation->user_name !!}</dd></div>
	<div><dt class="text-xs font-medium text-muted">携帯電話番号</dt><dd class="mt-0.5 break-words text-ink">{!! $reservation->user_tel !!}</dd></div>
	<div><dt class="text-xs font-medium text-muted">メールアドレス</dt><dd class="mt-0.5 break-words text-ink">{!! $canSeeMail ? $reservation->user_mail : '**********' !!}</dd></div>
	<div><dt class="text-xs font-medium text-muted">予約年月日</dt><dd class="mt-0.5 break-words text-ink">{{ $at?->format('Y/m/d') }}</dd></div>
	<div><dt class="text-xs font-medium text-muted">時間</dt><dd class="mt-0.5 break-words text-ink">{{ $at?->format('H:i') }}</dd></div>
@if ((string) $reservation->reserve_people !== '')
	
	<div><dt class="text-xs font-medium text-muted">人数</dt><dd class="mt-0.5 break-words text-ink">{!! $reservation->reserve_people !!}</dd></div>
@endif

	
	<div><dt class="text-xs font-medium text-muted">予約内容</dt><dd class="mt-0.5 break-words text-ink">{!! $categoryName !!}</dd></div>
@if ((string) $reservation->reserve_nomination !== '')
	
	<div><dt class="text-xs font-medium text-muted">指名</dt><dd class="mt-0.5 break-words text-ink">{{ $staff?->name }}</dd></div>
@endif
</dl>
</fieldset>

<div class="flex flex-wrap justify-center gap-3">
@can('kengen', [1026, 2])<x-ui.button :href="route('admin.reservas.simple.customer-search')" icon="plus">続けて新規登録する</x-ui.button>@endcan
@can('kengen', [1026, 1])<x-ui.button :href="route('admin.reservas.simple.calendar')" icon="search">顧客一覧から検索する</x-ui.button>@endcan
</div>
</x-ui.card>
@endsection
