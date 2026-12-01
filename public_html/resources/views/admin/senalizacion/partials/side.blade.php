{{--
    inc/side.php: menú de la señalización. UI moderna (paso 1, S4): barra de pestañas encima del contenido
    (管理画面 | 端末一覧 | 画像サイズ別一覧 | パッケージ一覧), mismas URL. «戻る» a select.php va en la barra superior.
    El logo por dominio (crm-tis.jp / crm-s.net) del legacy no se usa en el layout moderno.
--}}
@php
    $signageTabs = [
        'admin.senalizacion.index' => ['管理画面', route('admin.senalizacion.index'), 'home'],
        'admin.senalizacion.terminals.*' => ['端末一覧', route('admin.senalizacion.terminals.index'), 'monitor'],
        'admin.senalizacion.content-categories.*|admin.senalizacion.contents.*' => ['画像サイズ別一覧', route('admin.senalizacion.content-categories.index', 'image'), 'grid'],
        'admin.senalizacion.packages.*|admin.senalizacion.cycles.*' => ['パッケージ一覧', route('admin.senalizacion.packages.index'), 'layers'],
    ];
@endphp
<nav id="menu" class="cnt-signage-tabs" aria-label="管理画面">
@foreach ($signageTabs as $pattern => [$label, $href, $icon])
	@php($current = request()->routeIs(...explode('|', $pattern)))
	<a href="{{ $href }}" class="cnt-signage-tabs__tab"@if ($current) aria-current="page"@endif><x-ui.icon :name="$icon" :size="16" />{{ $label }}</a>
@endforeach
</nav>
