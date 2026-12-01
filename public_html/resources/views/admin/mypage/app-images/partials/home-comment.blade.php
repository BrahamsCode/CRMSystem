{{--
    マイコレHOMEに追加するコメント (solo en mobile_mycolle_edit.php). POST normal con confirm (submitChk).
    UI moderna (paso 1, S4): dos tarjetas (全店舗設定 / 店舗別設定) con los mismos name/id.
    Envía: home_comment[0], home_comment[<shop_cd>], mypage_config[comment_flg][-1], mypage_config[comment_flg][<shop_cd>], type=home_comment.
--}}
<div id="c6_user_top" class="cnt-page">
<x-ui.page-header title="マイコレHOMEに追加するコメント" />

<form method="post" name="form2" id="form2" class="form" action="{{ route('admin.mypage.app-images.home-comment') }}" onsubmit="return submitChk()">
@csrf
<input type="hidden" name="mypage_config[comment_flg][-1]" value="1">
<x-ui.card title="全店舗設定">
	<x-ui.field label="【全店舗用】" for="home_comment">
		<textarea name="home_comment[0]" id="home_comment" class="ui-textarea" rows="8">{{ $homeComments[0] ?? '' }}</textarea>
	</x-ui.field>
</x-ui.card>
<x-ui.card title="店舗別設定">
	<div class="cnt-comments">
		@foreach ($shops as $shop)
			<x-ui.field :label="'【' . $shop['kaishamei'] . '】'" :for="'home_comment_' . $shop['cd']">
				{{-- El legacy quita el \" solo en los textos por tienda. {!! !!}: guardado con LegacyText::input() --}}
				<textarea name="home_comment[{{ $shop['cd'] }}]" id="home_comment_{{ $shop['cd'] }}" class="ui-textarea" rows="6">{{ isset($homeComments[$shop['cd']]) ? str_replace('\"', '"', $homeComments[$shop['cd']]) : '' }}</textarea>
				<label for="mypage_config_comment_flg_{{ $shop['cd'] }}" class="ui-check">
					<input type="checkbox" name="mypage_config[comment_flg][{{ $shop['cd'] }}]" id="mypage_config_comment_flg_{{ $shop['cd'] }}" value="1" @if (($mypageConfig['comment_flg'][$shop['cd']] ?? null) == 1) checked="checked" @endif> <span>全店舗コメントを利用する</span>
				</label>
			</x-ui.field>
		@endforeach
	</div>
	<x-slot:footer>
	<input type="hidden" name="type" id="type" value="home_comment" />
	<x-ui.button variant="primary" type="submit" value="この内容で変更する">この内容で変更する</x-ui.button>
	</x-slot:footer>
</x-ui.card>

</form>

{{-- Formulario de recarga por tienda del legacy (POST a sí mismo). En esta pantalla no hay #shop_cd que lo dispare: código muerto conservado. --}}
<form name="reload_form" id="reload_form" method="post" action="{{ route('admin.mypage.app-images.edit', ['section' => $section]) }}#c6_user_top">
@csrf
<input type="hidden" name="shop_cd" id="reload_shop_cd" value="" />
</form>

</div>
