{{-- 要望・お問い合わせ [送信]: system/contact/contact_complete.php. UI moderna (paso 1): el resultado en un aviso. --}}
@extends('layouts.legacy-popup')

@section('title', '要望・お問い合わせ - ' . $siteName)

@section('content')
<x-ui.card title="要望・お問い合わせ">
<x-ui.alert :variant="$failed ? 'danger' : 'success'">{!! $failed ? $message : e($message) !!}</x-ui.alert>

<x-slot:footer>
<div class="ui-actions">
@include('admin.nucleo.contact._close')
@if ($failed)
<form method="post" action="/system/contact/index.php">
@csrf
@include('admin.nucleo.contact._hidden')
<x-ui.button variant="primary" type="submit" name="modoru" value="戻る" icon="chevron-left">戻る</x-ui.button>
</form>
@endif
</div>
</x-slot:footer>
</x-ui.card>
@endsection
