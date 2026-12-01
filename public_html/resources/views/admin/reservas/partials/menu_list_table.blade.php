{{--
    Legacy: creatMenuFrom() de system/category9/yoyaku/ajax_yoyaku_koumoku_new.php (una tabla por categoría).
    Variables: $section (category: ?ReservationMenuCategory, menus: Collection<ReservationMenu>), $shopCd, $isMaster, $thumbnails (ver menu_list).
    UI moderna (paso 1, S3 en préstamo de S2): ui-table con scroll propio y botones ▲▼ (.rs-rank); mismas llamadas
    submitChk2 / statusControl y formularios form_{cd}.
--}}
@php
    $sectionCategory = $section['category'];
@endphp
<h4 class="mn-section">@if (! $sectionCategory)カテゴリ設定無し@else{{ $sectionCategory->name }}@if ($sectionCategory->hyouji_flg === '9')<span class="ml-1 text-[12px] font-bold text-danger">※非表示</span>@endif @endif</h4><div class="form ui-table-wrap mb-4"><table class="ui-table mn-grid wordBreakAll"><tr><th scope="col">名前</th><th scope="col">内容</th><th scope="col">目安</th><th scope="col"><span class="sr-only">修正</span></th><th scope="col"><span class="sr-only">削除</span></th><th scope="col"><span class="sr-only">順番</span></th></tr>
@foreach ($section['menus'] as $item)
@php
    $editParams = $isMaster ? ['cd' => $item->cd, 'shop' => $shopCd] : ['cd' => $item->cd];
    $isAllShopsItem = $item->tb_shop_cd === \App\Models\Reservations\ReservationMenu::ALL_SHOPS;
@endphp
<tr><td class="align-top"><span style="font-weight: bold;">{!! $item->name !!}</span>@if ($isAllShopsItem)<br /><small>(全店舗表示メニュー)</small>@endif</td><td class="align-top">@if (isset($thumbnails[$item->cd]))[画像] <br><img src="{{ $thumbnails[$item->cd] }}"><br><br>[内容]<br>@endif{!! nl2br($item->naiyou) !!}</td><td class="align-top"><span style="font-weight: bold;">{{ $item->shoyou_time }}</span>分</td>@if ($isAllShopsItem && $shopCd !== -1)<td colspan="2" class="text-center text-[12px] text-muted">全店共通項目</td>@else<td><button type="button" class="ui-btn ui-btn--sm" value="修正" onclick="location.href='{{ route('admin.reservas.menus.index', $editParams) }}';">修正</button></td><td><button type="button" class="ui-btn ui-btn--sm ui-btn--danger" value="削除" onclick="submitChk2({{ $item->cd }}); return false;">削除</button><form method="post" name="form_{{ $item->cd }}" id="form_{{ $item->cd }}" class="displayNone" action="{{ route('admin.reservas.menus.destroy', $item->cd) }}">@csrf @method('DELETE')<input type="hidden" name="act" class="btn" value="del"><input type="hidden" name="cd" class="btn" value="{{ $item->cd }}"><input type="hidden" name="rank" class="btn" value="{{ $item->rank }}"><input type="hidden" name="tb_shop_cd" class="btn" value="{{ $item->tb_shop_cd }}"></form></td>@endif<td>@if ($shopCd === -1 || ! $isAllShopsItem)<div class="rs-rank"><button type="button" aria-label="上へ" onclick="statusControl('{{ $shopCd }}', 'rankup', '{{ $item->cd }}', '{{ $item->rank }}')">▲</button><button type="button" aria-label="下へ" onclick="statusControl('{{ $shopCd }}', 'rankdown', '{{ $item->cd }}', '{{ $item->rank }}')">▼</button></div>@endif</td></tr>
@endforeach
</table><!--/.form--></div>
