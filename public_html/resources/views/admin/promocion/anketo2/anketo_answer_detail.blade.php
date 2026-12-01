{{--
	回答内容詳細 (popup) — legacy: category3/anketo2/anketo_answer_detail.php
	Variables: $family, $items (ítems vivos de la encuesta, por rank), $answer (form cd => text_data)
--}}
@extends('layouts.legacy-popup')

@section('title', '')

@section('content')
<x-ui.card title="回答内容詳細" flush>
<x-ui.table>
<x-slot:head>
  <tr>
    <th scope="col" class="w-1/4">項目名</th>
    <th scope="col">回答内容</th>
  </tr>
</x-slot:head>
@foreach ($items as $row => $item)
  <tr>
	<td class="font-semibold">{{ $item->name }}</td>
	<td class="[overflow-wrap:anywhere]">{{ str_replace('<>', ',', $answer[$item->cd] ?? '') }}</td>
  </tr>
@endforeach
</x-ui.table>
</x-ui.card>
@endsection
