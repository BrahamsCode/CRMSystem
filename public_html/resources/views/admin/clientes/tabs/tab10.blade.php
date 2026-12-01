{{-- Legacy: system/category1/inc/detail_tab10.php (pestaña スタンプ de la ficha; parcial sin @extends).
     Variables:
       $customer               (modelo tb_customer: cd)
       $stampInfo              (array de cStamp::getStampData(cd): stamp_count, last_stamp_time, stamp_yukoukigen, kaikei_sum, kaikei_avg)
       $stampConf              (array de cStamp::getStampConfig(1): stamp_max)
       $stampShikkouSousa      (string|null: admin_master.stamp_shikkou_sousa; null si no hay fila; 1 = se muestra el vencimiento)
       $stampLogs              (LengthAwarePaginator, 20 por página por defecto (?kensu): filas de tb_stamp_log con las columnas del
                                $list_sql legacy: cd, tb_shop_cd, tb_staff_cd, tb_terminal_cd, touroku_date, shori_mae_stamp, kaikei,
                                shiharai_houhou, percentage, jidou_stamp, sounyu_stamp, meisai_mail, raiten_shori, shouhi_stamp,
                                action_flg, staff_name, terminal_no)
       $karuteLabel            (string: manageWord('カルテ', 'c1_customer_detail[カルテ]'))
       $relatedFeaturesConfig  (array: explode('<>', admin_master.related_features), lo define la ficha)
     JS usados de la ficha: stamp_submitChk2(), numbersonly(), replace_value(), send_tab(), $.fn.myFlexSelect. --}}
@use('App\Services\Customers\LegacyPlain')
@php
    // Fecha epoch del legacy → Carbon en hora de Japón (null si no hay fecha: no se muestra 1970)
    $toDate = fn ($epoch) => ($epoch !== null && $epoch !== '') ? \Illuminate\Support\Carbon::createFromTimestamp((int) $epoch, 'Asia/Tokyo') : null;
    $actionList = [
        1 => '端末にかざして',
        2 => '新規登録ボーナス',
        3 => '端末ひもづけにて',
        4 => '管理画面にて',
        5 => 'スタンプアプリにて',
        6 => 'クーポン交換にて',
        7 => 'スタンプ失効にて',
        8 => $karuteLabel . '入力にて',
    ];
@endphp
<x-ui.card>
	<script type="text/javascript">
	// 2011.10.24 ohno 入力補助プラグイン設定追加
	$(document).ready(function(){

		var options = ['1','2','3','4','5','6','7','8','9'];
		$('#stamp_qty').myFlexSelect({ options: options });

	});
	</script>
<dl class="grid grid-cols-1 gap-x-6 gap-y-4 sm:grid-cols-2">
	<div class="sm:col-span-2"><dt class="text-xs font-medium text-muted">現在の所有スタンプ</dt><dd class="mt-1 flex flex-wrap items-center gap-2">
	<span class="mr-4"><span class="genzaiStamp font-heading text-2xl font-bold text-danger tnum">{{ number_format((int) $stampInfo['stamp_count']) }}</span> スタンプ / {{ ($stampConf['stamp_max'] == 999999999) ? '無制限' : 'MAX' . $stampConf['stamp_max'] . 'スタンプ' }}</span>
	<input type="text" name="stamp_qty" id="stamp_qty" maxlength="4" class="w-16" inputmode="numeric" onkeypress="return numbersonly(this, event)" onkeyup="replace_value(this)" onmouseover="replace_value(this)" onchange="replace_value(this)" /><span>スタンプを</span>
	<select class="max-w-full" name="stamp_action_type" id="stamp_action_type">
		<option value="1">追加</option>
		<option value="2">削減</option>
	</select><span>する</span>
	<x-ui.button variant="primary" name="stamp_action" id="stamp_action" value="スタンプ処理実行" onclick="stamp_submitChk2();">スタンプ処理実行</x-ui.button>
	<input type="hidden" name="stamp_kaiin_cd" id="stamp_kaiin_cd" value="{{ $customer->cd }}" />
	<span class="block w-full text-xs text-danger">※スタンプ数を直接入力する際は半角数字で入力してください。</span>
	<span class="block w-full"><input type="checkbox" name="oshirase_mail" id="oshirase_mail" class="checkBtn" value="1" /><label for="oshirase_mail"><small>この処理に合わせて、加算後スタンプ数に合わせたクーポンお知らせメールを送信する。</small></label></span>
	</dd></div>
	<div><dt class="text-xs font-medium text-muted">最終スタンプ押印</dt><dd class="mt-0.5 tnum">{{ ($stampInfo['last_stamp_time'] ?? '') != '' ? $toDate($stampInfo['last_stamp_time'])->format('Y年m月d日 H時i分s秒') : '--' }}</dd></div>
@if ($stampShikkouSousa !== null && (float) $stampShikkouSousa == 1)
	<div><dt class="text-xs font-medium text-muted">スタンプ有効期限</dt><dd class="mt-0.5"><span class="font-bold text-info tnum">{{ ((int) $stampInfo['stamp_count'] > 0 && ($stampInfo['stamp_yukoukigen'] ?? '') != '') ? $toDate((int) $stampInfo['stamp_yukoukigen'] + 1)->format('Y/m/d') : '期限なし' }}</span><br /><small class="text-muted">スタンプ有効期限による失効処理は稼働中です。</small></dd></div>
