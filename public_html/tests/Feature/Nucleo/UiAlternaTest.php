<?php

use App\Models\Staff;
use Illuminate\Support\Facades\Blade;

require_once __DIR__ . '/helpers.php';

// Botón 旧デザイン de la barra superior moderna (Antony, 2026-12-01): abre la misma pantalla en la UI anterior

it('sin CRM_UI_ALTERNA_URL no pinta el botón 旧デザイン (producción no cambia)', function () {
    config(['crm.ui_alterna_url' => null]);
    seedNucleo();
    loginAs('master', 'secreto1');

    $this->get('/system/category0/shop/shop_list.php')
        ->assertOk()
        ->assertSee('class="crm-top"', false)
        ->assertDontSee('旧デザイン');
});

it('con CRM_UI_ALTERNA_URL enlaza la misma ruta y query en la UI anterior, en la misma pestaña', function () {
    config(['crm.ui_alterna_url' => 'http://127.0.0.1:8090/']);
    seedNucleo();
    loginAs('master', 'secreto1');

    // El patrón fija los atributos del enlace (href y title): sin target, se abre en la misma pestaña
    $html = $this->get('/system/category0/shop/shop_list.php?page=2&sort=name')->assertOk()->getContent();

    expect($html)->toMatch('#<a class="crm-tb" href="http://127\.0\.0\.1:8090/system/category0/shop/shop_list\.php\?page=2&amp;sort=name" title="旧デザイン">\s*<svg[^>]*>.*?</svg><span class="crm-hide-sm">旧デザイン</span></a>#su')
        ->and(substr_count($html, '旧デザイン</span>'))->toBe(1);
});

it('el botón 旧デザイン no sale en popups ni en el login', function () {
    config(['crm.ui_alterna_url' => 'http://127.0.0.1:8090']);
    seedNucleo();

    $this->get('/system/login.php')->assertOk()->assertDontSee('旧デザイン');

    $this->actingAs(Staff::find(1), 'admin');
    $popup = Blade::render("@extends('layouts.legacy-popup')\n@section('title', 'T')\n@section('content')<p>hola</p>@endsection");
    $simple = Blade::render("@extends('layouts.moderno-simple')\n@section('title', 'T - shop')\n@section('content')<p>hola</p>@endsection");
    expect($popup)->not->toContain('旧デザイン')
        ->and($simple)->not->toContain('旧デザイン');
});
