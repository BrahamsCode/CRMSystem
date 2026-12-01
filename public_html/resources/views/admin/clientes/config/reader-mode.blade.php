{{-- Legacy: system/category1/config/felica_mode.php (カードリーダーモード設定). Los dos formularios hacen POST a
     admin.clientes.reader-mode.update (el legacy, a la misma página). UI moderna (préstamo S1, P3).
     Variables: $siteName, $mode (tb_felica_mode.mode de la fila cd = 2; '' sin fila), $interval (interval_time),
       $intervalMinutes (lista de minutos del selector) --}}
@extends('layouts.legacy')

@section('menu', 'clientes')
@section('title', '初期設定管理 - ' . $siteName)

@section('js')
<script type="text/javascript">
$(document).ready(function() {

	$(".ac3").accordion('option', 'active', 0);

});

</script>

<script type="text/javascript">
<!--
function modeSelect(i){
	document.mode_action.felica_mode[i].checked = 'check'
	document.mode_action.submit();
}



--></script>
@endsection

@php
    // Radio marcada como el legacy: 9, 1, 2 o, en cualquier otro caso, 0
    $checked = in_array($mode, ['9', '1', '2'], true) ? $mode : '0';
@endphp

@section('content')
<x-ui.card title="カードリーダーモード設定" description="モードセレクト">
@include('admin.clientes.config.partials.mode-select', [
    'action' => route('admin.clientes.reader-mode.update'),
    'modes' => [[0, '運用モード', '0'], [1, '入室強制モード', '1'], [2, '退室強制モード', '2']],
    'radios' => [['0', '運用モード'], ['1', '入室強制モード'], ['2', '退室強制モード']],
])
</x-ui.card>

<form name="interval_time_action" id="interval_time_action" action="{{ route('admin.clientes.reader-mode.update') }}" method="post">
@csrf
<x-ui.card title="カード重複読込時間間隔の設定">
<div class="flex flex-wrap items-center gap-3">
<label for="inter_time" class="sr-only">カード重複読込時間間隔</label>
<select name="inter_time" id="inter_time" class="ui-select w-auto">
@foreach ($intervalMinutes as $minutes)
<option value="{{ $minutes * 60 }}"@if ($interval !== '' && is_numeric($interval) && (float) $interval == $minutes * 60) selected="selected"@endif>{{ $minutes }}分</option>
@endforeach
<option value="1"@if (is_numeric($interval) && (float) $interval == 1) selected="selected"@endif>テスト</option>
</select>
<x-ui.button variant="primary" type="submit" name="interval_time_enter" id="interval_time_enter" value="設定を変更する">設定を変更する</x-ui.button>
<input type="hidden" name="interval_time_action_act" id="interval_time_action_act" value="up" />
</div>
<x-ui.alert variant="warning" class="mt-4 mb-0">※連続した入退室を防止するために、運用時の間隔はテスト以外を選択しておいてください。</x-ui.alert>
</x-ui.card>
</form>
@endsection
