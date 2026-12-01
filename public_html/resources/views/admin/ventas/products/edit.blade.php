{{--
    Legacy: system/category2/item/edit.php (商品新規登録 / 商品編集).
    Variables:
      $item              SalesItem          producto (nuevo sin guardar en el alta)
      $shops             Collection<Shop>   tiendas no borradas (cd, kaishamei), orden cd
      $availableShopCds  list<int>          tiendas marcadas (available_shop_cds)
      $imageUrl          string             `/hp/uploads/c2/item/<cd>/<cd>_big.jpg?t=` (o `<cd>.jpg`), '' sin imagen
      $backQuery         array              name/discription de la búsqueda para 一覧に戻る ([] = sin consulta)
    Editor: CKEditor 4 del legacy (public/legacy/common/ckeditor), sobre los mismos id/name. El HTML se guarda tal cual
    (sin purificador en el núcleo).
    UI moderna (S4 en préstamo de S2): x-ui.card/field; mismos names e ids (#discription #discription_detail + textareas,
    #myImage #preview #clear #edit #back, #form_editor) y .error del JS.
--}}
@extends('layouts.legacy')

@section('title', '商品管理 - ' . $siteName)

@section('menu', 'ventas')

@section('js')
<script type="text/javascript" src="{{ asset('legacy/common/ckeditor/ckeditor.js') }}"></script>
<script>
$(function() {
    // エディタへ値を設定する
    CKEDITOR.on('instanceReady',function(e){
    // 代入処理
    CKEDITOR.instances.discription.setData($('.discription').val());
    CKEDITOR.instances.discription_detail.setData($('.discription_detail').val());
    });

    // エディタへの設定を適用する
    CKEDITOR.replace('discription', {
      uiColor: '#EEEEEE',
      height: 200,
    });
    CKEDITOR.replace('discription_detail', {
      uiColor: '#EEEEEE',
      height: 200,
    });
    $('#edit').click(()=>{
        $('.discription').text(CKEDITOR.instances.discription.getData());
        $('.discription_detail').text(CKEDITOR.instances.discription_detail.getData());
        if (!$('#preview').attr('src')) {
            $('#form_editor').append('<input type="hidden" name="img_delete" value="1">');
        }

        // バリデーション
        $form_obj  = $('#form_editor');
        var error = '';
		$.ajax({
			type     : "GET",
			url      : "{{ route('legacy.ventas.products.validate') }}",
            data     : $('#form_editor').serialize(),
			cache    : false,
            processData : false,
            contentType : false,
            dataType : "json",
            success:(res)=>{
                if (res.status == 'success') {
                    $('#form_editor').submit();
                } else {
                    $.each(res.errorMsg ,(idnex,element)=>{
                        $.each(element,(i, elem) =>{
                            error += elem+'<br>';
                        })
                    })
                    $('.error').empty();
                    $('.error').append(error);
                    $(window).scrollTop(0);
                }
                return false;
            },
            error:()=>{

            }
        })
    })
    $('#clear').click(()=>{
        $('#myImage').val('');
        $('#preview').attr('src','');
    })
    $('#myImage').change((e)=>{
        var reader = new FileReader();
        reader.onload = function (e) {
            $("#preview").attr('src', e.target.result);
        }
        reader.readAsDataURL(e.target.files[0]);
    });
})
</script>
@endsection

@section('content')
@php
    $title = $item->exists ? '編集' : '新規登録';
    $hyoujiFlg = (int) old('hyouji_flg', $item->hyouji_flg ?? 1);
    $exchangeable = (int) old('is_exchangeable_of_point', $item->is_exchangeable_of_point ?? 0);
    $checkedShops = array_map('intval', (array) old('available_shop_cds', $availableShopCds));
@endphp
<form method="post" id="form_editor" action="{{ $item->exists ? route('admin.ventas.products.update', $item->cd) : route('admin.ventas.products.store') }}" enctype="multipart/form-data">
@csrf
<x-ui.card :title="'商品' . $title" class="max-w-4xl">
    {{-- .error: el JS de 登録 pinta aquí los errores de la validación AJAX --}}
    <div class="error mb-4 text-sm font-semibold text-danger empty:hidden">{{ session('product_error') }}@foreach ($errors->all() as $message){{ $message }}<br>@endforeach</div>

    <x-ui.field label="商品名(正式)" for="name">
        <input type="text" name="name" id="name" class="ui-input" value="{{ old('name', $item->name) }}">
    </x-ui.field>
    <div class="grid gap-x-5 md:grid-cols-2">
    <x-ui.field label="商品名(表示用)" for="display_name">
        <input type="text" name="display_name" id="display_name" class="ui-input" value="{{ old('display_name', $item->display_name) }}">
    </x-ui.field>
    <x-ui.field label="表示見出し" for="display_title">
        <input type="text" name="display_title" id="display_title" class="ui-input" value="{{ old('display_title', $item->display_title) }}">
    </x-ui.field>
    </div>

    <x-ui.field label="一覧用説明(HTML可)">
        <div id="discription"></div>
        <textarea class='discription' name="discription" style="display: none;">{{ old('discription', $item->discription) }}</textarea>
    </x-ui.field>
    <x-ui.field label="詳細用説明(HTML可)">
        <div id="discription_detail"></div>
        <textarea class='discription_detail' name="discription_detail" style="display: none;">{{ old('discription_detail', $item->discription_detail) }}</textarea>
    </x-ui.field>

    <div class="grid gap-x-5 md:grid-cols-2">
    <x-ui.field label="ポイントと交換するかどうか">
        <div class="flex flex-wrap gap-x-5 py-1">
            <x-ui.radio name="is_exchangeable_of_point" id="is_exchangeable_of_point1" value="0" label="しない" :checked="$exchangeable === 0" />
            <x-ui.radio name="is_exchangeable_of_point" id="is_exchangeable_of_point2" value="1" label="する" :checked="$exchangeable === 1" />
        </div>
    </x-ui.field>
    <x-ui.field label="ポイント交換数" for="number_of_points_exchanged">
        <input type="text" name="number_of_points_exchanged" id="number_of_points_exchanged" class="ui-input max-w-48" inputmode="numeric" value="{{ old('number_of_points_exchanged', $item->number_of_points_exchanged) }}">
    </x-ui.field>
    </div>

    <x-ui.field label="使用可能な店舗">
        <div class="flex flex-wrap gap-x-5 gap-y-2 py-1">
        @foreach ($shops as $key => $shop)
            <x-ui.checkbox name="available_shop_cds[]" :id="'available_shop_cds' . $key" :value="$shop->cd" :label="$shop->kaishamei" :checked="in_array((int) $shop->cd, $checkedShops, true)" />
        @endforeach
        </div>
    </x-ui.field>

    <x-ui.field label="画像" for="myImage">
        <input type="file" name="myImage" id="myImage" accept="image/*" class="block text-sm">
        <div class="mt-3 flex flex-wrap items-end gap-3">
            {{-- src vacío (sin imagen o tras 画像削除): no se pinta --}}
            <img id="preview" src="{{ $imageUrl }}" width="320" alt="商品画像" class="max-w-full rounded-ctl [&[src='']]:hidden">
            <x-ui.button size="sm" id="clear" icon="trash" value="画像削除">画像削除</x-ui.button>
        </div>
    </x-ui.field>

    <x-ui.field label="表示">
        <div class="flex flex-wrap gap-x-5 py-1">
        @foreach ([0 => 'しない', 1 => 'する'] as $key => $label)
            <x-ui.radio name="hyouji_flg" :id="'hyouji_flg' . $key" :value="$key" :label="$label" :checked="$hyoujiFlg === $key" />
        @endforeach
        </div>
    </x-ui.field>

    <x-slot:footer>
        <input type="hidden" name="act" value="{{ $item->exists ? 'register' : 'add' }}">
        <input type="hidden" name="cd" value="{{ $item->cd }}">
        <x-ui.button variant="ghost" id="back" icon="chevron-left" :href="route('admin.ventas.products.index', $backQuery)" class="mr-auto">一覧に戻る</x-ui.button>
        {{-- #edit: botón sin submit; el JS valida por AJAX y luego envía #form_editor --}}
        <x-ui.button variant="primary" id="edit">登録</x-ui.button>
    </x-slot:footer>
</x-ui.card>
</form>
@endsection
