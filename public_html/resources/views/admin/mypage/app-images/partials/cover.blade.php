{{--
    マイページアプリのカバーフロー設定 (mobile_mycolle_edit_coverflow.php). Se guarda por AJAX (scripts/cover).
    UI moderna (paso 1, S4): tarjeta y botones ui-btn; misma estructura de .imageDisplay que recorre scripts/cover.
    Diferencia con el legacy: pic[] y target_url[] van con el índice del hueco (pic[n], target_url[n]) para
    que el servidor mueva imagen, enlace y banderas juntos al compactar (en el legacy se desalineaban).
--}}
<div class="cnt-page">
<x-ui.page-header title="マイページアプリのカバーフロー画像設定" />
<x-ui.card>

	<form name="uploadPicForm">
		<input type="hidden" name="mypage_config[cover][-1]" value="1">
		<div class="imageList">
		@foreach ($slots as $slot)
			@php($filled = $slot['imageUrl'] !== null)
			<div class="imageDisplay">
				<div class="imageFrame">@if ($filled)<img src="{{ $slot['imageUrl'] }}" style="width:100%;"><input type="hidden" name="pic[{{ $slot['index'] }}]" value="def">@endif</div>
				<div><input type="file" name="image{{ $slot['index'] }}" class="addImage ui-input" aria-label="画像 {{ $slot['index'] }}" /></div>
				@if (count($shops))
					@include('admin.mypage.app-images.partials.shop-select', ['checkKey' => 'cover'])
				@endif
				@if ($filled)
					<div class="url_param"><input type="text" name="target_url[{{ $slot['index'] }}]" value="{{ $slot['linkUrl'] }}" placeholder="http, mailto, telから入力" class="ui-input" aria-label="URL"></div>
					<div class="del_pic_wrap right"><input type="button" class="deletePic ui-btn ui-btn--danger ui-btn--sm" target="{{ $slot['index'] }}" value="画像を削除する"></div>
				@endif
			</div>
		@endforeach
		</div>

		<div class="cnt-buttons">
			<input type="button" id="picUploadBtn" class="ui-btn ui-btn--primary" value="アップロード" />
			<input type="hidden" name="type" value="sendData" />
		</div>
	</form>
	<p class="ui-field__help">アップロードされた画像は、横幅800px基準でリサイズされ、中央基準に4:3の比率でトリミング(横800px 縦600px)されます。</p>
</x-ui.card>
</div>

<div id="uploadDialog"></div>
