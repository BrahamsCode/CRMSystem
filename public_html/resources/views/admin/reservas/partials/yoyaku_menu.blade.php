{{--
    Legacy: system/category9/yoyaku/ajax_yoyaku_menu.php (fragmento que yoyaku.php carga en #menu).
    Variables:
      $baseMenus    Collection  menús base (type_flg = '1') del empleado: cd, shoyou_time, name, naiyou, category
      $optionMenus  Collection  menús de opción
      $checked      array       cd marcados (menu_cds)
    name y naiyou se escapan (el legacy los imprimía tal cual).
--}}
@if (count($baseMenus) > 0)

	<x-ui.table class="wordBreakAll text-left">
		<x-slot:head><tr>
			<th scope="col"><span class="sr-only">選択</span></th>
			<th scope="col">カテゴリ</th>
			<th scope="col">ベースメニュー</th>
			<th scope="col">目安時間</th>
		</tr></x-slot:head>
@foreach ($baseMenus as $i => $menu)
		<tr>
			<td class="text-center"><input class="base_menu_cd menuBtn" type="checkbox" name="menu[{{ $menu->cd }}]" value="1"{{ in_array((string) $menu->cd, $checked, true) ? ' checked' : '' }} /></td>
			<td class="whitespace-nowrap">{{ (string) $menu->category !== '' ? $menu->category : 'カテゴリ設定無し' }}</td>
			<td><strong>{{ $menu->name }}</strong><div class="pl-2.5 text-sm text-muted">{!! nl2br(e($menu->naiyou)) !!}</div></td>
			<td class="whitespace-nowrap tnum"><strong>{{ $menu->shoyou_time }}</strong>分</td>
		</tr>
@endforeach
	</x-ui.table>
	<p class="mt-1 text-right text-sm text-muted">※1つ以上のベースメニューを選択して下さい。</p>

@if (count($optionMenus) > 0)
<div class="mt-4">
	<x-ui.table class="wordBreakAll text-left">
		<x-slot:head><tr>
			<th scope="col"><span class="sr-only">選択</span></th>
			<th scope="col">カテゴリ</th>
			<th scope="col">オプションメニュー</th>
			<th scope="col">目安時間</th>
		</tr></x-slot:head>
@foreach ($optionMenus as $i => $menu)
		<tr>
			<td class="text-center"><input class="menuBtn" type="checkbox" name="option_menu[{{ $menu->cd }}]" value="1"{{ in_array((string) $menu->cd, $checked, true) ? ' checked' : '' }} /></td>
			<td class="whitespace-nowrap">{{ (string) $menu->category !== '' ? $menu->category : 'カテゴリ設定無し' }}</td>
			<td><strong>{{ $menu->name }}</strong><div class="pl-2.5 text-sm text-muted">{!! nl2br(e($menu->naiyou)) !!}</div></td>
			<td class="whitespace-nowrap tnum"><strong>{{ $menu->shoyou_time }}</strong>分</td>
		</tr>
@endforeach
	</x-ui.table>
</div>
@endif

	<div class="mt-4 flex justify-center">
	<input type="hidden" name="act" id="act" value="reg" />
	<x-ui.button variant="primary" type="submit" name="enter" id="enter" value="確定" icon="check">確定</x-ui.button>
	</div>

@else
<x-ui.empty icon="inbox" title="メニューデータはありません" />
@endif
