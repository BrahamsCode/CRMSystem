{{-- Legacy: system/category1/inc/page_control.php (solo el HTML de $page_control; la consulta paginada la hace el controlador).
     UI moderna: x-ui.pager con la ventana de ±2 del legacy y las mismas URL.
     Variables: $paginator (Illuminate\Pagination\LengthAwarePaginator: página actual, total y kensu = perPage),
                $customer (modelo tb_customer, para la URL de la ficha),
                $params (array: parámetros GET que el legacy añadía en $search_str, en el mismo orden: tab, kaiin_cd, used…). --}}
@php
    $kensu = $paginator->perPage();
    // URL de la página $p de la ficha con los mismos parámetros que el legacy (?page=N&…&kensu=K)
    // La ventana emergente (?wintype=no_headers) se conserva al paginar
    $wintype = request('wintype') === 'no_headers' ? ['wintype' => 'no_headers'] : [];
    $pageUrl = fn ($p) => route('admin.clientes.show', array_merge([$customer->cd, 'page' => $p], $params, ['kensu' => $kensu], $wintype));
@endphp
@if ($paginator->total() > 0)
<x-ui.pager :page="$paginator->currentPage()" :last="$paginator->lastPage()" :url="$pageUrl" class="mt-4" />
@endif
