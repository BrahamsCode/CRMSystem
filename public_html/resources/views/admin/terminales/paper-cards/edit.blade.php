{{--
    ペーパーサイネージ 詳細/編集 (legacy: card_signage/edit.php). Fragmento HTML (sin layout) que list.php carga
    con jQuery .load() en el diálogo #toolTip; sus botones los engancha el JS del listado.
    UI moderna (paso 1, S4): mismos ids (#tooltipBody, #result, #hyouji_flg, #hyouji_btn, #title, #id,
    #check_url_btn, #url, #cd, #touroku_btn, #delete_btn) y el mismo form touroku_form.

    Contrato de datos: $card PaperCard (cd, id, title, url, hyouji_flg). url ya guardada con entidades → {!! !!}.
    Diferencia: el legacy no exigía login en edit.php; aquí está dentro del sistema del personal.
--}}
<div id="tooltipBody" class="cnt-dialog">

<div class="cnt-dialog__head">
<div>NO.{{ $card->cd }}</div>
<div class="cnt-inline">
<label for="hyouji_flg" class="ui-field__label">稼働区分</label>
<select name="hyouji_flg" id="hyouji_flg" class="ui-select">
<option value="1"{!! (string) $card->hyouji_flg === '1' ? ' selected="selected"' : '' !!}>運用</option>
<option value="9"{!! (string) $card->hyouji_flg === '9' ? ' selected="selected"' : '' !!}>停止</option>
</select>
<x-ui.button size="sm" id="hyouji_btn" value="実行">実行</x-ui.button>
</div>
</div>

<div id="result"></div>

<form action="#" method="post" name="touroku_form">
<x-ui.section title="編集" :level="3">
<x-ui.field label="管理用名称" for="title">
	<input type="text" name="title" id="title" class="ui-input" value="{{ $card->title }}" />
</x-ui.field>
<x-ui.field label="ID" for="id">
	<div class="cnt-inline">
	<input type="text" name="id" id="id" class="ui-input" value="{{ $card->id }}" />
	<x-ui.button size="sm" name="check_url_btn" id="check_url_btn" value="確認">確認</x-ui.button>
	</div>
</x-ui.field>
<x-ui.field label="URL" for="url">
	<input type="text" name="url" id="url" class="ui-input" value="{!! $card->url !!}" />
</x-ui.field>
</x-ui.section>

<input type="hidden" name="cd" id="cd" value="{{ $card->cd }}" />

<div class="cnt-buttons">
	<x-ui.button variant="danger" id="delete_btn" value="削除">削除</x-ui.button>
	<x-ui.button variant="primary" id="touroku_btn" value="登録">登録</x-ui.button>
</div>
</form>

</div>
