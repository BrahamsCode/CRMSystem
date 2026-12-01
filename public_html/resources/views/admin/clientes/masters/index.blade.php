{{-- Legacy: system/category1/customer/customer_group_category_frm.php (顧客グループ), raiten_douki_frm.php (来店動機)
     y customer_level_category_frm.php (顧客レベル): la misma pantalla con alta/edición arriba y la lista con ▲▼ abajo.
     Diferencias del legacy por pantalla: 顧客グループ tiene 初期値 (default_flg); 来店動機 no tiene <fieldset>;
     顧客レベル usa botones de imagen y sin clase btnStyleM.
     Variables:
       $screen     'group' | 'motive' | 'level'
       $routeName  prefijo de rutas: admin.clientes.groups | admin.clientes.visit-motives | admin.clientes.levels
                   (+ .store, .update, .destroy, .sort)
       $siteName   nombre del sitio (<title>)
       $item       ?Model fila que se edita (?cd=) o null en el alta: cd, name, default_flg (solo grupo)
       $items      Collection de filas activas (disp_flg = '1') por rank: cd, name, rank, default_flg (solo grupo)
--}}
@php
    $pageTitle = ['group' => '顧客グループ', 'motive' => '来店動機', 'level' => '顧客レベル'][$screen];
    $isGroup = $screen === 'group';
    $isLevel = $screen === 'level';
@endphp
@extends('layouts.legacy')

@section('menu', 'clientes')

@section('title', $pageTitle . '管理 - ' . $siteName)

@section('js')
<script type="text/javascript">

function submitChk () {

	if(document.form1.name.value == ""){
		alert("{{ $pageTitle }}名が空白です。\n\n{{ $pageTitle }}名をご記入下さい。");
		return false;
	}

	var flg = confirm ( "この内容で登録してもよろしいですか？\n\n書き直す場合は[キャンセル]ボタンを押して下さい");
	return flg;
}


function submitChk2 (val) {
	element = eval("document.form_" + val);

	var flg = confirm ( "削除してもよろしいですか？\n\n削除しない場合は[キャンセル]ボタンを押して下さい");

	if(flg){
		element.submit();
	}
}

// ▲▼: el legacy cambiaba el orden con un GET (?thisCd=&thisRow=&kind=); ahora POST a {{ $routeName }}.sort
function sortRow (url) {
	var f = document.getElementById("sort_form");
	f.action = url;
	f.submit();
}

</script>
@endsection

@section('content')
<form method="post" name="form1" id="form1" action="{{ $item ? route($routeName . '.update', $item->cd) : route($routeName . '.store') }}" onsubmit="return submitChk()">
@csrf
@if ($item)
@method('PUT')
@endif
<x-ui.card :title="$pageTitle . ' 登録'" :description="$screen === 'motive' ? null : $pageTitle . '情報'">
<x-ui.input name="name" :label="$pageTitle . '名'" :value="old('name', $item?->name)" />
@if ($isGroup)
<x-ui.field :label="$pageTitle . '初期値'" class="mb-0">
<label class="ui-check" for="default_flg"><input type="checkbox" name="default_flg" id="default_flg" class="checkBtn" value="1" @checked(old('default_flg', $item?->default_flg) == '1') /><span>この値を新規顧客の初期値として使用する<span class="attention">(選択できるのは1項目のみで、以前の設定はクリアされます)</span></span></label>
</x-ui.field>
@endif
<x-slot:footer>
@if ($item)
<input type="hidden" name="act"@unless ($isGroup) id="act"@endunless value="up" />
<input type="hidden" name="cd"@unless ($isGroup) id="cd"@endunless value="{{ $item->cd }}" />
<x-ui.button variant="primary" type="submit" name="enter" id="revise" value="この内容で修正する" icon="check">この内容で修正する</x-ui.button>
@else
<input type="hidden" name="act"@unless ($isGroup) id="act"@endunless value="new" />
<x-ui.button variant="primary" type="submit" name="enter" id="reivse" value="この内容で登録する" icon="plus">この内容で登録する</x-ui.button>
@endif
</x-slot:footer>
</x-ui.card>
</form>

<x-ui.card :title="$pageTitle . '一覧'" :description="$items->count() > 0 ? $items->count() . '件の該当結果を表示しています。' : null" flush>
<x-ui.table :empty="$pageTitle . 'は登録されていません。'">
<x-slot:head><tr>
<th scope="col">{{ $pageTitle }}名</th>
@if ($isGroup)
<th scope="col">初期値</th>
@endif
<th scope="col" class="is-num">修正・削除</th>
<th scope="col">並び</th>
</tr></x-slot:head>
@foreach ($items as $row)
<tr>
<td class="font-bold">{{ $row->name }}</td>
@if ($isGroup)
<td>@if ($row->default_flg == '1')<x-ui.badge variant="accent">選択中</x-ui.badge>@endif</td>
@endif
<td class="is-num whitespace-nowrap">
<x-ui.button size="sm" variant="ghost" icon="pencil" :href="route($routeName, ['cd' => $row->cd])">修正</x-ui.button>
<x-ui.button size="sm" variant="ghost" icon="trash" class="text-danger" onclick="submitChk2({{ $loop->iteration }}); return false;">削除</x-ui.button>
<form method="post" name="form_{{ $loop->iteration }}" id="form_{{ $loop->iteration }}" class="displayNone" action="{{ route($routeName . '.destroy', $row->cd) }}">
@csrf
@method('DELETE')
<input type="hidden" name="act" class="btn" value="del">
<input type="hidden" name="cd" class="btn" value="{{ $row->cd }}">
<input type="submit" name="delete" class="btn" value="削除する">
</form>
</td>
<td>
<div class="crm-rank">
<span class="tnum">{{ $loop->iteration }}</span>
<a href="#" class="crm-rank__btn" onclick="sortRow('{{ route($routeName . '.sort', ['cd' => $row->cd, 'kind' => 'up']) }}'); return false;" aria-label="上へ">▲</a>
{{-- ▼ como el legacy (raiten_douki_frm.php): sus condiciones usan $page/$maxpage sin definir, así que ▲ y ▼ salen en todas las filas --}}
<a href="#" class="crm-rank__btn" onclick="sortRow('{{ route($routeName . '.sort', ['cd' => $row->cd, 'kind' => 'down']) }}'); return false;" aria-label="下へ">▼</a>
</div>
</td>
</tr>
@endforeach
</x-ui.table>
</x-ui.card>

<form method="post" id="sort_form" action="" class="displayNone">
@csrf
</form>
@endsection
