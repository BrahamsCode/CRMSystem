{{-- ログイン (system/login.php): moderna con CRM_UI=moderna, la del legacy con CRM_UI=legacy. Mismo formulario y campos. --}}
@include(app(\App\Services\Nucleo\LegacyUi::class)->modern() ? 'admin.nucleo.moderna.login' : 'admin.nucleo.clasico.login')
