{{-- Legacy: system/category1/inc/page_control.php (戻る / números ±2 / 次へ). UI moderna: x-ui.pager, mismas URL.
     Variables: $paginator (LengthAwarePaginator: página, total y kensu = perPage),
                $pageUrl (Closure(int $page): string, URL con ?page= y los parámetros de búsqueda del legacy + kensu). --}}
@if ($paginator->total() > 0)
<x-ui.pager :page="$paginator->currentPage()" :last="$paginator->lastPage()" :url="$pageUrl" class="mt-4" />
@endif
