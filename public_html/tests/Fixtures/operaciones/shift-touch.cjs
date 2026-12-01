// Harness de Node para ShiftTouch (capa táctil de add.shift.js). Lo ejecuta tests/Feature/Operaciones/ShiftTouchTest.php.
// Carga el add.shift.js real en un contexto sin DOM (el install() solo corre con document y PointerEvent) y pasa
// gestos por la máquina de estados; imprime en JSON los eventos de ratón que produce cada gesto.
const fs = require('fs');
const vm = require('vm');

// document y window mínimos: el $1113(document).ready() del legacy no corre y, sin PointerEvent, tampoco install()
const ctx = { $1113: () => ({ ready() {} }), document: {}, window: {}, console };
vm.createContext(ctx);
vm.runInContext(fs.readFileSync(process.argv[2], 'utf8') + '\nthis.ShiftTouch = ShiftTouch;', ctx);
const ST = ctx.ShiftTouch;

// Dos filas de la cuadrícula: A (y 0–99) y B (y 100–199); fuera de ellas no hay .timeTable
const timeTableAt = (x, y) => (y < 100 ? 'A' : y < 200 ? 'B' : null);
const p = (id, x, y, extra = {}) => ({ pointerId: id, pointerType: 'touch', isPrimary: true, target: 'celda', pageX: x + 1000, pageY: y + 2000, clientX: x, clientY: y, ...extra });
const tipos = (acts) => acts.map((a) => (a.el ? `${a.type}@${a.el}:${a.pageX},${a.pageY}` : a.ms ? `${a.type}:${a.ms}` : a.type));

const out = {};
const run = (name, steps) => {
  const m = ST.machine({ timeTableAt });
  out[name] = steps.map(([fn, arg]) => tipos(m[fn](arg))).flat();
  out[name + '_estado'] = m.state();
};

// Toque corto: no se emite nada (el navegador ya envía mousedown/mouseup/click de compatibilidad)
run('toque', [['down', p(1, 50, 50)], ['up', p(1, 50, 50)]]);
// El dedo se mueve antes de HOLD: es scroll, no arrastre
run('scroll', [['down', p(1, 50, 50)], ['move', p(1, 50 + ST.SLOP + 1, 50)], ['timer'], ['move', p(1, 90, 50)], ['up', p(1, 90, 50)]]);
// Pulsación larga y arrastre dentro de la fila A: mousedown en el elemento tocado y mousemove en A
run('crear', [['down', p(1, 50, 50)], ['move', p(1, 52, 51)], ['timer'], ['move', p(1, 120, 50)], ['move', p(1, 160, 50)], ['up', p(1, 160, 50)]]);
// Mover a la fila B: mouseleave A, mouseenter B, mousemove B (como el ratón al cruzar de fila)
run('mover', [['down', p(1, 50, 50)], ['timer'], ['move', p(1, 80, 150)], ['move', p(1, 90, 150)], ['up', p(1, 90, 150)]]);
// Fuera de la cuadrícula: mouseleave y sin mousemove; al volver, mouseenter
run('salir', [['down', p(1, 50, 50)], ['timer'], ['move', p(1, 50, 250)], ['move', p(1, 50, 60)], ['up', p(1, 50, 60)]]);
// El navegador cancela el puntero durante el arrastre: se suelta igual (mouseup) para no dejar handlers colgados
run('cancelar', [['down', p(1, 50, 50)], ['timer'], ['move', p(1, 70, 50)], ['cancel', p(1, 70, 50)]]);
// Ratón y punteros secundarios: no se tocan (los atiende el código del legacy)
run('raton', [['down', p(1, 50, 50, { pointerType: 'mouse' })], ['timer'], ['up', p(1, 50, 50, { pointerType: 'mouse' })]]);
run('secundario', [['down', p(1, 50, 50)], ['down', p(2, 60, 60, { isPrimary: false })], ['move', p(2, 90, 60)], ['up', p(2, 90, 60)], ['up', p(1, 50, 50)]]);
out.HOLD = ST.HOLD;
out.SLOP = ST.SLOP;

process.stdout.write(JSON.stringify(out));
