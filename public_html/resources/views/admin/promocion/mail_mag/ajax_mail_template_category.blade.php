{{-- Lista de categorías que carga mail_template_category por AJAX — legacy: system/category3/mail_mag/ajax_mail_template_category.php
	UI moderna (paso 1): ui-table; mismas llamadas statusControl(tipo, cd, valor) y rHref(cd). --}}
<x-ui.section title="登録カテゴリ一覧" :level="3">
@if ($categories->isNotEmpty())
<div class="ui-table-wrap">
<table class="ui-table">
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
@foreach ($categories as $category)
<tr>
<td class="font-semibold">{{ $category->name }}</td>
<td>
<input type="checkbox" name="hyouji{{ $category->cd }}" value="1" aria-label="表示" onchange="statusControl('hyouji', '{{ $category->cd }}', '{{ $category->hyouji_flg }}')"@checked($category->hyouji_flg === '1') />
</td>
<td><x-ui.button size="sm" value="編集" icon="pencil" onclick="rHref({{ $category->cd }});">編集</x-ui.button></td>
<td><x-ui.button size="sm" variant="danger" value="削除" onclick="statusControl('del', '{{ $category->cd }}', '{{ $category->rank }}')">削除</x-ui.button></td>
<td>
<div class="tpl-rank">
<button type="button" aria-label="上へ" onclick="statusControl('rankup', '{{ $category->cd }}', '{{ $category->rank }}')">▲</button>
<button type="button" aria-label="下へ" onclick="statusControl('rankdown', '{{ $category->cd }}', '{{ $category->rank }}')">▼</button>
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
