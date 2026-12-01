{{--
    マイページアプリのバナー設定 (mobile_mycolle_edit_banner.php). Se guarda por AJAX (scripts/banner).
    Cada hueco: 自由選択 (imagen propia, .bannerCell1) o ﾃﾞﾌｫﾙﾄ選択 (imagen de hp/img/banner/, .bannerCell2,
    elegida con el plugin ImageSelect, que usa el texto de cada <option> como src).
--}}
<div class="cnt-page">
<x-ui.page-header title="マイページアプリのバナー画像設定" />
<x-ui.card>
	<form name="uploadBannerForm">
		<input type="hidden" name="mypage_config[banner][-1]" value="1">
		<div class="bannerList">
		@foreach ($slots as $slot)
			@php($isDefault = (int) $slot['cellStatus'] === 2)
			@php($filled = $slot['imageUrl'] !== null || $isDefault)
			<div class="bannerDisplay">
				<ul class="bannerStatusList">
					<li><label><input type="radio" value="1" name="mypage_config[cell_status][{{ $slot['index'] }}]" @if (! $isDefault) checked='checked' @endif>自由選択</label></li>
					<li><label><input type="radio" value="2" name="mypage_config[cell_status][{{ $slot['index'] }}]" @if ($isDefault) checked='checked' @endif>ﾃﾞﾌｫﾙﾄ選択</label></li>
				</ul>
				<div class="bannerCell1" @if ($isDefault) style='display:none;' @endif>
					<div class="bannerFrame">@if ($slot['imageUrl'] !== null)<img src="{{ $slot['imageUrl'] }}" style="width:100%;">@endif @if ($filled)<input type="hidden" name="pic[{{ $slot['index'] }}]" value="def">@endif</div>
					<div><input type="file" name="banner{{ $slot['index'] }}" class="addBanner ui-input" aria-label="バナー {{ $slot['index'] }}" /></div>
				</div>
				<div class="bannerCell2" @if ($isDefault) style='display:block;' @endif>
					<select name="mypage_config_cell_img_{{ $slot['index'] }}" aria-label="ﾃﾞﾌｫﾙﾄ選択">
						@foreach ($bannerCellList as $cellImage)
							<option value="{{ $cellImage }}" @if ($cellImage === $slot['cellImg']) selected @endif>{{ url('hp/img/banner/' . $cellImage) }}</option>
						@endforeach
					</select>
				</div>

				@if (count($shops))
					@include('admin.mypage.app-images.partials.shop-select', ['checkKey' => 'banner'])
				@endif
				@if ($filled)
					<div class="url_param"><input type="text" name="target_url[{{ $slot['index'] }}]" value="{{ $slot['linkUrl'] }}" placeholder="http, mailto, telから入力" class="ui-input" aria-label="URL"></div>
					<div class="del_pic_wrap right"><input type="button" class="deleteBanner ui-btn ui-btn--danger ui-btn--sm" target="{{ $slot['index'] }}" value="画像を削除する"></div>
				@endif
			</div>
		@endforeach
		</div>

		<div class="cnt-buttons">
			<input type="button" id="bannerUploadBtn" class="ui-btn ui-btn--primary" value="アップロード" />
			<input type="hidden" name="type" value="sendBannerData" />
		</div>
	</form>
	<p class="ui-field__help">※ アップロードされた画像は、横幅800px基準でリサイズされ、中央基準に16:5の比率でトリミング(横800px 縦250px)されます。</p>
	<p class="ui-field__help">※ デフォルトの選択画像から「マイページからコチラから」を選んだ場合は、URLの設定に関係なくマイページへのリンクになります。<br>
		※ デフォルトの選択画像から「キャッシュバッククーポン」を選んだ場合は、URLの設定に関係なく該当ページへのリンクになります。</p>
</x-ui.card>
</div>
<div id="uploadBannerDialog"></div>
