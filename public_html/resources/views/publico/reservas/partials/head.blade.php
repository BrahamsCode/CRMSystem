{{-- Cabecera común de la reserva web pública (index y check). Antes: Bootstrap 3 CSS, bootstrap-dialog.min.css, skins
     de iCheck y r/css/{main,loading}.css; ahora una sola hoja con los tokens de la UI moderna. Modo oscuro si el
     sistema del cliente lo pide (antes de pintar, para que no parpadee). --}}
<script>
(function () {
	try {
		var media = window.matchMedia('(prefers-color-scheme: dark)');
		var apply = function () { document.documentElement.setAttribute('data-mode', media.matches ? 'dark' : 'light'); };
		apply();
		if (media.addEventListener) media.addEventListener('change', apply);
	} catch (e) {}
})();
</script>
@vite('resources/css/publico/reserva.css')
