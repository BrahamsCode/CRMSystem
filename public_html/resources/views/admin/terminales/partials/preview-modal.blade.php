{{--
    プレビュー del reproductor (antes: new $pop(url, {type: 'iframe', title: 'プレビュー', width, height, modal: true})
    de popupwindow-1.8.js). Ahora x-ui.modal «signage-preview» con un <iframe> que carga la misma URL al abrir.
    Lo abre cualquier .cnt-preview con data-preview-src (la URL pública del reproductor, sin cambios).

    Parámetros:
      $width, $height  int|string  tamaño del reproductor (900x550, o 550x900 en vertical): fija la proporción
--}}
<x-ui.modal name="signage-preview" title="プレビュー" size="lg">
<div class="cnt-preview-frame" style="aspect-ratio: {{ (int) $width }} / {{ (int) $height }};">
<iframe id="cnt-preview-iframe" title="プレビュー" src="about:blank"></iframe>
</div>
</x-ui.modal>
<script type="text/javascript">
document.addEventListener('click', function (e) {
	var btn = e.target.closest('.cnt-preview');
	if (!btn) return;
	e.preventDefault();
	document.getElementById('cnt-preview-iframe').src = btn.getAttribute('data-preview-src');
	window.dispatchEvent(new CustomEvent('open-modal', {detail: 'signage-preview'}));
});
window.addEventListener('close-modal', function (e) {
	if (e.detail === 'signage-preview') document.getElementById('cnt-preview-iframe').src = 'about:blank';
});
</script>
