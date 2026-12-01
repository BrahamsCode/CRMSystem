{{-- Legacy: system/category1/inc/detail_tab8.php (pestaña ポイント de la ficha; parcial sin @extends).
     Variables:
       $customer                (modelo tb_customer: cd)
       $customerPoint           (int: service_point actual de Point::fetchCurrentPoint, 0 si no hay)
       $pointYukoukigen         (int|null: point_yukoukigen epoch de la misma consulta)
       $pointYukoukigenFlg      (string|null: admin_master.point_yukoukigen_flg; '2' = no se muestra el vencimiento)
       $kaikeiSum, $kaikeiAvg   (int: SUM/AVG(kaikei) de tb_point_log del cliente, disp_flg <> '9')
       $pointLogs               (LengthAwarePaginator, 20 por página por defecto (?kensu): filas de tb_point_log con las columnas
                                 del $list_sql legacy: cd, tb_shop_cd, tb_staff_cd, tb_terminal_cd, touroku_date, shori_mae_point,
                                 kaikei, sashihiki_kaikei, shiharai_houhou, percentage, shouhi_point, jidou_point, sounyu_point,
                                 meisai_mail, raiten_shori, action_flg, staff_name, terminal_no, kaishamei, use_point)
       $relatedFeaturesConfig   (array: explode('<>', admin_master.related_features), lo define la ficha)
     JS usados de la ficha: point_submitChk(), numbersonly(), replace_value(), send_tab(), $.fn.myFlexSelect. --}}
@use('App\Services\Customers\LegacyPlain')
@php
    // Fecha epoch del legacy → Carbon en hora de Japón (vacío si no hay fecha: no se muestra 1970)
    $toDate = fn ($epoch) => ($epoch !== null && $epoch !== '') ? \Illuminate\Support\Carbon::createFromTimestamp((int) $epoch, 'Asia/Tokyo') : null;
@endphp

<x-ui.card>
	<script type="text/javascript">
	$(document).ready(function(){

		var options = ['1','2','3','4','5','6','7','8','9','10'];
		$('#point_qty').myFlexSelect({ options: options });

	});

	</script>
<dl class="grid grid-cols-1 gap-x-6 gap-y-4 sm:grid-cols-3">
	<div class="sm:col-span-3"><dt class="text-xs font-medium text-muted">現在の所有ポイント</dt><dd class="mt-1 flex flex-wrap items-center gap-2">
	<span class="genzaiPoint mr-4 font-heading text-2xl font-bold text-danger tnum">{{ number_format((int) $customerPoint) }}<span class="ml-1 text-sm text-muted">pt</span></span>
	<input type="text" name="point_qty" id="point_qty" maxlength="6" inputmode="numeric" onkeypress="return numbersonly(this, event)" onkeyup="replace_value(this)" onmouseover="replace_value(this)" onchange="replace_value(this)" /><span>ポイントを</span>
	<select name="point_action_type" id="point_action_type">
		<option value="1">追加</option>
		<option value="2">削減</option>
	</select><span>する</span>
	<x-ui.button variant="primary" name="point_action" id="point_action" value="ポイント処理実行" onclick="point_submitChk();">ポイント処理実行</x-ui.button>
	<input type="hidden" name="point_kaiin_cd" id="point_kaiin_cd" value="{{ $customer->cd }}" />
	<span class="block w-full text-xs text-danger">※ポイント数を直接入力する際は半角数字で入力してください。</span>
	</dd></div>
@if ($pointYukoukigenFlg != '2')
	<div><dt class="text-xs font-medium text-muted">ポイント有効期限</dt><dd class="mt-0.5 tnum">{{ ((int) $customerPoint > 0 && $pointYukoukigen) ? $toDate((int) $pointYukoukigen + 1)->format('Y/m/d') : '--' }}</dd></div>
@endif
	<div><dt class="text-xs font-medium text-muted">総会計額</dt><dd class="mt-0.5 tnum">{{ number_format((int) $kaikeiSum) }} 円</dd></div>
	<div><dt class="text-xs font-medium text-muted">平均単価</dt><dd class="mt-0.5 tnum">{{ number_format((int) $kaikeiAvg) }} 円</dd></div>
</dl>
</x-ui.card>

<x-ui.card class="mt-4" flush>
<p class="px-5 pt-4 text-sm text-muted">※以下のログは、ユーザーに対してのポイント操作履歴です。ユーザーに対して公表されるのは、会計処理時の履歴のみです。</p>

@if ($pointLogs->count() > 0)
<x-ui.table class="mt-3">
<x-slot:head><tr>
<th scope="col">処理日</th>
<th scope="col">処理内容</th>

<th scope="col">支払方法</th>
<th scope="col">還元率</th>
<th scope="col">明細通知</th>
<th scope="col">同時来店処理</th>
<th scope="col">端末No</th>
<th scope="col">処理スタッフ</th>
</tr></x-slot:head>
@foreach ($pointLogs as $pointLog)
@php
    $tourokuDate = $toDate($pointLog['touroku_date']);
    $staffName = $pointLog['staff_name'];
    $actionFlg = (string) $pointLog['action_flg'];
@endphp
<tr>
<td class="tnum whitespace-nowrap">{{ $tourokuDate?->format('Y/m/d') }}<br/>{{ $tourokuDate?->format('H:i') }}</td>
@if ($actionFlg == 'api:point_use')
<td colspan="6">API連携によって<span class="kyouchouRed font-bold text-danger tnum">{{ number_format((int) $pointLog['shouhi_point']) }}</span>ポイント消費。交換店舗名:{{ LegacyPlain::text($pointLog['kaishamei']) }}</td>
@elseif (str_starts_with($actionFlg, 'exchangeSalesItem:'))
@php
    // action_flg = exchangeSalesItem:<sales_items_cd>:<sales_items_name>
    [, , $salesItemsName] = array_pad(explode(':', $actionFlg), 3, null);
