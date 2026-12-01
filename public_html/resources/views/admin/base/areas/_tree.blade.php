{{-- Árbol dTree de エリア (columna izquierda de area.php / area_edit.php / area_confirm.php). $treeUrl null = sin enlaces --}}
<x-ui.card title="エリア" class="op-tree min-w-0">
	<div class="module-content">
		<script type="text/javascript">
		d = new dTree('d');
		d.config.useCookies = false;
		d.add(0, -1,'エリア',{!! $treeUrl === null ? "'javascript: void(0);'" : "'" . $treeUrl . "','javascript: void(0);'" !!});
		{!! app(\App\Services\Nucleo\AreaTree::class)->dtreeJs($treeUrl, (string) ($treeAreaCd ?? '')) !!}
		document.write(d);
		@if ((int) request('pid') > 0)
		d.openTo({{ (int) request('pid') }}, true);
		@endif
		</script>
	</div>
	<x-slot:footer>
		<a href="javascript: d.openAll();" class="ui-btn ui-btn--sm ui-btn--ghost">open all</a>
		<a href="javascript: d.closeAll();" class="ui-btn ui-btn--sm ui-btn--ghost">close all</a>
	</x-slot:footer>
</x-ui.card>
