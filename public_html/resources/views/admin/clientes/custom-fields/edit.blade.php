{{-- Legacy: system/category1/customer/search_form_update.php (『カテゴリー』 検索フォーム部品設定登録更新) con el botón
     削除する (search_form_delete_up.php). La validación de search_form_new_check.php vuelve aquí con errores y old().
     Variables:
       $siteName      nombre del sitio
       $category      CustomCategory del campo
       $field         CustomField
       $values        columnas del campo + eachformN/eachsendN/eachunitN desde titles/data/unit
                      (guardadas con get_form2(): se imprimen sin escapar, como el legacy)
       $pageTitle, $formTypes, $optionTypes, $styleClasses   como en create
       $page, $kensu  página y 表示件数 de la lista de origen
     UI moderna (préstamo S1, P3): mismos campos, action, hidden, JS de _form-js y parciales _options (de S2, sin tocar). --}}
@extends('layouts.legacy')

@section('menu', 'clientes')
@section('title', $pageTitle . '登録更新')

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
@include('admin.clientes.custom-fields._form-js', ['tableEachformClass' => 'writeArea inputL'])
@endsection

@php
    // Tras un error, lo enviado (escapado); si no, lo guardado (ya con entidades de get_form2)
    $hasOld = session()->hasOldInput();
    $val = fn (string $key) => $hasOld ? e((string) old($key, '')) : (string) ($values[$key] ?? '');
    $formType = html_entity_decode($val('form_type'), ENT_COMPAT | ENT_HTML401, 'UTF-8');
    $listParams = ['pcd' => $category->cd] + array_filter(['page' => $page, 'kensu' => $kensu], fn ($v) => $v !== null && $v !== '');
@endphp

@section('content')
<x-ui.tabs :active="''" :tabs="['new' => ['label' => $pageTitle . '新規追加', 'href' => route('admin.clientes.custom-fields.create', $category->cd)], 'list' => ['label' => $pageTitle . '登録一覧', 'href' => route('admin.clientes.custom-fields', [$category->cd, 'pcd' => $category->cd, 'se_flg' => 1, 'act' => 'up'])]]" />

<form method="post" name="form1" id="form1" action="{{ route('admin.clientes.custom-fields.update', $field->cd) }}">
@csrf
@method('PUT')
<x-ui.card :title="$pageTitle . '登録更新'" description="※マークがある項目は、必須項目です。（空白にはしないで下さい）">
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
{{ \App\Services\Customers\CustomFieldService::styleOptions(html_entity_decode($val('style_class'))) }}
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
<x-ui.button :href="route('admin.clientes.custom-fields', [$category->cd] + $listParams)" variant="ghost" icon="chevron-left">一覧に戻る</x-ui.button>
<input type="hidden" name="act" value="up">
<input type="hidden" name="tb_search_form_cd" value="{{ $field->cd }}">
<input type="hidden" name="pcd" id="pcd" value="{{ $category->cd }}" />
<input type="hidden" name="page" value="{{ $page }}">
<input type="hidden" name="kensu" value="{{ $kensu }}">
<x-ui.button variant="primary" type="submit" name="enter" id="enter" class="btn" :value="$pageTitle . '更新'" icon="check">{{ $pageTitle }}更新</x-ui.button>
</x-slot:footer>
</x-ui.card>
</form>

<form method="post" action="{{ route('admin.clientes.custom-fields.destroy', $field->cd) }}" onsubmit="return submitChk()" class="flex justify-end">
@csrf
@method('DELETE')
<input type="hidden" name="act" value="delete">
<input type="hidden" name="tb_search_form_cd" value="{{ $field->cd }}">
<input type="hidden" name="pcd" value="{{ $category->cd }}" />
<x-ui.button variant="danger" size="sm" type="submit" name="delete" class="btn" value="削除する" icon="trash">削除する</x-ui.button>
</form>
@endsection
