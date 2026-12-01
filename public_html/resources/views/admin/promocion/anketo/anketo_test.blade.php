{{--
	アンケートテスト — legacy: category3/anketo(2)/anketo_test.php (sin menú lateral: una columna)
	Variables: $family, $cate, $forms, $values (POST), $errors (cd => mensaje de createform_errorcheck), $customerCd, $ok
	Cada campo se pinta con el parcial de S2 (createform_request).
	UI moderna (paso 1): x-ui.card/badge/button; misma tabla (fm-table) con los campos del parcial de S2 y el mismo form1.
--}}
@extends('layouts.legacy')

@section('title', 'アンケートテスト')

@section('css')
@include('admin.promocion.inc._estilos_form')
@endsection

@section('content')
<x-ui.card title="アンケートテスト">
<x-slot:actions><x-ui.badge variant="warning">テスト入力</x-ui.badge></x-slot:actions>






<div class="form">

<form name="form1" action="{{ $family->route('test.store') }}" method="post">
<table class="tableBox fm-table">
@foreach ($forms as $form)
	<tr>
	    <th>{{ $form->name }}@if ((string) $form->hissu === '1')<span class="attention">※</span>@endif</th>
	    <td @if (isset($errors[$form->cd])) class="Ng" @endif>@include('admin.clientes.partials.custom_field', ['field' => $form->getAttributes(), 'values' => $values, 'mode' => 'input'])
@if ((string) $form->unit !== '')
{{ $form->unit }}<br />
@endif
{!! nl2br(e($form->comment)) !!}

@if (isset($errors[$form->cd]))<p class="mt-1 text-danger">{{ $errors[$form->cd] }}</p>@endif		</td>
	</tr>

@endforeach
</table>

<input type="hidden" name="add_record_verify" id="add_record_verify" value="{{ time() }}" />
<input type="hidden" name="act" value="up" />
<input type="hidden" name="anketo_cate_cd" value="{{ $cate->cd }}" />
<input type="hidden" name="kaiin_cd" value="{{ $customerCd }}" />
<div class="fm-actions"><x-ui.button variant="primary" type="submit" name="submit" value="送信" icon="check">送信</x-ui.button></div>
</form>

</div>






</x-ui.card>
@if ($ok)
<script>alert("送信しました。");</script>
@endif
@endsection
