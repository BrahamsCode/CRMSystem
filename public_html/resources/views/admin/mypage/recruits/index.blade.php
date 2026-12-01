{{--
    求人情報一覧 (system/category6/recruit/recruit_list.php).

    CONTRATO DE DATOS
        $pager     array   LegacyPageControl::paginate de tb_recruit (disp_flg = '1', tienda de la sesión si no es
                           master, ORDER BY update_date DESC; kensu 10 por defecto). items = Recruit
        $siteName  string  (MypageServiceProvider; el <title> del legacy era fijo 「-総合業務管理システム-」)

    Diferencia con el legacy: kensuSet() enviaba document.form_search, que está dentro de un comentario HTML
    (error de JS: el 表示件数 no hacía nada). Aquí recarga la lista con el kensu elegido.
--}}
@extends('layouts.legacy')

@section('title', '求人情報一覧 -総合業務管理システム-')

@section('menu', 'mypage')

@section('js')
<script type="text/javascript">
$(document).ready(function() {
	$(".ac1").accordion({ collapsible: true , active: false});
	$(".ac2").accordion({ collapsible: true , active: false});
	$(".ac3").accordion({ collapsible: true , active: false});
	$(".ac4").accordion({ collapsible: true , active: false});
	$(".ac5").accordion({ collapsible: true , active: false});
	$(".ac6").accordion({ collapsible: true , active: false});
	$(".ac7").accordion({ collapsible: true , active: false});
	$(".ac8").accordion({ collapsible: true , active: false});
	$(".ac3").accordion('option', 'active', 0);
});
</script>

<script type="text/javascript">
//表示件数の制御

function kensuSet(parts){
	location.href = "{{ route('admin.mypage.recruits.index') }}?page=1&kensu=" + parts.value + "&se_flg=2";
}

</script>
@endsection

@section('content')
@php
    $listUrl = route('admin.mypage.recruits.index');
    $kensu = $pager['kensu'];
    $page = $pager['page'];
@endphp
<div class="cnt-page">
<x-ui.page-header title="求人情報一覧" />

@if ($pager['items']->isNotEmpty())
<form method="post" name="form1" id="form1" class="form" action="">
@csrf
<x-ui.card :description="$pager['total'] . '件の該当結果がありました。'" flush>
<x-slot:actions>
<label class="ui-field ui-field--inline crm-kensu" for="kensu_act">
<span class="ui-field__label">表示件数</span>
<select name="kensu_act" id="kensu_act" class="ui-select" onchange="kensuSet(this)"><option value="" ></option>
@for ($i = 1; $i <= 6; $i++)
<option value="{{ $i * 5 }}" {{ $kensu == $i * 5 ? 'selected' : '' }}>{{ $i * 5 }}</option>
@endfor
</select>
</label>
</x-slot:actions>
<x-ui.table>
<x-slot:head>
  <tr>
    <th scope="col">タイトル</th>
    <th scope="col">担当者</th>
    <th scope="col"><span class="sr-only">詳細</span></th>
  </tr>
</x-slot:head>
@foreach ($pager['items'] as $recruit)
  <tr>
    <td>{{ $recruit->boshu_headline }}</td>
    <td>{{ $recruit->tantou }}</td>
    <td><x-ui.button size="sm" icon="search" :href="route('admin.mypage.recruits.show', ['cd' => $recruit->cd, 'page' => $page, 'kensu' => $kensu])">詳細</x-ui.button></td>
  </tr>
@endforeach
</x-ui.table>
</x-ui.card>
</form>
@else
<x-ui.card><x-ui.empty icon="inbox" title="求人データはありません。" /></x-ui.card>
@endif

@if (($page != 1 && $kensu < $pager['total']) || $pager['maxPage'] > 1)
<nav class="ui-pager" aria-label="ページ">
@if ($page != 1 && $kensu < $pager['total'])
<a href="{{ $listUrl }}?page={{ $page - 1 }}&kensu={{ $kensu }}&se_flg=2" rel="prev"><x-ui.icon name="chevron-left" :size="16" />戻る</a>
@endif
@if ($pager['maxPage'] > 1)
@for ($l = 1; $l <= $pager['maxPage']; $l++)
@if ($l == $page)
<span aria-current="page">{{ $l }}</span>
@else
<a href="{{ $listUrl }}?page={{ $l }}&kensu={{ $kensu }}&se_flg=2">{{ $l }}</a>
@endif
@endfor
@endif
@if ($pager['maxPage'] > 1 && $page < $pager['maxPage'])
<a href="{{ $listUrl }}?page={{ $page + 1 }}&kensu={{ $kensu }}&se_flg=2" rel="next">次へ<x-ui.icon name="chevron-right" :size="16" /></a>
@endif
</nav>
@endif
</div>
@endsection
