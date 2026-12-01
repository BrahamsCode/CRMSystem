{{--
    ICカード管理 / カード管理 (legacy: system/category7/felica/card_list.php). UI moderna (paso 1, S4).

    Datos:
      $conditions     array  condiciones guardadas en la sesión (search_id, search_name, search_name_kana,
                             sch_joint_flg, andor)
      $searched       bool   llegó search=each_search (sin buscar: «検索して下さい»)
      $cards          LengthAwarePaginator<FelicaCard>|null  con kaishamei y customer (cd, id, name)
      $kensu          int
      $canChooseShop  bool   master: <select> de tienda por fila; si no, texto + hidden
      $shops          Collection<Shop>  opciones del <select> (cd, kaishamei)
      $sessionShop    int|null
      session('felica_card_errors')  list<string>  filas que S2 no dejó asignar

    Cambios respecto al legacy (ver Doc/coordinacion): la paginación y 表示件数 repiten search=each_search;
    el «フェリカ未登録» del 会員検索 envía si está marcado (el legacy mandaba siempre "1");
    setMember escapa el nombre antes de insertarlo.

    UI moderna: el 会員検索 era un colorbox (#dialog inline); ahora es x-ui.modal «kaiin-search» con los mismos
    ids (#felica_no, #member_name, #member_id, #btn_search, #result). Se abre con .kaiin (main_row) y setMember lo
    cierra. Lo que se envía (shop_cdN, kaiin_cdN, felica_noN, main_table_cdN, cnt, act) no cambia.
--}}
@extends('layouts.legacy')

@section('menu', 'terminales')

@section('title', 'カード管理  - ' . ($siteName ?? ''))

@section('js')
<script type="text/javascript">
$(document).ready(function() {
	$(".ac2").accordion('option', 'active', 0);
});

//表示件数の制御
function kensuSet(parts){
	document.form_search.kensu.value = parts.value;
	document.form_search.submit();
}

var main_row;
$(document).ready(function(){

	// 会員検索 (antes colorbox con href:"#dialog")
	$(".kaiin").click(function(){
		$('#result').html('');
		main_row = $(this).attr("main_row");
		window.dispatchEvent(new CustomEvent('open-modal', {detail: 'kaiin-search'}));
		return false;
	});

	$("#btn_search").click(function(){
		send_id = $("#member_id").val();
		send_name = $("#member_name").val();
		felica_no = $("#felica_no").is(":checked") ? $("#felica_no").val() : "";
		shop_cd = $("#shop_cd"+main_row).val();

		$("#result").load("{{ route('legacy.terminales.felica-search-kaiin') }}",{
			shop_cd:shop_cd,
			name:send_name,
			felica_no:felica_no,
			id:send_id
		});
	});

	$(".delcheck").click(function(){
		var cd = $(this).attr('delcd');
		var flg = confirm ( "削除してもよろしいですか？\n\n削除しない場合は[キャンセル]ボタンを押して下さい");

		if(flg){
			$("#row_tr" + cd).html("<td colspan=\"8\" class=\"cnt-loading\">…</td>");
			$("#row_tr" + cd).load("{{ route('legacy.terminales.felica-del-card') }}",{
				cd:cd
			});
		}
		return false;
	});
});

// #################### 検索結果から会員情報を挿入 ####################
function setMember(cd, name) {
	$("#kaiin_name"+main_row).html($('<span/>').text(name).html()+' <span class="ui-badge ui-badge--danger ui-badge--plain">修正</span>');
	$("#kaiin_cd"+main_row).attr('value',cd);
	window.dispatchEvent(new CustomEvent('close-modal', {detail: 'kaiin-search'}));
}
</script>
@endsection

@section('content')
@php
    $joint = $conditions['sch_joint_flg'] ?? '';
    $andor = $conditions['andor'] ?? '';
@endphp

<form method="post" name="form_search" id="form_search" class="movie_programNone" action="{{ route('admin.terminales.felica-cards.index') }}">
@csrf
<input type="hidden" name="kensu" id="kensu" value="{{ $kensu }}" />
<input type="hidden" name="page" id="page" value="1" />
<input type="hidden" name="search" value="each_search" />
</form>

<div class="cnt-page">
<x-ui.page-header title="カード管理" />

{{-- 検索フォーム --}}
<form action="{{ route('admin.terminales.felica-cards.index') }}" method="post">
@csrf
<x-ui.card>
<div class="ui-grid">
<x-ui.input name="search_id" label="会員ID" :value="$conditions['search_id'] ?? ''" />
<x-ui.input name="search_name" label="会員名" :value="$conditions['search_name'] ?? ''" />
<x-ui.input name="search_name_kana" label="会員名（かな）" :value="$conditions['search_name_kana'] ?? ''" />
</div>
<div class="ui-grid">
<x-ui.field label="会員情報入力">
<div class="cnt-options">
<x-ui.radio name="sch_joint_flg" value="全" label="全て" :checked="$joint === '全'" />
<x-ui.radio name="sch_joint_flg" value="未" label="未入力のみ" :checked="$joint === '未' || $joint === ''" />
<x-ui.radio name="sch_joint_flg" value="済" label="入力済のみ" :checked="$joint === '済'" />
</div>
</x-ui.field>
<x-ui.field label="AND / OR">
<div class="cnt-options">
<x-ui.radio name="andor" value="" label="AND" :checked="$andor === ''" />
<x-ui.radio name="andor" value="1" label="OR" :checked="$andor === '1'" />
</div>
</x-ui.field>
</div>
<x-slot:footer>
<input type="hidden" name="search" value="each_search" >
<x-ui.button variant="ghost" :href="route('admin.terminales.felica-cards.index', ['sesClear' => 'card'])">検索条件クリア</x-ui.button>
<x-ui.button variant="primary" type="submit" icon="search" value="検　索">検　索</x-ui.button>
</x-slot:footer>
</x-ui.card>
</form>

@foreach ((array) session('felica_card_errors', []) as $error)
<x-ui.alert variant="danger">{{ $error }}</x-ui.alert>
@endforeach

@if ($cards && $cards->total() > 0)
@php
    $rowCount = $cards->count();
    $from = ($cards->currentPage() - 1) * $cards->perPage();
@endphp

{{-- 会員検索 (antes colorbox) --}}
<x-ui.modal name="kaiin-search" title="会員検索" size="lg">
<div id="dialog">
<div class="cnt-modal-search">
<x-ui.checkbox name="felica_no" id="felica_no" value="1" label="フェリカ未登録" :checked="true" />
<x-ui.input name="member_name" id="member_name" label="名前" />
<x-ui.input name="member_id" id="member_id" label="ID" />
<x-ui.button variant="primary" name="btn_search" id="btn_search" icon="search" value="検索">検索</x-ui.button>
</div>
<div id="result" class="cnt-modal-result"></div>
</div>
</x-ui.modal>

<form method="post" name="form1" id="form1" class="form" action="{{ route('admin.terminales.felica-cards.update') }}">
@csrf
<x-ui.card :description="$cards->total() . '件の該当結果がありました。 ' . ($from + 1) . '件～' . ($from + $rowCount) . '件目'" flush>
<x-slot:actions>
@include('admin.terminales.partials.kensu-select', ['kensu' => $kensu])
</x-slot:actions>
<x-ui.table>
<x-slot:head>
  <tr>
    <th scope="col" class="is-num"></th>
    <th scope="col" class="is-num">ID</th>
    <th scope="col">店舗</th>
    <th scope="col">会員</th>
    <th scope="col">タイプ</th>
    <th scope="col">更新日</th>
    <th scope="col">シリアル</th>
    <th scope="col">削除</th>
  </tr>
</x-slot:head>
@foreach ($cards as $card)
@php($row = $loop->index)
  <tr id="row_tr{{ $card->cd }}">
    <td class="is-num">{{ $from + 1 + $row }}</td>
    <td class="is-num">{{ $card->cd }}</td>
    <td>
@if ($canChooseShop)
		<select name="shop_cd{{ $row }}" id="shop_cd{{ $row }}" class="ui-select" aria-label="店舗">
		@foreach ($shops as $shop)
<option value="{{ $shop->cd }}" @if ((string) $shop->cd === (string) $card->tb_shop_cd) selected="selected" @endif >{{ $shop->kaishamei }}</option>
		@endforeach
		</select>
@else
		{{ $card->kaishamei }}
		<input type="hidden" name="shop_cd{{ $row }}" id="shop_cd{{ $row }}" value="{{ $sessionShop }}" />
@endif
<input type="hidden" name="felica_no{{ $row }}" id="felica_no{{ $row }}" value="{{ $card->cid }}" />
<input type="hidden" name="main_table_cd{{ $row }}" value="{{ $card->cd }}" />
    </td>
    <td>
      <div class="cnt-member">
		<span id="kaiin_name{{ $row }}">@if ($card->tb_customer_cd !== null)【{{ $card->customer?->id }}】 {{ $card->customer?->name }}@endif</span>
		<x-ui.button size="sm" name="kaiin" id="kaiin" main_row="{{ $row }}" class="kaiin" icon="search" value="会員検索">会員検索</x-ui.button>
		<input type="hidden" id="kaiin_cd{{ $row }}" name="kaiin_cd{{ $row }}" value="{{ $card->tb_customer_cd }}" />
      </div>
    </td>
    <td>{{ $card->typ_exp }}</td>
    <td class="cnt-nowrap">{{ $card->legacyDate('update_date')?->format('Y/m/d h時i分s秒') }}</td>
    <td>{{ $card->cid }}</td>
    <td><x-ui.button variant="danger" size="sm" type="submit" delcd="{{ $card->cd }}" class="delcheck" value="削除する">削除する</x-ui.button></td>
  </tr>
@endforeach
</x-ui.table>
<x-slot:footer>
<input type="hidden" name="cnt" value="{{ $rowCount }}" />
<input type="hidden" name="kensu" value="{{ $kensu }}" />
<input type="hidden" name="page" value="{{ $cards->currentPage() }}" />
<x-ui.button variant="primary" type="submit" name="act" id="act" value="更新する">更新する</x-ui.button>
</x-slot:footer>
</x-ui.card>
</form>

@include('admin.terminales.partials.pagination', ['paginator' => $cards, 'baseUrl' => route('admin.terminales.felica-cards.index'), 'extraQuery' => ['search' => 'each_search']])

@elseif ($searched)
<x-ui.empty icon="search" title="見つかりませんでした" />
@else
<x-ui.empty icon="search" title="検索して下さい" />
@endif
</div>
@endsection
