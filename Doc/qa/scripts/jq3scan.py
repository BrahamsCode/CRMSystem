"""Auditoría jQuery 3 (S3): JS del legacy que cargan las vistas de admin/** y layouts, y <script> en línea de esas vistas.
Entorno real (comprobado en el navegador): todos los jquery-*.min.js son jQuery 3.7.1 + Migrate 3.5.2 + capa del CRM
(attr('checked'|…) en vivo, .live/.die, $.browser, $.boxModel, $.curCSS, .selector); jQuery UI 1.13.3.
Solo se marcan los patrones que siguen rotos con esa combinación. Salida: JSON en el archivo que se pasa como argumento.
Uso: python Doc/qa/scripts/jq3scan.py salida.json"""
import os, re, sys, json
ROOT = os.path.normpath(os.path.join(os.path.dirname(os.path.abspath(__file__)), '..', '..', '..', 'public_html'))
VIEWS = os.path.join(ROOT, 'resources', 'views')
SUPPORT_OK = set("sortStable getById disconnectedMatch scope cssHas sortDetached checkClone noCloneChecked option clearCloneStyle boxSizingReliable pixelBoxStyles pixelPosition reliableMarginLeft scrollboxSize reliableTrDimensions checkOn optSelected radioValue cors ajax createHTMLDocument".split())

PATTERNS = [
    ('support', re.compile(r'(?:\$|jQuery)\.support\.(\w+)'), lambda m: m.group(1) not in SUPPORT_OK,
     '$.support.%s no existe en jQuery 3 (undefined)'),
    ('toggle2', re.compile(r'\.toggle\(\s*function'), None, '.toggle(fn, fn) de clic se quitó en 1.9: ahora oculta/muestra el elemento'),
    ('data-events', re.compile(r'\.data\(\s*[\'"]events[\'"]'), None, ".data('events') ya no devuelve los manejadores"),
    ('sub', re.compile(r'(?:\$|jQuery)\.sub\('), None, '$.sub() no existe'),
    ('ready-event', re.compile(r'\.(?:on|bind|one|live)\(\s*[\'"]ready'), None, "evento 'ready' con on/bind se quitó en 3.0"),
    ('hover-event', re.compile(r'\.(?:on|bind|one|live|delegate)\([^)]*[\'"][^\'"]*\bhover\b[^\'"]*[\'"]'), None, "pseudoevento 'hover' se quitó en 1.9"),
    ('window-offset', re.compile(r'\$\(\s*window\s*\)\.offset\('), None, '$(window).offset() lanza error en 3.0'),
    ('event-handle', re.compile(r'(?:\$|jQuery)\.event\.handle\b'), None, '$.event.handle no existe'),
    ('ui-accordion-activate', re.compile(r'\.accordion\(\s*[\'"]activate[\'"]'), None, "accordion('activate') se quitó en jQuery UI 1.10"),
    ('ui-tabs-removed', re.compile(r'\.tabs\(\s*[\'"](?:select|add|remove|url|length|abort|rotate)[\'"]'), None, 'método de tabs quitado en jQuery UI 1.10'),
    ('ui-tabs-selected', re.compile(r'\.tabs\(\s*\{[^}]*\bselected\s*:'), None, "tabs({selected}) es 'active' desde jQuery UI 1.10"),
    ('ui-dialog-overlay', re.compile(r'\$\.ui\.dialog\.overlay'), None, '$.ui.dialog.overlay no existe en jQuery UI 1.13'),
    ('window-load-in-ready', re.compile(r'\$\(\s*window\s*\)\.(?:load\(|on\(\s*[\'"]load)'), None, 'REVISAR: $(window).load dentro de ready no se dispara en 3.x si la página ya cargó'),
]

def resolve(src):
    src = re.sub(r"\{\{\s*asset\('([^']*)'\)\s*\}\}", r'/\1', src)
    src = src.split('?')[0]
    if '{{' in src:
        return None
    for base in (os.path.join(ROOT, 'public', 'legacy'), os.path.join(ROOT, 'public')):
        p = os.path.join(base, src.lstrip('/').replace('legacy/', '', 1) if src.startswith('/legacy/') else src.lstrip('/'))
        if os.path.isfile(p):
            return os.path.normpath(p)
    return None

def module_of(view):
    rel = os.path.relpath(view, VIEWS).replace('\\', '/')
    return rel

loaded = {}
inline_files = []
for d, _, fs in os.walk(VIEWS):
    if not (os.sep + 'admin' in d or os.sep + 'layouts' in d or os.sep + 'components' in d):
        continue
    for f in fs:
        if not f.endswith('.blade.php'):
            continue
        p = os.path.join(d, f)
        t = open(p, encoding='utf-8', errors='replace').read()
        for m in re.finditer(r'<script[^>]*src="([^"]+\.js[^"]*)"', t):
            r = resolve(m.group(1))
            if r and not re.search(r'jquery-(?:\d|ui-\d)[\w.-]*\.js$|jquery-ui-[\w.-]*\.js$', r):
                loaded.setdefault(r, set()).add(module_of(p))
        if '<script' in t:
            inline_files.append(p)

rows = []
def scan(path, text, where):
    for i, line in enumerate(text.split('\n'), 1):
        for key, rx, cond, msg in PATTERNS:
            for m in rx.finditer(line):
                if cond and not cond(m):
                    continue
                rows.append((path, i, key, msg % m.group(1) if '%s' in msg else msg, where, line.strip()[:120]))

for js, views in loaded.items():
    t = open(js, encoding='utf-8', errors='replace').read()
    # librerías minificadas de terceros enteras (tiny_mce, ckeditor, highcharts, Chart) quedan fuera: se revisan aparte
    if re.search(r'tiny_mce|ckeditor|highcharts|Chart\.min|html2canvas|bootstrap', js):
        continue
    scan(js, t, sorted(views))
for v in inline_files:
    t = open(v, encoding='utf-8', errors='replace').read()
    # solo dentro de <script> en línea
    for m in re.finditer(r'<script(?![^>]*src=)[^>]*>(.*?)</script>', t, re.S):
        start = t[:m.start(1)].count('\n')
        body = m.group(1)
        sub_rows = []
        for i, line in enumerate(body.split('\n'), 0):
            for key, rx, cond, msg in PATTERNS:
                for mm in rx.finditer(line):
                    if cond and not cond(mm):
                        continue
                    rows.append((v, start + i + 1, key, msg % mm.group(1) if '%s' in msg else msg, [module_of(v)], line.strip()[:120]))

out = []
for path, ln, key, msg, views, src in rows:
    rel = os.path.relpath(path, ROOT).replace('\\', '/')
    out.append({'file': rel, 'line': ln, 'key': key, 'msg': msg, 'views': views, 'src': src})
json.dump(out, open(sys.argv[1], 'w', encoding='utf-8'), ensure_ascii=False, indent=1)
print(len(out), 'hallazgos;', len(loaded), 'JS cargados;', len(inline_files), 'vistas con <script> en línea')
