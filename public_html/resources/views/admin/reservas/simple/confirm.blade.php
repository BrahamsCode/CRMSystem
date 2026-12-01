{{-- Legacy: system/category3/reservation/reserve_new_confirm.php (rama «エラーないとき»: confirmación).
     Variables:
       $data, $act, $customer, $isMember, $ninsuFlg, $shimeiFlg, $canSeeMail, $siteName  (ver form.blade.php)
       $shopName      nombre de la tienda elegida
       $categoryName  予約内容 elegido (con entidades: {!! !!})
       $staffName     指名 elegido
       $hidden        campos que reenvían «書き直す» (a reserve_new.php) y «この内容で予約する» (al registro) --}}
@use('App\Services\Customers\LegacyPlain')
@extends('layouts.legacy')

@section('menu', 'promocion')
@section('title', ($act === 'new' ? '予約新規登録' : '予約登録情報 修正') . ' - ' . $siteName)

@section('js')
<script type="text/javascript">
$(document).ready(function() {
	$(".ac5").accordion({ collapsible: true , active: false});
	$(".ac5").accordion('option', 'active', 0);
	window.scroll(0,0);
});
</script>
@endsection

@section('content')
<x-ui.card :title="$act === 'new' ? '予約新規登録' : '予約登録情報 修正'">
<fieldset class="mb-6 min-w-0">
<legend class="mb-3 font-heading text-base font-semibold text-ink">予約情報</legend>
	<dl class="grid grid-cols-1 gap-x-6 gap-y-4 sm:grid-cols-2">
	@if ($isMember)
		
	<div><dt class="text-xs font-medium text-muted">会員番号</dt><dd class="mt-0.5 break-words text-ink">{{ $customer?->id }}</dd></div>
	@endif

		
	<div><dt class="text-xs font-medium text-muted">店舗</dt><dd class="mt-0.5 break-words text-ink">{{ LegacyPlain::text($shopName) }}</dd></div>
	<div><dt class="text-xs font-medium text-muted">名前</dt><dd class="mt-0.5 break-words text-ink">{{ $data['name'] }}</dd></div>
	<div><dt class="text-xs font-medium text-muted">携帯電話番号</dt><dd class="mt-0.5 break-words text-ink">{{ $data['tel_display'] ?? $data['tel'] }}</dd></div>
	<div><dt class="text-xs font-medium text-muted">メールアドレス</dt><dd class="mt-0.5 break-words text-ink">{{ $canSeeMail ? $data['email'] : '**********' }}</dd></div>
	<div><dt class="text-xs font-medium text-muted">予約年月日</dt><dd class="mt-0.5 break-words text-ink">{{ $data['hiduke'] }}</dd></div>
	<div><dt class="text-xs font-medium text-muted">時間</dt><dd class="mt-0.5 break-words text-ink">{{ $data['hour1'] }}時{{ $data['min1'] }}分</dd></div>
	@if ($ninsuFlg)
		
	<div><dt class="text-xs font-medium text-muted">人数</dt><dd class="mt-0.5 break-words text-ink">@if ($data['ninsuu'] !== ''){{ $data['ninsuu'] }}人@endif</dd></div>
	@endif

	@if ($data['category_cd'] !== '')
		
	<div><dt class="text-xs font-medium text-muted">予約内容</dt><dd class="mt-0.5 break-words text-ink">{!! $categoryName !!}</dd></div>
	@endif

	@if ($shimeiFlg && $data['staff_cd'] !== '')
		
	<div><dt class="text-xs font-medium text-muted">指名</dt><dd class="mt-0.5 break-words text-ink">{{ LegacyPlain::text($staffName) }}</dd></div>
	@endif

	
</dl>
	</fieldset>

	<div class="flex flex-wrap justify-center gap-3 pt-2">

	<form method="post" action="{{ route('admin.reservas.simple.create') }}">
	@csrf
	<x-ui.button type="submit" name="modoru" value="書き直す" icon="pencil">書き直す</x-ui.button>
	@foreach ($hidden as $key => $val)
	<input type="hidden" name="{{ $key }}" value="{{ $val }}">
	@endforeach
	</form>

	<form method="post" action="{{ route('admin.reservas.simple.store') }}">
	@csrf
	<x-ui.button variant="primary" type="submit" value="この内容で予約する" icon="check">この内容で予約する</x-ui.button>
	@foreach ($hidden as $key => $val)
	<input type="hidden" name="{{ $key }}" value="{{ $val }}">
	@endforeach
	</form>

	</div>
</x-ui.card>
@endsection
