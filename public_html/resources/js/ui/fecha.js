/*
 * Sustituto de YahhoCal (legacy/system/js/cal/YahhoCal.js + YUI 2 Calendar + calendar.css).
 *
 * YUI 2 registraba un listener de «unload» (Permissions policy violation en consola) y su CSS chocaba con la UI
 * moderna. Este adaptador conserva la API que usan las vistas — window.YahhoCal.format.{delimiter,padZero} y
 * YahhoCal.render(inputId[, monthId, dateId, insertId]) desde onclick="format1(this.id)" — y el mismo valor en el
 * campo (2009/12/01 con padZero; 2009/1/5 sin él), así que el servidor recibe lo mismo. Calendario propio, con
 * tokens (claro/oscuro), semana desde el domingo, 日 rojo y 土 azul.
 *
 * Los festivos de GCalHolidays.js no se portan: usaban la Calendar Data API v2 de Google, cerrada en 2014.
 */

const WEEKDAYS = ['日', '月', '火', '水', '木', '金', '土'];

let popup = null;
let state = null;

const pad = (n) => ('0' + n).slice(-2);

// Adaptador entre el calendario y los campos (una caja de texto, o año/mes/día en cajas o selects), como YahhoCal
function createAdapter(cal, inputId, monthId, dateId) {
    if (!monthId) {
        const ymd = document.getElementById(inputId);
        return {
            el: ymd,
            getDate() {
                const d = cal.format.delimiter;
                const v = ymd.value.trim();
                return d ? v.split(d) : [v.substr(0, 4), v.substr(4, 2), v.substr(6)];
            },
            setDate(y, m, d) {
                if (cal.format.padZero) {
                    m = pad(m);
                    d = pad(d);
                }
                ymd.value = y + cal.format.delimiter + m + cal.format.delimiter + d;
                ymd.dispatchEvent(new Event('change', { bubbles: true }));
            },
        };
    }

    const parts = [inputId, monthId, dateId].map((id) => document.getElementById(id));
    const read = (el) => {
        if (el.tagName === 'SELECT') {
            const opt = el.options[el.selectedIndex];
            return opt ? (opt.value || opt.text).replace(/^0+/, '') : '';
        }
        return el.value;
    };
    const write = (el, value) => {
        if (el.tagName === 'SELECT') {
            const opt = [...el.options].find((o) => (o.value || o.text).replace(/^0+/, '') === String(value));
            if (opt) el.value = opt.value;
        } else {
            el.value = value;
        }
        el.dispatchEvent(new Event('change', { bubbles: true }));
    };
    return {
        el: parts[0],
        getDate: () => parts.map(read),
        setDate: (y, m, d) => [y, m, d].forEach((v, i) => write(parts[i], v)),
    };
}

// Fecha del campo si es válida (como YahhoCal: si no, se abre en el mes actual sin selección)
function parse(values) {
    const [y, m, d] = values.map((v) => parseInt(v, 10));
    const date = new Date(y, m - 1, d);
    return date.getFullYear() === y && date.getMonth() === m - 1 && date.getDate() === d ? date : null;
}

function close() {
    if (!popup) return;
    popup.hidden = true;
    document.removeEventListener('mousedown', onOutside, true);
    document.removeEventListener('keydown', onKey, true);
    window.removeEventListener('resize', close);
    state = null;
}

function onOutside(e) {
    if (popup && !popup.contains(e.target) && e.target !== state?.adapter.el) close();
}

function onKey(e) {
    if (e.key === 'Escape') {
        const el = state?.adapter.el;
        close();
        el?.focus();
    }
}

function position() {
    const r = state.adapter.el.getBoundingClientRect();
    const width = popup.offsetWidth;
    const left = Math.max(8, Math.min(r.left, document.documentElement.clientWidth - width - 8));
    popup.style.left = left + window.scrollX + 'px';
    popup.style.top = r.bottom + window.scrollY + 4 + 'px';
}

