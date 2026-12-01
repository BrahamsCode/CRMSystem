{{--
    ICカード管理 / 端末管理 (legacy: system/category7/felica/terminal_list.php).

    Datos:
      $terminals  LengthAwarePaginator<Terminal>  tb_terminal flg <> '9' (filtro de tienda), ORDER BY rank;
                  atributo extra kaishamei (tienda con disp_flg <> '9')
      $kensu      int  filas por página (10 por defecto)
      $siteName   string  (núcleo) para el <title>

    ▲▼ como el legacy: ▲ salvo en la primera fila de la página, ▼ salvo en la última
    (el legacy comparaba $page y $maxpage sin definir). La columna 並び順 numera la fila en la página.
    UI moderna (paso 1, S4): ▲▼ con partials/sort-arrows (enlaces a la misma URL de sort; antes href="#" + onclick);
    .delcheck/delcd y #row_tr{cd} intactos. Sin ui_version 1: el import.css clásico no existe en el layout moderno.
--}}
@extends('layouts.legacy')

@section('menu', 'terminales')

@section('title', '端末管理  - ' . ($siteName ?? ''))

@section('js')
<script type="text/javascript">
$(document).ready(function() {
	$(".ac2").accordion('option', 'active', 0);
});
</script>

<script type="text/javascript">
//表示件数の制御

function kensuSet(parts){
	document.form_search.kensu.value = parts.value;
	document.form_search.submit();
}

</script>

<script type="text/javascript">
$(function(){

	$(".delcheck").click(function(){

		var cd = $(this).attr('delcd');
		var flg = confirm ( "削除してもよろしいですか？\n\n削除しない場合は[キャンセル]ボタンを押して下さい");

		if(flg){

			$("#row_tr" + cd).html("<td colspan=\"8\" class=\"cnt-loading\">…</td>");
			$("#row_tr" + cd).load("{{ route('legacy.terminales.felica-del-terminal') }}",{
				cd:cd
			});
		}
	});
});

</script>
@endsection

@section('content')
@php
    $rowCount = $terminals->count();
    $from = ($terminals->currentPage() - 1) * $terminals->perPage();
@endphp

<form method="post" name="form_search" id="form_search" class="movie_programNone" action="{{ route('admin.terminales.felica-terminals.index') }}">
@csrf
<input type="hidden" name="kensu" id="kensu" value="{{ $kensu }}" />
<input type="hidden" name="page" id="page" value="1" />
</form>

<div class="cnt-page">
<x-ui.page-header title="端末管理" />

@if ($terminals->total() > 0)
<x-ui.card :description="$terminals->total() . '件の該当結果がありました。 ' . ($from + 1) . '件～' . ($from + $rowCount) . '件目'" flush>
<x-slot:actions>
@include('admin.terminales.partials.kensu-select', ['kensu' => $kensu])
</x-slot:actions>
<x-ui.table>
<x-slot:head>
  <tr>
    <th scope="col" class="is-num"></th>
    <th scope="col" class="is-num">ID</th>
    <th scope="col">店舗</th>
    <th scope="col">タイプ</th>
    <th scope="col">登録日</th>
    <th scope="col">シリアル</th>
    <th scope="col">並び順</th>
    <th scope="col">削除</th>
  </tr>
</x-slot:head>
@foreach ($terminals as $terminal)
  <tr id="row_tr{{ $terminal->cd }}">
    <td class="is-num">{{ $from + 1 + $loop->index }}</td>
    <td class="is-num">{{ $terminal->cd }}</td>
    <td>
		{{ $terminal->kaishamei }}
		<input type="hidden" name="shop_cd" id="shop_cd" value="{{ session('shop_cd') }}" />
    </td>
    <td>{{ $terminal->type }}</td>
    <td class="cnt-nowrap">{{ $terminal->legacyDate('touroku_date')?->format('Y/m/d h:i') }}</td>
    <td>{{ $terminal->type == 'ピットタッチスリム' ? $terminal->terminal_no : $terminal->mac_address }}</td>
    <td>
      @include('admin.terminales.partials.sort-arrows', [
          'position' => $loop->index + 1,
          'upUrl' => $loop->index > 0 ? route('admin.terminales.felica-terminals.sort', ['page' => request('page'), 'kensu' => request('kensu'), 'thisCd' => $terminal->cd, 'thisRow' => $terminal->rank, 'kind' => 'up']) : null,
          'downUrl' => $loop->index < $rowCount - 1 ? route('admin.terminales.felica-terminals.sort', ['page' => request('page'), 'kensu' => request('kensu'), 'thisCd' => $terminal->cd, 'thisRow' => $terminal->rank, 'kind' => 'down']) : null,
      ])
    </td>
    <td><x-ui.button variant="danger" size="sm" type="submit" delcd="{{ $terminal->cd }}" class="delcheck" value="削除する">削除する</x-ui.button></td>
  </tr>
@endforeach
</x-ui.table>
</x-ui.card>

@include('admin.terminales.partials.pagination', ['paginator' => $terminals, 'baseUrl' => route('admin.terminales.felica-terminals.index')])
@else
<x-ui.card><x-ui.empty icon="inbox" title="見つかりませんでした" /></x-ui.card>
@endif
</div>
@endsection
