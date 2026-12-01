{{--
	ajax_oshirase_coupon.php con stamp_count: formulario del aviso de esa tienda y número de sellos.
	Variables: $row (tb_stamp_oshirase_coupon o null), $selected (cd de cupón marcados), $coupons (cupones de canje de la tienda
	  y de 全店舗, por 消費数), $surnameEnabled, $stampEnabled, $visitsEnabled
	UI moderna (paso 1): x-ui.field/alert y cada クーポン en una tarjeta; mismos #hyouji_flg, #naiyou, .couponMasterCheck y #sendBtn.
--}}
@php
	$readonly = ' type="text" readonly="readonly" class="env-tag" onclick="this.select(0,this.value.length)"';
	$tag = fn (string $t) => '<input value="{' . $t . '}"' . $readonly . ' aria-label="置換タグ" />';
@endphp
<div class="grid gap-4">
	<x-ui.field label="適用" for="hyouji_flg" class="mb-0 max-w-xs">
	<select name="hyouji_flg" id="hyouji_flg" class="ui-select">
	<option value="1">適用する</option>
	<option value=""@if ((string) ($row->hyouji_flg ?? '') !== '1') selected="selected"@endif>適用しない</option>
	</select>
	</x-ui.field>
	<x-ui.field label="メール内容" for="naiyou" class="mb-0">
	<x-ui.alert variant="info" class="mb-3"><p class="m-0 leading-8">{!! $tag('名前') !!} と入力された箇所には顧客の<strong class="text-danger">名前</strong>が挿入されます。<br />
	@if ($surnameEnabled)
	{!! $tag('苗字') !!} と入力された箇所には顧客の<strong class="text-danger">苗字</strong>が挿入されます。<br />
	@endif
	{!! $tag('ID') !!} と入力された箇所には顧客の<strong class="text-danger">ID番号</strong>が挿入されます。<br />
	{!! $tag('誕生月日') !!} と入力された箇所には顧客の<strong class="text-danger">誕生月日</strong>が挿入されます。<br />
	{!! $tag('住所') !!} と入力された箇所には顧客の<strong class="text-danger">住所</strong>が挿入されます。<br />
	{!! $tag('電話番号') !!} と入力された箇所には顧客の<strong class="text-danger">電話番号</strong>が挿入されます。<br />
	@if ($stampEnabled)
	{!! $tag('スタンプ数') !!} と入力された箇所には顧客の<strong class="text-danger">スタンプ数</strong>が挿入されます。<br />
	@endif
	@if ($visitsEnabled)
	{!! $tag('最終来店日') !!} と入力された箇所には顧客の<strong class="text-danger">最終来店</strong>が挿入されます。<br />
	　 来店履歴が無い場合はそのまま表示されてしまいますので、ご注意ください。(フォローメール推奨)
	@endif
	</p></x-ui.alert>
	<div class="oc-preview">
	<textarea name="naiyou" id="naiyou" cols="50" rows="10" class="ui-textarea">{{ $row->naiyou ?? '' }}</textarea>
	<div class="mt-2 text-center text-[12px] text-muted">↓↓↓↓↓↓↓↓↓↓↓↓↓↓<br />
	以下クーポン情報が並びます。</div>
	</div>
	</x-ui.field>
</div>
<p class="mt-5 mb-2 font-semibold">以下より、紹介したいスタンプ用クーポンを選択してください。</p>
@forelse ($coupons as $coupon)
	@php
		$limit = (string) $coupon->limit_flg === '5' ? date('Y/m/d', (int) $coupon->time_limit) : $coupon->time_limit;
		$limits = ['', '発行から1週間', '発行から1ヶ月', '発行から3ヶ月', '発行から' . $limit . '日間', '指定日付：' . $limit . 'まで'];
		$isSelected = in_array((string) $coupon->cd, $selected, true);
	@endphp
<div class="oc-coupon flex{{ $isSelected ? ' is-selected' : '' }}">
	<label for="coupon_master{{ $coupon->cd }}" class="oc-coupon__check">
	<input type="checkbox" name="coupon_master[]" id="coupon_master{{ $coupon->cd }}" class="couponMasterCheck" value="{{ $coupon->cd }}" @if ($isSelected) checked="checked"@endif/>@if ($isSelected)<span>設定中</span>@endif
	</label>
	<dl class="flex-1">
	<dt>ID</dt><dd>{{ $coupon->cd }}</dd>
	<dt>消費数</dt><dd>{{ $coupon->shouhi_point }}</dd>
	<dt>有効期限</dt><dd>{{ $limits[(int) $coupon->limit_flg] ?? '' }}</dd>
	<dt>タイトル</dt><dd class="font-semibold">{{ $coupon->title }}</dd>
	<dt>内容</dt><dd>{!! nl2br(e($coupon->comment)) !!}</dd>
	</dl>
</div>
@empty
<x-ui.empty icon="receipt" title="クーポンが登録されていません。" />
@endforelse

<div class="mt-5 flex justify-end border-t border-line pt-4">
<x-ui.button variant="primary" id="sendBtn" value="この内容で登録する" icon="check" onclick="sendFunc();">この内容で登録する</x-ui.button>
</div>
