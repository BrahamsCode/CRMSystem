{{--
    Columna 並び / 並び順 de 端末管理 (▲▼ de screen_saver_list.php, display_list.php y terminal_list.php).
    Antes: <a href="#" onclick="location.href='…sort…'">▲</a>; ahora un enlace a la misma URL (mismo GET).

    Parámetros:
      $position  int|null      número que el legacy pintaba a la izquierda (null: sin número)
      $upUrl     string|null   URL de sort kind=up (null: sin ▲, como el legacy en la primera fila)
      $downUrl   string|null   URL de sort kind=down (null: sin ▼)
--}}
<div class="cnt-sort">
@if (($position ?? null) !== null)<span class="cnt-sort__pos">{{ $position }}</span>@endif
<span class="cnt-sort__arrows">
@if ($upUrl)<a href="{{ $upUrl }}" class="ui-btn ui-btn--ghost ui-btn--sm ui-btn--icon" aria-label="▲" title="▲"><x-ui.icon name="arrow-up" :size="15" /></a>@else<span class="cnt-sort__gap"></span>@endif
@if ($downUrl)<a href="{{ $downUrl }}" class="ui-btn ui-btn--ghost ui-btn--sm ui-btn--icon" aria-label="▼" title="▼"><x-ui.icon name="arrow-down" :size="15" /></a>@else<span class="cnt-sort__gap"></span>@endif
</span>
</div>
