{{-- Pantalla intermedia de 登録/削除 (el legacy: ■título + loading.gif + «…中です。» y <meta Refresh> a la ficha).
     Variables: $title   título de la tarjeta
                $message texto («登録中です。», «削除中です。»…) --}}
<x-ui.card :title="$title" class="max-w-xl">
<div class="flex flex-col items-center gap-3 py-6 text-muted" role="status">
<span class="size-8 animate-spin rounded-full border-4 border-line border-t-accent" aria-hidden="true"></span>
<p>{{ $message }}</p>
</div>
</x-ui.card>
