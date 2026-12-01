{{--
    inc/footer.php: signagePost() reemplaza los borrados por GET (?delete_cd=) del legacy.
    UI moderna (paso 1, S4): jQuery lo carga el layout (@section('jquery')); el JS del menú plegable (#menuLink)
    ya no hace falta (barra de pestañas).
--}}
<script>
function signagePost(url) {
	var form = document.createElement('form');
	form.method = 'POST';
	form.action = url;
	var token = document.createElement('input');
	token.type = 'hidden';
	token.name = '_token';
	token.value = document.querySelector('meta[name=csrf-token]').getAttribute('content');
	form.appendChild(token);
	document.body.appendChild(form);
	form.submit();
}
</script>
