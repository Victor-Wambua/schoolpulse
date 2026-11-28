// Accessibility journeys: axe-core on every key screen/role/viewport/scheme, a keyboard-only walkthrough, and print checks.
import fs from 'node:fs';
import path from 'node:path';
const axeSrc = fs.readFileSync(path.resolve(import.meta.dirname, '../tools/node_modules/axe-core/axe.min.js'), 'utf8');
const TAGS = ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa', 'best-practice'];

export async function runA11y({ browser, BASE, ok, states, sql, art, PW }) {
  const sid = sql("select public_id from students where admission_no='S-0404'");
  const screens = {
    teacher: ['/today', '/attendance', '/marks', '/review', '/cases', '/students/' + sid, '/reports', '/settings'],
    head: ['/dashboard', '/dashboard?tab=cohorts', '/rules', '/setup', '/import', '/reports'],
    counsellor: ['/review', '/cases', '/students'],
    admin: ['/privacy/log', '/requests', '/retention', '/users'],
    guardian: ['/family/home', '/family/progress', '/family/plan', '/family/messages', '/family/permissions'],
  };
  const vps = { '375': { viewport: { width: 375, height: 812 }, isMobile: true, hasTouch: true }, '1280': { viewport: { width: 1280, height: 800 } } };
  let pages = 0; const bad = [];
  for (const [role, urls] of Object.entries(screens)) {
    for (const [w, vp] of Object.entries(vps)) for (const scheme of ['light', 'dark']) {
      const c = await browser.newContext({ ...vp, colorScheme: scheme, storageState: states[role] }); const p = await c.newPage();
      for (const u of urls) {
        await p.goto(BASE + u, { waitUntil: 'networkidle' }); await p.evaluate(axeSrc);
        const r = await p.evaluate((tags) => axe.run(document, { runOnly: { type: 'tag', values: tags }, resultTypes: ['violations'] }), TAGS);
        pages++; for (const v of r.violations) bad.push(`${role} ${w} ${scheme} ${u} ${v.impact} ${v.id} x${v.nodes.length}`);
      }
      await c.close();
    }
  }
  ok(`axe-core: no violations on ${pages} screen renders (5 roles, 375 and 1280 px, light and dark)`, bad.length === 0, bad.slice(0, 8).join(' | '));

  // ---------------- keyboard-only walkthrough (teacher, desktop)
  const c = await browser.newContext({ viewport: { width: 1280, height: 800 }, storageState: states.teacher }); const p = await c.newPage();
  const focusInfo = () => p.evaluate(() => { const e = document.activeElement; const cs = getComputedStyle(e); return { tag: e.tagName, text: (e.textContent || '').trim().slice(0, 30), cls: e.className, inMain: !!e.closest('main'), outline: parseFloat(cs.outlineWidth) > 0 && cs.outlineStyle !== 'none', inDialog: !!e.closest('dialog') }; });
  await p.goto(BASE + '/today');
  await p.keyboard.press('Tab');
  let f = await focusInfo();
  ok('keyboard: first Tab reaches the skip link and it is visible', f.cls.includes('skip') && (await p.locator('.skip').boundingBox()).x >= 0, JSON.stringify(f));
  await p.keyboard.press('Enter'); await p.keyboard.press('Tab');
  f = await focusInfo();
  ok('keyboard: skip link moves focus into the main content', f.inMain, JSON.stringify(f));
  let order = []; for (let i = 0; i < 6; i++) { await p.keyboard.press('Tab'); const x = await focusInfo(); if (x.tag === 'BODY') break; order.push(x); }
  ok('keyboard: every focused control shows a visible focus outline', order.every((x) => x.outline), JSON.stringify(order.filter((x) => !x.outline)));

  await p.goto(`${BASE}/attendance?date=${new Date(Date.now() - 864e5 * ([0, 6].includes(new Date().getDay()) ? 3 : 1)).toISOString().slice(0, 10)}`);
  let hit = false; for (let i = 0; i < 40 && !hit; i++) { await p.keyboard.press('Tab'); hit = (await focusInfo()).cls.split(' ').includes('st'); }
  const before = await p.locator('#count-L').innerText();
  await p.keyboard.press('Enter');
  ok('keyboard: attendance status toggles with Enter and the live count updates', hit && (await p.locator('#count-L').innerText()) !== before, before);
  const top = await p.locator('.rollbar').evaluate((e) => getComputedStyle(e).position);
  ok('attendance: present/late/absent counts bar is sticky while scrolling', top === 'sticky');

  await p.goto(BASE + '/review');
  const rf = p.locator('#rf'); await rf.focus(); const url0 = p.url();
  await p.keyboard.press('R'); await p.waitForTimeout(500);
  ok('keyboard: choosing a rule with the keyboard does not reload the page', p.url() === url0);
  await p.keyboard.press('Enter'); await p.waitForTimeout(600); if (!/rule=/.test(p.url())) await p.keyboard.press('Enter'); await p.waitForURL(/rule=/);
  ok('keyboard: Enter applies the rule filter', /rule=R/.test(p.url()), p.url());
  const opener = p.locator('button[data-dialog^="dis-"]').first(); await opener.focus();
  const openerId = await opener.getAttribute('data-dialog');
  await p.keyboard.press('Enter');
  ok('keyboard: dialog opens and focus moves inside it', (await focusInfo()).inDialog);
  let trapped = true; for (let i = 0; i < 10; i++) { await p.keyboard.press('Tab'); const z = await focusInfo(); if (!z.inDialog && z.tag !== 'BODY') trapped = false; }
  ok('keyboard: Tab never reaches the page behind an open modal dialog', trapped);
  await p.keyboard.press('Escape');
  ok('keyboard: Escape closes the dialog and focus returns to the button that opened it', (await p.locator('dialog[open]').count()) === 0 && (await p.evaluate(() => document.activeElement.getAttribute('data-dialog'))) === openerId);
  await c.close();

  // ---------------- print styles
  const hc = await browser.newContext({ viewport: { width: 794, height: 1123 }, storageState: states.head }); const hp = await hc.newPage();
  for (const u of ['/reports/run?type=attendance&format=html', '/dashboard', '/rules']) {
    await hp.goto(BASE + u, { waitUntil: 'networkidle' }); await hp.emulateMedia({ media: 'print' });
    const r = await hp.evaluate(() => ({ side: getComputedStyle(document.querySelector('.side')).display, tab: getComputedStyle(document.querySelector('.tabbar')).display, banner: getComputedStyle(document.querySelector('.banner')).display, sw: document.documentElement.scrollWidth, iw: innerWidth, bg: getComputedStyle(document.body).backgroundColor }));
    ok(`print: ${u.split('?')[0]} hides navigation, keeps the synthetic-data notice, fits the page`, r.side === 'none' && r.tab === 'none' && r.banner !== 'none' && r.sw <= r.iw + 1 && r.bg === 'rgb(255, 255, 255)', JSON.stringify(r));
  }
  await hc.close();
}
