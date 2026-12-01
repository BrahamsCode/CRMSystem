{{-- Legacy: system/category1/customer/search_form_new.php (『カテゴリー』 検索フォーム部品設定新規登録); la validación de
     search_form_new_check.php vuelve aquí con los errores (Ng + <p class="m0">) y lo escrito (old()).
     Variables:
       $siteName      nombre del sitio
       $category      CustomCategory (pcd)
       $pageTitle     『カテゴリー名』 検索フォーム部品設定
       $formTypes     los 15 form_type en el orden del legacy
       $optionTypes   form_type con オプション数
       $styleClasses  make_stylesheet_options() (no se usa directamente: CustomFieldService::styleOptions())
     UI moderna (préstamo S1, P3): mismos campos, action, hidden, JS de _form-js y parciales _options (de S2, sin tocar). --}}
@extends('layouts.legacy')

@section('menu', 'clientes')
@section('title', $pageTitle . '新規登録')

@section('css')
<style type="text/css"><!--


#kojinOption,
#houjinOption {
	display: none;
}


--></style>
@endsection

@section('js')
@include('admin.clientes.custom-fields._form-js', ['tableEachformClass' => 'writeArea inputM'])
@endsection

@php
    // Lo enviado tras un error, escapado (equivale a h($_POST[…]) del legacy)
    $val = fn (string $key) => e((string) old($key, ''));
    $formType = (string) old('form_type', '');
@endphp

@section('content')
<x-ui.tabs :active="'new'" :tabs="['new' => ['label' => $pageTitle . '新規追加', 'href' => route('admin.clientes.custom-fields.create', $category->cd)], 'list' => ['label' => $pageTitle . '登録一覧', 'href' => route('admin.clientes.custom-fields', [$category->cd, 'pcd' => $category->cd, 'se_flg' => 1, 'act' => 'up'])]]" />

<form method="post" name="form1" id="form1" action="{{ route('admin.clientes.custom-fields.store', $category->cd) }}">
@csrf
<x-ui.card :title="$pageTitle . '新規登録 - ' . $siteName" description="※マークがある項目は、必須項目です。（空白にはしないで下さい）">
<fieldset class="m-0 border-0 p-0">
<legend class="sr-only">{{ $pageTitle }}</legend>
<div class="ui-grid">
<x-ui.field label="フォームタイトル" for="name" required>
<input type="text" name="name" id="name" class="ui-input" value="{!! $val('name') !!}" @error('name') aria-invalid="true" @enderror />
</x-ui.field>
<x-ui.field label="単位" for="unit">
<input type="text" name="unit" id="unit" class="ui-input" @if ($formType !== 'テーブル') value="{!! $val('unit') !!}" @else value="" disabled="disabled" @endif/>
</x-ui.field>
<x-ui.field label="スタイルクラス名" for="style_class">
<select name="style_class" id="style_class" class="ui-select">
{{ \App\Services\Customers\CustomFieldService::styleOptions(old('style_class')) }}
</select>
</x-ui.field>
</div>
<x-ui.field label="コメント" for="comment">
<textarea name="comment" id="comment" class="ui-textarea" rows="3" onkeyup="resize_textarea(event)">{!! $val('comment') !!}</textarea>
</x-ui.field>
<x-ui.field label="フォームタイプ" for="form_type">
<select name="form_type" id="form_type" class="ui-select w-auto" onChange="disp(this)">
@foreach ($formTypes as $type)
<option value="{{ $type }}"@if ($formType === $type) selected @endif>{{ $type }}</option>
@endforeach
</select>
@include('admin.clientes.custom-fields._options', ['part' => 'optionDisp'])
</x-ui.field>
<x-ui.field label="フォーム設定" class="mb-0">
@include('admin.clientes.custom-fields._options', ['part' => 'eachformData'])
<p class="ui-field__help">※ラジオボタン、セレクト、チェックボックスを選んだ場合にフォームで表示する値と実際に送信する値を設定できます。</p>
</x-ui.field>
</fieldset>
<x-slot:footer>
<x-ui.button :href="route('admin.clientes.custom-fields', [$category->cd, 'pcd' => $category->cd])" variant="ghost" icon="chevron-left">一覧に戻る</x-ui.button>
<input type="hidden" name="act" value="new">
<input type="hidden" name="pcd" value="{{ $category->cd }}">
<x-ui.button variant="primary" type="submit" name="enter" id="enter" class="btn" :value="$pageTitle . '登録'" icon="check">{{ $pageTitle }}登録</x-ui.button>
</x-slot:footer>
</x-ui.card>
</form>
@endsection
