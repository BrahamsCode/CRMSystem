{{-- Lista de plantillas que carga mail_template por AJAX — legacy: system/category3/mail_mag/ajax_mail_template.php
	UI moderna (paso 1): ui-table; mismas llamadas statusControl(cate, tipo, cd, valor) y openPopWindow / roid.popUp. --}}
@php
	$cate = (string) ($sendCate ?? '');
@endphp
@if ($templates->isNotEmpty())
<div class="ui-table-wrap">
<table class="ui-table">
<thead>
<tr>
@if ($cate === '')
<th scope="col">カテゴリ</th>
@endif
<th scope="col">タイトル</th>
<th scope="col">タイプ</th>
<th scope="col">内容</th>
<th scope="col">表示</th>
<th scope="col">編集</th>
<th scope="col">削除</th>
@if ($cate === '')
<th scope="col">順番</th>
@endif
</tr>
</thead>
<tbody>
@foreach ($templates as $template)
@php
	$entryUrl = route('admin.promocion.templates.entry', ['cd' => $template->cd]);
	$popupScript = ($isTablet ?? false)
		? "roid.popUp('" . $entryUrl . "');"
		: "openPopWindow('" . $entryUrl . "', '650', '');";
@endphp
<tr>
@if ($cate === '')
<td>{{ $template->category?->name }}</td>
@endif
<td class="font-semibold">{{ $template->title }}</td>
<td>
@if ($template->mail_type === 'deco')
<x-ui.badge variant="accent">デコメール</x-ui.badge>
@else
<x-ui.badge>通常メルマガ</x-ui.badge>
@endif
</td>
<td>
<div class="sampleDecoView">
{{-- デコメールは HTML をそのまま見せる (legacy と同じ) --}}
@if ($template->mail_type === 'deco')
{!! $template->naiyou !!}
@else
{!! nl2br(e($template->naiyou)) !!}
@endif
</div>
</td>
<td>
<input type="checkbox" name="hyouji{{ $template->cd }}" value="1" aria-label="表示" onchange="statusControl('{{ $cate }}', 'hyouji', '{{ $template->cd }}', '{{ $template->hyouji_flg }}')"@checked($template->hyouji_flg === '1') />
</td>
<td><x-ui.button size="sm" value="編集" icon="pencil" onclick="{{ $popupScript }}">編集</x-ui.button></td>
<td><x-ui.button size="sm" variant="danger" value="削除" onclick="statusControl('{{ $cate }}', 'del', '{{ $template->cd }}', '{{ $template->rank }}')">削除</x-ui.button></td>
@if ($cate === '')
<td>
<div class="tpl-rank">
<button type="button" aria-label="上へ" onclick="statusControl('{{ $cate }}', 'rankup', '{{ $template->cd }}', '{{ $template->rank }}')">▲</button>
<button type="button" aria-label="下へ" onclick="statusControl('{{ $cate }}', 'rankdown', '{{ $template->cd }}', '{{ $template->rank }}')">▼</button>
</div>
</td>
@endif
</tr>
@endforeach
</tbody>
</table>
</div>

<p class="px-5 py-3 text-[13px] text-muted">
※「全て」を選択している場合のみ、順番の変更が行えます。
</p>
@else
<x-ui.empty icon="inbox" title="データがありません。" />
@endif
