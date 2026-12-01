{{-- Legacy: system/category3/reservation/reserve_detail.php (?reserve_cd=&page&dd&shop_cd&kensu): 予約詳細.
     Variables:
       $reservation   SimpleReservation (user_name, user_tel, user_mail, reserve_people con entidades HTML: {!! !!})
       $customer      ?object socio (id) — el legacy solo mostraba 会員番号 con kaiin_cd en la URL (nunca); aquí si es socio
       $shopName      ?string tienda
       $staff         ?object 指名 (name)
       $categoryName  ?string 予約内容 (con entidades)
       $listParams    parámetros de la lista que reenvían 戻る y los botones (el legacy reenviaba todo $_REQUEST)
       $canSeeMail    bool permiso 20-1 o master
       $canEdit       bool permiso 1026-3 o master (修正する)
       $canCancel     bool permiso 1026-4 o master (取り消し)
       $siteName      nombre del sitio --}}
@use('App\Services\Customers\LegacyPlain')
@extends('layouts.legacy')

@section('menu', 'promocion')
@section('title', '予約詳細 - ' . $siteName)

@section('js')
<script type="text/javascript">
$(document).ready(function() {
	$(".ac5").accordion({ collapsible: true , active: false});
	$(".ac5").accordion('option', 'active', 0);
	$('body, html').animate({ scrollTop: 0 }, 0);
});
</script>


<script type="text/javascript">


function submitChk (shori_txt) {

		var hon_text = "";

		if(shori_txt == '予約確定'){
			hon_text = "\n\n\n予約確定を行った後は、電話で予約確定の連絡をして下さい\n\n";
		}

   	var flg = confirm ( shori_txt+"してもよろしいですか？\n\n"+shori_txt+"しない場合は[キャンセル]ボタンを押して下さい"+hon_text);

    return flg;
}

function submitPerm () {
    var flg = confirm ( "予約確定してもよろしいですか？\n\n予約確定しない場合は[キャンセル]ボタンを押して下さい");

    return flg;
}

function submitRaiten () {
    var flg = confirm ( "来店処理してもよろしいですか？\n\n来店処理しない場合は[キャンセル]ボタンを押して下さい");

    return flg;
}
</script>
@endsection

@php
    $at = $reservation->reservedAt();
    $flg = (string) $reservation->reserve_flg;
    $visited = (string) $reservation->raiten_flg === '1';
@endphp

@section('content')
<x-ui.card title="予約詳細">
<fieldset class="mb-6 min-w-0">
<legend class="mb-3 font-heading text-base font-semibold text-ink">予約情報</legend>
<dl class="grid grid-cols-1 gap-x-6 gap-y-4 sm:grid-cols-2">
@if ($customer)
	
	<div><dt class="text-xs font-medium text-muted">会員番号</dt><dd class="mt-0.5 break-words text-ink">{{ $customer->id }}</dd></div>
@endif

	
	<div><dt class="text-xs font-medium text-muted">店舗</dt><dd class="mt-0.5 break-words text-ink">{{ LegacyPlain::text($shopName) }}</dd></div>
	<div><dt class="text-xs font-medium text-muted">名前</dt><dd class="mt-0.5 break-words text-ink">{!! $reservation->user_name !!}</dd></div>
	<div><dt class="text-xs font-medium text-muted">電話番号</dt><dd class="mt-0.5 break-words text-ink">{!! $reservation->user_tel !!}</dd></div>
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

<div class="flex flex-wrap items-center justify-center gap-3 border-t border-line pt-4">
<form method="post" name="reserve_list" id="reserve_list" action="{{ route('admin.reservas.simple.index') }}">
@csrf
<x-ui.button variant="ghost" type="submit" name="reserve_list_btn" id="reserve_list_btn" value="戻る" icon="chevron-left">戻る</x-ui.button>
<input type="hidden" name="se_flg" id="se_flg" value="1" />
@foreach ($listParams as $key => $val)
	<input type="hidden" name="{{ $key }}" value="{{ $val }}" />
@endforeach
</form>

@if ($flg !== '9' && ! $visited) {{-- 取り消しでなければ --}}
@if ($canEdit)
<form method="post" name="form1" id="form1" action="{{ route('admin.reservas.simple.create') }}">
@csrf
<input type="hidden" name="reserve_cd" id="reserve_cd" value="{{ $reservation->cd }}" />
<input type="hidden" name="act" id="act" value="up" />
<x-ui.button variant="primary" type="submit" name="enter" id="enter" value="修正する">修正する</x-ui.button>
</form>
@endif

@if ($canCancel)
<form method="post" name="form2" id="form2" action="{{ route('admin.reservas.simple.status', $reservation->cd) }}" onsubmit="return submitChk('取り消し')">
@csrf
@foreach ($listParams as $key => $val)
	<input type="hidden" name="{{ $key }}" value="{{ $val }}" />
@endforeach
<input type="hidden" name="act" id="act" value="del" />
<x-ui.button variant="danger" type="submit" name="enter" id="enter" value="取り消し">取り消し</x-ui.button>
</form>
@endif
@endif
@if (! $visited) {{-- 来店していなければ --}}
@if ($flg === '1') {{-- 仮予約の場合 --}}
<form method="post" name="form3" id="form3" action="{{ route('admin.reservas.simple.status', $reservation->cd) }}" onsubmit="return submitChk('予約確定')">
@csrf
@foreach ($listParams as $key => $val)
	<input type="hidden" name="{{ $key }}" value="{{ $val }}" />
@endforeach
<input type="hidden" name="act" id="act" value="kakutei" />
<x-ui.button variant="primary" type="submit" name="enter" id="enter" value="予約確定">予約確定</x-ui.button>
</form>
@endif
@endif
@if ($flg === '2' && ! $visited) {{-- 本予約の場合 --}}
<form method="post" name="form3" id="form4" action="{{ route('admin.reservas.simple.status', $reservation->cd) }}" onsubmit="return submitChk('来店処理')">
@csrf
@foreach ($listParams as $key => $val)
	<input type="hidden" name="{{ $key }}" value="{{ $val }}" />
@endforeach
<input type="hidden" name="act" id="act" value="visit" />
<x-ui.button variant="primary" type="submit" name="enter" id="enter" value="来店処理">来店処理</x-ui.button>
</form>
@endif
</div>
</x-ui.card>
@endsection
