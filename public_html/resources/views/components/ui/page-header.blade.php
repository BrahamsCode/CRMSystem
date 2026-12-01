{{-- Cabecera de página. <x-ui.page-header title="顧客検索" description="…"><x-slot:actions>…</x-slot:actions></x-ui.page-header> --}}
@props(['title', 'description' => null])
<div {{ $attributes->merge(['class' => 'ui-page-header']) }}>
<div>
<h1 class="ui-page-header__title">{{ $title }}</h1>
@if ($description)<p class="ui-page-header__desc">{{ $description }}</p>@endif
{{ $slot }}
</div>
@isset($actions)<div class="ui-page-header__actions">{{ $actions }}</div>@endisset
</div>
