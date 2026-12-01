{{-- Legacy: system/category1/inc/detail_tab7.php (pestaña マイアルバム).
     Variables:
       $customer       modelo tb_customer
       $albumSelected  objeto|null: tb_photo_album (disp_flg = 1) de ?photoalbum_cd=, o la última del cliente
                       (ORDER BY disp_date DESC, cd DESC): cd, disp_date (epoch), pic_flg ('1<>0…'), comment
       $albumList      LengthAwarePaginator (kensu fijo 5) de tb_photo_album del cliente (disp_flg = 1,
                       ORDER BY disp_date DESC, cd DESC): cd, disp_date, pic_flg, comment
     Las imágenes siguen en la URL legacy /hp/uploads/c1/photoalbum/{cd}/{n}_l.jpg y 0_ss.jpg. --}}
@php
    // 画像枚数
    $picCount = 1;
    $dateDisp = fn ($v) => is_numeric($v) && $v > 0
        ? \Illuminate\Support\Carbon::createFromTimestamp($v, 'Asia/Tokyo')->format('Y/m/d')
        : '';
    // Parámetros que el legacy añadía en $addstr
    $addParams = array_filter(['tab' => request('tab'), 'kaiin_cd' => $customer->cd, 'from' => request('from')], fn ($v) => $v !== null && $v !== '');
    $cacheBuster = time();
@endphp
{{-- ************************************************************ フォトアルバム 開始 ************************************************************ --}}
{{-- 2011/03/10 マルティン 顧客フォトアルバムを追加 --}}

<!--フォトアルバム情報table start-->
<div class="space-y-4">

{{-- 2011.09.14 追加ボタンを上部に移動 --}}
@if ($albumSelected)
<div class="flex flex-wrap justify-center gap-3">
<x-ui.button variant="primary" value="アルバムを追加する" onclick="document.add_record_form.submit();" icon="plus">アルバムを追加する</x-ui.button>
<x-ui.button value="アルバムを修正する" onclick="document.update_record_form.submit();" icon="pencil">アルバムを修正する</x-ui.button>
<x-ui.button variant="danger" value="アルバムを削除する" onclick="document.delete_record_form.submit();" icon="trash">アルバムを削除する</x-ui.button>
</div>
@endif

<div class="grid grid-cols-1 gap-4 lg:grid-cols-[minmax(0,3fr)_minmax(0,2fr)]">
<x-ui.card title="プレビュー">
@if ($albumSelected)
@php $picFlgArray = explode('<>', (string) $albumSelected->pic_flg); @endphp
<dl class="grid gap-y-4">
	<div><dt class="text-xs font-medium text-muted">年月日</dt><dd class="mt-0.5 tnum">{{ $dateDisp($albumSelected->disp_date) }}</dd></div>
@for ($x = 0; $x < $picCount; $x++)
	<div><dt class="text-xs font-medium text-muted">画像</dt><dd class="mt-1">@if (($picFlgArray[$x] ?? '') == '1')<img src="{{ url('hp/uploads/c1/photoalbum/' . $albumSelected->cd . '/' . $x . '_l.jpg') }}?t={{ $cacheBuster }}" alt="画像" class="h-auto max-w-full rounded-ctl" />@endif</dd></div>
@endfor
	<div><dt class="text-xs font-medium text-muted">コメント</dt><dd class="mt-0.5">{!! nl2br(e($albumSelected->comment)) !!}</dd></div>
</dl>
@else
<x-ui.empty icon="inbox" title="アルバムデータがありません。" />
@endif
<!-- / div.innerTabLeft END --></x-ui.card>

