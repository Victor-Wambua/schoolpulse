/* SchoolPulse prototype fixtures — ALL SYNTHETIC. Fictional school, invented names, generated deterministically. No real children. */
(function(){
function rng(seed){return function(){seed|=0;seed=seed+0x6D2B79F5|0;let t=Math.imul(seed^seed>>>15,1|seed);t=t+Math.imul(t^t>>>7,61|t)^t;return((t^t>>>14)>>>0)/4294967296}}
const R=rng(20260611);
const D={};
D.school={name:'Kilele Junior School',tag:'Fictional school — synthetic demonstration data',term:'Term 2, 2026',year:'2026'};
D.DAYS=29; // school days elapsed incl. today (index 28 = today, Thu 11 Jun 2026, synthetic)
D.dayLabel=i=>{const d=new Date(Date.UTC(2026,4,4));let n=i;while(n>0){d.setUTCDate(d.getUTCDate()+1);if(d.getUTCDay()%6!==0)n--;}return d.toUTCString().slice(0,11).replace(',','')};
D.subjects=[{id:'ENG',n:'English'},{id:'KIS',n:'Kiswahili'},{id:'MAT',n:'Mathematics'},{id:'SCI',n:'Integrated Science'},{id:'SOC',n:'Social Studies'},{id:'ART',n:'Creative Arts'}];
D.bands=[{label:'Band 4',min:75,txt:'Working well beyond the expected level'},{label:'Band 3',min:50,txt:'Working at the expected level'},{label:'Band 2',min:30,txt:'Getting close to the expected level'},{label:'Band 1',min:0,txt:'Needs more support to reach the expected level'}];
D.bandFor=p=>D.bands.find(b=>p>=b.min);
D.classes=[{id:'G8E',n:'Grade 8 East',grade:8,size:24,teacher:'T-01'},{id:'G8W',n:'Grade 8 West',grade:8,size:22,teacher:'T-02'},{id:'G7E',n:'Grade 7 East',grade:7,size:24,teacher:'T-03'},{id:'G9E',n:'Grade 9 East',grade:9,size:22,teacher:'T-04'}];
D.staff=[{id:'T-01',n:'Ms A. Mwangi',role:'Teacher',mfa:false},{id:'T-02',n:'Mr J. Otieno',role:'Teacher',mfa:false},{id:'T-03',n:'Ms R. Chebet',role:'Teacher',mfa:false},{id:'T-04',n:'Mr P. Njoroge',role:'Teacher',mfa:false},{id:'H-01',n:'Mrs L. Kamau',role:'Head teacher',mfa:true},{id:'H-02',n:'Mr D. Wekesa',role:'Deputy head',mfa:true},{id:'C-01',n:'Ms S. Abdi',role:'Counsellor / DSL',mfa:true},{id:'A-01',n:'Mr B. Mutiso',role:'School admin / DPO contact',mfa:true}];
const FN=['Amani','Imani','Baraka','Zawadi','Neema','Tumaini','Jabali','Pendo','Subira','Furaha','Kamau','Wanjiku','Otieno','Achieng','Chebet','Kiprop','Nyambura','Mwende','Juma','Halima','Zuri','Tau','Sauti','Rehema','Ayana','Kito','Lulu','Dalila','Fadhili','Nuru','Mosi','Asha','Bahati','Karanja','Faraja','Jelani','Wambui','Kioko','Makena','Sudi','Tendai','Uchi','Yaro','Zola','Ebo','Idi','Oki','Ula','Eshe','Dini','Gathoni','Haki','Kesi','Lemi','Maji','Njeri','Pili','Riziki','Siku','Tuli','Vuli','Wazi','Aza','Bora','Chuki','Dau','Fili','Gumu','Hema','Jua','Kali','Lala','Moto','Nzuri','Pole','Rafiki','Sasa','Tamu','Upya','Vizuri','Wema','Yote'];
const LN='ABCDEGHJKLMNOPRSTWZ';
D.students=[];let fi=0,sid=401;
for(const c of D.classes){for(let i=0;i<c.size;i++){D.students.push({id:'S-0'+(sid++),cls:c.id,first:FN[fi%FN.length],last:LN[(fi*7)%LN.length]+'.',idx:i});fi++;}}
D.byId=Object.fromEntries(D.students.map(s=>[s.id,s]));
D.name=s=>s.first+' '+s.last;
// Story students (all in Grade 8 East)
const E=D.students.filter(s=>s.cls==='G8E');
D.story={absent:E[3],decline:E[7],missed:E[11],lowatt:E[15],quiet:E[19]};
D.story.absent.first='Imani';D.story.decline.first='Kamau';D.story.missed.first='Zawadi';D.story.lowatt.first='Baraka';D.story.quiet.first='Neema';
D.guardianChild=E[1]; D.guardianChild.first='Amani'; D.guardianChild.last='K.';
// Attendance: codes P present, L late, A absent-unexcused, E absent-excused
D.att={};
for(const s of D.students){const a=[];for(let d=0;d<D.DAYS-1;d++){const r=R();a.push(r<.012?'A':r<.03?'E':r<.07?'L':'P');}D.att[s.id]=a;}
const setAtt=(s,spec)=>{spec.forEach(([d,c])=>D.att[s.id][d]=c)};
setAtt(D.story.absent,[[19,'A'],[21,'A'],[22,'A'],[25,'A'],[26,'L']]);
for(let d=0;d<28;d++){ if([2,4,6,9,11,14,17,23].includes(d)) D.att[D.story.lowatt.id][d]='A'; }
D.att[D.guardianChild.id]=D.att[D.guardianChild.id].map((c,i)=>i===9?'A':i===15?'E':c==='A'?'P':c);
// Assessments (Term 2)
D.assess=[
 {id:'a1',subj:'MAT',n:'Maths CAT 1',wk:2,max:40},{id:'a2',subj:'ENG',n:'English comprehension',wk:2,max:30},
 {id:'a3',subj:'SCI',n:'Science practical 1',wk:3,max:50},{id:'a4',subj:'KIS',n:'Kiswahili insha',wk:3,max:30},
 {id:'a5',subj:'MAT',n:'Maths CAT 2',wk:4,max:40},{id:'a6',subj:'SOC',n:'Social Studies quiz',wk:4,max:20},
 {id:'a7',subj:'ENG',n:'English essay',wk:5,max:30},{id:'a8',subj:'SCI',n:'Science test 2',wk:5,max:50},
 {id:'a9',subj:'MAT',n:'Maths CAT 3',wk:6,max:40},{id:'a10',subj:'ART',n:'Creative Arts project',wk:5,max:30},{id:'a11',subj:'KIS',n:'Kiswahili grammar',wk:6,max:30}];
D.t1={};D.marks={};
const base={};const co={G8E:0,G8W:5,G7E:-7,G9E:3},so={ENG:3,KIS:6,MAT:-8,SCI:-2,SOC:2,ART:7};for(const s of D.students){base[s.id]=46+Math.round(R()*38)+co[s.cls];}
for(const s of D.students){D.t1[s.id]={};D.marks[s.id]={};
 for(const sub of D.subjects){D.t1[s.id][sub.id]=Math.max(12,Math.min(96,Math.round(base[s.id]+so[sub.id]+(R()-.5)*18)));}
 for(const a of D.assess){let p=D.t1[s.id][a.subj]+(R()-.5)*14;D.marks[s.id][a.id]=R()<.015?null:Math.max(0,Math.min(a.max,Math.round(p/100*a.max)));}}
const setM=(s,o)=>{for(const k in o)D.marks[s.id][k]=o[k]};
setM(D.story.decline,{a1:28,a5:21,a9:15,a8:30,a3:32});D.t1[D.story.decline.id].MAT=72;
setM(D.story.missed,{a2:null,a7:null,a5:null});
setM(D.story.absent,{a9:19});
D.marks[D.story.quiet.id].a9=null; // today's new entry pending for teacher grid demo
// Maths CAT 3 (a9) is the grid the teacher completes in the prototype: clear for class G8E except a few already entered
for(const s of E){ if(s.idx>=6&&s.id!==D.story.decline.id&&s.id!==D.story.absent.id) D.marks[s.id].a9=undefined; }
D.pct=(sid,aid)=>{const a=D.assess.find(x=>x.id===aid),m=D.marks[sid][aid];return (m==null)?null:m/a.max*100};
// Guardian permissions & consent (per student)
D.consent={};for(const s of D.students){D.consent[s.id]={sms:R()>.2,email:R()>.5,progress:true,support:R()>.3};}
D.consent[D.story.absent.id]={sms:true,email:false,progress:true,support:true};
D.consent[D.story.decline.id]={sms:false,email:false,progress:true,support:false}; // no consent for outbound messages -> design: blocked
// Cases
D.cases=[
 {id:'C-014',sid:D.story.absent.id,title:'Attendance check-in',owner:'T-01',status:'open',opened:'2026-05-29',review:'2026-06-12',goal:'Understand the reasons for absence and agree a plan with the guardian.',timeline:[{d:'2026-05-29',by:'T-01',t:'Phone call with guardian (agreed on speakerphone). Transport cost mentioned.',sens:false},{d:'2026-06-04',by:'T-01',t:'Imani present 3 days in a row. Seated near front, buddy assigned.',sens:false}],sensitive:[{d:'2026-06-02',by:'C-01',t:'[Restricted] Counsellor note — content hidden until break-glass reason is recorded.'}]},
 {id:'C-009',sid:D.story.lowatt.id,title:'Support with Mathematics + attendance',owner:'T-01',status:'open',opened:'2026-05-12',review:'2026-06-10',goal:'Improve weekly attendance and catch up on missed Maths topics.',timeline:[{d:'2026-05-12',by:'T-01',t:'Agreed weekly catch-up sessions on Wednesdays.',sens:false}],sensitive:[]},
 {id:'C-004',sid:E[5].id,title:'Reading support (Term 1)',owner:'T-01',status:'closed',opened:'2026-02-10',review:'2026-04-20',closedOn:'2026-04-20',outcome:'Goal met',closure:'Reading level reached the expected band on the Term 1 re-check; guardian informed.',goal:'Reading practice twice a week.',timeline:[{d:'2026-02-10',by:'T-01',t:'Reading group started.',sens:false}],sensitive:[]}
];
// Rules (thresholds are configurable examples set by the school — not research-validated)
D.rules={
 R1:{n:'Repeated unexcused absence',desc:'Counts unexcused absences in the last N school days.',p:{n:10,k:3},lab:{n:'Window (school days)',k:'Unexcused absences to flag'}},
 R2:{n:'Low attendance this term',desc:'Attendance rate (present + late) for the term so far.',p:{pct:90},lab:{pct:'Flag if attendance below (%)'}},
 R3:{n:'Falling marks in a subject',desc:'Latest result in a subject compared with that learner’s Term 1 average.',p:{drop:20},lab:{drop:'Flag if drop is at least (percentage points)'}},
 R4:{n:'Missed assessments',desc:'Assessments with no mark and no excused absence.',p:{k:2},lab:{k:'Flag at this many missed'}},
 R5:{n:'Low results in a subject, repeatedly',desc:'Two consecutive results in the same subject below the cut-off.',p:{cut:35},lab:{cut:'Cut-off (%)'}}
};
D.attRate=sid=>{const a=D.att[sid],n=a.length;return a.filter(c=>c==='P'||c==='L').length/n*100};
D.flags=function(sid){
 const out=[],P=D.rules,a=D.att[sid],mk=D.marks[sid],assessed=D.assess.filter(x=>mk[x.id]!==undefined);
 const w=a.slice(-P.R1.p.n),k=w.filter(c=>c==='A').length;
 if(k>=P.R1.p.k)out.push({rule:'R1',pts:[`Unexcused absences in last ${P.R1.p.n} school days: ${k}`,'Days: '+a.map((c,i)=>({c,i})).slice(-P.R1.p.n).filter(x=>x.c==='A').map(x=>D.dayLabel(x.i)).join(', ')],thr:`${P.R1.p.k} or more in ${P.R1.p.n} days`});
 const ar=D.attRate(sid);if(ar<P.R2.p.pct)out.push({rule:'R2',pts:[`Attendance this term: ${ar.toFixed(0)}% (${a.filter(c=>c==='P'||c==='L').length} of ${a.length} days present or late)`],thr:`below ${P.R2.p.pct}%`});
 for(const sub of D.subjects){const rs=assessed.filter(x=>x.subj===sub.id).map(x=>({a:x,p:D.pct(sid,x.id)})).filter(x=>x.p!=null);
  if(rs.length){const last=rs[rs.length-1],t1=D.t1[sid][sub.id];if(t1-last.p>=P.R3.p.drop)out.push({rule:'R3',sub:sub.n,pts:[`${sub.n} Term 1 average: ${t1}%`,'Term 2 results: '+rs.map(x=>x.p.toFixed(0)+'%').join(' → '),`Drop: ${(t1-last.p).toFixed(0)} points`],thr:`drop of ${P.R3.p.drop}+ points`});}
  if(rs.length>=2){const l2=rs.slice(-2);if(l2.every(x=>x.p<P.R5.p.cut))out.push({rule:'R5',sub:sub.n,pts:[`${sub.n}: last two results ${l2.map(x=>x.p.toFixed(0)+'%').join(' and ')}`],thr:`two in a row below ${P.R5.p.cut}%`});}}
 const missed=assessed.filter(x=>mk[x.id]===null);if(missed.length>=P.R4.p.k)out.push({rule:'R4',pts:['No mark recorded for: '+missed.map(x=>x.n).join('; '),'No excused-absence record found for these assessments'],thr:`${P.R4.p.k} or more missed`});
 return out;};
// Access log (synthetic)
D.log=[
 {t:'2026-06-11 07:42',who:'T-01',role:'Teacher',sid:E[3].id,act:'Viewed student record',why:'Class teacher — routine',bg:false},
 {t:'2026-06-10 15:10',who:'C-01',role:'Counsellor / DSL',sid:E[3].id,act:'Added restricted note',why:'Safeguarding follow-up',bg:false},
 {t:'2026-06-10 11:02',who:'H-02',role:'Deputy head',sid:E[3].id,act:'Break-glass: opened restricted note',why:'Preparing guardian meeting, agreed with DSL',bg:true},
 {t:'2026-06-09 09:30',who:'T-03',role:'Teacher',sid:E[7].id,act:'Viewed student record',why:'Not in my class — flagged by system',bg:false,unusual:true},
 {t:'2026-06-08 14:20',who:'A-01',role:'School admin',sid:'—',act:'Exported class attendance CSV',why:'Term attendance return',bg:false},
 {t:'2026-06-05 10:05',who:'H-01',role:'Head teacher',sid:'—',act:'Reviewed rule R1 thresholds (no change)',why:'Review of thresholds',bg:false},
 {t:'2026-06-03 16:44',who:'T-01',role:'Teacher',sid:E[11].id,act:'Dismissed flag R4 (reason recorded)',why:'Assessment re-sit scheduled',bg:false}];
D.requests=[
 {id:'DR-03',kind:'Export',sid:D.guardianChild.id,by:'Guardian of '+D.guardianChild.id,stage:1,note:'Guardian asked for a copy of their child’s record.'},
 {id:'DR-02',kind:'Deletion',sid:'S-0999',by:'Guardian (learner left school)',stage:2,note:'Learner transferred out. Review retention hold, then delete or anonymise.',hold:false},
 {id:'DR-01',kind:'Deletion',sid:E[3].id,by:'Guardian of '+E[3].id,stage:0,note:'Open support case C-014 + safeguarding note: deletion may need a retention hold — confirm with counsel.',hold:true}];
D.retention=[{cat:'Attendance registers',y:7,note:'Example only'},{cat:'Assessment records',y:7,note:'Example only'},{cat:'Intervention notes',y:5,note:'Example only'},{cat:'Restricted safeguarding notes',y:7,note:'Set by safeguarding policy + counsel'},{cat:'Access logs',y:3,note:'Example only'}];
D.notifications=[{t:'3 students may need support — new for Grade 8 East',r:'review'},{t:'Case C-009 review date is today',r:'cases'},{t:'Guardian replied about C-014 (agreed support plan)',r:'cases'}];
window.SPD=D;
})();
