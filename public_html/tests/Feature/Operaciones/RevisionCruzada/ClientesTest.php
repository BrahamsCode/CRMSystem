<?php

use Illuminate\Support\Facades\DB;

require_once __DIR__.'/../../Nucleo/helpers.php';

/*
 * Revisión cruzada de seguridad de clientes, reservas, ventas y 勤怠一覧 (S5, 2026-11-30):
 * Doc/qa/revision-cruzada-clientes.md. Cada prueba describe el comportamiento que se propone y hoy falla.
 * Va saltada: #1 es contrato (solo documentar). Para ver que falla: poner REVISION_CRUZADA_CLIENTES_PENDIENTE a false.
 */
const REVISION_CRUZADA_CLIENTES_PENDIENTE = true;

// ── r/ y reserve/ (contrato) ────────────────────────────────────────────────────

it('#1 r/: el token de マイコレ no se puede calcular conociendo solo el cd del socio', function () {
    seedNucleo();
    DB::table('admin_master')->where('cd', 1)->update(['application_use_flg' => '1']);
    // Como CustomerRegistrationService::uniqueCd + touroku_date del mismo time(): los 10 primeros dígitos del cd
    $time = 1764000000;
    $cd = (int) ($time.'001'.'123456');
    DB::table('tb_customer')->insert(['cd' => $cd, 'id' => 'K1', 'name' => '山田花子', 'email1' => 'hanako@example.com', 'tel' => '09011112222',
        'tb_shop_cd' => 1, 'disp_flg' => '1', 'touroku_kubun' => '2', 'touroku_date' => (string) $time]);

    // Quien ve el cd (p. ej. en ?customer_cd= de appview) arma el token sin más datos
    $token = md5($cd.':'.substr((string) $cd, 0, 10));
    $this->get('/r/index.php?token='.$token);

    expect(session('mobile.user_cd'))->toBeNull();
})->skip(REVISION_CRUZADA_CLIENTES_PENDIENTE, 'Hallazgo #1 (S2, contrato): solo documentar; el token lo genera la app');

// #2-#4 (勤怠一覧) arreglados por S5: sus pruebas están en tests/Feature/Operaciones/SeguridadTest.php