function draw() {
    const { year, month, selected } = state;
    const today = new Date();
    const first = new Date(year, month, 1);
    const days = new Date(year, month + 1, 0).getDate();
    const same = (a, d) => a && a.getFullYear() === year && a.getMonth() === month && a.getDate() === d;

    let cells = '';
    for (let i = 0; i < first.getDay(); i++) cells += '<td></td>';
    for (let d = 1; d <= days; d++) {
        const wd = (first.getDay() + d - 1) % 7;
        const cls = ['crm-cal__day', same(today, d) && 'is-today', same(selected, d) && 'is-selected'].filter(Boolean).join(' ');
        cells += `<td class="${wd === 0 ? 'is-sun' : wd === 6 ? 'is-sat' : ''}"><button type="button" class="${cls}" data-day="${d}"${same(selected, d) ? ' aria-pressed="true"' : ''}>${d}</button></td>`;
        if (wd === 6 && d < days) cells += '</tr><tr>';
    }

    popup.innerHTML = `
        <div class="crm-cal__head">
            <button type="button" class="crm-cal__nav" data-move="-1" aria-label="前の月">‹</button>
            <span class="crm-cal__title" aria-live="polite">${year}年 ${month + 1}月</span>
            <button type="button" class="crm-cal__nav" data-move="1" aria-label="次の月">›</button>
            <button type="button" class="crm-cal__close" data-close aria-label="閉じる">×</button>
        </div>
        <table class="crm-cal__grid" role="grid">
            <thead><tr>${WEEKDAYS.map((w, i) => `<th scope="col" class="${i === 0 ? 'is-sun' : i === 6 ? 'is-sat' : ''}">${w}</th>`).join('')}</tr></thead>
            <tbody><tr>${cells}</tr></tbody>
        </table>`;
}

function onClick(e) {
    const btn = e.target.closest('button');
    if (!btn || !state) return;
    if (btn.dataset.move) {
        const d = new Date(state.year, state.month + Number(btn.dataset.move), 1);
        state.year = d.getFullYear();
        state.month = d.getMonth();
        draw();
    } else if (btn.dataset.day) {
        state.adapter.setDate(state.year, state.month + 1, Number(btn.dataset.day));
        const el = state.adapter.el;
        close();
        el.focus();
    } else if ('close' in btn.dataset) {
        close();
    }
}

export function createYahhoCal() {
    const cal = {
        format: { delimiter: '/', padZero: false },
        isPopup: true,
        _adapters: {},
        render(inputId, monthId, dateId, insertId) {
            const key = insertId || inputId;
            const adapter = (this._adapters[key] ||= createAdapter(this, inputId, monthId, dateId));
            if (!adapter.el) return false;

            if (!popup) {
                popup = document.createElement('div');
                popup.className = 'crm-cal';
                popup.setAttribute('role', 'dialog');
                popup.setAttribute('aria-label', 'カレンダー');
                popup.addEventListener('click', onClick);
                document.body.appendChild(popup);
            }

            const selected = parse(adapter.getDate());
            const shown = selected || new Date();
            state = { adapter, selected, year: shown.getFullYear(), month: shown.getMonth() };
            draw();
            popup.hidden = false;
            position();

            document.addEventListener('mousedown', onOutside, true);
            document.addEventListener('keydown', onKey, true);
            window.addEventListener('resize', close);
            return true;
        },
        hide: close,
        // API de YahhoCal que no usa ninguna vista: se acepta sin efecto para no romper llamadas sueltas
        setMondayAs1st() {},
        setMinDate() {},
        setMaxDate() {},
        loadYUI(base, callback) {
            if (typeof callback === 'function') callback();
        },
    };
    return cal;
}

// Solo si la página no trae el YahhoCal del legacy (vistas aún sin migrar del todo)
if (typeof window !== 'undefined' && !window.YahhoCal) {
    window.YahhoCal = createYahhoCal();
}
