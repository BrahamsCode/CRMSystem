{{--
    Legacy: system/category9/yoyaku/ajax_yoyaku_koumoku_category.php (登録カテゴリ一覧, cargado por AJAX).
    Variables:
      $categories  Collection<ReservationMenuCategory>  categorías activas (orden rank, cd)
    UI moderna (paso 1, S3 en préstamo de S2): ui-table; mismas llamadas statusControl / rHref.
--}}
<x-ui.section title="登録カテゴリ一覧" :level="3">
@if ($categories->isNotEmpty())
<div class="ui-table-wrap">
<table class="ui-table wordBreakAll">
<thead>
<tr>
<th scope="col">名称</th>
<th scope="col">表示</th>
<th scope="col">編集</th>
<th scope="col">削除</th>
<th scope="col">順番</th>
</tr>
</thead>
<tbody>
@foreach ($categories as $item)
<tr>
<td>{{ $item->name }}</td>
<td>
<input type="checkbox" name="hyouji{{ $item->cd }}" value="1" aria-label="表示" onchange="statusControl('hyouji', '{{ $item->cd }}', '{{ $item->hyouji_flg }}')"@if ($item->hyouji_flg == '1') checked="checked"@endif />
</td>
<td><button type="button" class="ui-btn ui-btn--sm" value="編集" onclick="rHref({{ $item->cd }});">編集</button></td>
<td><button type="button" class="ui-btn ui-btn--sm ui-btn--danger" value="削除" onclick="statusControl('del', '{{ $item->cd }}', '{{ $item->rank }}')">削除</button></td>
<td>
<div class="rs-rank">
<button type="button" aria-label="上へ" onclick="statusControl('rankup', '{{ $item->cd }}', '{{ $item->rank }}')">▲</button>
<button type="button" aria-label="下へ" onclick="statusControl('rankdown', '{{ $item->cd }}', '{{ $item->rank }}')">▼</button>
</div>
</td>
</tr>
@endforeach
</tbody>
</table>
</div>
@else
<x-ui.empty icon="inbox" title="データがありません。" />
@endif
</x-ui.section>
