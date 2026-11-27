import { chromium } from 'playwright';import fs from 'fs';
const exe=process.env.HOME+'/Library/Caches/ms-playwright/chromium-1243/chrome-mac-arm64/Google Chrome for Testing.app/Contents/MacOS/Google Chrome for Testing';
const b=await chromium.launch({executablePath:exe});
const R=[['teacher','today'],['teacher','attendance'],['teacher','marks'],['teacher','review'],['teacher','student/S-0404'],['teacher','cases'],['teacher','case/C-014'],['head','dashboard'],['head','rules'],['head','import'],['head','reports'],['head','setup'],['guardian','home'],['guardian','permissions'],['admin','privacy'],['admin','requests'],['admin','retention'],['teacher','states'],['teacher','login']];
const only=process.argv[2];
for(const [scheme,vn,w,h,mob] of [['light','desktop',1440,900,false],['light','mobile',390,844,true],['dark','desktop',1440,900,false],['dark','mobile',390,844,true]]){
 const ctx=await b.newContext({viewport:{width:w,height:h},isMobile:mob,hasTouch:mob,colorScheme:scheme,deviceScaleFactor:1});const p=await ctx.newPage();
 for(const [role,r] of R){ if(only&&!r.includes(only))continue;
  await p.goto('http://localhost:4440/prototype/#/'+r);await p.evaluate(x=>{document.getElementById('roleSel').value=x;document.getElementById('roleSel').dispatchEvent(new Event('change',{bubbles:true}))},role);await p.goto('http://localhost:4440/prototype/#/'+r);await p.waitForTimeout(700);
  await p.screenshot({path:`../design/screenshots/${scheme}-${vn}-${r.replace('/','-')}.png`,fullPage:vn==='mobile'?false:false});}
 await ctx.close();}
await b.close();
