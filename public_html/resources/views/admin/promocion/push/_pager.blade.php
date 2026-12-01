{{--
	Paginador de category3/inc/page_control.php. Variables: $url (ruta de la lista), $params (condiciones de búsqueda, sin page),
	$page, $kensu, $maxrows. UI moderna (paso 1): x-ui.pager con los mismos enlaces (page + condiciones + kensu).
--}}
@php
	$maxpage = $maxrows > 0 ? (int) ceil($maxrows / $kensu) : 1;
	$link = fn (int $p) => $url . '?' . http_build_query(['page' => $p] + $params + ['kensu' => $kensu]);
@endphp
<x-ui.pager :page="(int) $page" :last="$maxpage" :url="$link" class="m-0" />
