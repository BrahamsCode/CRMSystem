{{-- Layout clásico del legacy (CRM_UI=legacy): HTML y CSS idénticos al legacy. Variables de layouts.legacy. --}}
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml" lang="ja" xml:lang="ja" dir="ltr">

<head>
@include('layouts.legacy.head')

@yield('css')

@if ($menu)
{{-- Acordeones del menú lateral (inc/ac.php); se abre el bloque que contiene la página actual --}}
<script type="text/javascript">
$(document).ready(function() {
	var acs = [1,2,3,4,5,6,7,8,9,10,11,12,13,14,109,110,111];
	for (var i = 0; i < acs.length; i++) {
		$(".ac" + acs[i]).accordion({ collapsible: true , active: false});
	}
	var path = location.pathname;
	$(".leftNavi dl.accordionBlock a").each(function() {
		if (this.pathname === path || '/' + this.pathname === path) {
			$(this).parents("dl.accordionBlock").accordion('option', 'active', 0);
		}
	});
});
</script>
@endif

@yield('js')

<title>@yield('title')</title>
</head>

<body id="pTop" class="pageCategory{{ $legacyUi->pageCategory($category) }}{{ $__env->hasSection('body_class') ? ' ' . trim($__env->yieldContent('body_class')) : '' }}">

<div id="container">

@include('layouts.legacy.header')


<div class="wrap{{ $menu ? '' : ' oneColumn' }}{{ $__env->hasSection('wrapClass') ? ' ' . trim($__env->yieldContent('wrapClass')) : '' }}">

<div class="main1">
<div class="main2">
<div class="main3">
<div class="main4">
<div class="main5">
<div class="main6">
<div class="main7">

<div class="main">

@yield('content')

<!-- / .main --></div>

<!-- / .main7 --></div>
<!-- / .main6 --></div>
<!-- / .main5 --></div>
<!-- / .main4 --></div>
<!-- / .main3 --></div>
<!-- / .main2 --></div>
<!-- / .main1 --></div>

@if ($menu)
@include('layouts.legacy.left-navi')
@endif

<!-- / .wrap --></div>


@include('layouts.legacy.footer')

</div><!-- / #container -->

</body>
</html>