<!--フォトアルバム情報table end-->
<x-ui.card title="マイアルバム一覧" flush>
@if ($albumList->total() > 0)
<p class="px-5 pt-4 text-sm font-semibold tnum">{{ $albumList->firstItem() }}件～{{ $albumList->lastItem() }}件目/{{ $albumList->total() }}件中</p>
<x-ui.table class="mt-3">
<x-slot:head><tr>
<th scope="col">サムネイル</th>
<th scope="col">内容</th>
<th scope="col"><span class="sr-only">詳細</span></th>
</tr></x-slot:head>
@foreach ($albumList as $photoalbum)
@php $picFlgArray = explode('<>', (string) $photoalbum->pic_flg); @endphp
<tr @if ($albumSelected && $photoalbum->cd == $albumSelected->cd) class="bg-accent-soft"@endif>
<td class="w-20">@if (($picFlgArray[0] ?? '') == '1')<img src="{{ url('hp/uploads/c1/photoalbum/' . $photoalbum->cd . '/0_ss.jpg') }}?t={{ $cacheBuster }}" alt="画像" class="rounded-ctl" />@endif</td>
<td>
	<div class="font-semibold tnum">{{ $dateDisp($photoalbum->disp_date) }}</div>
	<div class="max-h-[85px] overflow-y-auto text-sm">{!! nl2br(e($photoalbum->comment)) !!}</div>
</td>
<td class="text-right">
@if ($albumSelected && $photoalbum->cd == $albumSelected->cd)
<x-ui.badge variant="warning">選択中</x-ui.badge>
@else
<x-ui.button size="sm" :href="route('admin.clientes.show', array_merge([$customer->cd, 'page' => request('page'), 'kensu' => $albumList->perPage(), 'photoalbum_cd' => $photoalbum->cd], $addParams))">詳細</x-ui.button>
@endif
</td>
</tr>
@endforeach
</x-ui.table>
@if ($albumList->lastPage() > 1)
<x-slot:footer>
@include('admin.clientes.partials.page-control', ['paginator' => $albumList, 'params' => $addParams])
</x-slot:footer>
@endif
@else
<x-ui.empty icon="inbox" title="アルバムデータがありません。" />
@endif
<!-- / div.innerTabRight END --></x-ui.card>
<!-- / div.innerBody END --></div>

<div class="flex flex-wrap justify-center gap-3">
<form method="get" name="add_record_form" id="add_record_form" action="{{ $pendingRoute('admin.clientes.photos.create', $customer->cd) }}">
<x-ui.button variant="primary" type="submit" name="add_record" id="add_record" value="アルバムを追加する" icon="plus">アルバムを追加する</x-ui.button>
<input type="hidden" name="kaiin_cd" id="kaiin_cd" value="{{ $customer->cd }}">
<input type="hidden" name="tab" id="tab" value="{{ request('tab') }}">
<input type="hidden" name="page" id="page" value="{{ request('page') }}" />
</form>
@if ($albumSelected)
<form method="get" name="update_record_form" id="add_record_form" action="{{ $pendingRoute('admin.clientes.photos.edit', [$customer->cd, $albumSelected->cd]) }}">
<x-ui.button type="submit" name="add_record" id="add_record" value="アルバムを修正する" icon="pencil">アルバムを修正する</x-ui.button>
<input type="hidden" name="kaiin_cd" id="kaiin_cd" value="{{ $customer->cd }}">
<input type="hidden" name="tab" id="tab" value="{{ request('tab') }}">
<input type="hidden" name="photoalbum_cd" id="photoalbum_cd" value="{{ $albumSelected->cd }}">
<input type="hidden" name="page" id="page" value="{{ request('page') }}" />
</form>
<form method="post" name="delete_record_form" id="delete_record_form" action="{{ $pendingRoute('admin.clientes.photos.destroy', [$customer->cd, $albumSelected->cd]) }}">
@csrf
@method('DELETE')
<x-ui.button variant="danger" name="add_record" id="add_record" value="アルバムを削除する" onclick="submitChk(document.delete_record_form);" icon="trash">アルバムを削除する</x-ui.button>
<input type="hidden" name="kaiin_cd" id="kaiin_cd" value="{{ $customer->cd }}">
<input type="hidden" name="tab" id="tab" value="{{ request('tab') }}">
<input type="hidden" name="photoalbum_cd" id="photoalbum_cd" value="{{ $albumSelected->cd }}">
<input type="hidden" name="page" id="page" value="{{ request('page') }}" />
</form>
@endif
</div>
</div>

{{-- ************************************************************ フォトアルバム 終了 ************************************************************ --}}
