{{-- Legacy: system/category1/config/schoolyear_config.php (学年) y schoolclass_config.php (クラス), iguales salvo
     el título y la tabla: formulario de alta (o edición con ?cd=) y lista. Sin enlace en el menú.
     Variables:
       $siteName     nombre del sitio
       $title        '学年' | 'クラス' ($title del legacy)
       $routePrefix  'admin.clientes.school-years' | 'admin.clientes.school-classes' (.index/.store/.update/.destroy)
       $item         SchoolYearConfig|SchoolClassConfig|null: el que se edita
       $items        Collection (disp_flg = '1', ORDER BY cate_order); cate_name guardado con get_form2()
     UI moderna (préstamo S1, P3): mismos form1/form_<n>, campos y JS (submitChk, submitChk2). --}}
@extends('layouts.legacy')

@section('menu', 'clientes')
@section('title', $title . '管理 - ' . $siteName)

@section('js')
<script type="text/javascript">
$(document).ready(function() {

	$(".ac3").accordion('option', 'active', 0);

});

</script>

<script type="text/javascript">

function submitChk () {
	if(document.form1.cate_name.value == ""){
		alert("{{ $title }}名が空白です。\n\n{{ $title }}名をご記入下さい。");
		return false;
	}

	var flg = confirm ( "この{{ $title }}名で登録してもよろしいですか？\n\n書き直す場合は[キャンセル]ボタンを押して下さい");
	return flg;

}


    function submitChk2 (val) {
			element = eval("document.form_" + val);

      var flg = confirm ( "削除してもよろしいですか？\n\n削除しない場合は[キャンセル]ボタンを押して下さい");

			if(flg){
				element.submit();
			}
    }



</script>
@endsection

@section('content')
<form method="post" name="form1" id="form1" action="{{ $item ? route($routePrefix . '.update', $item->cd) : route($routePrefix . '.store') }}" onsubmit="return submitChk()">
@csrf
@if ($item)
@method('PUT')
@endif
<x-ui.card :title="$title . '登録'" :description="$title . '情報'">
<x-ui.field :label="$title . '名'" for="cate_name" class="mb-0">
<input type="text" name="cate_name" id="cate_name" class="ui-input" maxlength="200" value="{!! $item?->cate_name !!}" />
</x-ui.field>
<x-slot:footer>
@if ($item)
<input type="hidden" name="act" id="act" value="up" />
<input type="hidden" name="cd" id="cd" value="{{ $item->cd }}" />
<x-ui.button variant="primary" type="submit" name="enter" id="revise" value="この内容で修正する" icon="check">この内容で修正する</x-ui.button>
@else
<input type="hidden" name="act" id="act" value="new" />
<x-ui.button variant="primary" type="submit" name="enter" id="reivse" value="この内容で登録する" icon="plus">この内容で登録する</x-ui.button>
@endif
</x-slot:footer>
</x-ui.card>
</form>

<x-ui.card :title="$title . '一覧'" :description="$items->count() > 0 ? '最新から' . $items->count() . '件の該当結果を表示しています。' : null" flush>
<x-ui.table :empty="$title . 'は登録されていません。'">
<x-slot:head><tr><th scope="col">No</th><th scope="col">カテゴリー名</th><th scope="col" class="is-num">修正・削除</th></tr></x-slot:head>
@foreach ($items as $data)
@php $memCnt = $loop->iteration; @endphp
<tr>
<td class="tnum">{{ $data->cd }}</td>
<td>{!! $data->cate_name !!}</td>
<td class="is-num whitespace-nowrap">
<x-ui.button size="sm" variant="ghost" icon="pencil" :href="route($routePrefix . '.index', ['cd' => $data->cd])">修正</x-ui.button>
<x-ui.button size="sm" variant="ghost" icon="trash" class="text-danger" onclick="submitChk2({{ $memCnt }}); return false;">削除</x-ui.button>
<form method="post" name="form_{{ $memCnt }}" id="form_{{ $memCnt }}" class="displayNone" action="{{ route($routePrefix . '.destroy', $data->cd) }}">
@csrf
@method('DELETE')
<input type="hidden" name="delete_flg" id="delete" class="btn" value="del">
<input type="hidden" name="cd" class="btn" value="{{ $data->cd }}">
<input type="submit" name="delete" id="delete" class="btn" value="削除する">
</form>
</td>
</tr>
@endforeach
</x-ui.table>
</x-ui.card>
@endsection
