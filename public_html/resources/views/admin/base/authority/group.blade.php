{{-- Fragmento AJAX de 権限管理: system/category0/config/ajax_group_authority.php
     UI moderna (2026-12-01; S5 en préstamo): tablas ui-table en tarjetas y スタッフ a la derecha desde 1024 px; mismos
     nombres de casillas (etsuran/shinki/shusei/sakujo_flg_<cd>), botones y clases kojinArea/funcArea. --}}
<div class="m-0 grid gap-5 lg:grid-cols-[minmax(0,7fr)_minmax(0,3fr)]">
<div class="m-0 min-w-0">
@if ($personal->isNotEmpty())
<x-ui.card title="項目" flush class="mb-5">
<x-slot:actions>
<input type="button" class="ui-btn ui-btn--sm" value="全て選択する" onclick="$('.kojinArea input:checkbox').attr('checked', 'checked');" />
<input type="button" class="ui-btn ui-btn--sm" value="全て選択解除する" onclick="$('.kojinArea input:checkbox').removeAttr('checked', 'checked');" />
</x-slot:actions>
<div class="ui-table-wrap rounded-none border-0 shadow-none">
<table class="ui-table kojinArea">
	<thead>
		<tr>
			<th scope="col" class="min-w-40">項目名</th>
			<th scope="col" class="text-center">閲覧</th>
			<th scope="col" class="text-center">新規</th>
			<th scope="col" class="text-center">修正</th>
		</tr>
	</thead>
	<tbody>
@foreach ($personal as $content)
		<tr>
			<td>{{ $content->name }}</td>
			<td class="text-center"><input type="checkbox" name="etsuran_flg_{{ $content->cd }}" {{ $flag($content->cd, 'etsuran_flg') ? 'checked' : '' }} aria-label="{{ $content->name }} 閲覧"/></td>
			<td class="text-center"><input type="checkbox" name="shinki_flg_{{ $content->cd }}" {{ $flag($content->cd, 'shinki_flg') ? 'checked' : '' }} aria-label="{{ $content->name }} 新規"/></td>
			<td class="text-center"><input type="checkbox" name="shusei_flg_{{ $content->cd }}" {{ $flag($content->cd, 'shusei_flg') ? 'checked' : '' }} aria-label="{{ $content->name }} 修正"/></td>
		</tr>
@endforeach
	</tbody>
</table>
</div>
</x-ui.card>
@else
<div class="mb-5 flex gap-2">
<input type="button" class="ui-btn ui-btn--sm" value="全て選択する" onclick="$('.kojinArea input:checkbox').attr('checked', 'checked');" />
<input type="button" class="ui-btn ui-btn--sm" value="全て選択解除する" onclick="$('.kojinArea input:checkbox').removeAttr('checked', 'checked');" />
</div>
@endif
@if ($functions->isNotEmpty())
<x-ui.card title="機能" flush class="mb-5">
<x-slot:actions>
<input type="button" class="ui-btn ui-btn--sm" value="全て選択する" onclick="$('.funcArea input:checkbox').attr('checked', 'checked');" />
<input type="button" class="ui-btn ui-btn--sm" value="全て選択解除する" onclick="$('.funcArea input:checkbox').removeAttr('checked', 'checked');" />
</x-slot:actions>
<div class="ui-table-wrap rounded-none border-0 shadow-none">
<table class="ui-table funcArea">
	<thead>
		<tr>
			<th scope="col" class="min-w-40">機能名</th>
			<th scope="col" class="text-center">機能1</th>
			<th scope="col" class="text-center">機能2</th>
			<th scope="col" class="text-center">機能3</th>
			<th scope="col" class="text-center">機能4</th>
		</tr>
	</thead>
	<tbody>
@foreach ($functions as $content)
		<tr>
			<td>{{ $content->name }}
			@if ($content->comment)
			<span class="tipTitle"><x-ui.icon name="help" :size="16" class="align-[-3px] text-muted" /><span class="tipComment">{!! nl2br(e($content->comment)) !!}</span></span>
			@endif
			</td>
			<td class="text-center"><input type="checkbox" name="etsuran_flg_{{ $content->cd }}" {{ $flag($content->cd, 'etsuran_flg') ? 'checked' : '' }} aria-label="{{ $content->name }} 機能1"/></td>
			<td class="text-center"><input type="checkbox" name="shinki_flg_{{ $content->cd }}" {{ $flag($content->cd, 'shinki_flg') ? 'checked' : '' }} aria-label="{{ $content->name }} 機能2"/></td>
			<td class="text-center"><input type="checkbox" name="shusei_flg_{{ $content->cd }}" {{ $flag($content->cd, 'shusei_flg') ? 'checked' : '' }} aria-label="{{ $content->name }} 機能3"/></td>
			<td class="text-center"><input type="checkbox" name="sakujo_flg_{{ $content->cd }}" {{ $flag($content->cd, 'sakujo_flg') ? 'checked' : '' }} aria-label="{{ $content->name }} 機能4"/></td>
		</tr>
@endforeach
	</tbody>
</table>
</div>
</x-ui.card>
@endif
<div class="flex justify-end"><input name="send_authority" type="button" class="ui-btn ui-btn--primary" value="　登録する　" onclick="submitForm();"></div>
</div>
<div class="m-0 min-w-0">
<x-ui.card title="このグループに登録されているスタッフ">
@if ($staff->isNotEmpty())
@php $shopName = ''; @endphp
<div class="flex flex-col gap-1 text-sm">
@foreach ($staff as $member)
@if ($shopName !== (string) $member->kaishamei)
<p class="m-0 mt-2 first:mt-0 font-bold text-muted">{{ $member->kaishamei }}</p>
@php $shopName = (string) $member->kaishamei; @endphp
@endif
<p class="m-0 rounded-ctl bg-surface2 px-3 py-1.5">{{ $member->name }}</p>
@endforeach
</div>
@else
<p class="m-0 text-sm font-bold text-danger">このグループに登録されているスタッフがありません。</p>
@endif
</x-ui.card>
</div>
</div>
