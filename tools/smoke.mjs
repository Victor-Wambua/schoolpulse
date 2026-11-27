import { chromium } from 'playwright';
const exe=process.env.HOME+'/Library/Caches/ms-playwright/chromium-1243/chrome-mac-arm64/Google Chrome for Testing.app/Contents/MacOS/Google Chrome for Testing';
const b=await chromium.launch({executablePath:exe});const p=await b.newPage();const errs=[];
p.on('console',m=>m.type()==='error'&&errs.push(m.text()));p.on('pageerror',e=>errs.push('PAGE '+e.message));
for(const r of ['teacher','today','attendance','marks','review','cases','case/C-014','student/S-0404','student/S-0450','dashboard','reports','import','rules','setup','home','progress','support','messages','permissions','privacy','requests','retention','users','settings','states','login']){
 await p.goto('http://localhost:4440/prototype/#/'+r);await p.waitForTimeout(700);}
console.log(errs.length?errs:'no errors');
const n=await p.evaluate(()=>{const D=SPAPP.D;return D.students.filter(s=>D.flags(s.id).length).map(s=>s.id+':'+D.flags(s.id).map(f=>f.rule).join('/')).join(' ')});console.log(n);
await b.close();
