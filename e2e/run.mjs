// Browser end-to-end journeys against the real app and a freshly seeded SYNTHETIC database.
// Usage: node e2e/run.mjs        (starts and stops its own server on port 4440; see e2e/README in docs/TESTING.md)
import { chromium } from '../tools/node_modules/playwright/index.mjs';
import { execFileSync, spawn } from 'node:child_process';
import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import { runA11y } from './a11y.mjs';

const root = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '..');
const PORT = 4440;
const BASE = `http://127.0.0.1:${PORT}`;
const DB = path.join(root, 'database', 'e2e.sqlite');
const SHOTS = path.join(root, 'docs', 'screenshots');
const PW = process.env.DEMO_PASSWORD || 'demo-only-change-me-12';
const env = { ...process.env, DB_CONNECTION: 'sqlite', DB_DATABASE: DB, APP_ENV: 'local', APP_MODE: 'demo', APP_URL: BASE, SESSION_DRIVER: 'file', CACHE_STORE: 'file', DEMO_PASSWORD: PW, PHP_CLI_SERVER_WORKERS: '4' };
const macCache = process.env.HOME + '/Library/Caches/ms-playwright/chromium-1243/chrome-mac-arm64/Google Chrome for Testing.app/Contents/MacOS/Google Chrome for Testing';
const exe = process.env.CHROMIUM || (fs.existsSync(macCache) ? macCache : chromium.executablePath());

const states = {};
const results = [];
const consoleErrors = [];
const ok = (name, cond, info = '') => { results.push({ name, pass: !!cond, info: String(info) }); console.log(cond ? 'PASS' : 'FAIL', name, cond ? '' : info); };
const art = (...a) => execFileSync('php', ['artisan', ...a], { cwd: root, env, encoding: 'utf8' }).trim();
const sql = (q) => execFileSync('sqlite3', [DB, q], { encoding: 'utf8' }).trim();

fs.mkdirSync(SHOTS, { recursive: true });
try { fs.unlinkSync(DB); } catch (e) { /* none */ }
fs.writeFileSync(DB, '');
art('migrate:fresh', '--seed', '--force');
art('cache:clear');
// `artisan serve` does not forward DB_* variables, so run PHP's built-in server directly with the e2e environment
const server = spawn('php', ['-S', `127.0.0.1:${PORT}`, path.join(root, 'vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php')], { cwd: path.join(root, 'public'), env, stdio: 'ignore' });
await new Promise((r) => setTimeout(r, 2500));

const browser = await chromium.launch({ executablePath: exe });
const lastWeekday = (() => { const d = new Date(); while (d.getDay() === 0 || d.getDay() === 6) d.setDate(d.getDate() - 1); return d.toISOString().slice(0, 10); })();
const todayStr = new Date().toISOString().slice(0, 10);

async function ctx(mobile, scheme = 'light', storageState = undefined) {
  const c = await browser.newContext({
    ...(mobile
      ? { viewport: { width: 390, height: 844 }, isMobile: true, hasTouch: true, deviceScaleFactor: 2, colorScheme: scheme }
      : { viewport: { width: 1280, height: 800 }, colorScheme: scheme }),
    ...(storageState ? { storageState } : {}),
  });
  const p = await c.newPage();
  p.on('console', (m) => { if (m.type() === 'error' && !/Failed to load resource/.test(m.text())) consoleErrors.push(m.text()); });
  p.on('pageerror', (e) => consoleErrors.push('PAGEERROR ' + e.message));
  return [c, p];
}

async function login(p, email, mfa = true) {
  await p.goto(BASE + '/login');
  await p.fill('#email', email);
  await p.fill('#password', PW);
  await p.click('button[type=submit]');
  if (mfa) {
    await p.waitForURL('**/mfa');
    await p.fill('#code', art('schoolpulse:demo-code', email));
    await p.click('button:has-text("Verify")');
  }
  await p.waitForLoadState('networkidle');
}

const noHScroll = async (p, label) => {
  const [sw, iw] = await p.evaluate(() => [document.documentElement.scrollWidth, window.innerWidth]);
  ok(`mobile: no horizontal page scroll on ${label}`, sw <= iw + 1, `scrollWidth ${sw} > ${iw}`);
};
const shot = (p, name) => p.screenshot({ path: path.join(SHOTS, name + '.png'), fullPage: false });

