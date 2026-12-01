{{-- Estado vacío. <x-ui.empty icon="search" title="該当するデータはありません" description="条件を変えて検索してください"><x-ui.button …/></x-ui.empty> --}}
@props(['icon' => 'inbox', 'title' => 'データがありません', 'description' => null])
<div {{ $attributes->merge(['class' => 'ui-empty']) }}>
<span class="ui-empty__icon"><x-ui.icon :name="$icon" :size="24" /></span>
<p class="ui-empty__title">{{ $title }}</p>
@if ($description)<p class="ui-empty__desc">{{ $description }}</p>@endif
@if (trim((string) $slot) !== '')<div class="ui-page-header__actions">{{ $slot }}</div>@endif
</div>