@endphp
<td colspan="6">API連携によって商品交換されました。<span class="kyouchouRed font-bold text-danger tnum">{{ number_format((int) $pointLog['shouhi_point']) }}</span>ポイント消費。交換商品名:{{ $salesItemsName }}。交換店舗名:{{ LegacyPlain::text($pointLog['kaishamei']) }}</td>
@elseif (str_starts_with($actionFlg, 'mycolle:'))
@php
    // 2016.08.26 マイコレでポイント獲得を追加
    [, $mycolleAct] = array_pad(explode(':', $actionFlg), 2, null);
    $mycolleMsg = 'マイコレの' . match ($mycolleAct) {
        'introduce' => 'お友達紹介で',
        'signUp', 'newRegist' => '新規会員登録で',
        'pointUse' => 'ポイント利用で',
        'couponChange' => 'クーポン交換で',
        'checkIn' => 'チェックインで',
        default => 'プッシュ配信で',
    };
    $staffName = 'マイコレ';
@endphp
<td colspan="6">{{ $mycolleMsg }}@if ($mycolleAct == 'pointUse' || $mycolleAct == 'couponChange')<span class="kyouchouRed font-bold text-danger tnum">{{ number_format((int) $pointLog['use_point']) }}</span>ポイントを利用@else<span class="kyouchouBlue font-bold text-info tnum">{{ number_format((int) $pointLog['sounyu_point']) }}</span>ポイントを追加@endif</td>
@elseif ($actionFlg == '7')
<td colspan="6">失効処理で<span class="kyouchouBlue font-bold text-info tnum">{{ number_format((int) $pointLog['shouhi_point']) }}</span>ポイントを失効</td>
@elseif (($pointLog['tb_terminal_cd'] == '-1' && (string) $pointLog['kaikei'] === '') || $actionFlg == 'pos')
<td colspan="6">@if ((string) $pointLog['sounyu_point'] !== ''){{ $actionFlg == 'pos' ? 'POS' : '管理' }}画面のポイント処理で<span class="kyouchouBlue font-bold text-info tnum">{{ number_format((int) $pointLog['sounyu_point']) }}</span>ポイントを追加@else{{ $actionFlg == 'pos' ? 'POS' : '管理' }}画面のポイント処理で<span class="kyouchouRed font-bold text-danger tnum">{{ number_format((int) $pointLog['shouhi_point']) }}</span>ポイントを削減@endif</td>
@else
<td>

	<dl class="mb-1 grid grid-cols-[auto_1fr] gap-x-3 text-sm">
	<dt class="text-muted">会計</dt><dd><span class="kyouchouBlue font-bold text-info tnum">{{ number_format((int) $pointLog['kaikei']) }}</span> 円</dd>
	<dt class="text-muted">使用ポイント</dt><dd><span class="kyouchouRed font-bold text-danger tnum">{{ number_format((int) $pointLog['shouhi_point']) }}</span> pt</dd>
	<dt class="text-muted">差引会計</dt><dd><span class="kyouchouBlue font-bold text-info tnum">{{ number_format((int) $pointLog['sashihiki_kaikei']) }}</span> 円</dd>
	</dl>
自動計算で <span class="kyouchouBlue font-bold text-info tnum">{{ number_format((int) $pointLog['jidou_point']) }}</span> pt 追加<br />
@php
    $shoriLabel = ((int) $pointLog['sounyu_point'] >= 0) ? '追加' : '削減';
    $shoriColor = ((int) $pointLog['sounyu_point'] >= 0) ? 'kyouchouBlue font-bold text-info tnum' : 'kyouchouRed font-bold text-danger tnum';
@endphp
{{ $shoriLabel }}処理で <span class="{{ $shoriColor }}">{{ number_format(abs((int) $pointLog['sounyu_point'])) }}</span> pt {{ $shoriLabel }}

</td>

<td>{{ ((float) $pointLog['shiharai_houhou'] == 2) ? 'カード' : '現金' }}</td>
<td>{{ $pointLog['percentage'] }}%</td>
<td>{{ ((float) $pointLog['meisai_mail'] == 1) ? '通知済' : '未' }}</td>
<td>{{ ((float) $pointLog['raiten_shori'] == 1) ? '処理済' : '未' }}</td>
<td>
{{ $pointLog['tb_terminal_cd'] == '-1' ? '管理画面' : $pointLog['terminal_no'] }}
</td>
@endif
<td class="whitespace-nowrap">{{ LegacyPlain::text($staffName) }}</td>
</tr>
@endforeach
</x-ui.table>

@if ($pointLogs->lastPage() > 1)
<x-slot:footer>
@include('admin.clientes.partials.page-control', ['paginator' => $pointLogs, 'params' => ['tab' => '8', 'kaiin_cd' => $customer->cd]])
</x-slot:footer>
@endif
@else
<x-ui.empty icon="inbox" title="操作履歴がありません。" />
@endif
</x-ui.card>

@if (isset($relatedFeaturesConfig[2]) && $relatedFeaturesConfig[2] != '' && ($relatedFeaturesConfig[1] ?? null) == '1')
	<x-ui.button variant="ghost" class="backBtnStyle mt-4" onclick="send_tab('9',''); return false;">戻る</x-ui.button>
@endif