try {
  // ------------------------------------------------------------------ J1 teacher on a phone: attendance -> marks
  let [c, p] = await ctx(true);
  const t0 = Date.now();
  await login(p, 'mwangi@kilele.test');
  const mwState = await c.storageState();
  ok('teacher (phone): signs in with password + TOTP and lands on Today', p.url().endsWith('/today'), p.url());
  await shot(p, 'light-mobile-today');
  await noHScroll(p, 'Today');
  ok('mobile: bottom tab bar visible, sidebar hidden', (await p.locator('.tabbar').isVisible()) && !(await p.locator('.side').isVisible()));
  const timeStart = Date.now();
  await p.goto(`${BASE}/attendance?date=${lastWeekday}`);
  await p.waitForSelector('#register .st');
  await shot(p, 'light-mobile-attendance');
  await noHScroll(p, 'Attendance');
  await p.click('#all-present');
  const btns = p.locator('#register .st');
  await btns.nth(2).click(); // Late
  await btns.nth(3).click(); await btns.nth(3).click(); // Absent
  const counts = await p.locator('.small[aria-live]').innerText();
  ok('attendance: live counts update (1 late, 1 absent)', /1 late/.test(counts) && /1 absent/.test(counts), counts);
  await p.click('button:has-text("Submit register")');
  await p.waitForSelector('.callout.ok');
  const secs = (Date.now() - timeStart) / 1000;
  ok('attendance: register taken and submitted in under 30 s (phone viewport, scripted taps)', secs < 30, secs + ' s');
  ok('attendance: confirmation mentions guardian consent rule', (await p.locator('.callout.ok').first().innerText()).includes('only where they agreed'));
  const absentSaved = sql(`select count(*) from attendance_records r join attendance_registers g on g.id=r.attendance_register_id where g.date='${lastWeekday}' and r.status in ('A','L') and g.school_class_id=1`);
  ok('attendance: persisted in the database', Number(absentSaved) >= 2, absentSaved);

  // marks: new Science assessment, number-pad flow, validation, ABS
  await p.goto(BASE + '/marks');
  await shot(p, 'light-mobile-marks-list');
  await p.selectOption('#c', { label: 'Grade 8 East' });
  await p.selectOption('#s', { label: 'Integrated Science' });
  await p.fill('#n', 'Science test 4 (e2e)');
  await p.fill('#m', '50');
  await p.fill('#d', lastWeekday);
  await p.click('button:has-text("Create")');
  await p.waitForSelector('#markgrid');
  await noHScroll(p, 'Marks grid');
  const inputs = p.locator('input.mark');
  const n = await inputs.count();
  await inputs.first().focus();
  await p.keyboard.type('55'); // over max
  ok('marks: out-of-range value shows an inline error', (await p.locator('#markgrid .err').first().innerText()).includes('Cannot be more than 50'));
  await inputs.first().fill('31'); await p.keyboard.press('Enter');
  ok('marks: Enter moves to the next learner', (await p.evaluate(() => document.activeElement?.classList.contains('mark'))) && (await p.evaluate(() => document.activeElement !== document.querySelectorAll('input.mark')[0])));
  const rows = p.locator('#markgrid tbody tr');
  for (let i = 1; i < n; i++) {
    const adm = (await rows.nth(i).locator('.muted').innerText()).trim();
    const v = adm === 'S-0406' ? '5' : adm === 'S-0409' ? 'ABS' : String(25 + (i % 20));
    await rows.nth(i).locator('input.mark').fill(v);
  }
  await shot(p, 'light-mobile-marks');
  await p.click('#gsubmit');
  await p.waitForSelector('.callout.ok');
  ok('marks: submitted; flags recalculated message shown', (await p.locator('.callout.ok').first().innerText()).includes('Flags were recalculated'));

  // flag appears with explanation
  await p.goto(BASE + '/review?rule=R3');
  await shot(p, 'light-mobile-review');
  await noHScroll(p, 'To review');
  const card = p.locator('.flag', { hasText: 'Integrated Science' }).filter({ hasText: 'S-0406' }).first();
  const hasFlag = (await p.locator('.flag').count()) > 0 && (await p.content()).includes('Integrated Science: latest result 10%');
  ok('flag appears for the learner with the rule, data points and threshold explanation', hasFlag && (await p.content()).includes('Threshold set by school') && (await p.content()).includes('Rule version 1'));
  ok('flag wording: "May need support", never "at risk"', (await p.content()).includes('May need support') && !/at risk|failing|problem student/i.test(await p.locator('main').innerText()));

  // dismissal needs a reason; then dismiss
  const dismissTarget = p.locator('.flag').first();
  await dismissTarget.locator('button:has-text("Dismiss with reason")').click();
  await p.selectOption('dialog[open] select[name=reason]', 'Other');
  await p.fill('dialog[open] input[name=detail]', 'abc');
  await p.click('dialog[open] button:has-text("Dismiss")');
  ok('dismissal: "Other" with <5 characters is refused', (await p.locator('.callout.bad').count()) > 0);
  const before = await p.locator('.flag').count();
  await p.locator('.flag').first().locator('button:has-text("Dismiss with reason")').click();
  await p.selectOption('dialog[open] select[name=reason]', 'Data error');
  await p.click('dialog[open] button:has-text("Dismiss")');
  await p.waitForLoadState('networkidle');
  ok('dismissal: with a reason it is recorded and removed from the list', (await p.locator('.flag').count()) === before - 1);
  ok('dismissal recorded with reason in the database', Number(sql("select count(*) from flags where status='dismissed' and dismissed_reason='Data error'")) === 1, sql("select status, dismissed_reason, count(*) from flags where status='dismissed' group by 1,2"));

  // teacher: other class learner -> denied -> break-glass
  const otherPid = sql("select public_id from students where admission_no='S-0450'"); // Grade 7 East
  const resp = await p.goto(`${BASE}/students/${otherPid}`);
  ok('object-level scope: teacher opening another class learner gets 403 "Access denied"', resp.status() === 403 && (await p.content()).includes('Access denied'), resp.status() + ' ' + otherPid + ' ' + (await p.locator('main').innerText()).slice(0, 200));
  ok('denied page does not reveal the learner name or number', !(await p.content()).includes('S-0450'));
  await shot(p, 'light-mobile-denied');
  await p.click('button:has-text("Break-glass access")');
  await p.fill('dialog[open] textarea[name=reason]', 'Safeguarding concern raised by another teacher today');
  await p.click('dialog[open] button:has-text("Open record for 60 minutes")');
  await p.waitForLoadState('networkidle');
  ok('break-glass: with a recorded reason the record opens and a warning explains it is reviewed', (await p.locator('.callout.warn').first().innerText()).includes('Break-glass access granted'));
  ok('break-glass recorded in the access log', Number(sql("select count(*) from access_logs where break_glass=1 and action like 'break_glass.record' and reason like 'Safeguarding concern%'")) === 1);
  await c.close();

  // ------------------------------------------------------------------ J2 counsellor on desktop: case lifecycle
  [c, p] = await ctx(false);
  await login(p, 'counsellor@kilele.test'); states.counsellor = await c.storageState();
  ok('counsellor: signs in with TOTP', p.url().includes('/review'), p.url());
  await p.goto(BASE + '/review?rule=R3');
  await shot(p, 'light-desktop-review');
  const sciFlag = p.locator('.flag', { hasText: 'S-0406' }).or(p.locator('.flag').filter({ hasText: 'Integrated Science' })).first();
  ok('counsellor sees the flag raised by the marks entry', (await p.locator('.flag').count()) > 0);
  await p.locator('.flag').first().locator('button:has-text("Start support case")').click();
  await p.fill('dialog[open] textarea[name=goal]', 'Find out why the science result dropped and offer a catch-up plan.');
  await p.click('dialog[open] button:has-text("Create case")');
  await p.waitForURL('**/cases/**');
  ok('case opened with goal, owner and a first review date', (await p.content()).includes('Find out why the science result dropped'));
  await shot(p, 'light-desktop-case');
  await p.fill('#ab', 'Spoke with the learner; agreed a weekly catch-up slot.');
  await p.click('button:has-text("Add to timeline")');
  ok('case: action recorded on the timeline', (await p.content()).includes('weekly catch-up slot'));
  const newReview = new Date(Date.now() + 21 * 864e5).toISOString().slice(0, 10);
  await p.fill('#rv', newReview);
  await p.click('button:has-text("Save")');
  ok('case: review date changed', (await p.inputValue('#rv')) === newReview);
  await p.fill('#cr', 'short');
  ok('case closure: the form also blocks a short reason in the browser', await p.evaluate(() => document.querySelector('#cr').validity.tooShort));
  await p.evaluate(() => { document.querySelector('#cr').closest('form').noValidate = true; }); // exercise the server-side rule too
  await p.click('button:has-text("Close case")');
  ok('case closure: reason shorter than 15 characters is refused', (await p.locator('.callout.bad').count()) > 0);
  await p.selectOption('#oc', 'improved');
  await p.fill('#cr', 'The next two results are back at the expected level.');
  await p.click('button:has-text("Close case")');
  ok('case closed with outcome and documented reason; remains readable', (await p.content()).includes('Closed') && (await p.content()).includes('back at the expected level'));
  const caseUrl = p.url();
  const resp2 = await p.goto(caseUrl);
  ok('closed case is read-only (no action form)', (await p.locator('#ab').count()) === 0 && resp2.status() === 200);
  // restricted notes: counsellor can read; check the learner page
  const absentPid = sql("select public_id from students where admission_no='S-0404'");
  await p.goto(`${BASE}/students/${absentPid}`);
  ok('counsellor reads the restricted safeguarding note', (await p.content()).includes('SYNTHETIC restricted note'));
  await shot(p, 'light-desktop-student');
  await c.close();

  // ------------------------------------------------------------------ J3 guardian on a phone: own child only
  [c, p] = await ctx(true);
  await login(p, 'guardian1@kilele.test', false); states.guardian = await c.storageState();
  ok('guardian: signs in without TOTP and lands on the family home', p.url().endsWith('/family/home'), p.url());
  await shot(p, 'light-mobile-home');
  await noHScroll(p, 'Guardian home');
  const ownName = sql("select first_name from students where admission_no='S-0402'");
  ok('guardian: sees own child by first name only', (await p.locator('main').innerText()).includes(ownName), ownName);
  await p.goto(BASE + '/family/progress');
  await shot(p, 'light-mobile-progress');
  const prog = await p.locator('main').innerText();
  ok('guardian progress: bands in plain words, no rank, no rule flags', /Band \d/.test(prog) && !/rank|may need support|R[1-6]\b/i.test(prog));
  await p.goto(BASE + '/family/permissions');
  await shot(p, 'light-mobile-permissions');
  await noHScroll(p, 'Permissions');
  const others = sql("select public_id from students where admission_no='S-0404'");
  const own = sql("select public_id from students where admission_no='S-0402'");
  const denied = await p.goto(`${BASE}/family/home?child=${others}`);
  ok('guardian cross-child denial: another child by id returns 404', denied.status() === 404);
  const staffDenied = await p.goto(`${BASE}/students/${own}`);
  ok('guardian cannot open the staff learner record (403)', staffDenied.status() === 403);
  for (const u of ['/review', '/cases', '/reports', '/privacy/log']) {
    const r = await p.goto(BASE + u);
    ok(`guardian cannot open ${u}`, r.status() === 403);
  }
  await p.goto(BASE + '/family/home');
  await p.selectOption('#lc', 'sw');
  await p.waitForLoadState('networkidle');
  ok('guardian: Kiswahili view flags the draft translation as needing native review', (await p.content()).includes('inahitaji ukaguzi'));
  await shot(p, 'light-mobile-home-sw');
  await p.selectOption('#lc', 'en');
  await c.close();

  // ------------------------------------------------------------------ J4 head on desktop: dashboard, rules, reports
  [c, p] = await ctx(false);
  await login(p, 'head@kilele.test'); states.head = await c.storageState();
  ok('head: lands on dashboard', p.url().endsWith('/dashboard'));
  await shot(p, 'light-desktop-dashboard');
  ok('dashboard: aggregates only, no learner names', !/Imani|Kamau|Zawadi|Baraka|Neema/.test(await p.locator('main').innerText()));
  await p.goto(BASE + '/rules');
  await shot(p, 'light-desktop-rules');
  await p.fill('#r-R2-pct', '95');
  await p.click('#r-R2-pct >> xpath=ancestor::form >> button:has-text("Preview effect")');
  ok('rules: preview shows effect without saving', (await p.content()).includes('would suggest a review for'));
  await p.goto(BASE + '/reports');
  await shot(p, 'light-desktop-reports');
  const [dl] = await Promise.all([p.waitForEvent('download'), p.goto(`${BASE}/reports/run?type=attendance&format=csv`).catch(() => {})]);
  const csv = fs.readFileSync(await dl.path(), 'utf8');
  ok('reports: CSV download carries the reproducibility checksum', csv.includes('# Checksum (sha256'));
  await p.goto(BASE + '/setup');
  await shot(p, 'light-desktop-setup');
  ok('setup: grading scheme is labelled as an example, not official', (await p.content()).includes('EXAMPLE scheme'));
  await c.close();

  // ------------------------------------------------------------------ J5 DPO: access log shows the break-glass
  [c, p] = await ctx(false);
  await login(p, 'admin@kilele.test'); states.admin = await c.storageState();
  await p.goto(BASE + '/privacy/log?f=break_glass');
  await shot(p, 'light-desktop-privacy');
  ok('DPO: access log lists the break-glass entry with its reason', (await p.content()).includes('Safeguarding concern raised by another teacher today'));
  ok('DPO: access log shows admission numbers, not learner names', !/Imani|Kamau/.test(await p.locator('main').innerText()));
  const r3 = await p.goto(`${BASE}/students/${absentPid}`);
  ok('DPO cannot open learner records', r3.status() === 403);
  await p.goto(BASE + '/retention');
  await shot(p, 'light-desktop-retention');
  await c.close();

  // ------------------------------------------------------------------ extra screens + dark mode captures
  states.teacher = mwState;
  [c, p] = await ctx(false, 'dark', mwState); // reuse the signed-in session: a TOTP code can only be used once
  for (const [u, n] of [['/today', 'today'], ['/review', 'review'], [`/students/${absentPid}`, 'student'], ['/cases', 'cases'], ['/attendance?date=' + lastWeekday, 'attendance']]) {
    await p.goto(BASE + u); await shot(p, `dark-desktop-${n}`);
  }
  await c.close();
  [c, p] = await ctx(false, 'light', mwState);
  for (const [u, n] of [['/today', 'today'], ['/attendance?date=' + lastWeekday, 'attendance'], ['/cases', 'cases'], [`/students/${absentPid}`, 'student-planted']]) {
    await p.goto(BASE + u); await shot(p, `light-desktop-${n}`);
  }
  await c.close();
  [c, p] = await ctx(true);
  await p.goto(BASE + '/login'); await shot(p, 'light-mobile-login'); await noHScroll(p, 'Login');
  await c.close();
  [c, p] = await ctx(true, 'light', mwState);
  for (const [u, n] of [[`/students/${absentPid}`, 'student'], ['/cases', 'cases']]) {
    await p.goto(BASE + u); await shot(p, `light-mobile-${n}`); await noHScroll(p, n);
  }
  await c.close();

  await runA11y({ browser, BASE, ok, states, sql, art, PW });

  // ------------------------------------------------------------------ CSRF and headers (real HTTP)
  const noToken = await fetch(`${BASE}/login`, { method: 'POST', headers: { 'Content-Type': 'application/x-www-form-urlencoded' }, body: 'email=a@b.test&password=x' });
  ok('CSRF: a POST without a token is rejected (419)', noToken.status === 419, noToken.status);
  const home = await fetch(BASE + '/login');
  ok('headers: CSP and X-Frame-Options present, no external hosts in CSP', home.headers.get('content-security-policy')?.includes("default-src 'self'") && home.headers.get('x-frame-options') === 'DENY' && !/https?:\/\/(?!127)/.test(home.headers.get('content-security-policy') || ''));
  ok('health endpoint responds', (await (await fetch(BASE + '/health')).json()).status === 'ok');
  ok('no console errors in any browser session', consoleErrors.length === 0, consoleErrors.join(' | '));
} catch (e) {
  ok('e2e run completed without an exception', false, e.stack || e);
} finally {
  await browser.close();
  server.kill();
  fs.writeFileSync(path.join(root, 'docs', 'e2e-results.json'), JSON.stringify({ ran_at: new Date().toISOString(), passed: results.filter((r) => r.pass).length, failed: results.filter((r) => !r.pass).length, results, console_errors: consoleErrors }, null, 1));
  try { fs.unlinkSync(DB); } catch (e) { /* ignore */ }
  const failed = results.filter((r) => !r.pass).length;
  console.log(`\nE2E: ${results.length - failed}/${results.length} checks passed`);
  process.exit(failed ? 1 : 0);
}
