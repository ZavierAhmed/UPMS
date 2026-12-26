import {execFileSync} from 'node:child_process';
import {writeFile,readFile} from 'node:fs/promises';
import {createHash} from 'node:crypto';
import assert from 'node:assert/strict';
const origin='https://app.unique-plastic.com';
const report={passed:false,checkedUtc:new Date().toISOString(),financialRequests:0,checks:[]};
const cookies=new Map();
async function call(path,{method='GET',body,csrf,sendCookies=true,requestOrigin=origin}={}) {
  if(method!=='GET'&&!path.startsWith('/api/v1/management/session/'))throw Error('NON_SESSION_WRITE_FORBIDDEN');
  const headers={Accept:'application/json'};
  if(sendCookies&&cookies.size)headers.Cookie=[...cookies].map(([k,v])=>`${k}=${v}`).join('; ');
  if(method!=='GET'){headers.Origin=requestOrigin;headers['Content-Type']='application/json';if(csrf)headers['X-CSRF-Token']=csrf;}
  const res=await fetch(origin+path,{method,headers,body:body===undefined?undefined:JSON.stringify(body),redirect:'error',signal:AbortSignal.timeout(30000)});
  const set=res.headers.getSetCookie();if(sendCookies)for(const c of set){const pair=c.split(';')[0],i=pair.indexOf('=');cookies.set(pair.slice(0,i),pair.slice(i+1));}
  const raw=Buffer.from(await res.arrayBuffer());const text=raw.toString('utf8');let data;try{data=JSON.parse(text);}catch{data=null;}
  report.checks.push({path,method,status:res.status});return {status:res.status,data,text,set,headers:res.headers,raw};
}
let loggedIn=false,token;
try {
  let r=await call('/api/v1/management/session/current',{sendCookies:false});assert.equal(r.status,401);report.anonymousSessionRejected=true;
  r=await call('/api/v1/management/session/csrf');assert.equal(r.status,200);assert.equal(typeof r.data.csrfToken,'string');token=r.data.csrfToken;assert.ok(r.set.some(c=>/;\s*secure/i.test(c)&&/;\s*httponly/i.test(c)&&/samesite=strict/i.test(c)));report.csrfAndSecureCookie=true;
  const anonymousCookies=JSON.stringify([...cookies]);
  r=await call('/api/v1/management/session/login',{method:'POST',body:{username:'unused-csrf-test',password:'unused'},csrf:'invalid'});assert.equal(r.status,403);assert.equal(r.data.error.code,'CSRF_REJECTED');report.invalidCsrfRejected=true;
  r=await call('/api/v1/management/session/login',{method:'POST',body:{username:'unused-origin-test',password:'unused'},csrf:token,requestOrigin:'https://untrusted.invalid'});assert.equal(r.status,403);assert.equal(r.data.error.code,'ORIGIN_REJECTED');report.crossOriginRejected=true;
  const input='<?php if(gethostname()!=="sg2plzcpnl508885.prod.sin2.secureserver.net")exit(1);$d="/home/tsn6az96j3v7/upms-private/p43/stage43";$p=json_decode(file_get_contents($d."/runtime.json"),true);if($p["schema"]!=="upms_stage_43")exit(1);$s=json_decode(file_get_contents($d."/synthetic-enrollment.json"),true);echo json_encode(["password"=>$s["admin"]]);';
  const secret=JSON.parse(execFileSync('C:/Windows/System32/OpenSSH/ssh.exe',['-T','-i',process.env.USERPROFILE+'/.ssh/upms_godaddy','-o','BatchMode=yes','-o','StrictHostKeyChecking=yes','tsn6az96j3v7@unique-plastic.com','/opt/alt/php83/usr/bin/php'],{input,encoding:'utf8',timeout:30000,windowsHide:true,stdio:['pipe','pipe','pipe']}));
  r=await call('/api/v1/management/session/login',{method:'POST',body:{username:'admin',password:secret.password},csrf:token});delete secret.password;assert.equal(r.status,200,'Stored staging credential did not authenticate');assert.ok(r.data.user.roles.includes('administrator'));assert.notEqual(JSON.stringify([...cookies]),anonymousCookies);assert.notEqual(r.data.csrfToken,token);token=r.data.csrfToken;loggedIn=true;report.loginAndSessionRotation=true;
  r=await call('/api/v1/management/session/current');assert.equal(r.status,200);assert.ok(r.data.user.roles.includes('administrator'));report.authenticatedCurrent=true;
  r=await call('/management');assert.equal(r.status,200);assert.match(r.text,/id="root"/);assert.ok(r.headers.get('content-security-policy')?.includes("frame-ancestors 'none'"));report.dashboardShell=true;
  r=await call('/api/v1/management/simple-v1/state');assert.equal(r.status,200);assert.equal(r.data.uat6Enabled,true);report.uat6Enabled=true;
  for(const path of ['/api/v1/management/simple-v1/uat6/documents?kind=BILL','/api/v1/management/simple-v1/uat6/documents?kind=QUOTATION','/api/v1/management/simple-v1/uat6/vendor-cheques','/api/v1/management/simple-v1/money-summary']){r=await call(path);assert.equal(r.status,200,path);}
  const signatureHash=createHash('sha256').update(await readFile('tmp/uat6/private/signature.png')).digest('hex'),signaturePath='/api/v1/management/simple-v1/uat6/signature/'+signatureHash;
  r=await call(signaturePath,{sendCookies:false});assert.equal(r.status,401);
  r=await call(signaturePath);assert.equal(r.status,200);assert.equal(r.headers.get('content-type'),'image/png');assert.equal(createHash('sha256').update(r.raw).digest('hex'),signatureHash);assert.ok(r.headers.get('cache-control').includes('no-store'));report.privateSignatureAuthenticationAndPin=true;
  r=await call('/api/v1/management/simple-v1/overview');assert.equal(r.status,200);report.authenticatedDashboardData=true;
  r=await call('/api/v1/management/simple-v1/reconciliation');assert.equal(r.status,200);assert.equal(r.data.matched,true);report.financialReconciliation=true;
  r=await call('/api/v1/management/simple-v1/money');assert.equal(r.status,200);assert.equal(r.data.reconciliation.matched,true);report.moneyReconciliation=true;
  r=await call('/api/v1/management/simple-v1/overview',{sendCookies:false});assert.equal(r.status,401);report.anonymousDashboardRejected=true;
  r=await call('/api/v1/management/session/logout',{method:'POST',body:{},csrf:'invalid'});assert.equal(r.status,403);assert.equal(r.data.error.code,'CSRF_REJECTED');
  r=await call('/api/v1/management/session/current');assert.equal(r.status,200);report.invalidLogoutDidNotRevokeSession=true;
  r=await call('/api/v1/management/session/logout',{method:'POST',body:{},csrf:token});assert.equal(r.status,204);loggedIn=false;report.logout=true;
  r=await call('/api/v1/management/session/current');assert.equal(r.status,401);report.revokedSessionRejected=true;
  report.passed=true;
} catch(e) {report.failure=e instanceof assert.AssertionError?e.message:'HTTP smoke could not complete';}
finally {
  if(loggedIn&&token){try{await call('/api/v1/management/session/logout',{method:'POST',body:{},csrf:token});}catch{report.cleanupLogoutFailed=true;}}
  await writeFile('tmp/uat6/evidence/hosted-https.json',JSON.stringify(report,null,2));console.log(JSON.stringify(report,null,2));if(!report.passed)process.exitCode=1;
}
