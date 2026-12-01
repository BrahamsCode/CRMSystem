{{-- Legacy: system/category1/customer/search_cate_new.php (顧客追加情報カテゴリ設定新規登録); la validación de
     search_cate_new_check.php vuelve aquí con los errores (Ng + <p class="m0">) y lo escrito (old()).
     Variables:
       $siteName  nombre del sitio
     UI moderna (préstamo S1, P3): mismos campos (name/id), action, hidden y botones. --}}
@extends('layouts.legacy')

@section('menu', 'clientes')
@section('title', '顧客追加情報カテゴリ設定新規登録 - ' . $siteName)

@section('css')
<style type="text/css"><!--


#kojinOption,
#houjinOption {
	display: none;
}


--></style>
@endsection

@php $pageTitle = '顧客追加情報カテゴリ設定'; @endphp

@section('content')
<x-ui.tabs :active="'new'" :tabs="['new' => ['label' => $pageTitle . '新規追加', 'href' => route('admin.clientes.custom-categories.create')], 'list' => ['label' => $pageTitle . '登録一覧', 'href' => route('admin.clientes.custom-categories', ['se_flg' => 1, 'act' => 'up'])]]" />

<form method="post" name="form1" id="form1" action="{{ route('admin.clientes.custom-categories.store') }}">
@csrf
<x-ui.card :title="$pageTitle . '新規登録 - ' . $siteName" description="※マークがある項目は、必須項目です。（空白にはしないで下さい）">
<fieldset class="m-0 border-0 p-0">
<legend class="sr-only">{{ $pageTitle }}</legend>
<div class="ui-grid">
<x-ui.field label="カテゴリー名" for="name" required>
<input type="text" name="name" id="name" class="ui-input" value="{{ old('name') }}" @error('name') aria-invalid="true" @enderror />
</x-ui.field>
<x-ui.field label="表示列数" for="disp_column">
<div class="flex items-center gap-2"><select name="disp_column" id="disp_column" class="ui-select w-auto">
@for ($i = 1; $i <= 3; $i++)
<option value="{{ $i }}"@if (old('disp_column') == $i) selected="selected"@endif>{{ $i }}</option>
@endfor
</select> 列</div>
</x-ui.field>
<x-ui.field label="レコードタイプ" for="record_type">
<select name="record_type" id="record_type" class="ui-select">
<option value="">通常タイプ</option>
<option value="1"@if (old('record_type') == '1') selected="selected"@endif>複数タイプ</option>
</select>
</x-ui.field>
</div>
<x-ui.field label="コメント" for="comment" class="mb-0">
<textarea name="comment" id="comment" class="ui-textarea" rows="3" onkeyup="resize_textarea(event)">{{ old('comment') }}</textarea>
</x-ui.field>
</fieldset>
<x-slot:footer>
<x-ui.button :href="route('admin.clientes.custom-categories')" variant="ghost" icon="chevron-left">一覧に戻る</x-ui.button>
<input type="hidden" name="act" value="new">
<x-ui.button variant="primary" type="submit" name="enter" id="enter" class="btn" :value="$pageTitle . '登録'" icon="check">{{ $pageTitle }}登録</x-ui.button>
</x-slot:footer>
</x-ui.card>
</form>
@endsection
