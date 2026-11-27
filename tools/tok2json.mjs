import fs from 'fs';const css=fs.readFileSync('../design/design-tokens.css','utf8');
const grab=(re)=>{const m=css.match(re);const o={};if(m)for(const x of m[1].matchAll(/--([\w-]+):\s*(#[0-9A-Fa-f]{6})/g))o[x[1]]=x[2];return o};
const light=grab(/:root\{([^}]*)\}/),dark=grab(/:root\[data-theme="dark"\]\{([^}]*)\}/);
fs.writeFileSync('../design/design-tokens.json',JSON.stringify({light,dark:{...light,...dark}},null,1));console.log(Object.keys(light).length,Object.keys(dark).length);
