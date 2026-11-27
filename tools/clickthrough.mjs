import { chromium } from 'playwright';import fs from 'fs';
const exe=process.env.HOME+'/Library/Caches/ms-playwright/chromium-1243/chrome-mac-arm64/Google Chrome for Testing.app/Contents/MacOS/Google Chrome for Testing';
const b=await chromium.launch({executablePath:exe});const res=[],errs=[];
const ok=(n,c,i='')=>{res.push({name:n,pass:!!c,info:String(i)});if(!c)console.log('FAIL',n,i)};
const U='http://localhost:4440/prototype/';
async function run(vn,vp,mob){
 const ctx=await b.newContext({viewport:vp,isMobile:mob,hasTouch:mob,acceptDownloads:true});const p=await ctx.newPage();
 p.on('console',m=>m.type()==='error'&&errs.push(vn+': '+m.text()));p.on('pageerror',e=>errs.push(vn+' PAGEERR '+e.message));
 const T=n=>vn+': '+n;const go=async r=>{await p.goto(U+'#/'+r);await p.waitForTimeout(250)};const txt=async s=>(await p.locator(s).first().textContent())||'';
 const role=async r=>{await p.selectOption('#roleSel',r);await p.waitForTimeout(250)};
 // login
 await go('login');await p.click('button[type=submit]');ok(T('login: invalid email error'),(await txt('[data-e=le]')).includes('valid email'));
 await p.fill('#le','t@kilele.example');await p.fill('#lp','short');await p.click('button[type=submit]');ok(T('login: short password error'),(await txt('[data-e=lp]')).includes('8 characters'));
 await p.fill('#lp','longenough1');await p.selectOption('#lr','head');await p.click('button[type=submit]');ok(T('login: privileged needs MFA'),await p.locator('#lm').isVisible());
 await p.fill('#lm','000000');await p.click('button[type=submit]');ok(T('login: bad MFA'),(await txt('[data-e=lm]')).includes('isn’t right'));
 await p.fill('#lm','123456');await p.click('button[type=submit]');await p.waitForSelector('.kpi,.skel');ok(T('login success -> head dashboard'),p.url().endsWith('#/dashboard'));
 // dashboard
 await p.waitForSelector('.kpi');ok(T('dashboard loads after skeleton'),await p.locator('.kpi').count()===4);
 for(const tb of ['Classes','Subjects','Cohorts']){await p.click(`[role=tab]:has-text("${tb}")`);ok(T('dashboard tab '+tb),await p.locator('.card').count()>0)}
 ok(T('class view has no learner names'),!(await p.locator('main').innerText()).match(/S-04\d\d/));
 // rules edit
 await go('rules');const before=await txt('#rn');await p.fill('#r-R2-pct','99');await p.locator('#r-R2-pct').dispatchEvent('change');ok(T('rule threshold change recalculates'),(await txt('#rn'))!==before,before+' -> '+await txt('#rn'));
 await p.fill('#r-R2-pct','abc');await p.locator('#r-R2-pct').dispatchEvent('change');ok(T('rule validation error'),(await txt('#re-R2-pct')).includes('whole number'));
 await p.fill('#r-R2-pct','90');await p.locator('#r-R2-pct').dispatchEvent('change');
 // import
 await go('import');await p.click('[data-act=sample]');ok(T('import: needs mapping'),await p.locator('[data-act=doimport]').isDisabled());
 const map={ref:'learner_ref',name:'first_name',cls:'class',sub:'subject',mark:'mark',max:'out_of'};for(const k in map)await p.selectOption('#m-'+k,map[k]);
 ok(T('import: validation lists errors (dup, >max, empty)'),(await txt('#impbody')).includes('more than 40')&&(await txt('#impbody')).includes('duplicate'));
 await p.click('[data-act=doimport]',{timeout:4000}).catch(async()=>{console.log(await p.evaluate(()=>{const b=document.querySelector('[data-act=doimport]').getBoundingClientRect(),t=document.querySelector('.tbl-wrap').getBoundingClientRect();return JSON.stringify([b.top,b.bottom,t.top,t.bottom,scrollY,innerHeight,document.activeElement.outerHTML.slice(0,60)])}));await p.screenshot({path:'/tmp/f.png'});process.exit(1)});ok(T('import: success toast'),(await txt('.toast')).includes('simulated'));
 // reports
 await go('reports');const [dl]=await Promise.all([p.waitForEvent('download'),p.click('[data-act=export]')]);ok(T('report CSV downloads'),dl.suggestedFilename().endsWith('.csv'));
 await p.selectOption('#rt','student');await p.click('[data-act=export]');ok(T('student export needs purpose'),(await txt('#rpe')).includes('purpose'));
 // head review all classes + dismiss validation
 await go('review');const n0=await p.locator('.flag').count();ok(T('head sees flags from several classes'),n0>=3,n0);
 await p.click('.flag [data-act=dismiss]');await p.click('#df button[type=submit]');ok(T('dismiss requires reason'),(await txt('#dre')).includes('Choose a reason'));
 await p.selectOption('#dr','Already being handled');await p.click('#df button[type=submit]');await p.waitForTimeout(250);ok(T('dismiss removes + undo toast'),(await p.locator('.flag').count())===n0-1);
 await p.click('.toast [data-act=undo]');await p.waitForTimeout(200);ok(T('undo restores dismissed flag'),(await p.locator('.flag').count())===n0);
 // admin
 await role('admin');await go('privacy');await p.selectOption('#lf','bg');ok(T('access log filter break-glass'),(await p.locator('tbody tr').count())>=1);
 await go('requests');await p.click('[data-act=adv]');ok(T('data request advances'),(await p.locator('.stages span.on').count())>2);
 await go('retention');await p.click('[data-act=retprev]');ok(T('retention preview'),(await txt('#retout')).includes('Simulated'));
 // teacher
 await role('teacher');await go('attendance');
 ok(T('attendance defaults all present'),(await txt('#c-p')).includes('24'));
 await p.click('li:nth-child(4) .st');await p.click('li:nth-child(4) .st');await p.click('li:nth-child(6) .st');await p.waitForTimeout(100);
 ok(T('attendance cycle: 1 absent, 1 late'),(await txt('#c-a')).includes('1')&&(await txt('#c-l')).includes('1'));
 await p.click('[data-act=submitreg]');ok(T('register submitted fast (<30s)'),/Register submitted in (\d+) seconds/.test(await txt('main')) && +(/in (\d+) seconds/.exec(await txt('main'))[1])<30);
 await go('marks');await p.locator('.mark').nth(6).fill('55');ok(T('marks: over-max error'),(await txt('#ge-S-0407')).includes('more than 40'));
 await p.locator('.mark').nth(6).fill('31');await p.keyboard.press('Enter');ok(T('marks: Enter moves next'),await p.evaluate(()=>document.activeElement.dataset.i==='7'));
 await p.click('[data-act=gsubmit]');ok(T('marks: submit blocked with empties'),(await txt('#gerr')).includes('no entry')||(await txt('#gerr')).includes('need fixing'));
 for(const i of await p.locator('.mark').evaluateAll(l=>l.map((x,i)=>x.value?-1:i)))if(i>=0){await p.locator('.mark').nth(i).fill(i%5===0?'ABS':String(20+i%15))}
 await p.click('[data-act=gsubmit]');await p.waitForTimeout(250);ok(T('marks: submit success'),(await txt('main')).includes('Marks submitted'));
 await go('review');ok(T('teacher review: shows rule + threshold'),(await txt('.flag')).includes('Threshold'));
 await go('student/S-0404');ok(T('student page: why + AI panel'),(await p.locator('.ai').count())===1);
 await p.click('[data-act=aidraft]');ok(T('AI draft shows sources + never-send text'),(await p.locator('.src').count())>=2&&(await txt('#aiout')).includes('Nothing is saved or sent'));
 await p.click('[data-act=aigmsg]');await go('today');ok(T('guardian msg draft goes to outbox, not sent'),(await txt('main')).includes('not sent'));
 await go('student/S-0408');await p.click('[data-act=aidraft]');await p.click('[data-act=aigmsg]');ok(T('no-consent guardian blocks AI message'),(await txt('dialog')).includes('No guardian permission'));await p.keyboard.press('Escape');
 await go('student/S-0450');ok(T('unauthorised student record denied + logged'),(await txt('main')).includes('Access denied'));
 await go('student/S-0404');await p.click('[data-act=breakin]');await p.click('#bf button[type=submit]');ok(T('break-glass needs reason'),(await txt('#bre')).includes('10 characters'));await p.fill('#br','Meeting with guardian tomorrow, agreed with DSL');await p.click('#bf button[type=submit]');ok(T('break-glass logged'),await p.evaluate(()=>SPAPP.D.log[0].act.startsWith('Break-glass')));
 await go('case/C-014');await p.click('[data-act=closecase]');await p.click('#xf button[type=submit]');ok(T('close case needs outcome+reason'),(await txt('#xoe')).includes('outcome')&&(await txt('#xre')).includes('15'));
 await p.selectOption('#xo','Goal met');await p.fill('#xr','Attendance back above 95% for four weeks; guardian agrees.');await p.click('#xf button[type=submit]');ok(T('case closes with documented reason'),(await txt('main')).includes('Goal met'));
 await go('cases');await p.click('[data-act=note]').catch(()=>{});
 await go('today');await p.click('[data-act=note]');await p.click('#nf button[type=submit]');ok(T('note validation'),(await txt('#nxe')).includes('few words'));await p.fill('#nx','Spoke with learner about homework routine.');await p.click('#nf button[type=submit]');ok(T('note saved'),(await txt('.toast')).includes('Note saved'));
 await go('review');await p.click('.flag [data-act=startcase]');await p.click('#cf button[type=submit]');ok(T('new case validation'),(await txt('#cge')).includes('10'));await p.fill('#cg','Weekly check-in and catch-up plan.');await p.click('#cf button[type=submit]');ok(T('new case created'),(await txt('.toast')).includes('created'));
 await p.click('[data-act=bell]');ok(T('notifications dialog'),(await txt('dialog')).includes('Notifications'));await p.keyboard.press('Escape');
 // guardian
 await role('guardian');await go('home');ok(T('guardian home plain language bands'),(await txt('main')).includes('expected level')||(await txt('main')).includes('Band'));
 await p.click('[data-act=lang][data-l=sw]');ok(T('guardian Swahili toggle'),(await txt('main')).includes('Habari'));
 ok(T('guardian does not see rule flags'),!(await p.locator('main').innerText()).match(/Rule R\d|may need support/i));
 await go('messages');await p.click('#gm button[type=submit]');ok(T('guardian message validation'),(await txt('#gte')).length>0);await p.fill('#gt','Habari mwalimu, asante kwa msaada.');await p.click('#gm button[type=submit]');ok(T('guardian message sent'),(await txt('main')).includes('Habari mwalimu'));
 await go('permissions');await p.click('#p-sms');ok(T('permission change logged'),await p.evaluate(()=>SPAPP.D.log[0].act.includes('permission')));
 await p.click('[data-act=gexport]');ok(T('guardian export request'),(await txt('.toast')).length>0);
 // states/settings
 await go('settings');await p.selectOption('#th','dark');ok(T('theme toggle'),await p.evaluate(()=>document.documentElement.dataset.theme==='dark'));await p.selectOption('#th','light');
 await go('states');ok(T('states page'),(await p.locator('.skel').count())>0);
 if(mob){await role('teacher');await go('today');ok(T('mobile: bottom tab bar visible, sidebar hidden'),await p.locator('.tabbar').isVisible()&&!(await p.locator('.side').isVisible()));
  const ov=await p.evaluate(()=>document.documentElement.scrollWidth>innerWidth+1);ok(T('mobile: no horizontal overflow on today'),!ov);
  for(const r of ['attendance','marks','review','student/S-0404','cases']){await go(r);const o=await p.evaluate(()=>document.documentElement.scrollWidth>innerWidth+1);ok(T('mobile no overflow '+r),!o)}
  const small=await p.evaluate(()=>{go=null;return [...document.querySelectorAll('button,a.btn,.st,input')].filter(e=>e.offsetParent&&(e.getBoundingClientRect().height<36)).length});ok(T('mobile: interactive controls on last screen >=36px tall'),small===0,small);}
 await ctx.close();}
await run('desktop',{width:1440,height:900},false);await run('mobile',{width:390,height:844},true);
await b.close();
const pass=res.filter(r=>r.pass).length;console.log(`checks: ${pass}/${res.length} passed; console errors: ${errs.length}`);errs.forEach(e=>console.log(' ERR',e));
fs.writeFileSync('../design/screenshots/clickthrough-results.json',JSON.stringify({passed:pass,total:res.length,consoleErrors:errs,results:res},null,1));
