{{-- Sección con título (sustituye a los títulos ■ del legacy). <x-ui.section title="検索条件">…</x-ui.section> --}}
@props(['title', 'level' => 2])
<section {{ $attributes->merge(['class' => 'ui-section']) }}>
<h{{ (int) $level }} class="ui-section__title">{{ $title }}</h{{ (int) $level }}>
{{ $slot }}
</section>
