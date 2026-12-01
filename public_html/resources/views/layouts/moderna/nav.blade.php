{{--
    Navegación del shell moderno: rail de módulos (visibleModules: mismos permisos que las pestañas del legacy) y
    menú del módulo (config/menu/<clave>.php vía LegacyUi::menu, con los mismos filtros de hijo, nieto y permisos).
    En móvil los dos van en el cajón. Los grupos conservan las clases «acN accordionBlock» (las vistas abren su
    bloque con $(".acN").accordion(...): ver el reemplazo en layouts/moderna/head).
    Variables: $legacyUi, $staff, $menu, $category.
--}}
@php
    $modules = $staff ? $legacyUi->visibleModules($staff) : collect();
    $currentPath = '/' . ltrim(request()->path(), '/');
    $isCurrent = fn (string $url) => rtrim((string) parse_url($url, PHP_URL_PATH), '/') === rtrim($currentPath, '/');
@endphp
<div id="crm-nav" class="crm-nav{{ $menu ? '' : ' crm-nav--rail-only' }}">
<nav class="crm-rail" aria-label="機能選択">
<a href="/system/select.php" class="crm-brand" title="総合トップ" aria-label="総合トップ">CRM</a>
@foreach ($modules as $module)
<a href="/system/category{{ $module->cd }}/" id="selectCategory{{ $module->cd }}" class="crm-rail-item" data-label="{{ $module->system_name }}" aria-label="{{ $module->system_name }}" style="--crm-rail-color: var(--crm-mod-{{ $module->cd }})"@if ($module->cd === $category) aria-current="page"@endif>
{!! \App\Support\Ui\Icons::svg($legacyUi->moduleIcon($module->cd), 21) !!}<span class="crm-rail-label">{{ $module->system_name }}</span>
</a>
@endforeach
<span class="crm-rail-spacer"></span>
<span class="crm-rail-sep" aria-hidden="true"></span>
<a href="/system/select.php" class="crm-rail-item" data-label="総合トップ" aria-label="総合トップ"@if ($isTopPage) aria-current="page"@endif>{!! \App\Support\Ui\Icons::svg('grid', 21) !!}<span class="crm-rail-label">総合トップ</span></a>
<a href="/system/logout.php" class="crm-rail-item" data-label="ログアウト" aria-label="ログアウト">{!! \App\Support\Ui\Icons::svg('log-out', 21) !!}<span class="crm-rail-label">ログアウト</span></a>
</nav>

@if ($menu)
<aside class="crm-side" aria-label="{{ $legacyUi->moduleName($menu['category']) ?: 'メニュー' }}">
<div class="crm-side-head">
<p class="crm-side-title"><span class="crm-side-icon">{!! \App\Support\Ui\Icons::svg($legacyUi->moduleIcon((int) $menu['category']), 18) !!}</span>{{ $legacyUi->moduleName($menu['category']) }}</p>
<p class="{{ $menu['login_class'] }}"><b>LOGIN NAME</b><span>{{ $staff?->loginUserName() }}</span></p>
</div>
<nav class="crm-side-nav">
@foreach ($menu['blocks'] as $block)
@php
    $open = collect($block['links'])->contains(fn ($link) => $isCurrent($link['url']));
@endphp
<div class="{{ $block['ac'] }} accordionBlock crm-group" data-open="{{ $open ? '1' : '0' }}" x-data="{ open: $el.dataset.open === '1' }" x-effect="$el.dataset.open = open ? '1' : '0'" @crm-open="open = true">
<button type="button" class="crm-group-toggle" @click="open = !open" :aria-expanded="open.toString()" aria-expanded="{{ $open ? 'true' : 'false' }}">{{ $block['title'] }}{!! \App\Support\Ui\Icons::svg('chevron-down', 16) !!}</button>
<ul class="crm-group-links" x-show="open" x-collapse @unless ($open) x-cloak @endunless>
@foreach ($block['links'] as $link)
<li><a href="{{ $link['url'] }}"@if (! empty($link['target'])) target="{{ $link['target'] }}"@endif @if ($isCurrent($link['url'])) aria-current="page"@endif>{{ $link['label'] }}</a></li>
@endforeach
</ul>
</div>
@endforeach
</nav>
</aside>
@endif
</div>
