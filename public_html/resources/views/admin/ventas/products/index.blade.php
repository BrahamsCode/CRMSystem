{{--
    Legacy: system/category2/item/list.php (商品検索・一覧).
    Variables:
      $paginator  LengthAwarePaginator<SalesItem>  productos visibles (disp_flg = 1), orden cd desc, 10 por página
      $shopNames  Collection<int, string>          kaishamei por cd (tiendas no borradas)
      $images     Collection<int, ?string>         URL de `<cd>_small.jpg` por cd (null sin imagen)
      $query      array                            parámetros GET actuales (para la paginación y el enlace 編集)
    UI moderna (S4 en préstamo de S2): x-ui.card/field/table; mismos names, .delete + #cdN (índice de fila) y .error del JS.
--}}
@use('App\Services\Customers\LegacyPlain')
@extends('layouts.legacy')

@section('title', '商品管理 - ' . $siteName)

@section('menu', 'ventas')

@section('js')
<script>
    $(function() {
        // 削除ボタン押下時の処理 (el legacy iba por GET; aquí POST con el token CSRF del layout)
        $('.delete').click(function(){
            if (confirm ( "削除してもよろしいですか？\n\n削除しない場合は['キャンセル']ボタンを押して下さい")) {
                var error = '';
                var index = $('.delete').index(this);
                $.ajax({
                    type     : "POST",
                    url      : "{{ route('legacy.ventas.products.delete') }}",
                    data     : "cd="+$('#cd'+ index).val(),
                    cache    : false,
                    dataType : "json",
                    success:(res)=>{
                        if (res.status == 'success') {
                            location.reload();
                        } else {
                            error = '削除できませんでした。';
                        }
                        return false;
                    },
                    error:()=>{
                        error = '削除できませんでした。';
                    }
                })
                $('.error').empty();
                $('.error').append(error);
            }
        })
    })
</script>
@endsection

@section('content')
@php
    $queryString = $query ? '&' . http_build_query($query) : '';
    // Pagenation::getPagenation(): ?<consulta sin page>&page=N, 3 páginas a cada lado, ＜ ＞
    $baseQuery = http_build_query(\Illuminate\Support\Arr::except($query, ['page']));
    $pageUrl = fn (int $p) => route('admin.ventas.products.index') . '?' . ($baseQuery !== '' ? $baseQuery . '&' : '') . 'page=' . $p;
    $page = $paginator->currentPage();
    $pageMax = $paginator->lastPage();
@endphp
<form method="get" name="form_search" id="form_search" class="form" action="{{ route('admin.ventas.products.index') }}#result">
<x-ui.card title="商品検索" description="商品情報項目">
    {{-- .error: el JS de 削除 escribe aquí --}}
    <div class="error mb-2 text-sm font-semibold text-danger empty:hidden">{{ session('product_error') }}</div>
    <div class="grid gap-x-5 md:grid-cols-2">
        <x-ui.field label="商品名" for="name">
            <input type="text" name="name" id="name" value="{{ $query['name'] ?? '' }}" class="ui-input">
        </x-ui.field>
        <x-ui.field label="説明" for="discription">
            <input type="text" name="discription" id="discription" value="{{ $query['discription'] ?? '' }}" class="ui-input">
        </x-ui.field>
    </div>
    <x-slot:footer>
        <input type="hidden" name="act" value="search">
        <x-ui.button variant="ghost" :href="route('admin.ventas.products.index')">検索条件クリア</x-ui.button>
        <x-ui.button variant="primary" type="submit" icon="search" value="検索">検索</x-ui.button>
    </x-slot:footer>
</x-ui.card>
</form>

<div id="result">
@if ($paginator->count() > 0)
<x-ui.card title="商品一覧" flush>
<x-ui.table>
    <x-slot:head><tr>
        <th scope="col">画像</th>
        <th scope="col">商品名(正式)</th>
        <th scope="col">ポイント交換するか</th>
        <th scope="col">使用可能な店舗</th>
        <th scope="col">表示</th>
        <th scope="col"><span class="sr-only">操作</span></th>
    </tr></x-slot:head>
@foreach ($paginator as $key => $value)
    <tr>
        <td class="w-44">@if ($images[$value->cd] ?? null)<img src="{{ $images[$value->cd] }}" alt="商品画像{{ $key }}" class="max-w-40 rounded-ctl">@endif</td>
        <td>{{ $value->name }}</td>
        <td>{{ $value->is_exchangeable_of_point == 1 ? 'する' : 'しない' }}</td>
        <td>
            @foreach ($value->availableShopCds() as $shopCd){{ LegacyPlain::text($shopNames[$shopCd] ?? '') }}<br>@endforeach
        </td>
        <td>{{ $value->hyouji_flg == 1 ? 'する' : 'しない' }}</td>
        <td>
            <div class="flex justify-end gap-2">
                <x-ui.button size="sm" icon="pencil" :href="route('admin.ventas.products.edit', $value->cd) . ($queryString !== '' ? '?' . ltrim($queryString, '&') : '')">編集</x-ui.button>
                <x-ui.button size="sm" variant="danger" icon="trash" class="delete">削除</x-ui.button>
                <input type="hidden" id="cd{{ $key }}" value="{{ $value->cd }}">
            </div>
        </td>
    </tr>
@endforeach
</x-ui.table>
</x-ui.card>

{{-- Como el legacy: siempre la página actual, 3 a cada lado y ＜ ＞ --}}
<nav class="ui-pager" aria-label="ページ">
@if ($page > 1)<a href="{{ $pageUrl($page - 1) }}" rel="prev" aria-label="前へ">＜</a>@endif
@for ($i = 3; $i > 0; $i--)
    @continue($page - $i < 1)
    <a href="{{ $pageUrl($page - $i) }}">{{ $page - $i }}</a>
@endfor
<span aria-current="page">{{ $page }}</span>
@for ($i = 1; $i <= 3; $i++)
    @break($page + $i > $pageMax)
    <a href="{{ $pageUrl($page + $i) }}">{{ $page + $i }}</a>
@endfor
@if ($page < $pageMax)<a href="{{ $pageUrl($page + 1) }}" rel="next" aria-label="次へ">＞</a>@endif
</nav>
@else
<x-ui.card title="商品一覧"><x-ui.empty icon="search" title="検索条件に合った商品は、見つかりませんでした。再度検索してください" /></x-ui.card>
@endif
</div>
@endsection
