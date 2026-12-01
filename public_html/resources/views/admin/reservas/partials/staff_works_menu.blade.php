{{--
    Legacy: system/category9/yoyaku/ajax_menu.php (fragmento que staff_works carga en #menu).
    Variables:
      $reserveFlg ?string    tb_staff.reserve_flg del empleado (指名許諾: '1' = 受ける).
      $menus      Collection ReservationMenu asignables (tb_yoyaku_koumoku_master + category_name, category_hyouji_flg), ya ordenados.
      $works      Collection StaffWork activos del empleado indexados por tb_yoyaku_koumoku_master_cd.
    UI moderna (paso 1, S3 en préstamo de S2): tablas ui-table con scroll propio; asignados (.sw-on) con token; mismos
    name (reserve_flg, shoyou_time[], yoyaku_menu_cd[], mypage_flg[]) y act/enter.
--}}
@php
    $typeFlgNames = ['', 'ベース', 'オプション'];
    $currentTypeFlg = null;
@endphp
@if ($menus->isNotEmpty())
			<table class="tableBox rs-table is-stack">
				<tr>
					<th>指名許諾</th>
					<td>
						<input
							type="radio"
							name="reserve_flg"
							id="reserve_flg1"
							class="checkBtn"
							value="0"
							@if ($reserveFlg != '1') checked="checked"@endif />
							受けない&emsp;&emsp;
						<input
							type="radio"
							name="reserve_flg"
							id="reserve_flg2"
							class="checkBtn"
							value="1"
							@if ($reserveFlg == '1') checked="checked"@endif />
							受ける
					</td>
				</tr>
			</table>
@foreach ($menus as $i => $menu)
@php
    $work = $works->get($menu->cd);
    $bgStyle = $work ? ' class="sw-on"' : '';
    $shoyouTime = $work ? $work->shoyou_time : $menu->shoyou_time;
@endphp
@if ($currentTypeFlg !== (string) $menu->type_flg)
@php $currentTypeFlg = (string) $menu->type_flg; @endphp
@if (! $loop->first)
</table></div>
@endif
			<div class="ui-table-wrap mt-4"><table class="ui-table sw-grid wordBreakAll">
				<tr>
					<th scope="col">カテゴリ</th>
					<th scope="col">{{ $typeFlgNames[(int) $menu->type_flg] ?? '' }}メニュー</th>
					<th scope="col">目安時間</th>
					<th scope="col" class="text-center">登録</th>
					<th scope="col" class="text-center">予約非表示</th>
				</tr>
@endif

				{{-- $bgStyle: atributo fijo generado aquí (sin datos del usuario) --}}
				<tr{!! $bgStyle !!}>
					<td>@if (blank($menu->tb_yoyaku_koumoku_category_cd) || $menu->category_name === null)カテゴリ設定なし@else{{ $menu->category_name }}@if ($menu->category_hyouji_flg == '9')<br /><span class="text-[12px] font-bold text-danger">※非表示</span>@endif @endif</td>
					<td>
					<span style="font-weight:bold;">{!! $menu->name !!}</span>

@if ((string) $menu->tb_shop_cd === '-1')
<small>(全店舗表示メニュー)</small>
@endif

					<div class="mt-1 pl-2 text-[12.5px] text-muted">{!! nl2br($menu->naiyou) !!}</div>
					</td>
					<td class="whitespace-nowrap"><input type="text" class="input2S ui-input w-[5em]" name="shoyou_time[{{ $menu->cd }}]" value="{{ $shoyouTime }}" />分</td>

					<td class="text-center"><input type="checkbox" name="yoyaku_menu_cd[{{ $menu->cd }}]" value="1"@if ($work) checked @endif /></td>
					<td class="text-center"><input type="checkbox" name="mypage_flg[{{ $menu->cd }}]" value="1"@if ($work?->mypage_flg == '1') checked @endif /></td>
				</tr>

@if ($loop->last)
</table></div>
@endif
@endforeach

		<div class="rs-actions">
		<input type="hidden" name="act" id="act" value="reg" />
		<x-ui.button variant="primary" type="submit" name="enter" id="enter" value="設定" icon="check">設定</x-ui.button>
		</div>

@else
<x-ui.empty icon="inbox" title="メニューデータはありません" />
@endif
