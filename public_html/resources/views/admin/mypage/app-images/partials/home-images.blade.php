{{--
    HOME メインイメージ ($home = 'main', mobile_mycolle_edit_main.php) y サムネイル
    ($home = 'thumbnail', mobile_mycolle_edit_thumbnail.php). Mismo HTML con otros nombres.
    Hueco 0 = 全店舗用 (columna izquierda); huecos 1..n = $shops en la columna 各店舗.
    Todo va por shop_cd (0 = 全店舗用): archivo <shop_cd>.<ext>, pic[shop_cd], image<shop_cd> y el borrado
    num=<shop_cd>, que es lo que lee la API de la app. El legacy usaba el índice i en el <input type="file">
    y en el archivo mostrado (bug: solo funcionaba si shop_cd coincidía con el índice).
    UI moderna (paso 1, S4): 全店舗用 | 各店舗 en rejilla (antes una tabla); misma estructura de .imageDisplay.
--}}
@php
    $isMain = $home === 'main';
    $flgKey = $isMain ? 'home_image_flg' : 'home_thum_flg';
    $inputClass = $isMain ? 'addMainImage' : 'addThumbnailImage';
    $deleteClass = $isMain ? 'deleteMainPic' : 'deleteThumbnailPic';
    $lastIndex = count($slots) - 1;
@endphp
<div class="cnt-page">
<x-ui.page-header :title="$isMain ? 'マイページアプリのHOMEに表示されるメインイメージ' : 'マイページアプリのHOMEに表示されるサムネイル画像'" />
<x-ui.card>

	<form name="{{ $isMain ? 'uploadMainPicForm' : 'uploadThumbnailPicForm' }}">
		<input type="hidden" name="mypage_config[{{ $flgKey }}][-1]" value="1">
		<div class="cnt-homegrid">
		@foreach ($slots as $slot)
			@php($picCd = $slot['shop'] !== null ? $slot['shop']['cd'] : 0)
			@if ((int) $slot['index'] === 0)
				<section>
				<h3 class="cnt-homegrid__title">全店舗用</h3>
			@elseif ((int) $slot['index'] === 1)
				</section>
				<section>
				<h3 class="cnt-homegrid__title">各店舗</h3>
				<div class="imageList">
			@endif
				<div class="imageDisplay">
					@if ($slot['index'] > 0)
						@if ($slot['shop'] !== null)
							<div>【{{ $slot['shop']['kaishamei'] }}】</div>
						@endif
					@else
						<div>【全店舗用】</div>
					@endif
					<div class="imageFrame">@if ($slot['imageUrl'] !== null)<img src="{{ $slot['imageUrl'] }}" style="width:100%;"><input type="hidden" name="pic[{{ $picCd }}]" value="def">@endif</div>
					<div><input type="file" name="image{{ $picCd }}" class="{{ $inputClass }} ui-input" aria-label="画像" /></div>
					@if ($slot['index'] > 0)
						<label for="mypage_config_{{ $flgKey }}_{{ $picCd }}" class="ui-check">
							<input type="checkbox" name="mypage_config[{{ $flgKey }}][{{ $picCd }}]" id="mypage_config_{{ $flgKey }}_{{ $picCd }}" value="1" @if ($slot['useAllShopsImage']) checked="checked" @endif> <span>全店舗画像を利用する</span>
						</label>
					@endif
					@if ($slot['imageUrl'] !== null)
						<div class="del_pic_wrap right"><input type="button" class="{{ $deleteClass }} ui-btn ui-btn--danger ui-btn--sm" target="{{ $picCd }}" value="画像を削除する"></div>
					@endif
				</div>
			@if ((int) $slot['index'] === $lastIndex)
				@if ($lastIndex > 0)</div>@endif
				</section>
			@endif
		@endforeach
		</div>

		<div class="cnt-buttons">
			@if ($isMain)
				<input type="button" id="picMainUploadBtn" class="ui-btn ui-btn--primary" value="アップロード"/>
				<input type="hidden" name="type" value="sendMainData" />
				<input type="hidden" name="dir" value="apli_home_image" />
			@else
				<input type="button" id="picThumbnailUploadBtn" class="ui-btn ui-btn--primary" value="アップロード" />
				<input type="hidden" name="type" value="sendThumbnailData" />
				<input type="hidden" name="dir" value="apli_home_thumbnail" />
			@endif
		</div>
	</form>

	<p class="ui-field__help">
		@if ($isMain)
			アップロードされた画像は、横幅800px基準でリサイズされ、中央基準に4:3の比率でトリミング(横800px 縦600px)されます。
		@else
			アップロードされた画像は、横幅128px基準でリサイズされ、中央基準に4:3の比率でトリミング(横128px 縦128px)されます。
		@endif
	</p>
</x-ui.card>
</div>

<div id="uploadDialog"></div>
