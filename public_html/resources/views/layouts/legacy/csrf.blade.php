{{-- CSRF (NUCLEO.md): cabecera X-CSRF-TOKEN en todo jQuery (vale desde 1.3.2) y campo _token en todo <form method="post">.
     Los navegadores actuales ya pasan por Sec-Fetch-Site (Laravel 13); esto cubre los WebView viejos de las tablets. --}}
<script type="text/javascript">
(function () {
    var token = '{{ csrf_token() }}';
    if (window.jQuery) {
        jQuery.ajaxSetup({ beforeSend: function (xhr) { xhr.setRequestHeader('X-CSRF-TOKEN', token); } });
    }
    function addToken(form) {
        if (!form || String(form.method).toLowerCase() !== 'post' || form._token) { return; }
        var input = document.createElement('input');
        input.type = 'hidden'; input.name = '_token'; input.value = token;
        form.appendChild(input);
    }
    function addAll() { for (var i = 0; i < document.forms.length; i++) { addToken(document.forms[i]); } }
    if (document.addEventListener) {
        document.addEventListener('DOMContentLoaded', addAll, false);
        document.addEventListener('submit', function (e) { addToken(e.target); }, true);
    } else {
        window.attachEvent('onload', addAll);
    }
    // form.submit() desde JS no dispara "submit": se completa también aquí
    var nativeSubmit = HTMLFormElement.prototype.submit;
    HTMLFormElement.prototype.submit = function () { addToken(this); return nativeSubmit.apply(this, arguments); };
})();
</script>
