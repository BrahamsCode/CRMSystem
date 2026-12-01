async (page) => {
  // Regresión UI moderna (S3, paso 2): formularios principales hasta la pantalla de confirmación, SIN registrar.
  // Rellena los campos vacíos con datos «QA-promocion» y pulsa el botón de 確認 (#enter). En los formularios que graban
  // sin paso de confirmación solo se envía vacío para ver la validación (no se graba nada).
  // Por paso: estado, URL final, título, errores de JS/PHP, escapes dobles y botones de la pantalla de confirmación.
  const L = 'http://localhost:8081';
  const { user, pass } = page.context().__reg || { user: 'master', pass: '12345678' };
  await page.context().addInitScript(() => { window.alert = (m) => { (window.__alerts = window.__alerts || []).push(String(m)); }; window.confirm = () => true; window.open = () => null; });
  page.removeAllListeners('dialog');
  page.on('dialog', d => d.accept().catch(() => {}));
  await page.goto(L + '/system/logout.php').catch(() => {});
  await page.goto(L + '/system/login.php');
  await page.fill('[name=admin_id]', user);
  await page.fill('[name=admin_pass]', pass);
  await Promise.all([page.waitForNavigation({ timeout: 15000 }).catch(() => {}), page.evaluate(() => document.querySelector('form').requestSubmit())]);

  const fill = (all) => {
    // all: también los campos de pasos ocultos (asistentes formToWizard)
    const vis = el => all ? el.type !== 'hidden' : !!(el.offsetWidth || el.offsetHeight || el.getClientRects().length);
    const form = document.querySelector('#enter') ? document.querySelector('#enter').form : document.querySelector('main form');
    if (!form) return 'sin form';
    form.querySelectorAll('input[type=text], input[type=email], input[type=tel], input[type=number], input:not([type]), textarea').forEach(el => {
      if (!vis(el) || el.readOnly || el.disabled || el.value) return;
      const n = (el.name + ' ' + el.id).toLowerCase();
      el.value = /mail/.test(n) ? 'qa-promocion@example.com' : /tel|phone|keitai/.test(n) ? '0612345678' : /kana|furi/.test(n) ? 'キューエー' : /zip|post|yubin/.test(n) ? '5300001'
        : /date|ymd|day|birth|_d$/.test(n) ? '2026/12/20' : /(price|kingaku|point|num|cnt|count|kensu|year|month|hour|min|age)/.test(n) || el.type === 'number' ? '1'
        : /pass|pw/.test(n) ? 'Qa12345678' : 'QA-promocion';
    });
    form.querySelectorAll('input[type=password]').forEach(el => { if (vis(el) && !el.value) el.value = 'Qa12345678'; });
    form.querySelectorAll('select').forEach(el => { if (vis(el) && !el.value) { const o = [...el.options].find(o => o.value !== ''); if (o) { el.value = o.value; el.dispatchEvent(new Event('change', { bubbles: true })); } } });
    const groups = {};
    form.querySelectorAll('input[type=radio]').forEach(el => { if (vis(el)) (groups[el.name] = groups[el.name] || []).push(el); });
    Object.values(groups).forEach(g => { if (!g.some(r => r.checked)) g[0].checked = true; });
    return 'ok';
  };
  const inspect = () => {
    const norm = s => (s || '').replace(/\s+/g, ' ').trim();
    const text = document.body ? document.body.innerText : '';
    const err = /Server Error|Whoops|Fatal error|Warning:|ErrorException|SQLSTATE|Undefined (variable|array key|index)|Call to (a member|undefined)/.exec(text);
    const ent = /&(amp|lt|gt|quot|#0?39|emsp|nbsp);/.exec(text);
    const msgs = [...document.querySelectorAll('.ui-alert, .error, .errMsg, .cr-error, font[color=red], .text-danger, [role=alert], .rs-mess, #mess')].map(e => norm(e.textContent)).filter(Boolean).slice(0, 3);
    return {
      title: norm((document.querySelector('.ui-card__title, h1, h2') || {}).textContent).slice(0, 40),
      err: err ? norm(text.slice(err.index, err.index + 140)) : '',
      esc: ent ? norm(text.slice(Math.max(0, ent.index - 30), ent.index + 30)) : '',
      msgs: msgs.join(' / ').slice(0, 200),
      alerts: (window.__alerts || []).join(' / ').slice(0, 160),
      btns: [...document.querySelectorAll('main button, main input[type=submit], main input[type=button]')].map(b => norm(b.value || b.textContent)).filter(Boolean).slice(0, 6).join(','),
    };
  };
  const step = async (label, url, action) => {
    const js = [];
    const onE = e => js.push(String(e.message).split('\n')[0].slice(0, 120));
    const onC = m => { if (m.type() === 'error' && !/Failed to load resource|Permissions policy/.test(m.text())) js.push(m.text().slice(0, 120)); };
    page.on('pageerror', onE); page.on('console', onC);
    let status = '?';
    try {
      if (url) { const r = await page.goto(L + url); status = r.status(); await page.waitForTimeout(400); }
      if (action) {
        const [r] = await Promise.all([page.waitForNavigation({ timeout: 15000 }).catch(() => null), action()]);
        status = r ? r.status() : 'sin navegación';
        await page.waitForTimeout(500);
      }
    } catch (e) { status = 'ERR ' + String(e.message).split('\n')[0].slice(0, 80); }
    page.off('pageerror', onE); page.off('console', onC);
    const info = await page.evaluate(inspect).catch(() => ({}));
    return { label, status, url: page.url().replace(L, ''), ...info, js: [...new Set(js)].slice(0, 3).join(' | ') };
  };
  const clickEnter = () => page.evaluate(() => { const b = document.getElementById('enter'); b.form.requestSubmit(b.type === 'submit' ? b : undefined); });
  // Tras un envío con errores del servidor: corrige cada campo según su mensaje (mismo tr / ui-field) y devuelve cuántos
  const fixErrors = () => {
    let n = 0;
    document.querySelectorAll('main p, main span, main div, main font, main li').forEach(e => {
      if (e.children.length > 1) return;
      const m = (e.textContent || '').trim();
      if (!/^※.+(下さい|ください|です|形式|不適切|不正|多すぎ|大きすぎ|未入力)/.test(m) || m.length > 60) return;
      const box = e.closest('tr, .ui-field, dd, li, td') || e.parentElement;
      const els = [...box.querySelectorAll('input[type=text], input:not([type]), input[type=email], input[type=tel], input[type=password], textarea, select')];
      els.forEach(el => {
        const nm = (el.name + ' ' + el.id).toLowerCase();
        if (el.tagName === 'SELECT') { const o = [...el.options].find(o => o.value !== ''); if (o) el.value = o.value; }
        else if (/半角英数/.test(m)) el.value = /pass|pw/.test(nm) ? 'Qa12345678' : 'qa' + (Date.now() % 100000);
        else if (/半角数字|数値|数字/.test(m)) el.value = /tel|phone/.test(nm) ? '0612345678' : /zip|post/.test(nm) ? '5300001' : '1';
        else if (/カタカナ|カナ/.test(m)) el.value = 'キューエー';
        else if (/ひらがな/.test(m)) el.value = 'きゅーえー';
        else if (/形式|不適切|不正/.test(m)) el.value = /mail/.test(nm) ? 'qa-promocion@example.com' : /url|http|link/.test(nm) ? 'https://example.com/' : /tel/.test(nm) ? '06-1234-5678' : /zip|post/.test(nm) ? '530-0001' : /birth|date|ymd|day/.test(nm) ? '2000/01/01' : el.value;
        else if (!el.value) el.value = 'QA-promocion';
        n++;
      });
    });
    return n;
  };
  const submitUntilConfirm = async (label) => {
    let res = await step(label + ' → 確認', null, clickEnter);
    for (let i = 0; i < 3 && /この内容で確認する/.test(res.btns || '') && !/書き直す|戻る.*登録|登録する/.test(res.btns || ''); i++) {
      const n = await page.evaluate(fixErrors);
      if (!n) break;
      res = await step(label + ` → 確認 (reintento ${i + 1}, ${n} campos)`, null, clickEnter);
    }
    return res;
  };
  const out = [];

  // 1) formularios con pantalla de confirmación: rellenar y pulsar #enter
  for (const [label, url] of [
    ['顧客新規登録', '/admin/clientes/create'],
    ['スタッフ新規登録', '/admin/operaciones/staff/create'],
    ['フォローメール新規作成', '/admin/promocion/follow/follow_new'],
    ['自動メール新規作成', '/admin/promocion/auto/auto_new'],
    ['リマインダメール新規作成', '/admin/promocion/reminder/reminder_new'],
    ['フォロー通知新規作成', '/admin/promocion/follow/follow_new?kind=followPush'],
    ['自動通知新規作成', '/admin/promocion/auto/auto_new?kind=autoPush'],
  ]) {
    await page.goto(L + url); await page.waitForTimeout(400);
    const wizard = /promocion/.test(url);
    await page.evaluate(fill, wizard);
    if (wizard) await page.evaluate(() => {
      // follow / reminder: 配信日 (días) en step2_1; auto: un mes y un día (chkbox1 / chkbox2) con step1_1
      const d = document.querySelector('[name=step2_1]'); if (d) d.value = '3';
      const s1 = document.getElementById('step1_1'); if (s1) s1.checked = true;
      for (const c of ['.chkbox1', '.chkbox2']) { const b = document.querySelector(c); if (b) b.checked = true; }
      document.querySelectorAll('textarea').forEach(t => { if (!t.value || t.value === 'QA-promocion') t.value = 'QA-promocion 本文 & <テスト> 50%'; });
    });
    out.push(await submitUntilConfirm(label));
  }

  // 2) 新規メール配信: 条件で検索 → この条件で配信する → メール作成 → 確認
  const clickText = rx => page.evaluate(src => { const b = [...document.querySelectorAll('main input[type=submit], main button, main input[type=button]')].find(b => new RegExp(src).test(b.value || b.textContent)); if (b) b.click(); else throw new Error('sin botón ' + src); }, rx);
  out.push(await step('新規メール配信: 検索', '/admin/promocion/mail_mag/mail_customer_select', () => clickText('この条件で検索する')));
  out.push(await step('新規メール配信: 配信する', null, () => clickText('この条件で配信する')));
  await page.evaluate(() => { const s = document.querySelector('[name=subject], #subject'); if (s && !s.value) s.value = 'QA-promocion 件名'; const t = document.querySelector('textarea[name=body], textarea[name=honbun], #body, textarea'); if (t && !t.value) t.value = 'QA-promocion 本文 & <テスト>'; });
  await page.evaluate(fill);
  out.push(await step('新規メール配信: 確認', null, clickEnter));

  // 3) formularios que graban sin confirmación: enviar vacíos (solo validación)
  for (const [label, url, sel] of [
    ['クーポン新規登録 (vacío)', '/admin/promocion/mycoupon/mycoupon_new', '#send'],
    ['ポイントルール新規 (vacío)', '/admin/promocion/point/point_rules_new', '#send'],
    ['スタンプルール新規 (vacío)', '/admin/promocion/stamp/stamp_rules_new', '#send'],
    ['求人情報新規登録 (vacío)', '/admin/mypage/recruits/create', '#send'],
  ]) {
    await page.goto(L + url); await page.waitForTimeout(400);
    await page.evaluate(() => document.querySelectorAll('main input[type=text], main textarea').forEach(e => { e.value = ''; }));
    out.push(await step(label, null, () => page.evaluate(s => { const b = document.querySelector(s); b.form.requestSubmit(b.type === 'submit' ? b : undefined); }, sel)));
  }
  return JSON.stringify(out, null, 1);
}
