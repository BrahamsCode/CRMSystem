{{-- Legacy: system/category1/customer/search_cate_update.php (顧客追加情報カテゴリ設定登録更新) con el botón 削除する
     (search_cate_delete_up.php). La validación de search_cate_new_check.php vuelve aquí con errores y old().
     Variables:
       $siteName  nombre del sitio
       $category  CustomCategory (name/comment guardados con get_form2(): se imprimen sin escapar, como el legacy)
       $page, $kensu  página y 表示件数 de la lista de origen (para volver a ella)
     UI moderna (préstamo S1, P3): mismos campos (name/id), action, hidden y botones. --}}
@extends('layouts.legacy')

@section('menu', 'clientes')
@section('title', '顧客追加情報カテゴリ設定登録更新 - ' . $siteName)

@section('css')
<style type="text/css"><!--


#kojinOption,
#houjinOption {
	display: none;
}


--></style>
@endsection

@section('js')
<script type="text/javascript">
function submitChk () {
	var flg = confirm ( "削除してもよろしいですか？\n\n削除しない場合は[キャンセル]ボタンを押して下さい");
	return flg;
}
</script>
@endsection

@php
    $pageTitle = '顧客追加情報カテゴリ設定';
    // Tras un error se muestra lo enviado (escapado); si no, lo guardado (ya con entidades de get_form2)
    $raw = fn (string $key) => old($key) !== null ? e(old($key)) : (string) $category->{$key};
    $listParams = array_filter(['page' => $page, 'kensu' => $kensu], fn ($v) => $v !== null && $v !== '');
@endphp

@section('content')
<x-ui.tabs :active="''" :tabs="['new' => ['label' => $pageTitle . '新規追加', 'href' => route('admin.clientes.custom-categories.create')], 'list' => ['label' => $pageTitle . '登録一覧', 'href' => route('admin.clientes.custom-categories', ['se_flg' => 1, 'act' => 'up'])]]" />

<form method="post" name="form1" id="form1" action="{{ route('admin.clientes.custom-categories.update', $category->cd) }}">
@csrf
@method('PUT')
<x-ui.card :title="$pageTitle . '登録更新 - ' . $siteName" description="※マークがある項目は、必須項目です。（空白にはしないで下さい）">
<fieldset class="m-0 border-0 p-0">
<legend class="sr-only">{{ $pageTitle }}</legend>
<div class="ui-grid">
<x-ui.field label="カテゴリー名" for="name_kana" required :error="$errors->first('name')">
<input type="text" name="name" id="name_kana" class="ui-input" value="{!! $raw('name') !!}" @error('name') aria-invalid="true" @enderror />
</x-ui.field>
<x-ui.field label="表示列数" for="disp_column">
<div class="flex items-center gap-2"><select name="disp_column" id="disp_column" class="ui-select w-auto">
@for ($i = 1; $i <= 3; $i++)
<option value="{{ $i }}"@if (old('disp_column', $category->disp_column) == $i) selected="selected"@endif>{{ $i }}</option>
@endfor
</select> 列</div>
</x-ui.field>
<x-ui.field label="レコードタイプ" for="record_type">
<select name="record_type" id="record_type" class="ui-select">
<option value="">通常タイプ</option>
<option value="1"@if (old('record_type', $category->record_type) == '1') selected="selected"@endif>複数タイプ</option>
</select>
</x-ui.field>
</div>
<x-ui.field label="コメント" for="comment" class="mb-0">
<textarea name="comment" id="comment" class="ui-textarea" rows="3" onkeyup="resize_textarea(event)">{!! $raw('comment') !!}</textarea>
</x-ui.field>
</fieldset>
<x-slot:footer>
<x-ui.button :href="route('admin.clientes.custom-categories', $listParams)" variant="ghost" icon="chevron-left">一覧に戻る</x-ui.button>
<input type="hidden" name="act" value="up">
<input type="hidden" name="tb_search_cate_cd" value="{{ $category->cd }}">
<input type="hidden" name="page" value="{{ $page }}">
<input type="hidden" name="kensu" value="{{ $kensu }}">
<x-ui.button variant="primary" type="submit" name="enter" id="enter" class="btn" :value="$pageTitle . '更新'" icon="check">{{ $pageTitle }}更新</x-ui.button>
</x-slot:footer>
</x-ui.card>
</form>

<form method="post" action="{{ route('admin.clientes.custom-categories.destroy', $category->cd) }}" onsubmit="return submitChk()" class="flex justify-end">
@csrf
@method('DELETE')
<input type="hidden" name="act" value="delete">
<input type="hidden" name="tb_search_cate_cd" value="{{ $category->cd }}">
<x-ui.button variant="danger" size="sm" type="submit" name="delete" class="btn" value="削除する" icon="trash">削除する</x-ui.button>
</form>
@endsection
