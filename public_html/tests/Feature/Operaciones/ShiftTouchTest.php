<?php

use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;

// シフト (add.shift.js): arrastre táctil con Pointer Events (UI moderna, paso 1; ui-operaciones.md §2.2).
// La capa ShiftTouch traduce el gesto táctil a los mismos mousedown / mouseenter / mouseleave / mousemove / mouseup
// que el código del legacy escucha con el ratón. Aquí se ejecuta el add.shift.js real en Node (sin DOM) y se comprueba
// qué eventos produce cada gesto. El recorrido con toques reales en el navegador está en Doc/qa/ui-operaciones.md.

function gestosShiftTouch(): array
{
    $node = (new ExecutableFinder)->find('node');
    if ($node === null) {
        test()->markTestSkipped('Sin Node en este entorno (la imagen crmsystem2-app lo trae).');
    }
    $process = new Process([$node, base_path('tests/Fixtures/operaciones/shift-touch.cjs'), public_path('legacy/system/category5/schedule/js/add.shift.js')]);
    $process->mustRun();

    return json_decode($process->getOutput(), true, flags: JSON_THROW_ON_ERROR);
}

it('toque corto y scroll: no se emite ningún evento de ratón (el navegador ya envía el clic)', function () {
    $g = gestosShiftTouch();

    expect($g['HOLD'])->toBe(350)->and($g['SLOP'])->toBe(8)
        ->and($g['toque'])->toBe(['timer:350', 'cancelTimer'])->and($g['toque_estado'])->toBe('idle')
        ->and($g['scroll'])->toBe(['timer:350', 'cancelTimer'])->and($g['scroll_estado'])->toBe('idle');
});

it('pulsación larga: mousedown en lo tocado, mousemove en su fila y mouseup al soltar (crear y estirar)', function () {
    expect(gestosShiftTouch()['crear'])->toBe([
        'timer:350',
        'mousedown@celda:1050,2050',
        'mousemove@A:1120,2050',
        'mousemove@A:1160,2050',
        'mouseup@document:1160,2050',
    ]);
});

it('mover a otra fila: mouseleave / mouseenter / mousemove como el ratón al cruzar de .timeTable', function () {
    $g = gestosShiftTouch();

    expect($g['mover'])->toBe([
        'timer:350',
        'mousedown@celda:1050,2050',
        'mouseleave@A:1080,2150', 'mouseenter@B:1080,2150', 'mousemove@B:1080,2150',
        'mousemove@B:1090,2150',
        'mouseup@document:1090,2150',
    ])->and($g['salir'])->toBe([
        'timer:350',
        'mousedown@celda:1050,2050',
        'mouseleave@A:1050,2250',
        'mouseenter@A:1050,2060', 'mousemove@A:1050,2060',
        'mouseup@document:1050,2060',
    ]);
});

it('cancelación del puntero, ratón y punteros secundarios', function () {
    $g = gestosShiftTouch();

    expect($g['cancelar'])->toBe(['timer:350', 'mousedown@celda:1050,2050', 'mousemove@A:1070,2050', 'mouseup@document:1070,2050'])
        ->and($g['cancelar_estado'])->toBe('idle')
        ->and($g['raton'])->toBe([])
        ->and($g['secundario'])->toBe(['timer:350', 'cancelTimer']);
});

it('add.shift.js instala la capa solo con Pointer Events y las vistas lo siguen cargando con versión', function () {
    $js = file_get_contents(public_path('legacy/system/category5/schedule/js/add.shift.js'));

    expect(str_contains($js, "if (typeof \$1113 !== 'undefined' && typeof window !== 'undefined' && window.PointerEvent) {"))->toBeTrue()
        ->and(str_contains($js, "doc.addEventListener('touchmove', function (e) { if (m.dragging()) e.preventDefault(); }, { passive: false });"))->toBeTrue()
        // la lógica de ratón del legacy sigue igual
        ->and(str_contains($js, '$1113(".timeTable").delegate(".reserve", "mousedown", function(e) {'))->toBeTrue()
        ->and(str_contains($js, '$1113(".timeTable").bind("mousedown", function(e) {'))->toBeTrue();
});
