{{-- Legacy: system/category1/config/card_new.php (カード管理). Tres estados en la misma página, como el legacy:
     error de asignación ($cardError), 生徒選択一覧 ($candidates) o la lista de tarjetas ($cards).
     Variables:
       $siteName    nombre del sitio
       $mode        tb_felica_mode.mode de la fila cd = 2 ('' sin fila)
       $cardError   string|null: felica_no del mensaje 「カード … は既に登録されているカードです。」
       $cards       LengthAwarePaginator|null de filas tb_user_card (+ customer_id, customer_name); 10 por página
       $cardFlg     '' | '0' | '1': filtro 未割当 / 割当済 / 全て
       $candidates  LengthAwarePaginator|null de Customer sin tarjeta (生徒選択一覧); 20 por página
       $felicaNo, $cardNo  tarjeta que se asigna (生徒選択一覧)
     UI moderna (préstamo S1, P3): mismos formularios (mode_action, data_koushin, select/store) y el paginador del legacy. --}}
@extends('layouts.legacy')

@section('menu', 'clientes')
@section('title', '初期設定管理 - ' . $siteName)

@section('js')
<script type="text/javascript">
$(document).ready(function() {

	$(".ac3").accordion('option', 'active', 0);

});

</script>

<script type="text/javascript">
<!--
function modeSelect(i){
	document.mode_action.felica_mode[i].checked = 'check'
	document.mode_action.submit();
}

--></script>
@endsection

@php
    $checked = in_array($mode, ['9', '1', '2'], true) ? $mode : '0';
@endphp

@section('content')
<x-ui.card title="カードリーダーモード設定" description="モードセレクト">
@include('admin.clientes.config.partials.mode-select', [
    'action' => route('admin.clientes.cards.mode'),
    'modes' => [[0, '運用モード', '0'], [3, '登録モード', '9']],
    'radios' => [['0', '運用モード'], ['1', '運用出勤強制モード'], ['2', '運用退勤強制モード'], ['9', '登録モード']],
])
</x-ui.card>

@if ($cardError !== null)
<x-ui.card title="カード管理">
<x-ui.alert variant="danger">カード <font color=red>{{ $cardError }}</font> は既に登録されているカードです。ご確認ください。</x-ui.alert>
<form method="GET" action="{{ route('admin.clientes.cards') }}">
<x-ui.button type="submit" value="戻る" icon="chevron-left">戻る</x-ui.button>
</form>
</x-ui.card>
@elseif ($candidates === null)
<x-ui.card title="カード管理">
<x-slot:actions>
<form name="data_koushin" id="data_koushin" action="{{ route('admin.clientes.cards') }}" method="get" class="flex flex-wrap items-center gap-2">
<ul class="ui-choices" aria-label="表示">
<li><label class="ui-check" for="card_flg1"><input type="radio" name="card_flg" id="card_flg1" class="checkBtn" value="1" @checked($cardFlg === '1')><span>割当済</span></label></li>
<li><label class="ui-check" for="card_flg2"><input type="radio" name="card_flg" id="card_flg2" class="checkBtn" value="0" @checked($cardFlg === '0')><span>未割当</span></label></li>
<li><label class="ui-check" for="card_flg3"><input type="radio" name="card_flg" id="card_flg3" class="checkBtn" value="" @checked($cardFlg === '')><span>全て</span></label></li>
</ul>
<x-ui.button size="sm" type="submit" value="情報更新" icon="filter">情報更新</x-ui.button>
</form>
</x-slot:actions>

@if ($cards->total() > 0)
<p class="mb-4"><span class="text3L attention">{{ $cards->total() }}</span>件見つかりました。</p>