@endif
@if (((int) $stampInfo['kaikei_sum'] + (int) $stampInfo['kaikei_avg']) > 0)
	<div><dt class="text-xs font-medium text-muted">総会計額</dt><dd class="mt-0.5 tnum">{{ $stampInfo['kaikei_sum'] }} 円</dd></div>
	<div><dt class="text-xs font-medium text-muted">平均単価</dt><dd class="mt-0.5 tnum">{{ $stampInfo['kaikei_avg'] }} 円</dd></div>
@endif
</dl>
</x-ui.card>

<x-ui.card class="mt-4" flush>
<p class="px-5 pt-4 text-sm text-muted">※以下のログは、ユーザーに対してのスタンプ操作履歴です。ユーザーに対して、操作のログは公開されていません。</p>
@if ($stampLogs->count() > 0)
<x-ui.table class="mt-3">
<x-slot:head><tr>
<th scope="col">処理日</th>
<th scope="col">処理内容</th>
<th scope="col">処理前スタンプ</th>
<th scope="col">同時来店処理</th>
<th scope="col">端末No</th>
<th scope="col">処理スタッフ</th>
</tr></x-slot:head>
@foreach ($stampLogs as $stampLog)
@php
    $tourokuDate = $toDate($stampLog['touroku_date']);
    $actionFlg = (string) $stampLog['action_flg'];
@endphp
<tr>
<td class="tnum whitespace-nowrap">{{ $tourokuDate?->format('Y/m/d') }}<br />{{ $tourokuDate?->format('H:i') }}</td>
<td class="min-w-56">
@switch ($actionFlg)
	@case ('4')
		@if ((string) $stampLog['sounyu_stamp'] !== '')
{{ $actionList[4] }}<span class="kyouchouBlue font-bold text-info tnum">{{ number_format((int) $stampLog['sounyu_stamp'] + (int) $stampLog['jidou_stamp']) }}</span>スタンプ加算
		@else
{{ $actionList[4] }}<span class="kyouchouRed font-bold text-danger tnum">{{ number_format((int) $stampLog['shouhi_stamp']) }}</span>スタンプ削減
		@endif
		@break

	@case ('5')
	@case ('8')
@php
    $shoriLabel = ((int) $stampLog['sounyu_stamp'] >= 0) ? '追加' : '削減';
    $shoriColor = ((int) $stampLog['sounyu_stamp'] >= 0) ? 'kyouchouBlue font-bold text-info tnum' : 'kyouchouRed font-bold text-danger tnum';
@endphp
	<dl class="grid grid-cols-[auto_1fr] gap-x-3 text-sm">
		<dt class="text-muted">会計</dt><dd><span class="kyouchouBlue font-bold text-info tnum">{{ number_format((int) $stampLog['kaikei']) }}</span> 円</dd>
		<dt class="text-muted">支払方法</dt><dd>{{ ((float) $stampLog['shiharai_houhou'] == 2) ? 'カード' : '現金' }}</dd>
		<dt class="text-muted">還元率</dt><dd>{{ $stampLog['percentage'] }}円で1個</dd>
		<dt class="text-muted">明細通知</dt><dd>{{ ((float) $stampLog['meisai_mail'] == 1) ? '通知済' : '未' }}</dd>
	</dl>
	自動計算で <span class="kyouchouBlue font-bold text-info tnum">{{ $stampLog['jidou_stamp'] }}</span> 個 追加<br />
	{{ $shoriLabel }}処理で <span class="{{ $shoriColor }}">{{ abs((int) $stampLog['sounyu_stamp']) }}</span> 個 {{ $shoriLabel }}<br />
	<small class="text-muted">※上限を超える場合は、所持スタンプはまるめられます。</small>
		@break

	@case ('6')
{{ $actionList[6] }}<span class="kyouchouRed font-bold text-danger tnum">{{ number_format((int) $stampLog['shouhi_stamp']) }}</span>スタンプ消費
		@break

	@case ('7')
{{ $actionList[7] }}<span class="kyouchouRed font-bold text-danger tnum">{{ number_format((int) $stampLog['shouhi_stamp']) }}</span>スタンプ失効
		@break

	@default
{{ $actionList[(int) $actionFlg] ?? '' }}<span class="kyouchouBlue font-bold text-info tnum">{{ number_format((int) $stampLog['sounyu_stamp'] + (int) $stampLog['jidou_stamp']) }}</span>スタンプ加算
@endswitch
</td>
<td class="tnum whitespace-nowrap">{{ (int) $stampLog['shori_mae_stamp'] }}<small>スタンプ</small></td>
<td class="whitespace-nowrap">{{ ((float) $stampLog['raiten_shori'] == 1) ? '処理済' : '未' }}</td>
<td class="whitespace-nowrap">{{ $stampLog['tb_terminal_cd'] == '-1' ? '管理画面' : $stampLog['terminal_no'] }}</td>
<td class="whitespace-nowrap">{{ LegacyPlain::text($stampLog['staff_name']) }}</td>
</tr>
@endforeach
</x-ui.table>
@if ($stampLogs->lastPage() > 1)
<x-slot:footer>
@include('admin.clientes.partials.page-control', ['paginator' => $stampLogs, 'params' => ['tab' => '10', 'kaiin_cd' => $customer->cd]])
</x-slot:footer>
@endif
@else
<x-ui.empty icon="inbox" title="操作履歴がありません。" />
@endif
</x-ui.card>

@if (isset($relatedFeaturesConfig[2]) && $relatedFeaturesConfig[2] != '' && ($relatedFeaturesConfig[1] ?? null) == '2')
	<x-ui.button variant="ghost" class="backBtnStyle mt-4" onclick="send_tab('9',''); return false;">戻る</x-ui.button>
@endif
