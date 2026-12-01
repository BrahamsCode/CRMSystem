async (page) => {
  // Regresión UI moderna (S3, paso 2): recorre los menús del layout moderno de :8081 (#crm-nav: barra de módulos, menú
  // lateral .crm-side-nav, y las tarjetas de funciones de cada inicio de módulo) y abre cada pantalla enlazada.
  // Por pantalla: estado HTTP, errores de JS, textos de error de PHP/SQL, entidades escapadas dos veces (visibles en el
  // texto o en title/placeholder/aria-label/value/href) y el enlace 旧デザイン. No envía formularios.
  // Configuración: page.context().__reg = { user, pass }.
  const L = 'http://localhost:8081';
  const { user, pass } = page.context().__reg || { user: 'master', pass: '12345678' };
  const SKIP = /logout|activation=1|create_customer|create_shop|[?&_\/](del|delete|destroy|reset|init|clear)[=_.\/&]|sakujo|_del\.php|del_href/i;
  await page.context().addInitScript(() => { window.alert = () => {}; window.confirm = () => false; window.prompt = () => null; window.print = () => {}; window.open = () => null; window.onbeforeunload = null; });
  page.removeAllListeners('dialog');
  page.on('dialog', d => d.dismiss().catch(() => {}));
  page.context().on('page', p => { if (p !== page) p.close().catch(() => {}); });

  await page.goto(L + '/system/logout.php').catch(() => {});
  await page.goto(L + '/system/login.php');
  await page.fill('[name=admin_id]', user);
  await page.fill('[name=admin_pass]', pass);
  await Promise.all([page.waitForNavigation({ timeout: 15000 }).catch(() => {}), page.evaluate(() => document.querySelector('form').requestSubmit())]);
  const out = { user, login: page.url().replace(L, ''), n: 0, ok: [], problems: [], alt: {} };

  const collect = () => {
    const norm = s => (s || '').replace(/\s+/g, ' ').trim();
    const links = [];
    document.querySelectorAll('#crm-nav a, .crm-side-nav a, a.crm-quick, .crm-group-links a').forEach(a => {
      const pop = /(?:openPopWindow|roid\.popUp|window\.open)\('([^']+)'/.exec(a.getAttribute('onclick') || '');
      const h = pop ? pop[1] : a.getAttribute('href');
      if (!h || /^(javascript:|#|mailto:)/i.test(h)) return;
      try { const u = new URL(h, location.href); if (u.origin === location.origin) links.push([u.pathname + u.search, norm(a.textContent).slice(0, 40)]); } catch (e) {}
    });
    const text = document.body ? document.body.innerText : '';
    const err = /Server Error|Internal Server Error|Whoops|Fatal error|Warning:|ErrorException|SQLSTATE|Undefined (variable|array key|index)|Call to (a member|undefined)/.exec(text);
    const ENT = /&(amp|lt|gt|quot|#0?39|#x27|emsp|ensp|nbsp|yen|times|copy);/;
    const esc = [];
    const t = ENT.exec(text);
    if (t) esc.push('texto: …' + norm(text.slice(Math.max(0, t.index - 40), t.index + 40)) + '…');
    document.querySelectorAll('[title],[placeholder],[aria-label],input[value],a[href],option').forEach(el => {
      for (const at of ['title', 'placeholder', 'aria-label', 'value', 'href']) {
        const v = el.getAttribute(at);
        if (v && ENT.test(v) && esc.length < 4) esc.push(`${el.tagName.toLowerCase()}[${at}]: ${v.slice(0, 80)}`);
      }
    });
    const alt = document.querySelector('a[title="旧デザイン"]');
    const title = norm((document.querySelector('.ui-card__title, h1, h2') || {}).textContent).slice(0, 40);
    return { links, len: norm(text).length, err: err ? norm(text.slice(Math.max(0, err.index - 40), err.index + 160)) : '', esc, alt: alt ? alt.getAttribute('href') : null, title };
  };

  const queue = [['/system/select.php', '(inicio)']];
  const seen = new Set();
  while (queue.length && out.n < 500) {
    const [p, label] = queue.shift();
    const key = p.replace(/[?&]t=\d+/, '');
    if (seen.has(key) || SKIP.test(p)) continue;
    seen.add(key);
    out.n++;
    const jsErr = [], bad = [];
    const onErr = e => jsErr.push(String(e.message).split('\n')[0].slice(0, 140));
    const onCon = m => { if (m.type() === 'error' && !/Failed to load resource|Permissions policy/.test(m.text())) jsErr.push('console: ' + m.text().slice(0, 140)); };
    const onResp = r => { const ty = r.request().resourceType(); if (r.status() >= 400 && r.url().startsWith(L) && ['xhr', 'fetch', 'script', 'stylesheet'].includes(ty)) bad.push(`${ty} ${r.status()} ${r.url().replace(L, '')}`); };
    page.on('pageerror', onErr); page.on('console', onCon); page.on('response', onResp);
    let status = '?', info = null;
    try {
      const r = await page.goto(L + p, { waitUntil: 'load', timeout: 25000 });
      status = r ? r.status() : '?';
      await page.waitForTimeout(500);
      info = await page.evaluate(collect);
    } catch (e) { status = 'ERR ' + String(e.message).split('\n')[0].slice(0, 80); }
    page.off('pageerror', onErr); page.off('console', onCon); page.off('response', onResp);
    const final = page.url().replace(L, '');
    if (info) {
      info.links.forEach(([h, l]) => { if (!seen.has(h.replace(/[?&]t=\d+/, ''))) queue.push([h, l]); });
      if (info.alt) out.alt[final] = info.alt;
    }
    const row = { p, label, status, final: final !== p ? final : undefined, title: info && info.title };
    const issues = [];
    if (status !== 200) issues.push('HTTP ' + status);
    if (info && info.len < 30) issues.push('página casi vacía');
    if (info && info.err) issues.push('error: ' + info.err);
    if (info && info.esc.length) issues.push('escape: ' + info.esc.join(' | '));
    if (jsErr.length) issues.push('JS: ' + [...new Set(jsErr)].slice(0, 3).join(' | '));
    if (bad.length) issues.push('recursos: ' + [...new Set(bad)].slice(0, 3).join(' | '));
    if (issues.length) out.problems.push({ ...row, issues }); else out.ok.push(final);
  }
  return JSON.stringify({ user: out.user, login: out.login, n: out.n, okN: out.ok.length, problems: out.problems, altN: Object.keys(out.alt).length, altBad: Object.entries(out.alt).filter(([k, v]) => !v.endsWith(k)), ok: out.ok });
}
