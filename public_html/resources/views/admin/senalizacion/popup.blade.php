{{--
    Ventana emergente sin menú de signage/ (list/contents_detail.php, list/movie_contents_detail.php).
    UI moderna (paso 1, S4): layouts.moderno-simple + CSS puente, sin la barra de pestañas.
--}}
@extends('layouts.moderno-simple')

@section('title', '管理画面')
@section('heading', 'サイネージ管理画面')
@section('home', route('admin.senalizacion.index'))
@section('jquery', 'jquery-1.3.2.min.js')
@section('legacy', '1')
@section('body_class', 'cnt-signage-body')

@section('css')
{!! $parts['head'] !!}
@endsection

@section('content')
<div class="cnt-signage cnt-signage--popup">
<div id="layout">
{!! $parts['main'] !!}
</div>
</div>

@include('admin.senalizacion.partials.footer')
{!! $parts['scripts'] !!}
@endsection