<x-ui.table>
<x-slot:head><tr><th scope="col"><span class="sr-only">No</span></th><th scope="col">No.</th><th scope="col">カードUID</th><th scope="col">登録日</th><th scope="col" colspan="2">関連付け</th></tr></x-slot:head>
@foreach ($cards as $card)
<tr>
<td class="tnum text-faint">{{ $loop->iteration }}</td>
<td class="tnum">{{ $card->card_no }}</td>
<td class="tnum">{{ $card->felica_no }}</td>
<td class="tnum">{{ ctype_digit((string) $card->update) ? \Illuminate\Support\Carbon::createFromTimestamp((int) $card->update, 'Asia/Tokyo')->format('Y/m/d') : '' }}</td>
@if ((string) $card->staff_cd !== '')
<td class="is-num tnum">{{ $card->customer_id }}</td><td>{{ $card->customer_name }}</td>
@else
<td colspan="2">
<form method="POST" action="{{ route('admin.clientes.cards.select') }}">
@csrf
<input name="felica_no" value="{{ $card->felica_no }}" type="hidden">
<input name="card_no" value="{{ $card->card_no }}" type="hidden">
<input name="felica_add" value="up" type="hidden">
<x-ui.button size="sm" variant="primary" type="submit" value="生徒登録" icon="user-plus">生徒登録</x-ui.button>
</form>
</td>
@endif
</tr>
@endforeach
</x-ui.table>

<ul class="btnBox2">
{{-- Paginador propio de card_new.php (imágenes 戻る/次へ y todas las páginas); conserva card_flg (el legacy lo perdía) --}}
{{ \App\Support\LegacyHtml::pager(route('admin.clientes.cards') . '?card_flg=' . $cardFlg, $cards->currentPage(), $cards->perPage(), $cards->total(), '&se_flg=1&act=up') }}
</ul>
@else
<x-ui.empty icon="tablet" title="現在割り当てられている登録はありません。" />
@endif
</x-ui.card>
@else
<x-ui.card title="生徒選択一覧">
@if ($candidates->total() > 0)
<p class="mb-4">カードナンバー:<span class="attention">{{ $cardNo }}</span> カードUID:<span class="attention">{{ $felicaNo }}</span>に割当てる生徒を選択してください。</p>

<x-ui.table>
<x-slot:head><tr><th scope="col">生徒ID</th><th scope="col">名前</th><th scope="col">電話番号</th><th scope="col">住所</th><th scope="col">メールアドレス</th><th scope="col"><span class="sr-only">登録</span></th></tr></x-slot:head>
@foreach ($candidates as $customer)
<tr>
<td class="tnum">{{ $customer->id }}</td>
<td><span title="{{ $customer->name_kana }}">{{ $customer->name }}</span></td>
<td class="tnum">{{ $customer->tel }}</td>
<td>{{ $customer->pref }}<span title="{{ $customer->add_kana }}">{{ $customer->add }}</span></td>
<td><a href="mailto:{{ $customer->email1 }}">{{ explode('@', (string) $customer->email1)[0] }}@...</a></td>
<td class="is-num">
<form action="{{ route('admin.clientes.cards.store') }}" method="post">
@csrf
<input type="hidden" name="staff_cd" value="{{ $customer->cd }}">
<input type="hidden" name="felica_no" value="{{ $felicaNo }}">
<input type="hidden" name="felica_set_flg" value="up">
<x-ui.button size="sm" variant="primary" type="submit" value="登録">登録</x-ui.button>
</form>
</td>
</tr>
@endforeach
</x-ui.table>

<ul class="btnBox2">
@include('admin.clientes.config.partials.page-control', [
    'paginator' => $candidates,
    'pageUrl' => fn ($p) => route('admin.clientes.cards.select', ['page' => $p, 'felica_no' => $felicaNo, 'card_no' => $cardNo, 'felica_add' => 'up', 'kensu' => $candidates->perPage()]),
])
</ul>

<x-slot:footer>
<form method="GET" action="{{ route('admin.clientes.cards') }}">
<x-ui.button type="submit" value="カード登録に戻る" icon="chevron-left">カード登録に戻る</x-ui.button>
</form>
</x-slot:footer>
@else
<x-ui.empty icon="users" title="現在選択できるリストはありません。" />
@endif
</x-ui.card>
@endif
@endsection
