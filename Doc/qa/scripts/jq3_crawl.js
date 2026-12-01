async (page) => {
  // S3, auditoría jQuery 3: abre cada pantalla GET de admin/ (lista en page.context().__jq3urls) y junta, por pantalla,
  // jQuery.migrateWarnings (Migrate 3.5 los guarda aunque esté silenciado), los avisos «JQMIGRATE (legacy)» de la capa
  // del CRM y los errores de JS. No envía formularios.
  const L = 'http://localhost:18083';
  const urls = page.context().__jq3urls || [];
  await page.context().addInitScript(() => { window.alert = () => {}; window.confirm = () => false; window.prompt = () => null; window.print = () => {}; window.open = () => null; });
  page.removeAllListeners('dialog');
  page.on('dialog', d => d.dismiss().catch(() => {}));
  await page.goto(L + '/system/logout.php').catch(() => {});
  await page.goto(L + '/system/login.php');
  await page.fill('[name=admin_id]', 'master');
  await page.fill('[name=admin_pass]', '12345678');
  await Promise.all([page.waitForNavigation({ timeout: 15000 }).catch(() => {}), page.evaluate(() => document.querySelector('form').requestSubmit())]);
  const out = [];
  for (const u of urls) {
    const errs = [], legacy = [];
    const onE = e => errs.push(String(e.message).split('\n')[0].slice(0, 160));
    const onC = m => {
      const t = m.text();
      if (m.type() === 'error' && !/Failed to load resource/.test(t)) errs.push('console: ' + t.slice(0, 160));
      if (/JQMIGRATE \(legacy\)/.test(t)) legacy.push(t.replace('JQMIGRATE (legacy): ', '').slice(0, 120));
    };
    page.on('pageerror', onE); page.on('console', onC);
    let status = '?', mig = [];
    try {
      const r = await page.goto(L + u, { waitUntil: 'load', timeout: 25000 });
      status = r ? r.status() : '?';
      await page.waitForTimeout(700);
      mig = await page.evaluate(() => (window.jQuery && jQuery.migrateWarnings ? [...new Set(jQuery.migrateWarnings.map(w => String(w).slice(0, 140)))] : []));
    } catch (e) { status = 'ERR ' + e.message.split('\n')[0].slice(0, 80); }
    page.off('pageerror', onE); page.off('console', onC);
    if (mig.length || legacy.length || errs.length || status !== 200) out.push({ u, status, mig, legacy: [...new Set(legacy)], errs: [...new Set(errs)].slice(0, 4) });
  }
  return JSON.stringify({ n: urls.length, problems: out });
}
