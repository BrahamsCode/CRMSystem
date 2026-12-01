{{--
    Tarjeta. <x-ui.card title="基本情報" description="…"><x-slot:actions>…</x-slot:actions> … <x-slot:footer>…</x-slot:footer></x-ui.card>
    flush: sin relleno en el cuerpo (una tabla que ocupa toda la tarjeta).
--}}
@props(['title' => null, 'description' => null, 'flush' => false])
<section {{ $attributes->merge(['class' => 'ui-card']) }}>
@if ($title || isset($actions))
<header class="ui-card__head">
<div>
@if ($title)<h2 class="ui-card__title">{{ $title }}</h2>@endif
@if ($description)<p class="ui-card__desc">{{ $description }}</p>@endif
</div>
@isset($actions)<div class="ui-page-header__actions">{{ $actions }}</div>@endisset
</header>
@endif
<div class="ui-card__body{{ $flush ? ' ui-card__body--flush' : '' }}">{{ $slot }}</div>
@isset($footer)<footer class="ui-card__foot">{{ $footer }}</footer>@endisset
</section>
